<?php
// 1.userLogin.php
session_start();
require 'config.php';

/* =========================
   TEMP FOLDER HELPERS
   ========================= */
function make_token() { return bin2hex(random_bytes(16)); }

function temp_dir_for($token) {
  $base = __DIR__ . DIRECTORY_SEPARATOR . "tmp_login";
  if (!is_dir($base)) mkdir($base, 0777, true);
  $dir = $base . DIRECTORY_SEPARATOR . $token;
  if (!is_dir($dir)) mkdir($dir, 0777, true);
  return $dir;
}

function rrmdir($dir) {
  if (!is_dir($dir)) return;
  $items = scandir($dir);
  foreach ($items as $item) {
    if ($item === '.' || $item === '..') continue;
    $path = $dir . DIRECTORY_SEPARATOR . $item;
    if (is_dir($path)) rrmdir($path);
    else @unlink($path);
  }
  @rmdir($dir);
}

/* =========================
   AJAX ENDPOINTS
   ========================= */

// 1) init scan session
if (isset($_GET['action']) && $_GET['action'] === 'scan_init') {
  header('Content-Type: application/json');
  $token = make_token();
  temp_dir_for($token);
  echo json_encode(["status" => "success", "token" => $token]);
  exit;
}

// 2) upload frame
if (isset($_GET['action']) && $_GET['action'] === 'scan_upload') {
  header('Content-Type: application/json');

  $token  = trim($_POST['token'] ?? '');
  $dataUrl = trim($_POST['frame'] ?? '');
  $idx    = (int)($_POST['idx'] ?? 0);

  if ($token === '' || $dataUrl === '') {
    echo json_encode(["status"=>"error","message"=>"Missing token/frame"]);
    exit;
  }

  if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $dataUrl, $m)) {
    echo json_encode(["status"=>"error","message"=>"Invalid image data"]);
    exit;
  }

  $ext = ($m[1] === 'jpeg') ? 'jpg' : $m[1];
  $base64 = preg_replace('/^data:image\/(png|jpeg|jpg);base64,/', '', $dataUrl);
  $binary = base64_decode($base64);

  if ($binary === false) {
    echo json_encode(["status"=>"error","message"=>"Base64 decode failed"]);
    exit;
  }

  $dir = temp_dir_for($token);
  $path = $dir . DIRECTORY_SEPARATOR . sprintf("frame_%04d.%s", $idx, $ext);
  file_put_contents($path, $binary);

  echo json_encode(["status"=>"success"]);
  exit;
}

// 3) finalize scan -> call python -> set session -> log history
if (isset($_GET['action']) && $_GET['action'] === 'scan_finalize') {
  header('Content-Type: application/json');

  $token = trim($_POST['token'] ?? '');
  if ($token === '') {
    echo json_encode(["status"=>"error","message"=>"Missing token"]);
    exit;
  }

  $folder = temp_dir_for($token);

  // ✅ Use your working python path
  $python = "C:\\Program Files\\Python310\\python.exe";
  $script = __DIR__ . DIRECTORY_SEPARATOR . "palm_service.py";

  // logs
  $logDir = __DIR__ . DIRECTORY_SEPARATOR . "logs";
  if (!is_dir($logDir)) mkdir($logDir, 0777, true);

  $errLog = $logDir . DIRECTORY_SEPARATOR . "login_cmd_error.log";
  $runLog = $logDir . DIRECTORY_SEPARATOR . "login_finalize.log";

  // run (IMPORTANT: python may print extra INFO lines on stdout; we extract last JSON)
  $pythonCmd = (strpos($python, ' ') !== false) ? ('"' . $python . '"') : $python;

  $cmd = $pythonCmd . " -u " . escapeshellarg($script)
       . " --scan-from-folder"
       . " --folder " . escapeshellarg($folder)
       . " 2> " . escapeshellarg($errLog);

  $out = (string) shell_exec($cmd);

  file_put_contents(
    $runLog,
    "==== " . date('Y-m-d H:i:s') . " ====\nCMD:\n{$cmd}\n\nOUT:\n{$out}\n\n",
    FILE_APPEND
  );

  // cleanup temp images
  rrmdir($folder);

  $trimmed = trim($out);

  if ($trimmed === "") {
    echo json_encode([
      "status"  => "error",
      "message" => "Python returned empty output.",
      "hint"    => "Check logs/login_finalize.log and logs/login_cmd_error.log"
    ]);
    exit;
  }

  // ✅ Extract last JSON object from output (in case python prints INFO lines)
  $jsonText = null;
  if (preg_match('/\{[\s\S]*\}\s*$/', $trimmed, $m)) {
    $jsonText = $m[0];
  } else {
    $jsonText = $trimmed;
  }

  $data = json_decode($jsonText, true);
  if (!is_array($data)) {
    echo json_encode([
      "status"=>"error",
      "message"=>"Invalid python output",
      "raw_tail"=>substr($trimmed, -900)
    ]);
    exit;
  }

  // success -> fetch user -> session -> log history
  if (($data['status'] ?? '') === 'success') {
    $batchId = $data['batch_id'] ?? '';

    $stmt = $conn->prepare("SELECT id, name, role FROM users WHERE batch_id = ? LIMIT 1");
    $stmt->bind_param("s", $batchId);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();

    if (!$user) {
      echo json_encode(["status"=>"fail","message"=>"User not found in DB"]);
      exit;
    }

    // ✅ set session
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['name']    = $user['name'];
    $_SESSION['role']    = $user['role'];

    // ✅ default room id = 1
    $defaultRoomId = 1;

    // ✅ log to room_history
    $log = $conn->prepare("
      INSERT INTO room_history (room_id, user_id, batch_id, role, performed_at)
      VALUES (?, ?, ?, ?, NOW())
    ");
    $uid = (int)$user['id'];
    $urole = (string)$user['role'];
    $log->bind_param("iiss", $defaultRoomId, $uid, $batchId, $urole);
    $log->execute();
    $log->close();

    echo json_encode([
      "status" => "success",
      "batch_id" => $batchId,
      "name" => $user['name'],
      "time" => date("d/m/Y – H:i:s"),
      "confidence" => $data['confidence'] ?? null
    ]);
    exit;
  }

  echo json_encode($data);
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>MANiS Medical Center - Palm Authentication</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="1.userLogin.css">
</head>
<body>

  <div class="logo logo-scan" id="logoHome">
    MANiS
    <span>MEDICAL CENTER</span>
  </div>

  <!-- SCAN STATE -->
  <div class="card" id="scanCard">
    <div class="card-title">Position your palm within the frame.</div>

    <div class="camera-wrapper">
      <video id="camera" autoplay playsinline muted></video>
    </div>

    <p class="helper-text">
      Keep your palm steady inside the frame for a few seconds.
    </p>

    <p id="status" class="status"></p>
  </div>

  <!-- SUCCESS STATE -->
  <div class="card hidden" id="successCard">
    <div class="check-icon"><span>&#10003;</span></div>
    <div class="success-title">Access Granted. Welcome!</div>
    <div class="success-name" id="successName">--</div>
    <div class="success-time" id="successTime">Time: --/--/---- – --:--:--</div>
  </div>

  <!-- FAILURE STATE -->
  <div class="card hidden" id="failureCard">
    <div class="error-icon"><span>&times;</span></div>
    <div class="error-title">Authentication Failed. Try again.</div>

    <div class="camera-wrapper">
      <video id="cameraFail" autoplay playsinline muted></video>
    </div>

    <div class="failure-actions">
      <button type="button" class="btn-primary" id="btnRetry">Try Again</button>
      <button type="button" class="btn-primary" id="btnManual">Manual Log in</button>
    </div>
  </div>

  <canvas id="snapCanvas" style="display:none;"></canvas>

  <!-- MediaPipe (client-side detection gate) -->
  <script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js"></script>

  <script src="1.userLogin.js"></script>
</body>
</html>

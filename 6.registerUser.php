<?php
// 6.registerUser.php
require 'auth.php';
require 'config.php';
require_admin();

/* =========================
   AJAX endpoints (same file)
   ========================= */

// create temp folder token
function make_token() {
  return bin2hex(random_bytes(16));
}
function temp_dir_for($token) {
  $base = __DIR__ . DIRECTORY_SEPARATOR . "tmp_palm";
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

// 1) init capture
if (isset($_GET['action']) && $_GET['action'] === 'palm_init') {
  header('Content-Type: application/json');
  $token = make_token();
  temp_dir_for($token);
  echo json_encode(["status"=>"success","token"=>$token]);
  exit;
}

// 2) upload frame
if (isset($_GET['action']) && $_GET['action'] === 'palm_upload') {
  header('Content-Type: application/json');

  $token   = trim($_POST['token'] ?? '');
  $dataUrl = trim($_POST['frame'] ?? '');
  $idx     = (int)($_POST['idx'] ?? 0);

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

// 3) finalize -> call python
if (isset($_GET['action']) && $_GET['action'] === 'palm_finalize') {
  header('Content-Type: application/json');

  $token    = trim($_POST['token'] ?? '');
  $batch_id = trim($_POST['batch_id'] ?? '');

  if ($token === '' || $batch_id === '') {
    echo json_encode(["status"=>"error","message"=>"Missing token/batch_id"]);
    exit;
  }

  $folder = temp_dir_for($token);

  // ✅ your python works
  $python = "C:\\Program Files\\Python310\\python.exe";
  $script = __DIR__ . DIRECTORY_SEPARATOR . "palm_service.py";

  // Windows-safe quote
  $q = function($s) { return '"' . str_replace('"', '\"', $s) . '"'; };

  // -u = unbuffered (so print() outputs immediately)
  $cmd = $q($python) . " -u " . $q($script)
       . " --register-from-folder"
       . " --batch_id " . $q($batch_id)
       . " --folder " . $q($folder)
       . " --max_keep 100 --train";

  $logDir = __DIR__ . DIRECTORY_SEPARATOR . "logs";
  if (!is_dir($logDir)) mkdir($logDir, 0777, true);
  $finalLog = $logDir . DIRECTORY_SEPARATOR . "palm_finalize.log";
  $errLog   = $logDir . DIRECTORY_SEPARATOR . "palm_cmd_error.log";

  $descriptorspec = [
    1 => ["pipe", "w"], // stdout
    2 => ["pipe", "w"], // stderr
  ];

  $out = "";
  $err = "";

  $process = proc_open($cmd, $descriptorspec, $pipes, __DIR__);
  if (is_resource($process)) {
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    proc_close($process);
  }

  // log both
  file_put_contents($finalLog, "==== ".date('Y-m-d H:i:s')." ====\nCMD:\n$cmd\n\nOUT:\n$out\n\nERR:\n$err\n\n", FILE_APPEND);
  file_put_contents($errLog, $err);

  rrmdir($folder);

  $trimmed = trim($out);

  if ($trimmed === "") {
    echo json_encode([
      "status"  => "error",
      "message" => "Python returned empty output.",
      "stderr_tail" => substr(trim($err), -900)
    ]);
    exit;
  }

  $data = json_decode($trimmed, true);

  // try last JSON object if mixed output
  if (!is_array($data) && preg_match('/\{[\s\S]*\}\s*$/', $trimmed, $m)) {
    $data = json_decode($m[0], true);
  }

  if (!is_array($data)) {
    echo json_encode([
      "status"   => "error",
      "message"  => "Invalid python output",
      "raw_tail" => substr($trimmed, -900),
      "stderr_tail" => substr(trim($err), -900)
    ]);
    exit;
  }

  echo json_encode($data);
  exit;
}

/* =========================
   Normal page logic
   ========================= */

// admin info
$adminName = "Admin";
$adminRole = "Admin";
$adminPic  = "uploads/profile/default.png";

$uid = (int)($_SESSION['user_id'] ?? 0);
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
  $adminName = $row['name'] ?: $adminName;
  $adminRole = $row['role'] ?: $adminRole;
  if (!empty($row['profile_pic'])) $adminPic = $row['profile_pic'];
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff';
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

// roles list
$roles = [];
$roleRes = $conn->query("
  SELECT role_name, role_type
  FROM roles
  WHERE is_active = 1
  ORDER BY role_type ASC, role_name ASC
");
if ($roleRes) {
  while ($r = $roleRes->fetch_assoc()) $roles[] = $r;
}

$error = "";
$success = "";

$pendingPalm = false;
$pendingBatch = "";

// handle POST (insert user)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $username   = trim($_POST['username'] ?? '');
  $password   = trim($_POST['password'] ?? '');
  $name       = trim($_POST['name'] ?? '');
  $rolePost   = trim($_POST['role'] ?? '');
  $batch_id   = trim($_POST['batch_id'] ?? '');
  $phone      = trim($_POST['phone'] ?? '');
  $email      = trim($_POST['email'] ?? '');
  $join_date  = trim($_POST['join_date'] ?? '');
  $is_admin   = isset($_POST['is_admin']) ? 1 : 0;

  $isTemporary = isset($_POST['is_temporary']);
  $status = $isTemporary ? "Temporary" : "Active";
  $temp_expiry = null;

  if ($isTemporary) {
    $temp_expiry = trim($_POST['temp_expiry_date'] ?? '');
    if ($temp_expiry === "") $error = "Temporary Expiry Date is required for Temporary users.";
    else {
      $min = date('Y-m-d', strtotime('+1 day'));
      if (strtotime($temp_expiry) < strtotime($min)) $error = "Temporary Expiry Date must be at least tomorrow.";
    }
  }

  if ($username === "" || $password === "" || $name === "" || $rolePost === "" || $email === "" || $batch_id === "") {
    $error = "Please fill all required fields (Username, Password, Name, Role, Email, Batch ID).";
  } else {

    $chk = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? OR batch_id = ? LIMIT 1");
    $chk->bind_param("sss", $username, $email, $batch_id);
    $chk->execute();
    $chkRes = $chk->get_result();
    if ($chkRes->fetch_assoc()) $error = "Username / Email / Batch ID already exists.";
    $chk->close();

    if ($error === "") {

      // profile upload optional
      $profilePath = null;
      if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $tmp  = $_FILES['profile_pic']['tmp_name'];
        $size = (int)$_FILES['profile_pic']['size'];

        if ($size > 2 * 1024 * 1024) {
          $error = "Profile photo too large (max 2MB).";
        } else {
          $finfo = finfo_open(FILEINFO_MIME_TYPE);
          $mime  = finfo_file($finfo, $tmp);
          finfo_close($finfo);

          $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
          if (!isset($allowed[$mime])) {
            $error = "Invalid profile photo type. Use JPG/PNG/WebP.";
          } else {
            if (!is_dir("uploads/profile")) mkdir("uploads/profile", 0777, true);
            $ext = $allowed[$mime];
            $profilePath = "uploads/profile/profile_" . uniqid() . "." . $ext;
            if (!move_uploaded_file($tmp, $profilePath)) $error = "Failed to upload profile photo.";
          }
        }
      }

      if ($error === "") {
        $password_hash = $password; // keep your logic
        $join_date_sql = ($join_date === "") ? null : $join_date;

        // palm_pic starts NULL; python will update
        $palmPath = null;

        $sql = "INSERT INTO users
          (username, password_hash, name, role, batch_id, phone, email, join_date, status, temp_expiry_date, is_admin, profile_pic, palm_pic)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $ins = $conn->prepare($sql);
        $ins->bind_param(
          "ssssssssssiss",
          $username, $password_hash, $name, $rolePost, $batch_id,
          $phone, $email, $join_date_sql, $status, $temp_expiry,
          $is_admin, $profilePath, $palmPath
        );

        if ($ins->execute()) {
          // ✅ one-click: open modal & capture frames after insert
          $pendingPalm = true;
          $pendingBatch = $batch_id;
          $success = "✅ User registered successfully!";
        } else {
          $error = "DB error: " . $conn->error;
        }
        $ins->close();
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register User - MANIS Medical Center</title>

  <link rel="stylesheet" href="3.dashboardAdmin.css">
  <link rel="stylesheet" href="4.manageUser.css">
  <link rel="stylesheet" href="6.registerUser.css">

</head>
<body>

<div class="dashboard-layout">
  <aside class="sidebar">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">
      <span class="toggle-line"></span><span class="toggle-line"></span><span class="toggle-line"></span>
    </button>

    <div class="sidebar-brand">
      <div class="brand-text">
        <span class="brand-name">MANiS</span>
        <span class="brand-subtitle">MEDICAL CENTER</span>
      </div>
    </div>

    <a href="<?= htmlspecialchars($myProfileView); ?>" style="text-decoration:none; color:inherit;">
      <div class="admin-profile">
        <div class="admin-avatar"><img src="<?= htmlspecialchars($adminPic); ?>" alt="Admin Photo"></div>
        <div class="admin-info">
          <div class="admin-role"><?= htmlspecialchars($adminRole); ?></div>
          <div class="admin-name"><?= htmlspecialchars($adminName); ?></div>
        </div>
      </div>
    </a>

    <nav class="sidebar-nav">
      <a href="3.dashboardAdmin.php" class="nav-item"><span class="nav-icon">🏠</span><span class="nav-label">Dashboard</span></a>
      <a href="17.viewHistory.php" class="nav-item"><span class="nav-icon">🕒</span><span class="nav-label">Log History</span></a>

      <?php if ($role === 'Admin'): ?>
        <a href="6.registerUser.php" class="nav-item active"><span class="nav-icon">📋</span><span class="nav-label">Register User</span></a>
        <a href="4.manageUser.php" class="nav-item"><span class="nav-icon">👥</span><span class="nav-label">Manage User</span></a>
        <a href="11.maintenanceRoom.php" class="nav-item"><span class="nav-icon">⚙️</span><span class="nav-label">Maintenance</span></a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
      <a href="2.manualLogin.php" class="nav-item logout"><span class="nav-icon">↩</span><span class="nav-label">Log Out</span></a>
    </div>
  </aside>

  <main class="main-content">
    <header class="main-header">
      <h1>Register New User</h1>
      <a href="<?= htmlspecialchars($myProfileView); ?>" style="text-decoration:none; color:inherit;">
        <div class="header-user">
          <img src="<?= htmlspecialchars($adminPic); ?>" alt="<?= htmlspecialchars($adminName); ?>">
          <span><?= htmlspecialchars($adminName); ?></span>
        </div>
      </a>
    </header>

    <section class="content-inner">
      <section class="card register-card">
        <h2>Add Information</h2>

        <?php if ($error): ?>
          <div class="alert alert-error"><?= $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form id="registerForm" method="POST" enctype="multipart/form-data">
          <input type="file" name="profile_pic" id="profilePicInput" accept="image/*" hidden>

          <div class="form-row">
            <div class="input-group"><label>Username *</label><input type="text" name="username" required></div>
            <div class="input-group"><label>Password *</label><input type="text" name="password" required></div>
            <div class="input-group"><label>Name *</label><input type="text" name="name" required></div>
          </div>

          <div class="form-row">
            <div class="input-group"><label>Batch ID *</label><input type="text" name="batch_id" required></div>
            <div class="input-group"><label>Contact No *</label><input type="text" name="phone" required></div>
            <div class="input-group"><label>Email *</label><input type="email" name="email" required></div>
          </div>

          <div class="form-row">
            <div class="input-group">
              <label>Role *</label>
              <select name="role" required>
                <option value="" disabled selected>Select role</option>
                <?php
                  $currentType = null;
                  foreach ($roles as $r):
                    if ($currentType !== $r['role_type']):
                      if ($currentType !== null) echo "</optgroup>";
                      $currentType = $r['role_type'];
                      echo "<optgroup label=\"" . htmlspecialchars($currentType) . "\">";
                    endif;
                ?>
                  <option value="<?= htmlspecialchars($r['role_name']); ?>"><?= htmlspecialchars($r['role_name']); ?></option>
                <?php endforeach; if ($currentType !== null) echo "</optgroup>"; ?>
              </select>
            </div>
            <div class="input-group"><label>Join Date</label><input type="date" name="join_date" value="<?= date('Y-m-d'); ?>"></div>
          </div>

          <div class="form-row">
            <div class="input-group">
              <label>Status</label>
              <div class="admin-check">
                <input type="checkbox" name="is_temporary" value="1" id="isTemporary">
                <label for="isTemporary">Temporary</label>
              </div>
            </div>
            <div class="input-group" id="expiryGroup" style="display:none;">
              <label>Temporary Expiry Date</label>
              <input type="date" name="temp_expiry_date" id="tempExpiry" min="<?= date('Y-m-d', strtotime('+1 day')); ?>">
            </div>
          </div>

          <div class="form-row">
            <div class="input-group">
              <label>Admin</label>
              <div class="admin-check">
                <input type="checkbox" name="is_admin" value="1" id="isAdmin">
                <label for="isAdmin">Yes</label>
              </div>
            </div>
          </div>

          <div class="form-actions">
            <div class="actions-left">
              <button type="button" id="uploadProfileBtn" class="btn-blue btn-outline">Upload Profile Photo</button>
              <span id="profilePicName" class="file-hint"></span>
              <span id="palmStatus" class="file-hint"></span>
            </div>

            <div class="actions-right">
              <button type="submit" class="btn-green">Submit</button>
            </div>
          </div>
        </form>
      </section>
    </section>

    <footer class="main-footer">
      Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
    </footer>
  </main>
</div>

<!-- ✅ Palm Modal -->
<div id="palmModal" class="modal hidden">
  <div class="modal-content" id="modalContent">

    <button class="modal-close" id="closePalmBtn" type="button" aria-label="Close">
      <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M18 6L6 18M6 6l12 12"
              stroke="currentColor"
              stroke-width="2.5"
              stroke-linecap="round"/>
      </svg>
    </button>

    <h3 id="modalTitle">Position your palm within the frame.</h3>

    <video id="camera" autoplay playsinline muted></video>
    <canvas id="snapCanvas" style="display:none;"></canvas>

    <div style="margin-top:10px; text-align:center;">
      <div id="modalPalmText" class="file-hint"></div>
    </div>
  </div>
</div>

<script>
  window.PENDING = <?= $pendingPalm ? "true" : "false"; ?>;
  window.PENDING_BATCH = <?= json_encode($pendingBatch); ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js"></script>

<script src="6.registerUser.js"></script>

</body>
</html>

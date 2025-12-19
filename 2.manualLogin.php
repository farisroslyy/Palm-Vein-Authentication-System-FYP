<?php
// 2.manualLogin.php

session_start();
require 'config.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Use prepared statement (safer)
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();
    $stmt->close();

    // ====== BLOCK TEMPORARY USERS OUTSIDE WORKING HOURS (9AM - 6PM) ======
    // Working hours: 09:00 inclusive to 18:00 inclusive
    if ($user && strtolower(trim($user['status'] ?? '')) === 'temporary') {

        // use Malaysia time
        date_default_timezone_set('Asia/Kuala_Lumpur');

        $hour = (int) date('H'); // 00-23
        // allow from 09 to 18 only
        $allowed = ($hour >= 9 && $hour <= 18);

        if (!$allowed) {
            $error = "Temporary users can only log in between 9:00 AM and 6:00 PM.";
        }
    }

        // ====== LOGIN CHECK ======
        if (empty($error) && $user && $user['password_hash'] == $password) {

        // ====== SET SESSION ======
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['is_admin'] = (int)$user['is_admin']; // store it (RBAC uses it)
        $_SESSION['role']     = ((int)$user['is_admin'] === 1) ? 'Admin' : 'Staff'; // RBAC role
        $_SESSION['job_role'] = trim((string)$user['role']); // optional: keep job title separately

        // $_SESSION['is_admin'] = $user['is_admin']; // (optional) can remove if not used elsewhere


        // ====== LOG TO ROOM HISTORY ON LOGIN ======
        // ====== PICK RANDOM ROOM ======
        $roomRes = $conn->query("SELECT id FROM rooms ORDER BY RAND() LIMIT 1");
        $roomRow = $roomRes ? $roomRes->fetch_assoc() : null;

        // if rooms table empty, skip logging to avoid fatal error
        if ($roomRow && isset($roomRow['id'])) {
            $defaultRoomId = (int)$roomRow['id'];
            $userId        = (int)$user['id'];
            $batchId       = !empty($user['batch_id']) ? (int)$user['batch_id'] : null;
            $role = $_SESSION['job_role'] ?? $user['role'];

            if ($batchId !== null) {
                $logSql = "
                    INSERT INTO room_history (room_id, user_id, batch_id, role, performed_at)
                    VALUES (?, ?, ?, ?, NOW())
                ";
                $logStmt = $conn->prepare($logSql);
                $logStmt->bind_param("iiis", $defaultRoomId, $userId, $batchId, $role);
            } else {
                $logSql = "
                    INSERT INTO room_history (room_id, user_id, batch_id, role, performed_at)
                    VALUES (?, ?, NULL, ?, NOW())
                ";
                $logStmt = $conn->prepare($logSql);
                $logStmt->bind_param("iis", $defaultRoomId, $userId, $role);
            }

            $logStmt->execute();
            $logStmt->close();
        }

        // ====== REDIRECT ======
        header("Location: 3.dashboardAdmin.php");
        exit;

    } else {
        if (empty($error)) $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MANiS Medical Center - Manual Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="2.manualLogin.css">
</head>
<body>

<div class="card">
    <div class="logo" id="logoHome">
        MANiS
        <span>MEDICAL CENTER</span>
    </div>

    <div class="title">Manual Log In</div>

    <form action="" method="post">
        <div class="input-group">
            <span class="icon">&#128100;</span>
            <input type="text" name="username" placeholder="Username" required>
        </div>

        <div class="input-group">
            <span class="icon">&#128274;</span>
            <input type="password" id="password" name="password" placeholder="Password" required>
            <span id="togglePassword" class="eye-icon">&#128065;</span>
        </div>

        <?php if (!empty($error)) { ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <div class="helper-links">
            <a href="#">Forgot your password?</a>
            <a href="1.userLogin.php" class="blue-link">Palm vein authentication</a>
        </div>

        <button type="submit" class="btn-login">Log in</button>
    </form>
</div>

<script src="2.manualLogin.js"></script>
</body>
</html>

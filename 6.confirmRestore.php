<?php
// 6.confirmRestore.php

require 'auth.php';     // ✅ RBAC (session + login)
require 'config.php';

require_admin();        // ✅ only Admin can access this page

/* ================= ADMIN INFO ================= */
$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

$uid  = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $adminName = $row['name'] ?: $adminName;
    $adminRole = $row['role'] ?: $adminRole;
    if (!empty($row['profile_pic'])) {
        $adminPic = $row['profile_pic'];
    }
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // for sidebar

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

/* ================= GET ARCHIVED USER ================= */
if (!isset($_GET['id'])) {
    header("Location: 7.archiveUser.php");
    exit;
}

$archived_id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM archived_users WHERE archived_id = ? LIMIT 1");
$stmt->bind_param("i", $archived_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: 7.archiveUser.php");
    exit;
}

$error = "";

/* ================= RESTORE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore'])) {

    $originalId  = (int) ($user['original_user_id'] ?? 0);
    $prevStatus  = $user['prev_status'] ?? null;     // 'Temporary' only for expired temp
    $joinDate    = $user['join_date'] ?? null;       // can be NULL
    $profilePic  = $user['profile_pic'] ?? null;

    // Only expired Temporary restores as Temporary again
    $restoreAsTemporary = ($prevStatus === 'Temporary');

    $restoreStatus = $restoreAsTemporary ? 'Temporary' : 'Active';
    $tempExpiry    = $restoreAsTemporary ? date('Y-m-d', strtotime('+1 day')) : null;

    /* ---- Check if original ID exists (avoid duplicate PK) ---- */
    $idExists = true;

    if ($originalId > 0) {
        $check = $conn->prepare("SELECT 1 FROM users WHERE id = ? LIMIT 1");
        $check->bind_param("i", $originalId);
        $check->execute();
        $check->store_result();
        $idExists = ($check->num_rows > 0);
        $check->close();
    }

    /* ---- Insert back into users ---- */
    if (!$idExists && $originalId > 0) {

        // Insert WITH SAME id
        $sqlInsert = "
            INSERT INTO users
                (id, username, password_hash, name, batch_id, role, phone, email, join_date, is_admin, status, temp_expiry_date, profile_pic)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->bind_param(
            "issssssssisss",
            $originalId,
            $user['username'],
            $user['password_hash'],
            $user['name'],
            $user['batch_id'],
            $user['role'],
            $user['phone'],
            $user['email'],
            $joinDate,
            $user['is_admin'],
            $restoreStatus,
            $tempExpiry,
            $profilePic
        );

    } else {

        // Insert WITHOUT id
        $sqlInsert = "
            INSERT INTO users
                (username, password_hash, name, batch_id, role, phone, email, join_date, is_admin, status, temp_expiry_date, profile_pic)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->bind_param(
            "ssssssssisss",
            $user['username'],
            $user['password_hash'],
            $user['name'],
            $user['batch_id'],
            $user['role'],
            $user['phone'],
            $user['email'],
            $joinDate,
            $user['is_admin'],
            $restoreStatus,
            $tempExpiry,
            $profilePic
        );
    }

    if ($stmtInsert->execute()) {
        $stmtInsert->close();

        // Delete from archive only after successful restore
        $stmtDelete = $conn->prepare("DELETE FROM archived_users WHERE archived_id = ?");
        $stmtDelete->bind_param("i", $archived_id);
        $stmtDelete->execute();
        $stmtDelete->close();

        header("Location: 7.archiveUser.php?msg=restored");
        exit;

    } else {
        $error = "Restore failed: " . $conn->error;
        $stmtInsert->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm Restore | Admin</title>

    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="5.confirmArchive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.3.0/remixicon.css">
</head>
<body>
<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="sidebar">
        <button class="sidebar-toggle" id="sidebarToggle">
            <span class="toggle-line"></span>
            <span class="toggle-line"></span>
            <span class="toggle-line"></span>
        </button>

        <div class="sidebar-brand">
            <div class="brand-text">
                <span class="brand-name">MANiS</span>
                <span class="brand-subtitle">MEDICAL CENTER</span>
            </div>
        </div>

        <!-- ✅ Sidebar profile clickable to OWN profile -->
        <a href="<?= htmlspecialchars($myProfileView); ?>" style="text-decoration:none; color:inherit;">
            <div class="admin-profile">
                <div class="admin-avatar">
                    <img src="<?= htmlspecialchars($adminPic); ?>" alt="Admin Avatar">
                </div>
                <div class="admin-info">
                    <div class="admin-role"><?= htmlspecialchars($adminRole); ?></div>
                    <div class="admin-name"><?= htmlspecialchars($adminName); ?></div>
                </div>
            </div>
        </a>

        <nav class="sidebar-nav">
            <a href="3.dashboardAdmin.php" class="nav-item">
                <span class="nav-icon">🏠</span>
                <span class="nav-label">Dashboard</span>
            </a>

            <a href="17.viewHistory.php" class="nav-item">
                <span class="nav-icon">🕒</span>
                <span class="nav-label">Log History</span>
            </a>

            <?php if ($role === 'Admin'): ?>
                <a href="6.registerUser.php" class="nav-item">
                    <span class="nav-icon">📋</span>
                    <span class="nav-label">Register User</span>
                </a>

                <a href="4.manageUser.php" class="nav-item active">
                    <span class="nav-icon">👥</span>
                    <span class="nav-label">Manage User</span>
                </a>

                <a href="11.maintenanceRoom.php" class="nav-item">
                    <span class="nav-icon">⚙️</span>
                    <span class="nav-label">Maintenance</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="2.manualLogin.php" class="nav-item logout">
                <span class="nav-icon">↩</span>
                <span class="nav-label">Log Out</span>
            </a>
        </div>
    </aside>

    <!-- Main -->
    <main class="main-content">
        <header class="main-header">
            <h1>Manage User</h1>

            <!-- ✅ Header profile clickable to OWN profile -->
            <a href="<?= htmlspecialchars($myProfileView); ?>" style="text-decoration:none; color:inherit;">
                <div class="header-user">
                    <img src="<?= htmlspecialchars($adminPic); ?>" alt="Admin">
                    <span><?= htmlspecialchars($adminName); ?></span>
                </div>
            </a>
        </header>

        <section class="confirm-archive-wrapper">
            <div class="confirm-card" id="warningCard">
                <button class="confirm-close" id="confirmCloseWarning" aria-label="Close"></button>

                <div class="confirm-icon-wrapper">
                    <div class="confirm-icon confirm-icon-warning">
                        <span class="warning-symbol">!</span>
                    </div>
                </div>

                <div class="confirm-text">
                    <p>Restore <strong><?= htmlspecialchars($user['name']); ?></strong>?</p>
                    <p>
                        This will restore as
                        <strong><?= (($user['prev_status'] ?? '') === 'Temporary') ? "Temporary (1 day)" : "Active"; ?></strong>.
                    </p>

                    <?php if ($error): ?>
                        <p style="color:#c00; margin-top:10px;"><?= htmlspecialchars($error); ?></p>
                    <?php endif; ?>
                </div>

                <div class="confirm-actions">
                    <form method="POST">
                        <input type="hidden" name="restore" value="1">
                        <button type="submit" class="btn-continue">Restore</button>
                    </form>

                    <a href="7.archiveUser.php">
                        <button type="button" class="btn-cancel">Cancel</button>
                    </a>
                </div>
            </div>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="5.confirmArchive.js"></script>
</body>
</html>

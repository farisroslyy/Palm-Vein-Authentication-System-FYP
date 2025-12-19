<?php
// 16.confirmRoom.php

require 'auth.php';
require 'config.php';

require_admin(); // ✅ only Admin can access this page

// Force login (extra safety)
if (!isset($_SESSION['user_id'])) {
    header("Location: 2.manualLogin.php");
    exit;
}

/* ================= ADMIN INFO ================= */
$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

$uid  = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res  = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $adminName = $row['name'] ?: $adminName;
    $adminRole = $row['role'] ?: $adminRole;
    if (!empty($row['profile_pic'])) $adminPic = $row['profile_pic'];
}
$stmt->close();

// ✅ RBAC for sidebar + clickable own profile
$role = $_SESSION['role'] ?? $adminRole ?? 'Staff';
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

/* ================= ROOM INFO ================= */
$roomId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$roomName   = 'Room Updated';
$roomStatus = 'Updated';

if ($roomId > 0) {
    $stmtRoom = $conn->prepare("SELECT name, status FROM rooms WHERE id = ? LIMIT 1");
    $stmtRoom->bind_param("i", $roomId);
    $stmtRoom->execute();
    $resultRoom = $stmtRoom->get_result();
    if ($r = $resultRoom->fetch_assoc()) {
        $roomName   = $r['name'] ?? $roomName;
        $roomStatus = $r['status'] ?? $roomStatus;
    }
    $stmtRoom->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm Room Update | Admin</title>

    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="16.confirmRoom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.3.0/remixicon.css">
</head>
<body>
<div class="dashboard-layout">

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

        <!-- ✅ Clickable sidebar profile (own profile) -->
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

                <a href="4.manageUser.php" class="nav-item">
                    <span class="nav-icon">👥</span>
                    <span class="nav-label">Manage User</span>
                </a>

                <a href="11.maintenanceRoom.php" class="nav-item active">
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

    <main class="main-content">
        <header class="main-header">
            <h1><?= htmlspecialchars($roomName); ?></h1>

            <!-- ✅ Clickable header profile (own profile) -->
            <a href="<?= htmlspecialchars($myProfileView); ?>" style="text-decoration:none; color:inherit;">
                <div class="header-user">
                    <img src="<?= htmlspecialchars($adminPic); ?>" alt="Admin">
                    <span><?= htmlspecialchars($adminName); ?></span>
                </div>
            </a>
        </header>

        <section class="confirm-edit-wrapper">
            <div class="confirm-card confirm-card-success" id="successCard">
                <div class="check-icon">
                    <span>&#10003;</span>
                </div>
                <div class="success-title">Room update is successful.</div>
                <div class="success-desc">
                    <?= htmlspecialchars($roomName); ?> (<?= htmlspecialchars($roomStatus); ?>) has been updated.
                </div>
                <div class="confirm-actions">
                    <button type="button"
                            class="btn-continue"
                            onclick="window.location.href='14.viewRoom.php?id=<?= (int)$roomId; ?>'">
                        Continue
                    </button>
                </div>
            </div>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="16.confirmRoom.js"></script>
</body>
</html>

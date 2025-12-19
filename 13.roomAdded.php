<?php
// 13.roomAdded.php

require 'auth.php';      // ✅ RBAC (session + login)
require 'config.php';

require_admin();         // ✅ only Admin can access this page

// Logged-in user info (include profile_pic)
$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

$uid  = (int) ($_SESSION['user_id'] ?? 0);
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res  = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $adminName = $row['name'] ?? 'Admin';
    $adminRole = $row['role'] ?: 'Admin';
    if (!empty($row['profile_pic'])) $adminPic = $row['profile_pic'];
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // for sidebar

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Room Added | Admin</title>

    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="13.roomAdded.css">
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
                    <img src="<?= htmlspecialchars($adminPic); ?>" alt="User Avatar">
                </div>
                <div class="admin-info">
                    <div class="admin-role"><?= htmlspecialchars($adminRole); ?></div>
                    <div class="admin-name"><?= htmlspecialchars($adminName); ?></div>
                </div>
            </div>
        </a>

        <!-- ✅ Dynamic Sidebar Links -->
        <nav class="sidebar-nav">
            <!-- Everyone can see -->
            <a href="3.dashboardAdmin.php" class="nav-item">
                <span class="nav-icon">🏠</span>
                <span class="nav-label">Dashboard</span>
            </a>

            <a href="17.viewHistory.php" class="nav-item">
                <span class="nav-icon">🕒</span>
                <span class="nav-label">Log History</span>
            </a>

            <!-- Admin-only links -->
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

    <!-- Main -->
    <main class="main-content">
        <header class="main-header">
            <h1>Maintenance</h1>

            <!-- ✅ Header profile clickable to OWN profile -->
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
                <div class="success-title">Room data is successful.</div>
                <div class="success-desc">Added into the system.</div>
                <div class="confirm-actions">
                    <button type="button" class="btn-continue" id="successContinue">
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

<script src="13.roomAdded.js"></script>
</body>
</html>

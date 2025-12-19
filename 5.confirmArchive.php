<?php
// 5.confirmArchive.php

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
    if (!empty($row['profile_pic'])) $adminPic = $row['profile_pic'];
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // for sidebar

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

/* ================= GET USER ================= */
if (!isset($_GET['id'])) {
    header("Location: 4.manageUser.php");
    exit;
}

$user_id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: 4.manageUser.php");
    exit;
}

$error = "";

/* ================= ARCHIVE ON POST ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive'])) {

    $original_user_id     = (int) $user['id'];
    $prev_status          = $user['status'] ?? 'Active';
    $prev_temp_expiry     = $user['temp_expiry_date'] ?? null;
    $join_date            = $user['join_date'] ?? null;
    $profile_pic          = $user['profile_pic'] ?? null;

    try {
        $conn->begin_transaction();

        // Insert into archived_users with restore-critical fields
        $sqlInsert = "
            INSERT INTO archived_users
                (original_user_id, username, password_hash, name, batch_id, role, phone, email,
                 join_date, is_admin, profile_pic, prev_status, prev_temp_expiry_date)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->bind_param(
            "issssssssisss",
            $original_user_id,
            $user['username'],
            $user['password_hash'],
            $user['name'],
            $user['batch_id'],
            $user['role'],
            $user['phone'],
            $user['email'],
            $join_date,
            $user['is_admin'],
            $profile_pic,
            $prev_status,
            $prev_temp_expiry
        );

        if (!$stmtInsert->execute()) {
            throw new Exception("Insert failed: " . $conn->error);
        }
        $stmtInsert->close();

        // Delete from users
        $stmtDelete = $conn->prepare("DELETE FROM users WHERE id = ? LIMIT 1");
        $stmtDelete->bind_param("i", $user_id);

        if (!$stmtDelete->execute()) {
            throw new Exception("Delete failed: " . $conn->error);
        }
        $stmtDelete->close();

        $conn->commit();
        header("Location: 4.manageUser.php?msg=archived");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm Archive | Admin</title>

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

            <!-- WARNING CARD -->
            <div class="confirm-card" id="warningCard">
                <button class="confirm-close" id="confirmCloseWarning" aria-label="Close"></button>

                <div class="confirm-icon-wrapper">
                    <div class="confirm-icon confirm-icon-warning">
                        <span class="warning-symbol">!</span>
                    </div>
                </div>

                <div class="confirm-text">
                    <p>This will put <strong><?= htmlspecialchars($user['name']) ?></strong> into archive.</p>
                    <p>Do you want to continue?</p>

                    <?php if (!empty($error)): ?>
                        <p style="color:#c00; margin-top:10px;">
                            <?= htmlspecialchars($error); ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="confirm-actions">
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="archive" value="1">
                        <button type="submit" class="btn-continue">Continue</button>
                    </form>

                    <a href="4.manageUser.php">
                        <button type="button" class="btn-cancel">Cancel</button>
                    </a>
                </div>
            </div>

            <!-- SUCCESS CARD (optional UI; your JS can still toggle it) -->
            <div class="confirm-card confirm-card-success" id="successCard">
                <div class="check-icon">
                    <span>&#10003;</span>
                </div>
                <div class="success-title">Archive is successful.</div>
                <div class="success-desc">Healthcare Staff is archived from view.</div>
                <div class="confirm-actions">
                    <button type="button" class="btn-continue" id="successContinue">Continue</button>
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

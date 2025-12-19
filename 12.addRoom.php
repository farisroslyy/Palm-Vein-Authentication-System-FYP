<?php
// 12.addRoom.php

require 'auth.php';      // ✅ RBAC (session + login)
require 'config.php';

require_admin();         // ✅ only Admin can access this page

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// --- Logged in admin info (include profile_pic) ---
$uid  = (int) ($_SESSION['user_id'] ?? 0);
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res  = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $adminName = $row['name'];
    $adminRole = $row['role'] ?: 'Admin';
    if (!empty($row['profile_pic'])) $adminPic = $row['profile_pic'];
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // for sidebar

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

$errorMessage = "";

// ===== helper: upload image to uploads/<folder>/ and return relative path =====
function uploadImage($fileKey, $folderName) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null; // no upload
    }

    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed, true)) return null;
    if ($_FILES[$fileKey]['size'] > 5 * 1024 * 1024) return null; // 5MB max

    // basic mime check
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES[$fileKey]['tmp_name']);
    finfo_close($finfo);
    if (strpos((string)$mime, 'image/') !== 0) return null;

    $baseDir = __DIR__ . "/uploads/$folderName/";
    if (!is_dir($baseDir)) mkdir($baseDir, 0777, true);

    $newName = uniqid($folderName . "_", true) . "." . $ext;
    $target  = $baseDir . $newName;

    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $target)) {
        return null;
    }

    return "uploads/$folderName/" . $newName; // save to DB
}

// --- Handle form submit (INSERT new room) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomName   = trim($_POST['room_name'] ?? '');
    $hours      = trim($_POST['operating_hours'] ?? '');
    $block      = trim($_POST['block'] ?? '');
    $level      = trim($_POST['level'] ?? '');
    $status     = 'Vacant'; // default new room status
    $managerId  = !empty($_POST['room_manager_id']) ? (int)$_POST['room_manager_id'] : 0;

    // upload room photo (optional)
    $roomImagePath = uploadImage('room_photo', 'rooms');

    if ($roomName === '' || $hours === '' || $block === '' || $level === '' || $managerId <= 0) {
        $errorMessage = "Please fill in all required fields.";
    } else {

        $roomImagePath = $roomImagePath ?: null;

        $stmt = $conn->prepare("
            INSERT INTO rooms
                (name, operating_hours, block, level, status, room_manager_id, room_image)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssssis",
            $roomName,
            $hours,
            $block,
            $level,
            $status,
            $managerId,
            $roomImagePath
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: 13.roomAdded.php");
            exit;
        } else {
            $errorMessage = "Failed to add room. Please try again.";
            $stmt->close();
        }
    }
}

// --- Fetch all active users (room managers) ---
// ✅ sort managers by name A-Z
$sqlUsers    = "SELECT id, name, role FROM users WHERE status = 'Active' ORDER BY name ASC, id ASC";
$resultUsers = $conn->query($sqlUsers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Room | Admin</title>

    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="12.addRoom.css">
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

        <!-- ✅ Dynamic Sidebar Links -->
        <nav class="sidebar-nav">
            <!-- Everyone -->
            <a href="3.dashboardAdmin.php" class="nav-item">
                <span class="nav-icon">🏠</span>
                <span class="nav-label">Dashboard</span>
            </a>

            <a href="17.viewHistory.php" class="nav-item">
                <span class="nav-icon">🕒</span>
                <span class="nav-label">Log History</span>
            </a>

            <!-- Admin only -->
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

        <section class="content-inner">
            <div class="card add-room-card">
                <div class="add-room-header">
                    <h2>Add Room</h2>
                    <button type="button" class="btn-icon close-btn" id="closeAddRoom" aria-label="Close" title="Close">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29 10.59 10.6l6.3-6.31 1.41 1.42Z"></path>
                        </svg>
                    </button>
                </div>

                <?php if (!empty($errorMessage)): ?>
                    <div class="error-banner">
                        <?= htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <form class="add-room-form" method="post" action="" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="roomName">Room Name<span class="required">*</span></label>
                            <input type="text" id="roomName" name="room_name" required>
                        </div>

                        <div class="form-field">
                            <label for="operatingHours">Operating Hours<span class="required">*</span></label>
                            <input type="text" id="operatingHours" name="operating_hours"
                                   placeholder="e.g. 8:00 am – 5:00 pm" required>
                        </div>

                        <div class="form-field">
                            <label for="roomManager">Room Manager<span class="required">*</span></label>
                            <select id="roomManager" name="room_manager_id" required>
                                <option value="">— Select Manager —</option>
                                <?php if ($resultUsers && $resultUsers->num_rows > 0): ?>
                                    <?php while ($u = $resultUsers->fetch_assoc()): ?>
                                        <option value="<?= (int)$u['id']; ?>">
                                            <?= htmlspecialchars($u['name']); ?>
                                            <?php if (!empty($u['role'])): ?>
                                                (<?= htmlspecialchars($u['role']); ?>)
                                            <?php endif; ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="block">Block<span class="required">*</span></label>
                            <input type="text" id="block" name="block" placeholder="e.g. A, B, C" required>
                        </div>

                        <div class="form-field">
                            <label for="level">Level<span class="required">*</span></label>
                            <input type="text" id="level" name="level" placeholder="e.g. 1, 2, 3" required>
                        </div>
                    </div>

                    <div class="form-bottom">
                        <div class="form-bottom-left">
                            <div class="upload-row">
                                <label for="roomPhoto" class="upload-btn">
                                    <span>Upload Room Photo</span>
                                    <i class="ri-upload-2-line"></i>
                                    <input type="file" id="roomPhoto" name="room_photo" accept="image/*">
                                </label>
                                <span class="upload-file-name" id="uploadFileName">No file chosen</span>
                            </div>
                        </div>

                        <div class="form-bottom-right">
                            <button type="submit" class="submit-btn">
                                <i class="ri-check-line"></i>
                                <span>Submit</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="12.addRoom.js"></script>
</body>
</html>

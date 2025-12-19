<?php
// 15.editRoom.php

require 'auth.php';      // ✅ RBAC (session + login)
require 'config.php';

require_admin();         // ✅ only Admin can access this page

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// --- Logged in admin info (with profile_pic) ---
$uid  = (int) ($_SESSION['user_id'] ?? 0);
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

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // for sidebar
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

// --- Room id from URL ---
$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($roomId <= 0) {
    header("Location: 11.maintenanceRoom.php");
    exit;
}

$errorMessage = "";

// ===== helper: upload image to uploads/<folder>/ and return relative path =====
function uploadImage($fileKey, $folderName) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) return null;
    if ((int)$_FILES[$fileKey]['size'] > 5 * 1024 * 1024) return null; // 5MB max

    // basic mime check
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES[$fileKey]['tmp_name']);
    finfo_close($finfo);
    if (strpos($mime, 'image/') !== 0) return null;

    $baseDir = __DIR__ . "/uploads/$folderName/";
    if (!is_dir($baseDir)) mkdir($baseDir, 0777, true);

    $newName = uniqid($folderName . "_", true) . "." . $ext;
    $target  = $baseDir . $newName;

    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $target)) {
        return null;
    }

    return "uploads/$folderName/" . $newName;
}

// ========== HANDLE POST: UPDATE ROOM THEN REDIRECT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $roomName  = trim($_POST['room_name'] ?? '');
    $block     = trim($_POST['block'] ?? '');
    $level     = trim($_POST['level'] ?? '');
    $hours     = trim($_POST['operating_hours'] ?? '');
    $status    = $_POST['status'] ?? 'Vacant';

    $lastMaint = trim($_POST['last_maintenance'] ?? '');
    $lastMaint = ($lastMaint === '') ? null : $lastMaint;

    $managerId = (isset($_POST['room_manager_id']) && $_POST['room_manager_id'] !== '')
        ? (int) $_POST['room_manager_id']
        : null;

    // ✅ new room photo (optional)
    $newRoomImage = uploadImage('room_photo', 'rooms');

    if ($roomName === '' || $block === '' || $level === '' || $hours === '') {
        $errorMessage = "Please fill in all required fields.";
    } else {

        if ($newRoomImage) {
            $stmtUpdate = $conn->prepare("
                UPDATE rooms
                SET name = ?, operating_hours = ?, block = ?, level = ?,
                    last_maintenance = ?, status = ?, room_manager_id = ?, room_image = ?
                WHERE id = ?
            ");
            $stmtUpdate->bind_param(
                "ssssssisi",
                $roomName,
                $hours,
                $block,
                $level,
                $lastMaint,
                $status,
                $managerId,
                $newRoomImage,
                $roomId
            );
        } else {
            $stmtUpdate = $conn->prepare("
                UPDATE rooms
                SET name = ?, operating_hours = ?, block = ?, level = ?,
                    last_maintenance = ?, status = ?, room_manager_id = ?
                WHERE id = ?
            ");
            $stmtUpdate->bind_param(
                "ssssssii",
                $roomName,
                $hours,
                $block,
                $level,
                $lastMaint,
                $status,
                $managerId,
                $roomId
            );
        }

        if ($stmtUpdate->execute()) {
            $stmtUpdate->close();
            header("Location: 16.confirmRoom.php?id=" . $roomId);
            exit;
        } else {
            $errorMessage = "Failed to update room: " . $conn->error;
            $stmtUpdate->close();
        }
    }
}

// ========== FETCH ROOM (include manager pic) ==========
$stmtRoom = $conn->prepare("
    SELECT 
        r.*,
        u.name AS manager_name,
        u.profile_pic AS manager_pic,
        u.id AS manager_id
    FROM rooms r
    LEFT JOIN users u ON r.room_manager_id = u.id
    WHERE r.id = ?
    LIMIT 1
");
$stmtRoom->bind_param("i", $roomId);
$stmtRoom->execute();
$resultRoom = $stmtRoom->get_result();
$room = $resultRoom->fetch_assoc();
$stmtRoom->close();

if (!$room) {
    header("Location: 11.maintenanceRoom.php");
    exit;
}

// display room photo (fallback)
$roomPhoto  = !empty($room['room_image']) ? $room['room_image'] : 'uploads/rooms/default.png';
$managerPic = !empty($room['manager_pic']) ? $room['manager_pic'] : 'uploads/profile/default.png';

// ========== USERS FOR ROOM MANAGER DROPDOWN ==========
$sqlUsers    = "SELECT id, name, role FROM users WHERE status = 'Active' ORDER BY name ASC";
$resultUsers = $conn->query($sqlUsers);

// ========== ROOM LOG HISTORY (include user pics too) ==========
$stmtLogs = $conn->prepare("
    SELECT 
        rh.id,
        rh.user_id,
        rh.batch_id,
        rh.performed_at,

        u.name AS active_name,
        u.profile_pic AS active_pic,

        au_o.name AS archived_name_o,
        au_o.profile_pic AS archived_pic_o,

        au_a.name AS archived_name_a,
        au_a.profile_pic AS archived_pic_a
    FROM room_history rh
    LEFT JOIN users u ON rh.user_id = u.id
    LEFT JOIN archived_users au_o ON rh.user_id = au_o.original_user_id
    LEFT JOIN archived_users au_a ON rh.user_id = au_a.archived_id
    WHERE rh.room_id = ?
    ORDER BY rh.performed_at DESC
    LIMIT 50
");
$stmtLogs->bind_param("i", $roomId);
$stmtLogs->execute();
$resultLogs = $stmtLogs->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Room | Admin</title>
    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="15.editRoom.css">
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
            <section class="card staff-list-card profile-card">

                <div class="profile-header-row">
                    <h2 class="card-title">Room Information</h2>

                    <div class="profile-actions">
                        <select id="statusSelect" name="status" class="status-select" form="editRoomForm">
                            <option value="Vacant"      <?= ($room['status'] ?? '')==='Vacant' ? 'selected' : ''; ?>>Vacant</option>
                            <option value="In Use"      <?= ($room['status'] ?? '')==='In Use' ? 'selected' : ''; ?>>In Use</option>
                            <option value="Unavailable" <?= ($room['status'] ?? '')==='Unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                        </select>

                        <button type="submit" class="btn-save" title="Save" form="editRoomForm">
                            <i class="ri-save-3-line"></i>
                            <span>Save</span>
                        </button>

                        <a href="14.viewRoom.php?id=<?= (int)$roomId; ?>" class="btn-icon" title="Close">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29 10.59 10.6l6.3-6.31 1.41 1.42Z"></path>
                            </svg>
                        </a>
                    </div>
                </div>

                <?php if (!empty($errorMessage)): ?>
                    <div class="error-banner">
                        <?= htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <form id="editRoomForm" class="profile-body" method="post" action="" enctype="multipart/form-data">

                    <div class="profile-top-row">

                        <div class="profile-photo-card">
                            <div class="profile-photo-frame">
                                <img id="roomPreviewImg" src="<?= htmlspecialchars($roomPhoto); ?>" alt="Room Photo">
                            </div>

                            <input type="file" id="room_photo" name="room_photo" accept="image/*" style="display:none;">

                            <label for="room_photo" class="upload-btn" style="cursor:pointer;">
                                <i class="ri-upload-2-line"></i>
                                <span>Upload</span>
                            </label>
                        </div>

                        <div class="profile-info-card">
                            <div class="info-grid">

                                <div class="info-item">
                                    <label class="info-label" for="room_name">Room:</label>
                                    <input id="room_name" type="text" name="room_name" class="info-input"
                                           value="<?= htmlspecialchars($room['name'] ?? ''); ?>">
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="block">Block:</label>
                                    <input id="block" type="text" name="block" class="info-input"
                                           value="<?= htmlspecialchars($room['block'] ?? ''); ?>">
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="level">Level:</label>
                                    <input id="level" type="text" name="level" class="info-input"
                                           value="<?= htmlspecialchars($room['level'] ?? ''); ?>">
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="room_manager_id">Room Manager:</label>
                                    <select id="room_manager_id" name="room_manager_id" class="info-input">
                                        <option value="">— No Manager —</option>
                                        <?php if ($resultUsers && $resultUsers->num_rows > 0): ?>
                                            <?php while ($u = $resultUsers->fetch_assoc()): ?>
                                                <option value="<?= (int)$u['id']; ?>"
                                                    <?= ((int)($room['room_manager_id'] ?? 0) === (int)$u['id']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($u['name']); ?>
                                                    <?php if (!empty($u['role'])): ?>
                                                        (<?= htmlspecialchars($u['role']); ?>)
                                                    <?php endif; ?>
                                                </option>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="operating_hours">Operating Hours:</label>
                                    <input id="operating_hours" type="text" name="operating_hours" class="info-input"
                                           value="<?= htmlspecialchars($room['operating_hours'] ?? ''); ?>">
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="last_maintenance">Last Maintenance:</label>
                                    <input id="last_maintenance" type="date" name="last_maintenance" class="info-input"
                                           value="<?= htmlspecialchars($room['last_maintenance'] ?? ''); ?>">
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="profile-bottom-row">

                        <div class="manager-card">
                            <div class="manager-photo-frame">
                                <img src="<?= htmlspecialchars($managerPic); ?>" alt="Room Manager">
                            </div>
                            <div class="manager-label">
                                <span class="manager-title">Room Manager</span>
                                <span class="manager-name">
                                    <?php if (!empty($room['manager_id'])): ?>
                                        <a class="link-doctor" href="8.viewProfile.php?id=<?= (int)$room['manager_id']; ?>">
                                            <?= htmlspecialchars($room['manager_name']); ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars('No Manager'); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="log-card">
                            <div class="log-header">
                                <span class="log-title">Log History</span>
                            </div>

                            <div class="log-table">
                                <div class="log-table-header">
                                    <span class="log-col-index">#</span>
                                    <span class="log-col-room">User</span>
                                    <span class="log-col-batch">Batch ID</span>
                                    <span class="log-col-time">Timestamp</span>
                                </div>

                                <div class="log-table-body">
                                    <?php
                                    $i = 1;
                                    if ($resultLogs && $resultLogs->num_rows > 0):
                                        while ($log = $resultLogs->fetch_assoc()):
                                            $userName = $log['active_name']
                                                ?: ($log['archived_name_o'] ?: $log['archived_name_a']);
                                            if (!$userName) $userName = 'Unknown User';

                                            $userPic = $log['active_pic']
                                                ?: ($log['archived_pic_o'] ?: $log['archived_pic_a']);
                                            if (empty($userPic)) $userPic = 'uploads/profile/default.png';

                                            $batchId  = $log['batch_id'] ?: '-';
                                            $ts       = $log['performed_at']
                                                ? date('d/m/Y – H:i:s', strtotime($log['performed_at']))
                                                : '-';
                                    ?>
                                        <div class="log-row">
                                            <span class="log-col-index"><?= $i++; ?></span>
                                            <span class="log-col-room">
                                                <span class="log-room-thumb">
                                                    <img src="<?= htmlspecialchars($userPic); ?>" alt="User">
                                                </span>
                                                <span class="log-room-text">
                                                    <span class="log-room-name"><?= htmlspecialchars($userName); ?></span>
                                                </span>
                                            </span>
                                            <span class="log-col-batch"><?= htmlspecialchars($batchId); ?></span>
                                            <span class="log-col-time"><?= htmlspecialchars($ts); ?></span>
                                        </div>
                                    <?php endwhile; else: ?>
                                        <div class="log-row">
                                            <span class="log-col-index">-</span>
                                            <span class="log-col-room">
                                                <span class="log-room-text">
                                                    <span class="log-room-name">No history yet.</span>
                                                </span>
                                            </span>
                                            <span class="log-col-batch">-</span>
                                            <span class="log-col-time">-</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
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

<script src="15.editRoom.js"></script>

<script>
// preview selected image instantly
document.getElementById('room_photo')?.addEventListener('change', function () {
    const file = this.files && this.files[0];
    if (!file) return;
    const img = document.getElementById('roomPreviewImg');
    if (img) img.src = URL.createObjectURL(file);
});
</script>
</body>
</html>
<?php
if (isset($stmtLogs) && $stmtLogs) $stmtLogs->close();
?>

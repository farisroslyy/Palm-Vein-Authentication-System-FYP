<?php
// 9.editProfile.php

require 'auth.php';
require 'config.php';

require_login(); // ✅ allow Admin + Staff (but Staff only for own id)

$adminName = 'User';
$adminRole = 'Staff';
$adminPic  = 'uploads/profile/default.png';

// ===== logged-in user info (include profile_pic) =====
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

$role = current_role(); // for sidebar

function uploadImage($fileKey, $folderName) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) return null;

    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return null;

    if ($_FILES[$fileKey]['size'] > 5 * 1024 * 1024) return null;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES[$fileKey]['tmp_name']);
    finfo_close($finfo);
    if (strpos($mime, 'image/') !== 0) return null;

    $baseDir = __DIR__ . "/uploads/$folderName/";
    if (!is_dir($baseDir)) mkdir($baseDir, 0777, true);

    $newName = uniqid($folderName . "_", true) . "." . $ext;
    $target  = $baseDir . $newName;

    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $target)) return null;

    return "uploads/$folderName/" . $newName;
}

// ===== get target user id =====
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    // no id -> staff goes own, admin goes manage user
    header("Location: " . (is_admin_user() ? "4.manageUser.php" : ("9.editProfile.php?id=" . (int)$uid)));
    exit;
}
$userId = (int) $_GET['id'];

// ✅ Staff can ONLY edit own profile
if (!is_admin_user() && $userId !== $uid) {
    header("Location: 9.editProfile.php?id=" . (int)$uid);
    exit;
}

// ===== fetch current user data =====
$stmt = $conn->prepare("
    SELECT id, name, batch_id, role, phone, email, status, join_date, profile_pic
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$doctor = $res->fetch_assoc();
$stmt->close();

if (!$doctor) {
    header("Location: " . (is_admin_user() ? "4.manageUser.php" : "3.dashboardAdmin.php"));
    exit;
}

$joinDateForInput = '';
if (!empty($doctor['join_date']) && $doctor['join_date'] !== '0000-00-00') {
    $joinDateForInput = $doctor['join_date'];
}

// ===== fetch log history (read-only) =====
$stmtLogs = $conn->prepare("
    SELECT rh.id, rh.performed_at, r.name AS room_name, r.room_image
    FROM room_history rh
    JOIN rooms r ON rh.room_id = r.id
    WHERE rh.user_id = ?
    ORDER BY rh.performed_at DESC
    LIMIT 10
");
$stmtLogs->bind_param("i", $userId);
$stmtLogs->execute();
$logs = $stmtLogs->get_result();

// ===== handle submit =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name  = trim($_POST['name'] ?? $doctor['name']);
    $phone = trim($_POST['phone'] ?? $doctor['phone']);
    $email = trim($_POST['email'] ?? $doctor['email']);

    // ✅ Admin can update these
    // ✅ Staff cannot change these (force keep original)
    if (is_admin_user()) {
        $newRole   = trim($_POST['role'] ?? $doctor['role']);
        $batch_id  = trim($_POST['batch_id'] ?? $doctor['batch_id']);
        $status    = $_POST['status'] ?? $doctor['status'];

        $join_date_input = $_POST['join_date'] ?? '';
        $join_date = ($join_date_input === '') ? $doctor['join_date'] : $join_date_input;
    } else {
        $newRole  = $doctor['role'];
        $batch_id = $doctor['batch_id'];
        $status   = $doctor['status'];
        $join_date = $doctor['join_date'];
    }

    $newProfilePath = uploadImage('profile_pic', 'profile');

    if ($newProfilePath) {
        $stmtUpd = $conn->prepare("
            UPDATE users
            SET name = ?, role = ?, phone = ?, batch_id = ?, join_date = ?, email = ?, status = ?, profile_pic = ?
            WHERE id = ?
        ");
        $stmtUpd->bind_param(
            "ssssssssi",
            $name, $newRole, $phone, $batch_id, $join_date, $email, $status, $newProfilePath, $userId
        );
    } else {
        $stmtUpd = $conn->prepare("
            UPDATE users
            SET name = ?, role = ?, phone = ?, batch_id = ?, join_date = ?, email = ?, status = ?
            WHERE id = ?
        ");
        $stmtUpd->bind_param(
            "sssssssi",
            $name, $newRole, $phone, $batch_id, $join_date, $email, $status, $userId
        );
    }

    $stmtUpd->execute();
    $stmtUpd->close();

    header("Location: 10.confirmEdit.php?id=" . $userId);
    exit;
}

$profilePic = !empty($doctor['profile_pic']) ? $doctor['profile_pic'] : 'uploads/profile/default.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile | MANiS</title>
    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="5.confirmArchive.css">
    <link rel="stylesheet" href="8.viewProfile.css">
    <link rel="stylesheet" href="9.editProfile.css">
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

        <div class="admin-profile">
            <div class="admin-avatar">
                <img src="<?= htmlspecialchars($adminPic); ?>" alt="User Avatar">
            </div>
            <div class="admin-info">
                <div class="admin-role"><?= htmlspecialchars($adminRole); ?></div>
                <div class="admin-name"><?= htmlspecialchars($adminName); ?></div>
            </div>
        </div>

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

    <main class="main-content">
        <header class="main-header">
            <h1>Edit Profile</h1>
            <div class="header-user">
                <img src="<?= htmlspecialchars($adminPic); ?>" alt="User">
                <span><?= htmlspecialchars($adminName); ?></span>
            </div>
        </header>

        <section class="content-inner">
            <section class="card staff-list-card profile-card">

                <div class="profile-header-row">
                    <h2 class="card-title">User Information</h2>

                    <div class="profile-actions">

                        <?php if (is_admin_user()): ?>
                            <select id="statusSelect"
                                    name="status"
                                    class="status-select status-<?= strtolower($doctor['status']); ?>"
                                    form="editProfileForm">
                                <option value="Active"     <?= $doctor['status'] === 'Active'     ? 'selected' : ''; ?>>Active</option>
                                <option value="Temporary"  <?= $doctor['status'] === 'Temporary'  ? 'selected' : ''; ?>>Temporary</option>
                                <option value="On Leave"   <?= $doctor['status'] === 'On Leave'   ? 'selected' : ''; ?>>On Leave</option>
                            </select>
                        <?php else: ?>
                            <span class="status-pill <?= strtolower($doctor['status']); ?>">
                                <?= htmlspecialchars($doctor['status']); ?>
                            </span>
                        <?php endif; ?>

                        <button type="submit" class="btn-save" title="Save" form="editProfileForm">
                            <i class="ri-save-3-line"></i>
                            <span>Save</span>
                        </button>

                        <a href="8.viewProfile.php?id=<?= (int)$doctor['id']; ?>" class="btn-icon" title="Close">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29 10.59 10.6l6.3-6.31 1.41 1.42Z"></path>
                            </svg>
                        </a>
                    </div>
                </div>

                <form id="editProfileForm"
                      class="profile-body"
                      method="post"
                      enctype="multipart/form-data"
                      action="9.editProfile.php?id=<?= (int)$doctor['id']; ?>">

                    <div class="profile-top-row">

                        <div class="profile-photo-card">
                            <div class="profile-photo-frame">
                                <img id="profilePreview"
                                     src="<?= htmlspecialchars($profilePic); ?>"
                                     alt="<?= htmlspecialchars($doctor['name']); ?>">
                            </div>

                            <input type="file" id="profile_pic" name="profile_pic" accept="image/*" style="display:none;">
                            <label for="profile_pic" class="upload-btn" style="cursor:pointer;">
                                <i class="ri-upload-2-line"></i>
                                <span>Upload</span>
                            </label>
                        </div>

                        <div class="profile-info-card">
                            <div class="info-grid">

                                <div class="info-item">
                                    <label class="info-label" for="name">Name:</label>
                                    <input id="name" type="text" name="name" class="info-input"
                                           value="<?= htmlspecialchars($doctor['name']); ?>">
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="role">Role:</label>
                                    <input id="role" type="text" name="role" class="info-input"
                                           value="<?= htmlspecialchars($doctor['role']); ?>" <?= is_admin_user() ? '' : 'readonly'; ?>>
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="phone">Phone Number:</label>
                                    <input id="phone" type="text" name="phone" class="info-input"
                                           value="<?= htmlspecialchars($doctor['phone']); ?>">
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="batch_id">Batch ID:</label>
                                    <input id="batch_id" type="text" name="batch_id" class="info-input"
                                           value="<?= htmlspecialchars($doctor['batch_id']); ?>" <?= is_admin_user() ? '' : 'readonly'; ?>>
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="join_date">Join Date:</label>
                                    <input id="join_date" type="date" name="join_date" class="info-input"
                                           value="<?= htmlspecialchars($joinDateForInput); ?>" <?= is_admin_user() ? '' : 'readonly'; ?>>
                                </div>

                                <div class="info-item">
                                    <label class="info-label" for="email">Email:</label>
                                    <input id="email" type="email" name="email" class="info-input"
                                           value="<?= htmlspecialchars($doctor['email']); ?>">
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="profile-bottom-row">
                        <div class="log-card">
                            <div class="log-header">
                                <span class="log-title">Log History</span>
                            </div>

                            <div class="log-table">
                                <div class="log-table-header">
                                    <span class="log-col-room">#</span>
                                    <span class="log-col-name">Room</span>
                                    <span class="log-col-time">Timestamp</span>
                                </div>

                                <?php
                                $i = 1;
                                if ($logs && $logs->num_rows > 0):
                                    while ($log = $logs->fetch_assoc()):
                                        $dt = new DateTime($log['performed_at']);
                                        $timeLabel = $dt->format('d/m/Y – h:i A');

                                        $roomPic = !empty($log['room_image'])
                                            ? $log['room_image']
                                            : 'uploads/rooms/default.png';
                                ?>
                                    <div class="log-row">
                                        <span class="log-col-room"><span class="room-index"><?= $i++; ?></span></span>
                                        <span class="log-col-name">
                                            <span class="log-room-thumb"><img src="<?= htmlspecialchars($roomPic); ?>" alt=""></span>
                                            <span class="log-room-name"><?= htmlspecialchars($log['room_name']); ?></span>
                                        </span>
                                        <span class="log-col-time"><?= htmlspecialchars($timeLabel); ?></span>
                                    </div>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                    <div class="log-row">
                                        <span class="log-col-room"><span class="room-index">–</span></span>
                                        <span class="log-col-name"><span class="log-room-name">No history logs for this user.</span></span>
                                        <span class="log-col-time"></span>
                                    </div>
                                <?php endif; ?>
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

<script src="9.editProfile.js"></script>
<script>
document.getElementById('profile_pic')?.addEventListener('change', function(){
    const file = this.files && this.files[0];
    if (!file) return;
    const img = document.getElementById('profilePreview');
    if (img) img.src = URL.createObjectURL(file);
});
</script>
</body>
</html>

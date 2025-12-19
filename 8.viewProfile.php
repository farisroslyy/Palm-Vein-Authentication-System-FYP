<?php
// 8.viewProfile.php

require 'auth.php';     // ✅ RBAC (session + login)
require 'config.php';

require_login();        // ✅ allow Admin + Staff (but Staff limited to own profile)

$adminName = 'User';
$adminRole = 'Staff';
$adminPic  = 'uploads/profile/default.png';

// ====== CURRENT LOGGED-IN USER (name, role, profile_pic) ======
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

$role = current_role(); // ✅ use helper from auth.php

$isArchived    = false;
$doctor        = null;
$joinLabel     = 'Join Date:';
$joinValue     = '-';
$userIdForLogs = null;
$profilePic    = 'uploads/profile/default.png';

/* ====== ARCHIVED USER MODE (Admin ONLY) ====== */
if (isset($_GET['archived_id']) && ctype_digit($_GET['archived_id'])) {

    if (!is_admin_user()) {
        header("Location: 3.dashboardAdmin.php");
        exit;
    }

    $isArchived = true;
    $archivedId = (int) $_GET['archived_id'];

    $stmt = $conn->prepare("
        SELECT archived_id, original_user_id, name, batch_id, role,
               phone, email, archived_at, profile_pic
        FROM archived_users
        WHERE archived_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $archivedId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!$row) {
        header("Location: 7.archiveUser.php");
        exit;
    }

    $doctor = [
        'id'       => $row['original_user_id'],
        'name'     => $row['name'],
        'batch_id' => $row['batch_id'],
        'role'     => $row['role'],
        'phone'    => $row['phone'],
        'email'    => $row['email'],
        'status'   => 'Archived'
    ];

    $profilePic = !empty($row['profile_pic']) ? $row['profile_pic'] : 'uploads/profile/default.png';

    $joinLabel     = 'Leave Date:';
    $joinValue     = (!empty($row['archived_at'])) ? date('j F Y', strtotime($row['archived_at'])) : '-';
    $userIdForLogs = (int) $row['original_user_id'];

/* ====== ACTIVE USER MODE ====== */
} else {

    // If Staff: force them to their own profile
    if (!is_admin_user()) {
        $userId = $uid;
    } else {
        // Admin can view others (from URL). If no id -> go manage user
        if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
            header("Location: 4.manageUser.php");
            exit;
        }
        $userId = (int) $_GET['id'];
    }

    $stmt = $conn->prepare("
        SELECT id, name, batch_id, role, phone, email, status, join_date, profile_pic
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!$row) {
        // If Staff and somehow missing: fallback dashboard
        header("Location: " . (is_admin_user() ? "4.manageUser.php" : "3.dashboardAdmin.php"));
        exit;
    }

    $doctor = $row;
    $profilePic = !empty($row['profile_pic']) ? $row['profile_pic'] : 'uploads/profile/default.png';

    if (!empty($row['join_date']) && $row['join_date'] !== '0000-00-00') {
        $joinValue = date('j F Y', strtotime($row['join_date']));
    }
    $userIdForLogs = (int) $row['id'];
}

/* ====== LOG HISTORY FOR THIS USER (include room image) ====== */
$stmtLogs = $conn->prepare("
    SELECT rh.id, rh.performed_at, r.name AS room_name, r.room_image
    FROM room_history rh
    JOIN rooms r ON rh.room_id = r.id
    WHERE rh.user_id = ?
    ORDER BY rh.performed_at DESC
    LIMIT 10
");
$stmtLogs->bind_param("i", $userIdForLogs);
$stmtLogs->execute();
$logs = $stmtLogs->get_result();

/* ====== STATUS PILL ====== */
if ($isArchived) {
    $statusLabel = 'Archived';
    $pillClass   = 'archived';
} else {
    $statusLabel = $doctor['status'];
    $pillClass   = strtolower($doctor['status']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Profile | MANiS</title>
    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="8.viewProfile.css">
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

    <!-- Main -->
    <main class="main-content">
        <header class="main-header">
            <h1>Profile</h1>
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
                        <span class="status-pill <?= htmlspecialchars($pillClass); ?>">
                            <?= htmlspecialchars($statusLabel); ?>
                        </span>

                        <?php
                          // ✅ Admin can edit anyone (non-archived)
                          // ✅ Staff can edit ONLY own profile (non-archived)
                          $canEdit = (!$isArchived) && (is_admin_user() || ((int)$doctor['id'] === (int)$uid));
                        ?>
                        <?php if ($canEdit): ?>
                            <a href="9.editProfile.php?id=<?= (int)$doctor['id']; ?>" class="btn-icon" title="Edit Profile">
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 17.25V21h3.75L17.8 9.95l-3.75-3.75L3 17.25Zm18-11.5a1 1 0 0 0 0-1.41l-1.34-1.34a1 1 0 0 0-1.41 0l-1.13 1.13 3.75 3.75L21 5.75Z"></path>
                                </svg>
                            </a>
                        <?php endif; ?>

                        <a href="<?= $isArchived ? '7.archiveUser.php' : (is_admin_user() ? '4.manageUser.php' : '3.dashboardAdmin.php'); ?>" class="btn-icon" title="Close">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29 10.59 10.6l6.3-6.31 1.41 1.42Z"></path>
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="profile-body">

                    <div class="profile-top-row">

                        <div class="profile-photo-card">
                            <div class="profile-photo-frame">
                                <img src="<?= htmlspecialchars($profilePic); ?>"
                                     alt="<?= htmlspecialchars($doctor['name']); ?>">
                            </div>
                        </div>

                        <div class="profile-info-card">
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">Name:</div>
                                    <div class="info-value"><?= htmlspecialchars($doctor['name']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Role:</div>
                                    <div class="info-value"><?= htmlspecialchars($doctor['role']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Phone Number:</div>
                                    <div class="info-value"><?= htmlspecialchars($doctor['phone']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Batch ID:</div>
                                    <div class="info-value"><?= htmlspecialchars($doctor['batch_id']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label"><?= htmlspecialchars($joinLabel); ?></div>
                                    <div class="info-value"><?= htmlspecialchars($joinValue); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Email:</div>
                                    <div class="info-value"><?= htmlspecialchars($doctor['email']); ?></div>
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
                                        <span class="log-col-room">
                                            <span class="room-index"><?= $i++; ?></span>
                                        </span>
                                        <span class="log-col-name">
                                            <span class="log-room-thumb">
                                                <img src="<?= htmlspecialchars($roomPic); ?>" alt="">
                                            </span>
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

                </div>

            </section>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>
</body>
</html>

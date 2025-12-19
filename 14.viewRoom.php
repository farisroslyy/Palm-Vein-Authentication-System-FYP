<?php
// 14.viewRoom.php

require 'auth.php';      // ✅ RBAC (session + login)
require 'config.php';

require_admin();         // ✅ only Admin can access this page

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// ====== CURRENT ADMIN (include profile_pic) ======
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

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

// ====== WHICH ROOM TO VIEW? ======
$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($roomId <= 0) {
    header("Location: 11.maintenanceRoom.php");
    exit;
}

// ====== FETCH ROOM (WITH MANAGER NAME + MANAGER PIC) ======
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

// ====== ROOM LOG HISTORY (need user pics too) ======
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
    LEFT JOIN users u
        ON rh.user_id = u.id
    LEFT JOIN archived_users au_o
        ON rh.user_id = au_o.original_user_id
    LEFT JOIN archived_users au_a
        ON rh.user_id = au_a.archived_id
    WHERE rh.room_id = ?
    ORDER BY rh.performed_at DESC
    LIMIT 50
");
$stmtLogs->bind_param("i", $roomId);
$stmtLogs->execute();
$resultLogs = $stmtLogs->get_result();

// ====== STATUS PILL CLASS ======
$status = $room['status'] ?? 'Vacant';
$statusClass = 'status-pill-vacant';
if ($status === 'In Use') {
    $statusClass = 'status-pill-inuse';
} elseif ($status === 'Unavailable') {
    $statusClass = 'status-pill-unavailable';
}

// ✅ room image (fallback)
$roomImg = !empty($room['room_image']) ? $room['room_image'] : 'uploads/rooms/default.png';

// ✅ manager pic (fallback)
$managerPic = !empty($room['manager_pic']) ? $room['manager_pic'] : 'uploads/profile/default.png';

// ✅ last maintenance display
$lastMaintenanceDisplay = '-';
if (!empty($room['last_maintenance']) && $room['last_maintenance'] !== '0000-00-00') {
    $lastMaintenanceDisplay = date('d/m/Y', strtotime($room['last_maintenance']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maintenance | Admin</title>
    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="14.viewRoom.css">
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

        <section class="content-inner">

            <section class="card staff-list-card profile-card">

                <div class="profile-header-row">
                    <h2 class="card-title">Room Information</h2>

                    <div class="profile-actions">
                        <span class="status-pill <?= htmlspecialchars($statusClass); ?>">
                            <?= htmlspecialchars($status); ?>
                        </span>

                        <a href="15.editRoom.php?id=<?= (int)$roomId; ?>" class="btn-icon" title="Edit Room">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 17.25V21h3.75L17.8 9.95l-3.75-3.75L3 17.25Zm18-11.5a1 1 0 0 0 0-1.41l-1.34-1.34a1 1 0 0 0-1.41 0l-1.13 1.13 3.75 3.75L21 5.75Z"></path>
                            </svg>
                        </a>

                        <a href="11.maintenanceRoom.php" class="btn-icon" title="Close">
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
                                <img src="<?= htmlspecialchars($roomImg); ?>" alt="Room Photo">
                            </div>
                        </div>

                        <div class="profile-info-card">
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">Room:</div>
                                    <div class="info-value"><?= htmlspecialchars($room['name']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Block:</div>
                                    <div class="info-value"><?= htmlspecialchars($room['block']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Level:</div>
                                    <div class="info-value"><?= htmlspecialchars($room['level']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Room Manager:</div>
                                    <div class="info-value">
                                        <?php if (!empty($room['manager_id'])): ?>
                                            <a class="link-doctor" href="8.viewProfile.php?id=<?= (int)$room['manager_id']; ?>">
                                                <?= htmlspecialchars($room['manager_name']); ?>
                                            </a>
                                        <?php else: ?>
                                            <?= htmlspecialchars('No Manager'); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Operating Hour:</div>
                                    <div class="info-value"><?= htmlspecialchars($room['operating_hours']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Last Maintenance:</div>
                                    <div class="info-value"><?= htmlspecialchars($lastMaintenanceDisplay); ?></div>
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
                                    <?= htmlspecialchars($room['manager_name'] ?? 'No Manager'); ?>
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

                                            $batchId = $log['batch_id'] ?: '-';
                                            $ts = $log['performed_at']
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

                </div>

            </section>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="14.viewRoom.js"></script>
</body>
</html>
<?php
// close logs stmt after HTML render is fine too
if (isset($stmtLogs) && $stmtLogs) $stmtLogs->close();
?>

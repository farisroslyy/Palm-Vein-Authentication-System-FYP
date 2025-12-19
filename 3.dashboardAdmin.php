<?php
// 3.dashboardAdmin.php

require 'auth.php';   // ✅ RBAC: handles session + login check
require 'config.php';

// ✅ RBAC: allow BOTH Admin + Staff (Staff only allowed pages are dashboard + history)
allow_only(['3.dashboardAdmin.php','17.viewHistory.php']);

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// ===== Get logged-in user info (name, role, profile picture) =====
$uid  = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res  = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $adminName = $row['name'];
    $adminRole = $row['role'] ?: 'Staff';
    if (!empty($row['profile_pic'])) {
        $adminPic = $row['profile_pic'];
    }
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff';

// ✅ own profile link (used for sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

/* ==== STAFF LIST (from users table) ==== */
$sqlStaff = "
    SELECT id, name, role, profile_pic
    FROM users
    WHERE status IN ('Active', 'Temporary', 'On Leave')
    ORDER BY id ASC
";
$resultStaff = $conn->query($sqlStaff);

/* ==== CALENDAR (today) ==== */
$today      = new DateTime('now');          // server time
$currentDay = (int)$today->format('j');     // 1–31
$currentMonthName = $today->format('F');    // January, February...
$currentYear = $today->format('Y');         // 2025

/* ==== RECENT LOG HISTORY (from room_history) ==== */
$sqlLogs = "
    SELECT 
        rh.id,
        rh.room_id,
        rh.user_id,
        rh.batch_id,
        rh.role,
        rh.performed_at,
        r.name        AS room_name,
        r.room_image  AS room_image,
        u.name        AS doctor_name,
        u.profile_pic AS doctor_pic
    FROM room_history rh
    JOIN rooms r ON rh.room_id = r.id
    JOIN users u ON rh.user_id = u.id
    ORDER BY rh.performed_at DESC
    LIMIT 4
";
$resultLogs = $conn->query($sqlLogs);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - MANIS Medical Center</title>
    <link rel="stylesheet" href="3.dashboardAdmin.css">
</head>
<body>
<div class="dashboard-layout">

    <!-- Sidebar / Tab -->
    <aside class="sidebar">
        <button class="sidebar-toggle" aria-label="Toggle menu">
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
                    <img src="<?= htmlspecialchars($adminPic); ?>" alt="User Photo">
                </div>
                <div class="admin-info">
                    <div class="admin-role"><?= htmlspecialchars($adminRole); ?></div>
                    <div class="admin-name"><?= htmlspecialchars($adminName); ?></div>
                </div>
            </div>
        </a>

        <nav class="sidebar-nav">
            <a href="#" class="nav-item active">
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

    <!-- Main Content -->
    <main class="main-content">
        <header class="main-header">
            <h1>Dashboard</h1>

            <!-- ✅ Header profile clickable to OWN profile -->
            <a href="<?= htmlspecialchars($myProfileView); ?>" style="text-decoration:none; color:inherit;">
                <div class="header-user">
                    <img src="<?= htmlspecialchars($adminPic); ?>" alt="User" />
                    <span><?= htmlspecialchars($adminName); ?></span>
                </div>
            </a>
        </header>

        <section class="content-inner">

            <!-- Log History -->
            <section class="card log-history-card clickable-card" data-href="17.viewHistory.php">
                <div class="card-header">
                    <h2>Log History</h2>
                </div>

                <div class="log-list">
                    <?php if ($resultLogs && $resultLogs->num_rows > 0): ?>
                        <?php while ($log = $resultLogs->fetch_assoc()): ?>
                            <?php
                                $dt = new DateTime($log['performed_at']);
                                $timeLabel = $dt->format('d/m/Y – H:i:s');

                                $roomThumb = !empty($log['room_image']) ? $log['room_image'] : 'uploads/rooms/default.png';
                            ?>
                            <div class="log-item">
                                <div class="log-room-thumb">
                                    <img src="<?= htmlspecialchars($roomThumb); ?>" alt="">
                                </div>

                                <div class="log-main">
                                    <a href="14.viewRoom.php?id=<?= (int)$log['room_id'] ?>" class="log-title log-room-link">
                                        <?= htmlspecialchars($log['room_name']) ?> – <?= htmlspecialchars($log['doctor_name']) ?>
                                    </a>
                                    <p class="log-subtitle">
                                        <?= htmlspecialchars($log['role']) ?>
                                    </p>
                                </div>

                                <div class="log-time">
                                    <span><?= $timeLabel ?></span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-logs">No history logs yet.</p>
                    <?php endif; ?>
                </div>
            </section>

            <div class="grid-two">
                <!-- Calendar -->
                <section class="card calendar-card">
                    <div class="card-header">
                        <h2>Calendar</h2>
                        <span class="month-label">
                            <?= $currentMonthName . ' ' . $currentYear; ?>
                        </span>
                    </div>

                    <div class="calendar-grid">
                        <div class="calendar-row calendar-head">
                            <span>Sun</span><span>Mon</span><span>Tue</span>
                            <span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                        </div>

                        <?php
                        $firstDayOfMonth = date('w', strtotime("$currentYear-$currentMonthName-01"));
                        $totalDays = date('t', strtotime("$currentYear-$currentMonthName-01"));
                        ?>

                        <div class="calendar-days">
                            <?php for ($i = 0; $i < $firstDayOfMonth; $i++): ?>
                                <span class="calendar-day empty"></span>
                            <?php endfor; ?>

                            <?php for ($d = 1; $d <= $totalDays; $d++): ?>
                                <span class="calendar-day<?= ($d == $currentDay) ? ' today' : '' ?>">
                                    <?= $d ?>
                                </span>
                            <?php endfor; ?>
                        </div>
                    </div>
                </section>

                <!-- Staffs List -->
                <?php
                    // ✅ Admin: card clickable to manage user
                    // ✅ Staff: card NOT clickable (no manageUser access)
                    $staffCardClass = ($role === 'Admin') ? 'card staff-card clickable-card' : 'card staff-card';
                    $staffCardHref  = ($role === 'Admin') ? '4.manageUser.php' : '';
                ?>
                <section class="<?= $staffCardClass; ?>" <?= ($role === 'Admin') ? 'data-href="'.$staffCardHref.'"' : ''; ?>>
                    <div class="card-header">
                        <h2>Staffs List</h2>
                    </div>

                    <div class="staff-table-wrapper">
                        <table class="staff-table">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Role</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            if ($resultStaff && $resultStaff->num_rows > 0):
                                $no = 1;
                                while ($row = $resultStaff->fetch_assoc()):
                                    $staffPic = !empty($row['profile_pic']) ? $row['profile_pic'] : 'uploads/profile/default.png';
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <div class="staff-info">
                                            <img src="<?= htmlspecialchars($staffPic); ?>" alt="<?= htmlspecialchars($row['name']); ?>">

                                            <?php if ($role === 'Admin'): ?>
                                                <!-- ✅ Admin can click other profiles -->
                                                <a href="8.viewProfile.php?id=<?= (int)$row['id'] ?>" class="staff-name-link">
                                                    <?= htmlspecialchars($row['name']); ?>
                                                </a>
                                            <?php else: ?>
                                                <!-- ✅ Staff cannot click others -->
                                                <span class="staff-name-link" style="cursor:default;">
                                                    <?= htmlspecialchars($row['name']); ?>
                                                </span>
                                            <?php endif; ?>

                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['role']); ?></td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="3">No active staff found.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="3.dashboardAdmin.js"></script>
</body>
</html>

<?php
// 11.maintenanceRoom.php

require 'auth.php';      // ✅ RBAC (session + login)
require 'config.php';

require_admin();         // ✅ only Admin can access this page

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// Get logged-in admin info (include profile_pic)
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

// ===== FETCH ROOMS + MANAGER (users) =====
// ✅ sort rooms by name A-Z
$sqlRooms = "
    SELECT 
        r.id,
        r.name,
        r.operating_hours,
        r.block,
        r.level,
        r.last_maintenance,
        r.status,
        r.room_image,
        u.name AS manager_name,
        u.id   AS manager_id
    FROM rooms r
    LEFT JOIN users u ON r.room_manager_id = u.id
    ORDER BY r.name ASC, r.id ASC
";
$resultRooms = $conn->query($sqlRooms);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maintenance | Admin</title>

    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="11.maintenanceRoom.css">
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
            <div class="card staff-list-card maintenance-list-card">
                <div class="staff-list-header">
                    <h2>Room Venue</h2>

                    <div class="search-wrapper">
                        <input
                            type="text"
                            id="roomSearch"
                            class="search-input"
                            placeholder="Search ..."
                            autocomplete="off"
                        >
                        <button type="button" class="search-btn" id="roomSearchClear" aria-label="Clear search">
                            <i class="ri-close-line"></i>
                        </button>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="staff-table" id="roomTable">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Operating Hours</th>
                            <th>Room Manager</th>
                            <th>Location</th>
                            <th>Last Maintenance</th>
                            <th>Status</th>
                            <th class="actions-col">Action</th>
                        </tr>
                        </thead>
                        <tbody id="roomTableBody">
                        <?php
                        $no = 1;
                        if ($resultRooms && $resultRooms->num_rows > 0):
                            while ($room = $resultRooms->fetch_assoc()):
                                $statusText  = $room['status'] ?: 'Vacant';
                                $statusClass = 'vacant';
                                if ($statusText === 'In Use') {
                                    $statusClass = 'in-use';
                                } elseif ($statusText === 'Unavailable') {
                                    $statusClass = 'unavailable';
                                }

                                $lastMaintenance = '-';
                                if (!empty($room['last_maintenance']) && $room['last_maintenance'] !== '0000-00-00') {
                                    $lastMaintenance = date('d/m/Y', strtotime($room['last_maintenance']));
                                }

                                // room image fallback
                                $roomImg = !empty($room['room_image']) ? $room['room_image'] : 'uploads/rooms/default.png';
                                ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <a href="14.viewRoom.php?id=<?= (int)$room['id']; ?>" class="link-room">
                                            <div class="staff-info">
                                                <img src="<?= htmlspecialchars($roomImg); ?>" alt="Room">
                                                <span><?= htmlspecialchars($room['name']); ?></span>
                                            </div>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($room['operating_hours']); ?></td>
                                    <td>
                                        <?php if (!empty($room['manager_id'])): ?>
                                            <a href="8.viewProfile.php?id=<?= (int)$room['manager_id']; ?>" class="link-doctor">
                                                <?= htmlspecialchars($room['manager_name']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span style="opacity:0.6;">No Manager</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        Level <?= htmlspecialchars($room['level']); ?>,
                                        Block <?= htmlspecialchars($room['block']); ?>
                                    </td>
                                    <td><?= htmlspecialchars($lastMaintenance); ?></td>
                                    <td><span class="status-pill <?= $statusClass; ?>"><?= htmlspecialchars($statusText); ?></span></td>
                                    <td class="actions-cell">
                                        <a href="14.viewRoom.php?id=<?= (int)$room['id']; ?>" class="icon-btn" title="View">
                                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"></path>
                                            </svg>
                                        </a>

                                        <a href="15.editRoom.php?id=<?= (int)$room['id']; ?>" class="icon-btn edit" title="Edit">
                                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M3 17.25V21h3.75L17.8 9.95l-3.75-3.75L3 17.25Zm18-11.5a1 1 0 0 0 0-1.41l-1.34-1.34a1 1 0 0 0-1.41 0l-1.13 1.13 3.75 3.75L21 5.75Z"></path>
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center;">No rooms found.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <div class="footer-left">
                        <div class="table-info" id="roomTableInfo"></div>
                        <a href="12.addRoom.php" class="add-room-btn">
                            <i class="ri-add-line"></i>
                            <span>Add New Room</span>
                        </a>
                    </div>

                    <div class="pagination room-pagination">
                        <button type="button" class="page-btn" id="roomPagePrev">Previous</button>
                        <div class="pagination-pages" id="roomPaginationPages"></div>
                        <button type="button" class="page-btn" id="roomPageNext">Next</button>
                    </div>
                </div>
            </div>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="11.maintenanceRoom.js"></script>
</body>
</html>

<?php
// 7.archiveUser.php

require 'auth.php';     // ✅ RBAC (session + login)
require 'config.php';

require_admin();        // ✅ only Admin can access this page

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// Logged-in admin info (include profile_pic)
$uid  = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role, profile_pic FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res  = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $adminName = $row['name'];
    $adminRole = $row['role'] ?: 'Admin';
    if (!empty($row['profile_pic'])) {
        $adminPic = $row['profile_pic'];
    }
}
$stmt->close();

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // for sidebar

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

/* ========== Archived listing ========== */
$sqlArchived    = "SELECT * FROM archived_users ORDER BY name ASC";
$resultArchived = $conn->query($sqlArchived);
$totalArchived  = ($resultArchived) ? (int)$resultArchived->num_rows : 0;

// Pre-fill correct footer info (JS may overwrite, but this prevents wrong count on empty)
$defaultInfo = $totalArchived > 0
    ? "Showing 1–{$totalArchived} of {$totalArchived} archived users"
    : "Showing 0–0 of 0 archived users";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage User | Admin</title>

    <link rel="stylesheet" href="3.dashboardAdmin.css">
    <link rel="stylesheet" href="4.manageUser.css">
    <link rel="stylesheet" href="7.archiveUser.css">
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

        <section class="content-inner">
            <div class="card staff-list-card archive-list-card">
                <div class="staff-list-header">
                    <h2>Archived Staffs</h2>

                    <div class="search-wrapper">
                        <input
                            type="text"
                            id="archiveSearch"
                            class="search-input"
                            placeholder="Search ..."
                            autocomplete="off"
                        >
                        <button type="button" class="search-btn" id="archiveSearchClear" aria-label="Clear search">
                            <i class="ri-close-line"></i>
                        </button>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="staff-table" id="archiveTable">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Batch ID</th>
                            <th>Role</th>
                            <th>Leave Date</th>
                            <th>Contact No</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th class="actions-col">Actions</th>
                        </tr>
                        </thead>

                        <tbody id="archiveTableBody">
                        <?php if ($resultArchived && $resultArchived->num_rows > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = $resultArchived->fetch_assoc()): ?>
                                <?php
                                $archPic = !empty($row['profile_pic'])
                                    ? $row['profile_pic']
                                    : 'uploads/profile/default.png';

                                $leaveDate = '-';
                                if (!empty($row['archived_at'])) {
                                    $leaveDate = date('d/m/Y', strtotime($row['archived_at']));
                                }
                                ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <div class="staff-info">
                                            <img src="<?= htmlspecialchars($archPic); ?>" alt="Staff">
                                            <span><?= htmlspecialchars($row['name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['batch_id']); ?></td>
                                    <td><?= htmlspecialchars($row['role']); ?></td>
                                    <td><?= htmlspecialchars($leaveDate); ?></td>
                                    <td><?= htmlspecialchars($row['phone']); ?></td>
                                    <td><?= htmlspecialchars($row['email']); ?></td>
                                    <td><span class="status-pill archived">Archived</span></td>
                                    <td class="actions-cell">
                                        <a
                                            href="8.viewProfile.php?archived_id=<?= (int)$row['archived_id']; ?>"
                                            class="icon-btn"
                                            title="View Profile"
                                        >
                                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"></path>
                                            </svg>
                                        </a>

                                        <a
                                            href="6.confirmRestore.php?id=<?= (int)$row['archived_id']; ?>"
                                            class="icon-btn restore"
                                            title="Restore"
                                        >
                                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M12 5a7 7 0 1 1-6.93 6H3l3.5-3.5L10 11H7.06A5 5 0 1 0 12 7c-1.1 0-2.15.36-3 .99L7.6 6.6A6.97 6.97 0 0 1 12 5Z"></path>
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="9">No archived users found.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <div class="table-info" id="archiveTableInfo">
                        <?= htmlspecialchars($defaultInfo); ?>
                    </div>

                    <div class="pagination archive-pagination">
                        <button type="button" class="page-btn" id="pagePrev">Previous</button>
                        <div class="pagination-pages" id="paginationPages"></div>
                        <button type="button" class="page-btn" id="pageNext">Next</button>
                    </div>
                </div>
            </div>
        </section>

        <footer class="main-footer">
            Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
        </footer>
    </main>
</div>

<script src="7.archiveUser.js"></script>
</body>
</html>

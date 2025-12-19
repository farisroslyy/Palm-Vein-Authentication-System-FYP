<?php
// 4.manageUser.php

require 'auth.php';     // ✅ RBAC (session + login helpers)
require 'config.php';

require_admin();        // ✅ only Admin can access this page

$adminName = 'Admin';
$adminRole = 'Admin';
$adminPic  = 'uploads/profile/default.png';

// Get logged-in admin info (include profile_pic)
$uid  = (int) $_SESSION['user_id'];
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

$role = $_SESSION['role'] ?? $adminRole ?? 'Staff'; // (Admin sees all sidebar items)

// ✅ own profile link (sidebar + header)
$myProfileView = "8.viewProfile.php?id=" . (int)$uid;

/* ===== Auto-archive expired Temporary users ===== */
try {
    $sel = $conn->prepare("
        SELECT id, username, password_hash, name, batch_id, role,
               phone, email, is_admin, profile_pic,
               join_date, temp_expiry_date
        FROM users
        WHERE status = 'Temporary'
          AND temp_expiry_date IS NOT NULL
          AND temp_expiry_date < CURDATE()
    ");
    $sel->execute();
    $expiredRes = $sel->get_result();

    if ($expiredRes && $expiredRes->num_rows > 0) {
        $conn->begin_transaction();

        // archived_users must have prev_status + prev_temp_expiry_date columns
        $ins = $conn->prepare("
            INSERT INTO archived_users
            (original_user_id, username, password_hash, name, batch_id, role, phone, email, is_admin, profile_pic, prev_status, prev_temp_expiry_date, join_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $del = $conn->prepare("DELETE FROM users WHERE id = ?");

        while ($u = $expiredRes->fetch_assoc()) {
            $original_user_id = (int)$u['id'];
            $prev_status = 'Temporary';
            $prev_expiry = $u['temp_expiry_date'];

            $ins->bind_param(
                "issssssssisss",
                $original_user_id,
                $u['username'],
                $u['password_hash'],
                $u['name'],
                $u['batch_id'],
                $u['role'],
                $u['phone'],
                $u['email'],
                $u['is_admin'],
                $u['profile_pic'],
                $prev_status,
                $prev_expiry,
                $u['join_date']
            );
            $ins->execute();

            $del->bind_param("i", $original_user_id);
            $del->execute();
        }

        $ins->close();
        $del->close();
        $conn->commit();
    }

    $sel->close();
} catch (Exception $e) {
    if ($conn->errno) $conn->rollback();
}

/* ===== Active users listing ===== */
$sql = "
    SELECT id, name, batch_id, role, phone, email, status, profile_pic
    FROM users
    WHERE status IN ('Active', 'Temporary', 'On Leave')
    ORDER BY name ASC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Manage User | Admin</title>

  <link rel="stylesheet" href="3.dashboardAdmin.css">
  <link rel="stylesheet" href="4.manageUser.css">
  <link rel="stylesheet" href="11.maintenanceRoom.css">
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
        <div class="card staff-list-card maintenance-list-card">
          <div class="staff-list-header">
            <h2>Staffs List</h2>

            <div class="search-wrapper">
              <input id="userSearch" class="search-input" type="text" placeholder="Search ..." autocomplete="off">
              <button type="button" class="search-btn" id="userSearchClear" aria-label="Clear search">
                <i class="ri-close-line"></i>
              </button>
            </div>
          </div>

          <div class="table-wrapper">
            <table class="staff-table" id="userTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Batch ID</th>
                  <th>Role</th>
                  <th>Contact No</th>
                  <th>Email</th>
                  <th>Status</th>
                  <th class="actions-col">Actions</th>
                </tr>
              </thead>
              <tbody id="userTableBody">
                <?php
                $no = 1;
                if ($result && $result->num_rows > 0):
                  while ($row = $result->fetch_assoc()):
                    $userPic = !empty($row['profile_pic']) ? $row['profile_pic'] : 'uploads/profile/default.png';
                ?>
                  <tr>
                    <td><?= $no++; ?></td>

                    <td>
                      <div class="staff-info">
                        <img src="<?= htmlspecialchars($userPic); ?>" alt="<?= htmlspecialchars($row['name']); ?>">
                        <a href="8.viewProfile.php?id=<?= (int)$row['id']; ?>" class="link-doctor">
                          <?= htmlspecialchars($row['name']); ?>
                        </a>
                      </div>
                    </td>

                    <td><?= htmlspecialchars($row['batch_id']); ?></td>
                    <td><?= htmlspecialchars($row['role']); ?></td>
                    <td><?= htmlspecialchars($row['phone']); ?></td>
                    <td><?= htmlspecialchars($row['email']); ?></td>

                    <td>
                      <span class="status-pill <?= strtolower($row['status']); ?>">
                        <?= htmlspecialchars($row['status']); ?>
                      </span>
                    </td>

                    <td class="actions-cell">
                      <a href="8.viewProfile.php?id=<?= (int)$row['id']; ?>" class="icon-btn" title="View">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                          <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"></path>
                        </svg>
                      </a>

                      <a href="9.editProfile.php?id=<?= (int)$row['id']; ?>" class="icon-btn" title="Edit">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                          <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25Zm2.92 2.83H5v-.92l8.06-8.06.92.92-8.06 8.06ZM20.71 7.04a1.003 1.003 0 0 0 0-1.42l-2.34-2.34a1.003 1.003 0 0 0-1.42 0l-1.83 1.83 3.75 3.75 1.84-1.82Z"></path>
                        </svg>
                      </a>

                      <a href="5.confirmArchive.php?id=<?= (int)$row['id']; ?>" class="icon-btn danger" title="Archive">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                          <path d="M20.54 5.23 19.15 3.5A2 2 0 0 0 17.6 3H6.4a2 2 0 0 0-1.55.5L3.46 5.23A2 2 0 0 0 3 6.5V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.5a2 2 0 0 0-.46-1.27ZM6.12 5h11.76l.81 1H5.31l.81-1ZM12 18l-4-4h3V10h2v4h3l-4 4Z"></path>
                        </svg>
                      </a>
                    </td>
                  </tr>
                <?php endwhile; else: ?>
                  <tr><td colspan="8" style="text-align:center;">No active staff found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="table-footer">
            <div class="footer-left">
              <div class="table-info" id="userTableInfo"></div>
              <a href="7.archiveUser.php" class="add-room-btn">
                <i class="ri-folder-open-line"></i>
                <span>View Archived Users</span>
              </a>
            </div>

            <div class="pagination" id="userPagination">
              <button type="button" class="page-btn" id="userPagePrev">Previous</button>
              <div class="pagination-pages" id="userPaginationPages"></div>
              <button type="button" class="page-btn" id="userPageNext">Next</button>
            </div>
          </div>
        </div>
      </section>

      <footer class="main-footer">
        Copyright © 2005–2017 Apereo, Inc. Powered by CAS 5.2.4
      </footer>
    </main>
  </div>

  <script src="4.manageUser.js"></script>
</body>
</html>

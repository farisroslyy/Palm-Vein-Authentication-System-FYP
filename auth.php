<?php
// auth.php

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function require_login() {
  if (!isset($_SESSION['user_id'])) {
    header("Location: 2.manualLogin.php");
    exit;
  }
}

/**
 * Determine role safely.
 * - Prefer $_SESSION['role']
 * - Fallback: if your login stores is_admin
 */
function current_role(): string {
  if (!empty($_SESSION['role'])) return (string)$_SESSION['role'];
  if (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1) return 'Admin';
  return 'Staff';
}

function is_admin_user(): bool {
  return current_role() === 'Admin';
}

function require_admin() {
  require_login();
  if (!is_admin_user()) {
    header("Location: 3.dashboardAdmin.php");
    exit;
  }
}

/**
 * Staff can only access listed pages. Admin bypass.
 */
function allow_only($allowedPages = []) {
  require_login();

  if (is_admin_user()) return;

  $current = basename($_SERVER['PHP_SELF']);
  if (!in_array($current, $allowedPages, true)) {
    header("Location: 3.dashboardAdmin.php");
    exit;
  }
}

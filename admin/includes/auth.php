<?php
/**
 * Admin authentication guard.
 *
 * Include this at the very top of every protected admin page (before any
 * output). It requires a valid session, refreshes the signed-in admin from
 * the database and exposes:
 *   $admin    - array with the current admin's details
 *   $newCount - number of unread ("new") enquiries (for the sidebar badge)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../php/config.php';
require_once __DIR__ . '/../../php/functions.php';
require_once __DIR__ . '/../../php/db_connect.php';

require_login();

$sessionUser = current_admin();
$sessionId   = (int) ($sessionUser['id'] ?? 0);

$stmt = $conn->prepare(
    'SELECT id, username, full_name, email, role, last_login, created_at FROM admin_users WHERE id = ? LIMIT 1'
);
$stmt->bind_param('i', $sessionId);
$stmt->execute();
$adminRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$adminRow) {
    // The account was removed while the session was still active.
    logout_admin();
    flash_set('error', 'Your account is no longer available. Please sign in again.');
    redirect('login.php');
}

$admin = $adminRow;

// Keep the session copy in sync with the database.
$_SESSION['admin_user'] = [
    'id'        => (int) $admin['id'],
    'username'  => (string) $admin['username'],
    'full_name' => (string) $admin['full_name'],
    'email'     => (string) $admin['email'],
    'role'      => (string) $admin['role'],
];

/* Sidebar badge: number of new enquiries. */
$newCount = 0;
$res = $conn->query("SELECT COUNT(*) AS total FROM enquiries WHERE status = 'new'");
if ($res) {
    $row = $res->fetch_assoc();
    $newCount = (int) ($row['total'] ?? 0);
    $res->free();
}

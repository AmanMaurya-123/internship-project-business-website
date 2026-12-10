<?php
/**
 * Admin logout — POST only, protected by CSRF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/functions.php';
require_once __DIR__ . '/../php/db_connect.php';

app_session_start();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
}

require_csrf();

if (is_logged_in()) {
    log_activity($conn, 'Logout', 'Signed out of the admin panel');
}

logout_admin();
redirect('login.php?logged_out=1');

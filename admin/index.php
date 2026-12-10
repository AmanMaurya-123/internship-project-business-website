<?php
/**
 * Admin entry point — sends signed-in users to the dashboard, others to login.
 */

declare(strict_types=1);

require_once __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/functions.php';

app_session_start();
redirect(is_logged_in() ? 'dashboard.php' : 'login.php');

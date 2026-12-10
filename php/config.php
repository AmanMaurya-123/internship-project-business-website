<?php
/**
 * Central configuration
 * Project: Responsive Multi-Page Business Website with Contact Enquiry System
 *
 * Edit the database values below if your XAMPP/MySQL setup differs.
 * The application will auto-create the database, tables and a default
 * admin account the first time it runs, so no manual import is required.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

/* ---------- Database ---------- */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'business_site');

/* ---------- Site identity ---------- */
define('SITE_NAME', 'Creative Web Infotech');
define('SITE_BRAND_MAIN', 'Creative');
define('SITE_BRAND_ACCENT', 'Web');

/* ---------- Default admin (created automatically if no admin exists) ---------- */
define('ADMIN_DEFAULT_USER', 'admin');
define('ADMIN_DEFAULT_PASS', 'admin123');
define('ADMIN_DEFAULT_NAME', 'Site Administrator');
define('ADMIN_DEFAULT_EMAIL', 'admin@creativewebinfotech.com');

/* ---------- Behaviour ---------- */
// Set to true only while debugging. When false, PHP errors are logged, not shown.
define('APP_DEBUG', false);
// Enquiries shown per page in the admin panel.
define('ADMIN_PER_PAGE', 10);

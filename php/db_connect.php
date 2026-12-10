<?php
/**
 * Database connection (MySQLi) + automatic schema setup.
 *
 * This file is intentionally self-healing: on first run it creates the
 * database, all tables, upgrades an older `enquiries` table, and seeds a
 * default admin account. That means the project works immediately after
 * starting Apache + MySQL, without importing SQL by hand.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_OFF);

/**
 * Render a friendly database error page and stop.
 */
function db_fail(string $publicMessage, string $debugDetail = ''): void
{
    http_response_code(500);
    $detail = (APP_DEBUG && $debugDetail !== '')
        ? '<pre style="white-space:pre-wrap;background:#fff5f5;border:1px solid #f3c2c2;color:#8a1f1f;padding:14px;border-radius:8px;font-size:13px;">' . htmlspecialchars($debugDetail, ENT_QUOTES) . '</pre>'
        : '';

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Database error</title>'
        . '<style>body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f5f7fb;color:#1c1f26;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:20px}'
        . '.box{background:#fff;max-width:640px;width:100%;padding:32px;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.08);border:1px solid #eef0f4}'
        . 'h1{margin:0 0 10px;font-size:1.4rem}p{color:#555;line-height:1.6}code{background:#eef3ff;color:#1749c9;padding:2px 6px;border-radius:4px}</style></head><body>'
        . '<div class="box"><h1>Database connection problem</h1>'
        . '<p>' . htmlspecialchars($publicMessage, ENT_QUOTES) . '</p>'
        . '<p>Make sure <strong>MySQL</strong> is running in the XAMPP Control Panel and check the credentials in <code>php/config.php</code>.</p>'
        . $detail
        . '</div></body></html>';
    exit;
}

/* -------------------------------------------------------------------------- */
/*  Connect (creating the database if it does not exist yet)                  */
/* -------------------------------------------------------------------------- */

$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    db_fail(
        'The application could not connect to the MySQL server.',
        $conn->connect_error
    );
}

if (!@$conn->select_db(DB_NAME)) {
    $create = $conn->query(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );

    if ($create === false || !@$conn->select_db(DB_NAME)) {
        db_fail(
            'The "' . DB_NAME . '" database could not be created or opened.',
            $conn->error
        );
    }
}

$conn->set_charset('utf8mb4');

/* -------------------------------------------------------------------------- */
/*  Schema + migrations                                                       */
/* -------------------------------------------------------------------------- */

/**
 * Check whether a column exists on a table.
 */
function db_column_exists(mysqli $conn, string $table, string $column): bool
{
    $stmt = $conn->prepare('SHOW COLUMNS FROM `' . $table . '` LIKE ?');
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('s', $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

/**
 * Create tables, upgrade legacy structures and seed the default admin.
 */
function ensure_schema(mysqli $conn): void
{
    /* Enquiries */
    $conn->query(
        "CREATE TABLE IF NOT EXISTS enquiries (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name        VARCHAR(100) NOT NULL,
            email       VARCHAR(150) NOT NULL,
            phone       VARCHAR(20)  NOT NULL,
            subject     VARCHAR(150) NOT NULL DEFAULT '',
            message     TEXT         NOT NULL,
            status      ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
            ip_address  VARCHAR(45)  DEFAULT NULL,
            created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* Upgrade an older enquiries table created by the original schema. */
    if (!db_column_exists($conn, 'enquiries', 'subject')) {
        $conn->query("ALTER TABLE enquiries ADD COLUMN subject VARCHAR(150) NOT NULL DEFAULT '' AFTER phone");
    }
    if (!db_column_exists($conn, 'enquiries', 'status')) {
        $conn->query("ALTER TABLE enquiries ADD COLUMN status ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new' AFTER message");
    }
    if (!db_column_exists($conn, 'enquiries', 'ip_address')) {
        $conn->query('ALTER TABLE enquiries ADD COLUMN ip_address VARCHAR(45) DEFAULT NULL AFTER status');
    }
    if (!db_column_exists($conn, 'enquiries', 'updated_at')) {
        $conn->query(
            'ALTER TABLE enquiries ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at'
        );
    }

    /* Admin users */
    $conn->query(
        "CREATE TABLE IF NOT EXISTS admin_users (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username      VARCHAR(50)  NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name     VARCHAR(100) NOT NULL,
            email         VARCHAR(150) NOT NULL,
            role          ENUM('admin','staff') NOT NULL DEFAULT 'admin',
            last_login    DATETIME DEFAULT NULL,
            created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_username (username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* Activity log */
    $conn->query(
        "CREATE TABLE IF NOT EXISTS activity_log (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            admin_id   INT UNSIGNED DEFAULT NULL,
            action     VARCHAR(100) NOT NULL,
            details    TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_admin (admin_id),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* Seed the default admin account when none exists. */
    $result = $conn->query('SELECT COUNT(*) AS total FROM admin_users');
    $total = 0;
    if ($result) {
        $row = $result->fetch_assoc();
        $total = (int) ($row['total'] ?? 0);
        $result->free();
    }

    if ($total === 0) {
        $hash      = password_hash(ADMIN_DEFAULT_PASS, PASSWORD_DEFAULT);
        $username  = ADMIN_DEFAULT_USER;
        $fullName  = ADMIN_DEFAULT_NAME;
        $email     = ADMIN_DEFAULT_EMAIL;

        $stmt = $conn->prepare(
            "INSERT INTO admin_users (username, password_hash, full_name, email, role) VALUES (?, ?, ?, ?, 'admin')"
        );
        if ($stmt !== false) {
            $stmt->bind_param('ssss', $username, $hash, $fullName, $email);
            $stmt->execute();
            $stmt->close();
        }
    }
}

try {
    ensure_schema($conn);
} catch (Throwable $e) {
    db_fail('The database tables could not be prepared.', $e->getMessage());
}

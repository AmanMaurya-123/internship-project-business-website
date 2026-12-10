<?php
/**
 * Shared helper functions
 * Session handling, CSRF protection, authentication, escaping, formatting
 * and activity logging used across the site and the admin panel.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/* -------------------------------------------------------------------------- */
/*  Output escaping                                                           */
/* -------------------------------------------------------------------------- */

/**
 * Escape a value for safe HTML output.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* -------------------------------------------------------------------------- */
/*  Session                                                                   */
/* -------------------------------------------------------------------------- */

/**
 * Start a hardened session once per request.
 */
function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/* -------------------------------------------------------------------------- */
/*  Redirect & flash                                                          */
/* -------------------------------------------------------------------------- */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash_set(string $type, string $message): void
{
    app_session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Read and clear the current flash message.
 *
 * @return array{type:string,message:string}|null
 */
function flash_get(): ?array
{
    app_session_start();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* -------------------------------------------------------------------------- */
/*  CSRF                                                                      */
/* -------------------------------------------------------------------------- */

function csrf_token(): string
{
    app_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    app_session_start();
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Your session expired or the form token was invalid. Please go back and try again.');
    }
}

/* -------------------------------------------------------------------------- */
/*  Authentication                                                            */
/* -------------------------------------------------------------------------- */

function is_logged_in(): bool
{
    app_session_start();
    return !empty($_SESSION['admin_id']);
}

/**
 * @return array{id:int,username:string,full_name:string,email:string,role:string}|null
 */
function current_admin(): ?array
{
    app_session_start();
    return $_SESSION['admin_user'] ?? null;
}

/**
 * Establish an authenticated session for the given admin row.
 */
function login_admin(array $user): void
{
    app_session_start();
    session_regenerate_id(true);

    $_SESSION['admin_id'] = (int) $user['id'];
    $_SESSION['admin_user'] = [
        'id'        => (int) $user['id'],
        'username'  => (string) $user['username'],
        'full_name' => (string) $user['full_name'],
        'email'     => (string) $user['email'],
        'role'      => (string) ($user['role'] ?? 'admin'),
    ];
}

function logout_admin(): void
{
    app_session_start();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

/**
 * Guard for admin pages. Redirects to the login screen when not authenticated.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php?next=' . urlencode($next));
    }
}

/**
 * Validate a post-login redirect target so it cannot leave this application.
 */
function safe_next(?string $next, string $fallback = 'dashboard.php'): string
{
    if (!is_string($next) || $next === '') {
        return $fallback;
    }

    // Must be an internal absolute path, never a protocol-relative or external URL.
    if ($next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\')) {
        return $fallback;
    }

    return $next;
}

/* -------------------------------------------------------------------------- */
/*  Activity log                                                              */
/* -------------------------------------------------------------------------- */

function log_activity(mysqli $conn, string $action, string $details = ''): void
{
    $adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;

    $stmt = $conn->prepare('INSERT INTO activity_log (admin_id, action, details) VALUES (?, ?, ?)');
    if ($stmt === false) {
        return;
    }
    $stmt->bind_param('iss', $adminId, $action, $details);
    $stmt->execute();
    $stmt->close();
}

/* -------------------------------------------------------------------------- */
/*  Formatting helpers                                                        */
/* -------------------------------------------------------------------------- */

function status_label(string $status): string
{
    return match ($status) {
        'new'      => 'New',
        'read'     => 'Read',
        'replied'  => 'Replied',
        'archived' => 'Archived',
        default    => ucfirst($status),
    };
}

function status_badge(string $status): string
{
    $safe = preg_match('/^[a-z]+$/', $status) ? $status : 'new';
    return '<span class="status-badge status-' . e($safe) . '">' . e(status_label($status)) . '</span>';
}

function format_datetime(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if (empty($datetime)) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : e($datetime);
}

function time_ago(?string $datetime): string
{
    if (empty($datetime)) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }

    $diff = time() - $ts;
    if ($diff < 60) {
        return 'just now';
    }

    $units = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute',
    ];

    foreach ($units as $seconds => $label) {
        if ($diff >= $seconds) {
            $value = (int) floor($diff / $seconds);
            return $value . ' ' . $label . ($value > 1 ? 's' : '') . ' ago';
        }
    }

    return 'just now';
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'A';
    }

    $parts = preg_split('/\s+/', $name) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);

    if (count($parts) > 1) {
        $last = mb_substr($parts[count($parts) - 1], 0, 1);
        return mb_strtoupper($first . $last);
    }

    return mb_strtoupper($first);
}

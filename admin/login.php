<?php
/**
 * Admin login
 * Secure sign-in with CSRF protection, password hashing verification and
 * a simple session-based brute-force lockout.
 */

declare(strict_types=1);

require_once __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/functions.php';
require_once __DIR__ . '/../php/db_connect.php';

app_session_start();

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors    = [];
$username  = '';
$next      = safe_next($_GET['next'] ?? null, 'dashboard.php');
$lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);
$attempts  = (int) ($_SESSION['login_attempts'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $next     = safe_next($_POST['next'] ?? null, 'dashboard.php');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please submit the form again.';
    } elseif (time() < $lockUntil) {
        $wait = $lockUntil - time();
        $errors[] = 'Too many failed attempts. Please wait ' . $wait . ' second' . ($wait === 1 ? '' : 's') . ' and try again.';
    } elseif ($username === '' || $password === '') {
        $errors[] = 'Please enter both your username and password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, username, password_hash, full_name, email, role FROM admin_users WHERE username = ? LIMIT 1'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Upgrade the hash transparently if PHP's default algorithm changed.
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $uid     = (int) $user['id'];
                $up      = $conn->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
                $up->bind_param('si', $newHash, $uid);
                $up->execute();
                $up->close();
            }

            login_admin($user);

            $uid   = (int) $user['id'];
            $login = $conn->prepare('UPDATE admin_users SET last_login = NOW() WHERE id = ?');
            $login->bind_param('i', $uid);
            $login->execute();
            $login->close();

            log_activity($conn, 'Login', 'Signed in to the admin panel');

            unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
            flash_set('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect($next);
        }

        // Failed attempt
        $attempts++;
        $_SESSION['login_attempts'] = $attempts;

        if ($attempts >= 5) {
            $_SESSION['login_lock_until'] = time() + 30;
            $_SESSION['login_attempts']   = 0;
            $errors[] = 'Too many failed attempts. Please wait 30 seconds and try again.';
        } else {
            $errors[] = 'Invalid username or password. (' . (5 - $attempts) . ' attempt' . (5 - $attempts === 1 ? '' : 's') . ' remaining)';
        }
    }
}

/* Show the default-credentials hint only while the default password is unchanged. */
$showDefaultHint = false;
$hintStmt = $conn->prepare('SELECT password_hash FROM admin_users WHERE username = ? LIMIT 1');
if ($hintStmt !== false) {
    $defaultUser = ADMIN_DEFAULT_USER;
    $hintStmt->bind_param('s', $defaultUser);
    $hintStmt->execute();
    $hintRow = $hintStmt->get_result()->fetch_assoc();
    $hintStmt->close();
    if ($hintRow && password_verify(ADMIN_DEFAULT_PASS, $hintRow['password_hash'])) {
        $showDefaultHint = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Login | <?= e(SITE_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-page">

  <div class="login-card">
    <div class="login-brand">
      <div class="brand-mark">C</div>
      <div class="brand-text">
        <?= e(SITE_BRAND_MAIN) ?><span><?= e(SITE_BRAND_ACCENT) ?></span>
        <small class="brand-sub">Admin Panel</small>
      </div>
    </div>

    <h1>Welcome back</h1>
    <p class="login-lead">Sign in to manage enquiries and website activity.</p>

    <?php if (isset($_GET['logged_out'])): ?>
      <div class="admin-alert success" style="margin-bottom:14px;">
        <i class="bi bi-check-circle-fill"></i>
        <div>You have been signed out securely.</div>
      </div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
      <div class="admin-alert error" style="margin-bottom:14px;">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <div><?= e($error) ?></div>
      </div>
    <?php endforeach; ?>

    <form method="post" action="login.php" data-once novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">

      <div class="admin-form-group">
        <label for="username">Username</label>
        <input type="text" class="admin-input" id="username" name="username" value="<?= e($username) ?>" placeholder="Enter your username" autocomplete="username" required autofocus>
      </div>

      <div class="admin-form-group">
        <label for="password">Password</label>
        <div style="position:relative;">
          <input type="password" class="admin-input" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required style="padding-right:44px;">
          <button type="button" class="btn-admin btn-admin-ghost btn-admin-icon" data-toggle-password="#password" aria-label="Show password" style="position:absolute;right:5px;top:50%;transform:translateY(-50%);">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-admin btn-admin-primary w-100" style="padding:12px;font-size:0.95rem;">
        <i class="bi bi-box-arrow-in-right"></i> Sign in
      </button>
    </form>

    <?php if ($showDefaultHint): ?>
      <div class="login-hint">
        <strong>First time here?</strong> Use the default admin account
        <code><?= e(ADMIN_DEFAULT_USER) ?></code> / <code><?= e(ADMIN_DEFAULT_PASS) ?></code>.
        Change the password after signing in from <strong>Settings</strong>.
      </div>
    <?php endif; ?>

    <div class="login-footer">
      <a href="../index.html"><i class="bi bi-arrow-left"></i> Back to website</a>
    </div>
  </div>

  <script src="assets/admin.js"></script>
</body>
</html>

<?php
/**
 * Settings — update the admin profile and change the password.
 */

declare(strict_types=1);

$pageTitle    = 'Settings';
$pageSubtitle = 'Manage your admin profile and password';
$active       = 'settings';

require __DIR__ . '/includes/auth.php';

$adminId = (int) $admin['id'];

$profileErrors  = [];
$passwordErrors = [];

/* Current values used to populate the profile form. */
$profileForm = [
    'full_name' => (string) $admin['full_name'],
    'email'     => (string) $admin['email'],
    'username'  => (string) $admin['username'],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    /* --------------------------------------------------------------------- */
    /*  Update profile                                                       */
    /* --------------------------------------------------------------------- */
    if ($action === 'profile') {
        $profileForm = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email'     => trim((string) ($_POST['email'] ?? '')),
            'username'  => trim((string) ($_POST['username'] ?? '')),
        ];

        if (mb_strlen($profileForm['full_name']) < 2 || mb_strlen($profileForm['full_name']) > 100) {
            $profileErrors[] = 'Full name must be between 2 and 100 characters.';
        }
        if (!filter_var($profileForm['email'], FILTER_VALIDATE_EMAIL)) {
            $profileErrors[] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $profileForm['username'])) {
            $profileErrors[] = 'Username must be 3-50 characters (letters, numbers, dot, underscore, hyphen).';
        }

        if (empty($profileErrors)) {
            $check = $conn->prepare('SELECT id FROM admin_users WHERE username = ? AND id <> ? LIMIT 1');
            $check->bind_param('si', $profileForm['username'], $adminId);
            $check->execute();
            $taken = $check->get_result()->fetch_assoc();
            $check->close();

            if ($taken) {
                $profileErrors[] = 'That username is already in use.';
            }
        }

        if (empty($profileErrors)) {
            $up = $conn->prepare('UPDATE admin_users SET full_name = ?, email = ?, username = ? WHERE id = ?');
            $up->bind_param('sssi', $profileForm['full_name'], $profileForm['email'], $profileForm['username'], $adminId);
            $up->execute();
            $up->close();

            $_SESSION['admin_user']['full_name'] = $profileForm['full_name'];
            $_SESSION['admin_user']['email']     = $profileForm['email'];
            $_SESSION['admin_user']['username']  = $profileForm['username'];

            log_activity($conn, 'Update profile', 'Profile details updated for ' . $profileForm['username']);
            flash_set('success', 'Your profile has been updated.');
            redirect('settings.php');
        }
    }

    /* --------------------------------------------------------------------- */
    /*  Change password                                                      */
    /* --------------------------------------------------------------------- */
    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $row = null;
        $stmt = $conn->prepare('SELECT password_hash FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $adminId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($current, $row['password_hash'])) {
            $passwordErrors[] = 'Your current password is incorrect.';
        }
        if (mb_strlen($new) < 8) {
            $passwordErrors[] = 'New password must be at least 8 characters long.';
        }
        if ($new !== $confirm) {
            $passwordErrors[] = 'The new password and confirmation do not match.';
        }
        if ($row && $new !== '' && password_verify($new, $row['password_hash'])) {
            $passwordErrors[] = 'The new password must be different from your current password.';
        }

        if (empty($passwordErrors)) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $up = $conn->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
            $up->bind_param('si', $hash, $adminId);
            $up->execute();
            $up->close();

            session_regenerate_id(true);
            log_activity($conn, 'Change password', 'Password was changed for ' . $admin['username']);
            flash_set('success', 'Your password has been changed successfully.');
            redirect('settings.php');
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="settings-grid">
  <!-- Profile -->
  <div class="admin-card">
    <div class="admin-card-header">
      <div>
        <h2>Profile Information</h2>
        <p>Update the name, email and username used in the panel.</p>
      </div>
    </div>

    <?php if (!empty($profileErrors)): ?>
      <div class="admin-alert error">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <div>
          <?php foreach ($profileErrors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" action="settings.php" data-once novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="profile">

      <div class="admin-form-group">
        <label for="full_name">Full name</label>
        <input type="text" class="admin-input" id="full_name" name="full_name" value="<?= e($profileForm['full_name']) ?>" required>
      </div>

      <div class="admin-form-group">
        <label for="email">Email address</label>
        <input type="email" class="admin-input" id="email" name="email" value="<?= e($profileForm['email']) ?>" required>
      </div>

      <div class="admin-form-group">
        <label for="username">Username</label>
        <input type="text" class="admin-input" id="username" name="username" value="<?= e($profileForm['username']) ?>" required>
        <div class="admin-hint">Used to sign in. Letters, numbers, dot, underscore and hyphen only.</div>
      </div>

      <button type="submit" class="btn-admin btn-admin-primary"><i class="bi bi-check2"></i> Save changes</button>
    </form>
  </div>

  <!-- Password -->
  <div class="admin-card">
    <div class="admin-card-header">
      <div>
        <h2>Change Password</h2>
        <p>Use a strong password of at least 8 characters.</p>
      </div>
    </div>

    <?php if (!empty($passwordErrors)): ?>
      <div class="admin-alert error">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <div>
          <?php foreach ($passwordErrors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" action="settings.php" data-once novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">

      <div class="admin-form-group">
        <label for="current_password">Current password</label>
        <div style="position:relative;">
          <input type="password" class="admin-input" id="current_password" name="current_password" autocomplete="current-password" required style="padding-right:44px;">
          <button type="button" class="btn-admin btn-admin-ghost btn-admin-icon" data-toggle-password="#current_password" aria-label="Show password" style="position:absolute;right:5px;top:50%;transform:translateY(-50%);">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="new_password">New password</label>
        <div style="position:relative;">
          <input type="password" class="admin-input" id="new_password" name="new_password" autocomplete="new-password" required style="padding-right:44px;">
          <button type="button" class="btn-admin btn-admin-ghost btn-admin-icon" data-toggle-password="#new_password" aria-label="Show password" style="position:absolute;right:5px;top:50%;transform:translateY(-50%);">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="confirm_password">Confirm new password</label>
        <input type="password" class="admin-input" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
      </div>

      <button type="submit" class="btn-admin btn-admin-primary"><i class="bi bi-shield-lock"></i> Update password</button>
    </form>
  </div>
</div>

<div class="admin-card" style="margin-top:22px;">
  <div class="admin-card-header">
    <div><h2>Account</h2><p>Reference details for your admin account.</p></div>
  </div>
  <ul class="detail-list">
    <li><span class="k">Role</span><span class="v"><?= e(ucfirst((string) $admin['role'])) ?></span></li>
    <li><span class="k">Last login</span><span class="v"><?= e(format_datetime($admin['last_login'] ?? null, 'd M Y, h:i A')) ?></span></li>
    <li><span class="k">Member since</span><span class="v"><?= e(format_datetime($admin['created_at'] ?? null, 'd M Y')) ?></span></li>
  </ul>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

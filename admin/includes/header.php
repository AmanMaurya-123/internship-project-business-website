<?php
/**
 * Admin layout header + sidebar + topbar.
 *
 * Expects (set by the page before including this file):
 *   $pageTitle    string  Page heading shown in the topbar
 *   $active       string  Active sidebar key: dashboard|enquiries|activity|settings
 *   $pageSubtitle string  Optional sub-heading
 *   $admin        array   Current admin (from includes/auth.php)
 *   $newCount     int     Unread enquiries (from includes/auth.php)
 */

if (!isset($admin)) {
    http_response_code(500);
    exit('Admin context missing.');
}

$pageTitle    = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$active       = $active ?? '';

$navItems = [
    'dashboard' => ['label' => 'Dashboard', 'href' => 'dashboard.php', 'icon' => 'bi-grid-1x2', 'badge' => null],
    'enquiries' => ['label' => 'Enquiries', 'href' => 'enquiries.php', 'icon' => 'bi-inbox', 'badge' => $newCount ?? 0],
    'activity'  => ['label' => 'Activity Log', 'href' => 'activity.php', 'icon' => 'bi-clock-history', 'badge' => null],
    'settings'  => ['label' => 'Settings', 'href' => 'settings.php', 'icon' => 'bi-gear', 'badge' => null],
];

$flash = flash_get();
$flashIcons = [
    'success' => 'bi-check-circle-fill',
    'error'   => 'bi-exclamation-octagon-fill',
    'info'    => 'bi-info-circle-fill',
    'warning' => 'bi-exclamation-triangle-fill',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?> | Admin · <?= e(SITE_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-body">

  <!-- ==================== SIDEBAR ==================== -->
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
      <div class="brand-mark">C</div>
      <div class="brand-text">
        <?= e(SITE_BRAND_MAIN) ?><span><?= e(SITE_BRAND_ACCENT) ?></span>
        <small class="brand-sub">Admin Panel</small>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-label">Overview</div>
      <a class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
        <i class="bi bi-grid-1x2"></i> Dashboard
      </a>
      <a class="sidebar-link <?= $active === 'enquiries' ? 'active' : '' ?>" href="enquiries.php">
        <i class="bi bi-inbox"></i> Enquiries
        <?php if (!empty($navItems['enquiries']['badge'])): ?>
          <span class="nav-badge"><?= (int) $newCount ?></span>
        <?php endif; ?>
      </a>

      <div class="sidebar-label">Manage</div>
      <a class="sidebar-link <?= $active === 'activity' ? 'active' : '' ?>" href="activity.php">
        <i class="bi bi-clock-history"></i> Activity Log
      </a>
      <a class="sidebar-link <?= $active === 'settings' ? 'active' : '' ?>" href="settings.php">
        <i class="bi bi-gear"></i> Settings
      </a>

      <div class="sidebar-label">Website</div>
      <a class="sidebar-link" href="../index.html" target="_blank" rel="noopener">
        <i class="bi bi-box-arrow-up-right"></i> View Website
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="avatar"><?= e(initials((string) $admin['full_name'])) ?></div>
        <div class="user-meta">
          <strong><?= e($admin['full_name']) ?></strong>
          <small><?= e(ucfirst((string) $admin['role'])) ?> &middot; <?= e($admin['username']) ?></small>
        </div>
      </div>
      <form method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="sidebar-logout">
          <i class="bi bi-box-arrow-right"></i> Sign out
        </button>
      </form>
    </div>
  </aside>

  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- ==================== MAIN ==================== -->
  <div class="admin-main">
    <header class="admin-topbar">
      <button class="topbar-toggle" id="sidebarToggle" type="button" aria-label="Toggle menu">
        <i class="bi bi-list"></i>
      </button>

      <div class="topbar-title">
        <h1><?= e($pageTitle) ?></h1>
        <?php if ($pageSubtitle !== ''): ?>
          <p><?= e($pageSubtitle) ?></p>
        <?php endif; ?>
      </div>

      <div class="topbar-actions">
        <a class="topbar-icon" href="enquiries.php?status=new" title="Unread enquiries">
          <i class="bi bi-bell"></i>
        </a>
        <div class="topbar-user">
          <span class="avatar"><?= e(initials((string) $admin['full_name'])) ?></span>
          <?= e($admin['full_name']) ?>
        </div>
      </div>
    </header>

    <main class="admin-content">
      <?php if ($flash): ?>
        <?php
          $type = in_array($flash['type'], ['success', 'error', 'info', 'warning'], true) ? $flash['type'] : 'info';
          $icon = $flashIcons[$type] ?? 'bi-info-circle-fill';
        ?>
        <div class="admin-alert <?= e($type) ?>" data-autohide>
          <i class="bi <?= e($icon) ?>"></i>
          <div><?= e($flash['message']) ?></div>
          <button type="button" class="btn-close-alert" aria-label="Dismiss">&times;</button>
        </div>
      <?php endif; ?>

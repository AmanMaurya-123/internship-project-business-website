<?php
/**
 * Admin dashboard — key stats, recent enquiries and status breakdown.
 */

declare(strict_types=1);

$pageTitle    = 'Dashboard';
$pageSubtitle = 'Overview of enquiries and recent activity';
$active       = 'dashboard';

require __DIR__ . '/includes/auth.php';

/* ---------- Gather statistics ---------- */
$stats = ['total' => 0, 'new' => 0, 'read' => 0, 'replied' => 0, 'archived' => 0, 'today' => 0];

$res = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'new') AS new_count,
        SUM(status = 'read') AS read_count,
        SUM(status = 'replied') AS replied_count,
        SUM(status = 'archived') AS archived_count,
        SUM(DATE(created_at) = CURDATE()) AS today_count
     FROM enquiries"
);
if ($res) {
    $row = $res->fetch_assoc();
    $stats = [
        'total'    => (int) ($row['total'] ?? 0),
        'new'      => (int) ($row['new_count'] ?? 0),
        'read'     => (int) ($row['read_count'] ?? 0),
        'replied'  => (int) ($row['replied_count'] ?? 0),
        'archived' => (int) ($row['archived_count'] ?? 0),
        'today'    => (int) ($row['today_count'] ?? 0),
    ];
    $res->free();
}

/* ---------- Recent enquiries ---------- */
$recent = [];
$res = $conn->query(
    'SELECT id, name, email, subject, status, created_at
     FROM enquiries ORDER BY created_at DESC, id DESC LIMIT 6'
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $recent[] = $row;
    }
    $res->free();
}

/* ---------- Recent activity ---------- */
$activity = [];
$res = $conn->query(
    "SELECT a.action, a.details, a.created_at, COALESCE(u.full_name, 'System') AS admin_name
     FROM activity_log a LEFT JOIN admin_users u ON u.id = a.admin_id
     ORDER BY a.created_at DESC, a.id DESC LIMIT 6"
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $activity[] = $row;
    }
    $res->free();
}

/* ---------- Breakdown percentages ---------- */
$total = max(1, $stats['total']);
$pct = function (int $n) use ($total): float {
    return round(($n / $total) * 100, 1);
};

require __DIR__ . '/includes/header.php';
?>

<!-- Stats -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-inbox-fill"></i></div>
    <div class="stat-info">
      <div class="stat-value"><?= number_format($stats['total']) ?></div>
      <div class="stat-label">Total Enquiries</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="bi bi-envelope-exclamation-fill"></i></div>
    <div class="stat-info">
      <div class="stat-value"><?= number_format($stats['new']) ?></div>
      <div class="stat-label">Unread / New</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-check2-circle"></i></div>
    <div class="stat-info">
      <div class="stat-value"><?= number_format($stats['replied']) ?></div>
      <div class="stat-label">Replied</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon gray"><i class="bi bi-calendar-check"></i></div>
    <div class="stat-info">
      <div class="stat-value"><?= number_format($stats['today']) ?></div>
      <div class="stat-label">Received Today</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Recent enquiries -->
  <div class="col-xl-8">
    <div class="admin-card h-100">
      <div class="admin-card-header">
        <div>
          <h2>Recent Enquiries</h2>
          <p>The latest messages submitted through the contact form.</p>
        </div>
        <a href="enquiries.php" class="btn-admin btn-admin-outline btn-admin-sm">
          View all <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <?php if (!empty($recent)): ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Name</th>
                <th class="hide-sm">Subject</th>
                <th>Status</th>
                <th class="hide-sm">Received</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recent as $row): ?>
                <tr>
                  <td>
                    <span class="cell-name"><?= e($row['name']) ?></span>
                    <span class="cell-sub"><?= e($row['email']) ?></span>
                  </td>
                  <td class="hide-sm">
                    <?= $row['subject'] !== '' ? e($row['subject']) : '<span class="text-muted-admin">No subject</span>' ?>
                  </td>
                  <td><?= status_badge((string) $row['status']) ?></td>
                  <td class="hide-sm nowrap">
                    <span title="<?= e(format_datetime($row['created_at'])) ?>"><?= e(time_ago($row['created_at'])) ?></span>
                  </td>
                  <td>
                    <div class="row-actions">
                      <a href="enquiry.php?id=<?= (int) $row['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm btn-admin-icon" title="Open">
                        <i class="bi bi-arrow-up-right"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="admin-empty">
          <div class="empty-icon"><i class="bi bi-inbox"></i></div>
          <h3>No enquiries yet</h3>
          <p>New enquiries submitted through the website will appear here.</p>
          <a href="../contact.html" target="_blank" rel="noopener" class="btn-admin btn-admin-primary btn-admin-sm">Open contact form</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Side column -->
  <div class="col-xl-4">
    <div class="admin-card mb-4">
      <div class="admin-card-header">
        <div>
          <h2>Status Breakdown</h2>
          <p>Where enquiries currently stand.</p>
        </div>
      </div>

      <?php if ($stats['total'] > 0): ?>
        <div class="mini-chart">
          <?php if ($stats['new'] > 0): ?><span class="seg-new" style="width:<?= $pct($stats['new']) ?>%"></span><?php endif; ?>
          <?php if ($stats['read'] > 0): ?><span class="seg-read" style="width:<?= $pct($stats['read']) ?>%"></span><?php endif; ?>
          <?php if ($stats['replied'] > 0): ?><span class="seg-replied" style="width:<?= $pct($stats['replied']) ?>%"></span><?php endif; ?>
          <?php if ($stats['archived'] > 0): ?><span class="seg-archived" style="width:<?= $pct($stats['archived']) ?>%"></span><?php endif; ?>
        </div>
        <div class="legend">
          <span><i style="background:#1f5eff"></i> New (<?= $stats['new'] ?>)</span>
          <span><i style="background:#9aa6ba"></i> Read (<?= $stats['read'] ?>)</span>
          <span><i style="background:#17a673"></i> Replied (<?= $stats['replied'] ?>)</span>
          <span><i style="background:#e0a94a"></i> Archived (<?= $stats['archived'] ?>)</span>
        </div>
      <?php else: ?>
        <p class="text-muted-admin mb-0" style="font-size:0.88rem;">No data to display yet.</p>
      <?php endif; ?>
    </div>

    <div class="admin-card">
      <div class="admin-card-header">
        <div>
          <h2>Recent Activity</h2>
          <p>Latest actions in the panel.</p>
        </div>
        <a href="activity.php" class="btn-admin btn-admin-ghost btn-admin-sm">All</a>
      </div>

      <?php if (!empty($activity)): ?>
        <ul class="detail-list">
          <?php foreach ($activity as $item): ?>
            <li style="align-items:flex-start;">
              <div class="activity-icon" style="width:34px;height:34px;font-size:0.9rem;"><i class="bi bi-activity"></i></div>
              <div>
                <div style="font-weight:600;font-size:0.86rem;color:#1c1f26;"><?= e($item['action']) ?></div>
                <div class="cell-sub"><?= e($item['admin_name']) ?> &middot; <?= e(time_ago($item['created_at'])) ?></div>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="text-muted-admin mb-0" style="font-size:0.88rem;">No activity recorded yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

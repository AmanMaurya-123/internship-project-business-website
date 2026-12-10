<?php
/**
 * Activity log — audit trail of admin actions.
 */

declare(strict_types=1);

$pageTitle    = 'Activity Log';
$pageSubtitle = 'A record of actions taken in the admin panel';
$active       = 'activity';

require __DIR__ . '/includes/auth.php';

$perPage = 20;
$page    = max(1, (int) ($_GET['page'] ?? 1));

$total = 0;
$res = $conn->query('SELECT COUNT(*) AS total FROM activity_log');
if ($res) {
    $total = (int) ($res->fetch_assoc()['total'] ?? 0);
    $res->free();
}

$totalPages = max(1, (int) ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$rows = [];
$stmt = $conn->prepare(
    "SELECT a.id, a.action, a.details, a.created_at, COALESCE(u.full_name, 'System') AS admin_name
     FROM activity_log a
     LEFT JOIN admin_users u ON u.id = a.admin_id
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT ? OFFSET ?"
);
$stmt->bind_param('ii', $perPage, $offset);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

require __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Panel Activity</h2>
      <p><?= number_format($total) ?> logged action<?= $total === 1 ? '' : 's' ?>, newest first.</p>
    </div>
    <a href="dashboard.php" class="btn-admin btn-admin-outline btn-admin-sm"><i class="bi bi-grid-1x2"></i> Dashboard</a>
  </div>

  <?php if (!empty($rows)): ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Action</th>
            <th class="hide-sm">Details</th>
            <th class="hide-sm">Admin</th>
            <th>When</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div class="activity-icon"><i class="bi bi-activity"></i></div>
                  <span class="cell-name"><?= e($row['action']) ?></span>
                </div>
              </td>
              <td class="hide-sm" style="color:#5b6474;"><?= $row['details'] !== null && $row['details'] !== '' ? e($row['details']) : '<span class="text-muted-admin">—</span>' ?></td>
              <td class="hide-sm"><?= e($row['admin_name']) ?></td>
              <td class="nowrap">
                <?= e(time_ago($row['created_at'])) ?>
                <span class="cell-sub"><?= e(format_datetime($row['created_at'], 'd M Y, h:i A')) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="admin-pagination" aria-label="Activity pagination">
        <a class="page-link-admin <?= $page <= 1 ? 'disabled' : '' ?>" href="activity.php?page=<?= $page - 1 ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
          <a class="page-link-admin <?= $p === $page ? 'active' : '' ?>" href="activity.php?page=<?= $p ?>"><?= $p ?></a>
        <?php endfor; ?>
        <a class="page-link-admin <?= $page >= $totalPages ? 'disabled' : '' ?>" href="activity.php?page=<?= $page + 1 ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
      </nav>
    <?php endif; ?>
  <?php else: ?>
    <div class="admin-empty">
      <div class="empty-icon"><i class="bi bi-clock-history"></i></div>
      <h3>No activity yet</h3>
      <p>Logins, status changes and deletions will be recorded here.</p>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Enquiries list — search, filter by status, pagination and bulk actions.
 */

declare(strict_types=1);

$pageTitle    = 'Enquiries';
$pageSubtitle = 'Review and manage messages from the contact form';
$active       = 'enquiries';

require __DIR__ . '/includes/auth.php';

/* ---------- Filters ---------- */
$allowedStatuses = ['all', 'new', 'read', 'replied', 'archived'];
$statusFilter = (string) ($_GET['status'] ?? 'all');
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$q    = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = ADMIN_PER_PAGE;

/* ---------- Status counts (for tabs) ---------- */
$statusCounts = ['all' => 0, 'new' => 0, 'read' => 0, 'replied' => 0, 'archived' => 0];
$res = $conn->query('SELECT status, COUNT(*) AS total FROM enquiries GROUP BY status');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $key = (string) $row['status'];
        if (isset($statusCounts[$key])) {
            $statusCounts[$key] = (int) $row['total'];
        }
        $statusCounts['all'] += (int) $row['total'];
    }
    $res->free();
}

/* ---------- Build WHERE clause ---------- */
$where  = [];
$types  = '';
$params = [];

if ($statusFilter !== 'all') {
    $where[] = 'status = ?';
    $types  .= 's';
    $params[] = $statusFilter;
}

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)';
    $types  .= 'sssss';
    for ($i = 0; $i < 5; $i++) {
        $params[] = $like;
    }
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* ---------- Total matching rows ---------- */
$filteredTotal = 0;
$countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM enquiries ' . $whereSql);
if ($countStmt === false) {
    die('Query error: ' . e($conn->error));
}
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countRow = $countStmt->get_result()->fetch_assoc();
$filteredTotal = (int) ($countRow['total'] ?? 0);
$countStmt->close();

$totalPages = max(1, (int) ceil($filteredTotal / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

/* ---------- Fetch page of enquiries ---------- */
$rows = [];
$dataStmt = $conn->prepare(
    'SELECT id, name, email, phone, subject, message, status, created_at
     FROM enquiries ' . $whereSql . '
     ORDER BY created_at DESC, id DESC
     LIMIT ? OFFSET ?'
);
if ($dataStmt === false) {
    die('Query error: ' . e($conn->error));
}
$dataTypes  = $types . 'ii';
$dataParams = $params;
$dataParams[] = $perPage;
$dataParams[] = $offset;
$dataStmt->bind_param($dataTypes, ...$dataParams);
$dataStmt->execute();
$dataRes = $dataStmt->get_result();
while ($row = $dataRes->fetch_assoc()) {
    $rows[] = $row;
}
$dataStmt->close();

/* ---------- Helpers for links ---------- */
function enquiries_url(array $overrides = []): string
{
    $params = array_merge([
        'status' => $_GET['status'] ?? 'all',
        'q'      => $_GET['q'] ?? '',
        'page'   => $_GET['page'] ?? 1,
    ], $overrides);

    // Drop empty/default values to keep URLs tidy.
    if (($params['status'] ?? '') === 'all') unset($params['status']);
    if (($params['q'] ?? '') === '') unset($params['q']);
    if ((int) ($params['page'] ?? 1) <= 1) unset($params['page']);

    $qs = http_build_query($params);
    return 'enquiries.php' . ($qs ? '?' . $qs : '');
}

$currentUrl = enquiries_url();

require __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
  <div class="admin-toolbar">
    <div class="filter-tabs">
      <?php foreach ($allowedStatuses as $status): ?>
        <a class="filter-tab <?= $statusFilter === $status ? 'active' : '' ?>"
           href="<?= e(enquiries_url(['status' => $status, 'page' => 1])) ?>">
          <?= $status === 'all' ? 'All' : e(status_label($status)) ?>
          <span class="count"><?= (int) $statusCounts[$status] ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <form class="search-box" method="get" action="enquiries.php" role="search">
      <i class="bi bi-search"></i>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone or subject..." aria-label="Search enquiries">
      <?php if ($statusFilter !== 'all'): ?>
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <?php endif; ?>
    </form>
  </div>

  <!-- Bulk actions form (checkboxes associate via the form attribute) -->
  <form id="bulkForm" method="post" action="actions.php">
    <?= csrf_field() ?>
    <input type="hidden" name="redirect" value="<?= e($currentUrl) ?>">
  </form>

  <div class="bulk-bar" id="bulkBar">
    <span class="bulk-count" id="bulkCount">0 selected</span>
    <div class="bulk-actions">
      <button type="submit" form="bulkForm" name="bulk_action" value="read" class="btn-admin btn-admin-outline btn-admin-sm">
        <i class="bi bi-check2"></i> Mark read
      </button>
      <button type="submit" form="bulkForm" name="bulk_action" value="replied" class="btn-admin btn-admin-success btn-admin-sm">
        <i class="bi bi-reply"></i> Mark replied
      </button>
      <button type="submit" form="bulkForm" name="bulk_action" value="archived" class="btn-admin btn-admin-outline btn-admin-sm">
        <i class="bi bi-archive"></i> Archive
      </button>
      <button type="submit" form="bulkForm" name="bulk_action" value="delete" class="btn-admin btn-admin-danger btn-admin-sm"
              data-confirm-click="Delete the selected enquiries? This action cannot be undone.">
        <i class="bi bi-trash3"></i> Delete
      </button>
    </div>
  </div>

  <div class="admin-card-header" style="margin-bottom:14px;">
    <div>
      <h2><?= $statusFilter === 'all' ? 'All Enquiries' : e(status_label($statusFilter)) . ' Enquiries' ?></h2>
      <p>
        <?php if ($q !== ''): ?>
          <?= number_format($filteredTotal) ?> result<?= $filteredTotal === 1 ? '' : 's' ?> for &ldquo;<?= e($q) ?>&rdquo;
        <?php else: ?>
          <?= number_format($filteredTotal) ?> total
        <?php endif; ?>
      </p>
    </div>
    <div class="d-flex-gap">
      <?php if ($q !== '' || $statusFilter !== 'all'): ?>
        <a href="enquiries.php" class="btn-admin btn-admin-ghost btn-admin-sm"><i class="bi bi-x-circle"></i> Clear filters</a>
      <?php endif; ?>
      <a href="../contact.html" target="_blank" rel="noopener" class="btn-admin btn-admin-outline btn-admin-sm">
        <i class="bi bi-box-arrow-up-right"></i> Contact form
      </a>
    </div>
  </div>

  <?php if (!empty($rows)): ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:42px;">
              <input type="checkbox" id="selectAll" aria-label="Select all enquiries">
            </th>
            <th>From</th>
            <th class="hide-sm">Subject</th>
            <th>Status</th>
            <th class="hide-sm">Received</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td>
                <input type="checkbox" class="row-check" name="ids[]" value="<?= (int) $row['id'] ?>" form="bulkForm" aria-label="Select enquiry #<?= (int) $row['id'] ?>">
              </td>
              <td>
                <a href="enquiry.php?id=<?= (int) $row['id'] ?>" class="cell-name" style="color:inherit;">
                  <?= e($row['name']) ?>
                </a>
                <span class="cell-sub"><?= e($row['email']) ?></span>
                <span class="cell-sub hide-sm"><?= e($row['phone']) ?></span>
              </td>
              <td class="hide-sm">
                <?php if ($row['subject'] !== ''): ?>
                  <?= e($row['subject']) ?>
                <?php else: ?>
                  <span class="text-muted-admin">No subject</span>
                <?php endif; ?>
                <span class="cell-sub cell-msg"><?= e(mb_strimwidth((string) $row['message'], 0, 90, '…')) ?></span>
              </td>
              <td><?= status_badge((string) $row['status']) ?></td>
              <td class="hide-sm nowrap">
                <span title="<?= e(format_datetime($row['created_at'])) ?>"><?= e(time_ago($row['created_at'])) ?></span>
                <span class="cell-sub"><?= e(format_datetime($row['created_at'], 'd M Y')) ?></span>
              </td>
              <td>
                <div class="row-actions">
                  <a href="enquiry.php?id=<?= (int) $row['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm btn-admin-icon" title="Open enquiry">
                    <i class="bi bi-eye"></i>
                  </a>
                  <?php if ($row['status'] !== 'replied'): ?>
                    <form method="post" action="actions.php" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                      <input type="hidden" name="status" value="replied">
                      <input type="hidden" name="redirect" value="<?= e($currentUrl) ?>">
                      <button type="submit" class="btn-admin btn-admin-success btn-admin-sm btn-admin-icon" title="Mark as replied">
                        <i class="bi bi-reply"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="actions.php" data-confirm="Delete this enquiry from <?= e($row['name']) ?>? This cannot be undone." class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete_id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="redirect" value="<?= e($currentUrl) ?>">
                    <button type="submit" class="btn-admin btn-admin-danger btn-admin-sm btn-admin-icon" title="Delete enquiry">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="admin-pagination" aria-label="Enquiries pagination">
        <a class="page-link-admin <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e(enquiries_url(['page' => $page - 1])) ?>" aria-label="Previous page">
          <i class="bi bi-chevron-left"></i>
        </a>

        <?php
          $start = max(1, $page - 2);
          $end   = min($totalPages, $page + 2);
          if ($start > 1) {
              echo '<a class="page-link-admin" href="' . e(enquiries_url(['page' => 1])) . '">1</a>';
              if ($start > 2) echo '<span class="page-link-admin disabled">…</span>';
          }
          for ($p = $start; $p <= $end; $p++) {
              echo '<a class="page-link-admin ' . ($p === $page ? 'active' : '') . '" href="' . e(enquiries_url(['page' => $p])) . '">' . $p . '</a>';
          }
          if ($end < $totalPages) {
              if ($end < $totalPages - 1) echo '<span class="page-link-admin disabled">…</span>';
              echo '<a class="page-link-admin" href="' . e(enquiries_url(['page' => $totalPages])) . '">' . $totalPages . '</a>';
          }
        ?>

        <a class="page-link-admin <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= e(enquiries_url(['page' => $page + 1])) ?>" aria-label="Next page">
          <i class="bi bi-chevron-right"></i>
        </a>
      </nav>
    <?php endif; ?>

  <?php else: ?>
    <div class="admin-empty">
      <div class="empty-icon"><i class="bi bi-inbox"></i></div>
      <h3><?= $q !== '' ? 'No matching enquiries' : 'No enquiries yet' ?></h3>
      <p>
        <?php if ($q !== ''): ?>
          Try a different search term or clear the filters.
        <?php elseif ($statusFilter !== 'all'): ?>
          There are no enquiries with this status.
        <?php else: ?>
          Messages submitted through the contact form will appear here.
        <?php endif; ?>
      </p>
      <?php if ($q !== '' || $statusFilter !== 'all'): ?>
        <a href="enquiries.php" class="btn-admin btn-admin-primary btn-admin-sm">View all enquiries</a>
      <?php else: ?>
        <a href="../contact.html" target="_blank" rel="noopener" class="btn-admin btn-admin-primary btn-admin-sm">Open contact form</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Enquiry detail — full message, contact info, status workflow and reply.
 */

declare(strict_types=1);

$pageTitle    = 'Enquiry Details';
$pageSubtitle = 'Read the message and take action';
$active       = 'enquiries';

require __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('error', 'Invalid enquiry reference.');
    redirect('enquiries.php');
}

$stmt = $conn->prepare(
    'SELECT id, name, email, phone, subject, message, status, ip_address, created_at, updated_at
     FROM enquiries WHERE id = ? LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$enquiry = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$enquiry) {
    flash_set('warning', 'That enquiry could not be found.');
    redirect('enquiries.php');
}

$detailUrl = 'enquiry.php?id=' . (int) $enquiry['id'];

/* Automatically mark a brand-new enquiry as read when it is opened. */
if ($enquiry['status'] === 'new') {
    $readStatus = 'read';
    $up = $conn->prepare('UPDATE enquiries SET status = ? WHERE id = ?');
    $up->bind_param('si', $readStatus, $id);
    $up->execute();
    $up->close();

    $enquiry['status'] = 'read';
    log_activity($conn, 'Opened enquiry', 'Enquiry #' . $id . ' from ' . $enquiry['name'] . ' was marked as read.');
}

/* Build a pre-filled reply email. */
$replySubject = 'Re: ' . ($enquiry['subject'] !== '' ? $enquiry['subject'] : 'Website Enquiry');
$replyBody = "Hello " . $enquiry['name'] . ",\n\n"
    . "Thank you for contacting " . SITE_NAME . ". We have received your enquiry and will get back to you shortly.\n\n"
    . "----- Your original message -----\n"
    . $enquiry['message'] . "\n\n"
    . "Best regards,\n"
    . "Aman Maurya\n" . SITE_NAME . "\n+91 98765 43210";
$mailto = 'mailto:' . rawurlencode($enquiry['email'])
    . '?subject=' . rawurlencode($replySubject)
    . '&body=' . rawurlencode($replyBody);

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex-gap" style="margin-bottom:18px;">
  <a href="enquiries.php" class="btn-admin btn-admin-outline btn-admin-sm">
    <i class="bi bi-arrow-left"></i> Back to enquiries
  </a>
  <a href="enquiries.php?status=<?= e((string) $enquiry['status']) ?>" class="btn-admin btn-admin-ghost btn-admin-sm">
    View all <?= e(strtolower(status_label((string) $enquiry['status']))) ?>
  </a>
</div>

<div class="row g-4">
  <!-- Message -->
  <div class="col-xl-8">
    <div class="admin-card">
      <div class="admin-card-header">
        <div>
          <h2 style="font-size:1.3rem;margin-bottom:4px;"><?= e($enquiry['name']) ?></h2>
          <p style="font-size:0.9rem;"><?= e($enquiry['subject'] !== '' ? $enquiry['subject'] : 'Website Enquiry') ?></p>
        </div>
        <?= status_badge((string) $enquiry['status']) ?>
      </div>

      <ul class="detail-list" style="margin-bottom:22px;">
        <li>
          <span class="k">From</span>
          <span class="v"><?= e($enquiry['name']) ?></span>
        </li>
        <li>
          <span class="k">Email</span>
          <span class="v"><a href="mailto:<?= e($enquiry['email']) ?>"><?= e($enquiry['email']) ?></a></span>
        </li>
        <li>
          <span class="k">Phone</span>
          <span class="v"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $enquiry['phone'])) ?>"><?= e($enquiry['phone']) ?></a></span>
        </li>
        <li>
          <span class="k">Received</span>
          <span class="v"><?= e(format_datetime($enquiry['created_at'], 'd M Y, h:i A')) ?> <span class="timeline-meta">(<?= e(time_ago($enquiry['created_at'])) ?>)</span></span>
        </li>
      </ul>

      <h3 style="font-size:1rem;margin-bottom:10px;">Message</h3>
      <div class="enquiry-message"><?= e($enquiry['message']) ?></div>
    </div>
  </div>

  <!-- Actions -->
  <div class="col-xl-4">
    <div class="admin-card mb-4">
      <div class="admin-card-header">
        <div><h2>Actions</h2><p>Respond and update the status.</p></div>
      </div>

      <a href="<?= e($mailto) ?>" class="btn-admin btn-admin-primary w-100" style="margin-bottom:16px;">
        <i class="bi bi-reply-fill"></i> Reply by email
      </a>

      <div class="detail-actions">
        <?php if ($enquiry['status'] !== 'read'): ?>
          <form method="post" action="actions.php" class="w-100">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $enquiry['id'] ?>">
            <input type="hidden" name="status" value="read">
            <input type="hidden" name="redirect" value="<?= e($detailUrl) ?>">
            <button type="submit" class="btn-admin btn-admin-outline w-100">
              <i class="bi bi-check2"></i> Mark as read
            </button>
          </form>
        <?php endif; ?>

        <?php if ($enquiry['status'] !== 'replied'): ?>
          <form method="post" action="actions.php" class="w-100">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $enquiry['id'] ?>">
            <input type="hidden" name="status" value="replied">
            <input type="hidden" name="redirect" value="<?= e($detailUrl) ?>">
            <button type="submit" class="btn-admin btn-admin-success w-100">
              <i class="bi bi-reply"></i> Mark as replied
            </button>
          </form>
        <?php endif; ?>

        <?php if ($enquiry['status'] !== 'archived'): ?>
          <form method="post" action="actions.php" class="w-100">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $enquiry['id'] ?>">
            <input type="hidden" name="status" value="archived">
            <input type="hidden" name="redirect" value="<?= e($detailUrl) ?>">
            <button type="submit" class="btn-admin btn-admin-outline w-100">
              <i class="bi bi-archive"></i> Archive
            </button>
          </form>
        <?php endif; ?>

        <form method="post" action="actions.php" class="w-100" data-confirm="Delete this enquiry permanently? This action cannot be undone.">
          <?= csrf_field() ?>
          <input type="hidden" name="delete_id" value="<?= (int) $enquiry['id'] ?>">
          <input type="hidden" name="redirect" value="enquiries.php">
          <button type="submit" class="btn-admin btn-admin-danger w-100">
            <i class="bi bi-trash3"></i> Delete enquiry
          </button>
        </form>
      </div>
    </div>

    <div class="admin-card">
      <div class="admin-card-header">
        <div><h2>Details</h2><p>Reference information.</p></div>
      </div>
      <ul class="detail-list">
        <li><span class="k">Enquiry ID</span><span class="v">#<?= (int) $enquiry['id'] ?></span></li>
        <li><span class="k">Status</span><span class="v"><?= status_badge((string) $enquiry['status']) ?></span></li>
        <li><span class="k">Received</span><span class="v"><?= e(format_datetime($enquiry['created_at'], 'd M Y')) ?></span></li>
        <li><span class="k">Updated</span><span class="v"><?= e(format_datetime($enquiry['updated_at'], 'd M Y, h:i A')) ?></span></li>
        <li><span class="k">IP address</span><span class="v"><?= $enquiry['ip_address'] ? e($enquiry['ip_address']) : '—' ?></span></li>
      </ul>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

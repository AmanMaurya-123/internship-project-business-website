<?php
/**
 * Admin action handler
 * ---------------------------------------------------------------------------
 * Handles single/bulk status changes and deletions. POST only, CSRF checked.
 * Every action is written to the activity log.
 */

declare(strict_types=1);

require_once __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/functions.php';
require_once __DIR__ . '/../php/db_connect.php';

app_session_start();
require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('enquiries.php');
}

require_csrf();

/**
 * Only allow redirects back to known admin pages.
 */
function admin_redirect_target(?string $value): string
{
    $value = (string) $value;
    if (preg_match('/^(enquiries|enquiry|dashboard|activity|settings)\.php(\?[A-Za-z0-9_%\-&=\.\+]*)?$/', $value)) {
        return $value;
    }
    return 'enquiries.php';
}

$redirect    = admin_redirect_target($_POST['redirect'] ?? null);
$validStatus = ['new', 'read', 'replied', 'archived'];

/**
 * Fetch an enquiry's display name for logging.
 */
function enquiry_name(mysqli $conn, int $id): string
{
    $stmt = $conn->prepare('SELECT name FROM enquiries WHERE id = ? LIMIT 1');
    if ($stmt === false) {
        return '';
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (string) $row['name'] : '';
}

/* -------------------------------------------------------------------------- */
/*  Bulk actions                                                              */
/* -------------------------------------------------------------------------- */
if (isset($_POST['bulk_action'])) {
    $bulkAction = (string) $_POST['bulk_action'];
    $rawIds     = (array) ($_POST['ids'] ?? []);
    $ids        = array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn (int $v): bool => $v > 0)));

    if (empty($ids)) {
        flash_set('warning', 'Please select at least one enquiry first.');
        redirect($redirect);
    }

    if ($bulkAction === 'delete') {
        $stmt = $conn->prepare('DELETE FROM enquiries WHERE id = ?');
        $done = 0;
        if ($stmt !== false) {
            foreach ($ids as $id) {
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $done += $stmt->affected_rows;
            }
            $stmt->close();
        }
        log_activity($conn, 'Bulk delete', $done . ' enquiry(s) deleted. IDs: ' . implode(', ', $ids));
        flash_set($done > 0 ? 'success' : 'warning', $done > 0 ? $done . ' enquir' . ($done === 1 ? 'y' : 'ies') . ' deleted.' : 'No enquiries were deleted.');
        redirect($redirect);
    }

    if (in_array($bulkAction, $validStatus, true)) {
        $status = $bulkAction;
        $stmt   = $conn->prepare('UPDATE enquiries SET status = ? WHERE id = ?');
        $done   = 0;
        if ($stmt !== false) {
            foreach ($ids as $id) {
                $stmt->bind_param('si', $status, $id);
                $stmt->execute();
                $done += $stmt->affected_rows;
            }
            $stmt->close();
        }
        log_activity($conn, 'Bulk status update', $done . ' enquiry(s) set to "' . status_label($status) . '". IDs: ' . implode(', ', $ids));
        flash_set('success', $done . ' enquir' . ($done === 1 ? 'y' : 'ies') . ' marked as ' . strtolower(status_label($status)) . '.');
        redirect($redirect);
    }

    flash_set('error', 'Unknown bulk action.');
    redirect($redirect);
}

/* -------------------------------------------------------------------------- */
/*  Single delete                                                             */
/* -------------------------------------------------------------------------- */
if (isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id'];

    if ($id <= 0) {
        flash_set('error', 'Invalid enquiry.');
        redirect($redirect);
    }

    $name = enquiry_name($conn, $id);
    $stmt = $conn->prepare('DELETE FROM enquiries WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    if ($deleted > 0) {
        log_activity($conn, 'Delete enquiry', 'Deleted enquiry #' . $id . ($name !== '' ? ' from ' . $name : ''));
        flash_set('success', 'Enquiry' . ($name !== '' ? ' from ' . $name : '') . ' was deleted.');
    } else {
        flash_set('warning', 'That enquiry no longer exists.');
    }

    redirect($redirect);
}

/* -------------------------------------------------------------------------- */
/*  Single status update                                                      */
/* -------------------------------------------------------------------------- */
if (isset($_POST['id'], $_POST['status'])) {
    $id     = (int) $_POST['id'];
    $status = (string) $_POST['status'];

    if ($id <= 0 || !in_array($status, $validStatus, true)) {
        flash_set('error', 'Invalid request.');
        redirect($redirect);
    }

    $name = enquiry_name($conn, $id);
    $stmt = $conn->prepare('UPDATE enquiries SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    $updated = $stmt->affected_rows;
    $stmt->close();

    if ($name !== '') {
        log_activity($conn, 'Update status', 'Enquiry #' . $id . ' (' . $name . ') set to "' . status_label($status) . '"');
        flash_set('success', 'Enquiry' . ($name !== '' ? ' from ' . $name : '') . ' marked as ' . strtolower(status_label($status)) . '.');
    } else {
        flash_set('warning', 'That enquiry no longer exists.');
    }

    redirect($redirect);
}

/* -------------------------------------------------------------------------- */
flash_set('error', 'No action was performed.');
redirect($redirect);

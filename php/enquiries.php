<?php
/**
 * Legacy enquiries URL.
 *
 * The old flat admin listing has been replaced by a full, protected admin
 * panel. This page simply forwards visitors to it (login is required there).
 */

declare(strict_types=1);

header('Location: ../admin/enquiries.php');
exit;


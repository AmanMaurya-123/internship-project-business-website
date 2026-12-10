<?php
/**
 * Contact Form Handler
 * ---------------------------------------------------------------------------
 * Validates the enquiry server-side and stores it in MySQL using a prepared
 * statement. Supports two response modes:
 *   - AJAX  -> returns JSON so the contact page can show inline feedback
 *   - POST  -> renders a styled confirmation / error page (no-JS fallback)
 */

declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../contact.html');
    exit;
}

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/functions.php';

/* ---------- Detect an AJAX / JSON request ---------- */
$accept  = $_SERVER['HTTP_ACCEPT'] ?? '';
$isAjax  = (($_POST['ajax'] ?? '') === '1')
    || (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
    || (stripos($accept, 'application/json') !== false);

/**
 * Send a JSON response and stop.
 */
function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

/* ---------- Collect + trim input ---------- */
$fields = [
    'name'    => trim((string) ($_POST['name'] ?? '')),
    'email'   => trim((string) ($_POST['email'] ?? '')),
    'phone'   => trim((string) ($_POST['phone'] ?? '')),
    'subject' => trim((string) ($_POST['subject'] ?? '')),
    'message' => trim((string) ($_POST['message'] ?? '')),
];

// Honeypot: hidden field that real users never fill in.
$honeypot = trim((string) ($_POST['website'] ?? ''));

/* ---------- Validate ---------- */
$errors = [];

if ($fields['name'] === '') {
    $errors['name'] = 'Please enter your full name.';
} elseif (!preg_match("/^[A-Za-z\s.'-]{2,60}$/u", $fields['name'])) {
    $errors['name'] = 'Name should contain letters only (2-60 characters).';
}

if ($fields['email'] === '') {
    $errors['email'] = 'Please enter your email address.';
} elseif (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address (e.g. name@example.com).';
} elseif (strlen($fields['email']) > 150) {
    $errors['email'] = 'Email address is too long.';
}

if ($fields['phone'] === '') {
    $errors['phone'] = 'Please enter your phone number.';
} elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $fields['phone'])) {
    $errors['phone'] = 'Please enter a valid phone number (7-20 digits).';
}

if (mb_strlen($fields['subject']) > 150) {
    $errors['subject'] = 'Subject must be 150 characters or fewer.';
}

if ($fields['message'] === '') {
    $errors['message'] = 'Please enter your message.';
} elseif (mb_strlen($fields['message']) < 10) {
    $errors['message'] = 'Message should be at least 10 characters long.';
} elseif (mb_strlen($fields['message']) > 5000) {
    $errors['message'] = 'Message is too long (maximum 5000 characters).';
}

if ($fields['subject'] === '') {
    $fields['subject'] = 'Website Enquiry';
}

/* ---------- Bot trap ---------- */
// Pretend everything is fine for bots, but never store the submission.
if ($honeypot !== '') {
    if ($isAjax) {
        json_response(['ok' => true, 'message' => 'Thank you! Your enquiry has been received.']);
    }
    $saved = true;
    $errors = [];
    // Fall through to render the success page without a database insert.
    $botTrapped = true;
} else {
    $botTrapped = false;
}

/* ---------- Validation errors ---------- */
if (!empty($errors)) {
    if ($isAjax) {
        json_response([
            'ok'     => false,
            'errors' => $errors,
            'message' => 'Please fix the highlighted fields before submitting.',
        ], 422);
    }

    $name = $fields['name'];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Enquiry Status | <?= e(SITE_NAME) ?></title>
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
      <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
      <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
          <a class="navbar-brand" href="../index.html"><?= e(SITE_BRAND_MAIN) ?><span><?= e(SITE_BRAND_ACCENT) ?></span></a>
        </div>
      </nav>
      <section class="section-padding" style="min-height:70vh;display:flex;align-items:center;">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-lg-7">
              <div class="contact-form-card text-center">
                <div style="font-size:3rem;margin-bottom:10px;">&#9888;</div>
                <h2 style="margin-bottom:16px;">Please Check Your Details</h2>
                <div class="form-feedback error" style="display:block;text-align:left;">
                  <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $error): ?>
                      <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <p style="color:#666;margin-top:18px;">Your enquiry was not saved. Please go back and correct the form.</p>
                <a href="../contact.html" class="btn-primary-custom" style="margin-top:10px;">Back to Contact Form</a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </body>
    </html>
    <?php
    exit;
}

/* ---------- Store the enquiry ---------- */
$saved = true;
if (!$botTrapped) {
    $status = 'new';
    $ip     = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    $stmt = $conn->prepare(
        'INSERT INTO enquiries (name, email, phone, subject, message, status, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    if ($stmt === false) {
        $saved = false;
        $dbError = $conn->error;
    } else {
        $stmt->bind_param(
            'sssssss',
            $fields['name'],
            $fields['email'],
            $fields['phone'],
            $fields['subject'],
            $fields['message'],
            $status,
            $ip
        );
        $saved = $stmt->execute();
        if (!$saved) {
            $dbError = $stmt->error;
        }
        $stmt->close();
    }
}

/* ---------- AJAX response ---------- */
if ($isAjax) {
    if ($saved) {
        json_response([
            'ok'      => true,
            'message' => 'Thank you, ' . $fields['name'] . '! Your enquiry has been received. We will get back to you soon.',
        ]);
    }
    json_response([
        'ok'      => false,
        'message' => 'We could not save your enquiry right now. Please try again in a moment.',
    ], 500);
}

/* ---------- No-JS fallback page ---------- */
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Enquiry Status | <?= e(SITE_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
      <a class="navbar-brand" href="../index.html"><?= e(SITE_BRAND_MAIN) ?><span><?= e(SITE_BRAND_ACCENT) ?></span></a>
    </div>
  </nav>

  <section class="section-padding" style="min-height:70vh;display:flex;align-items:center;">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-7">
          <div class="contact-form-card text-center">
            <?php if ($saved): ?>
              <div style="font-size:3rem;margin-bottom:10px;color:#28a745;">&#10004;</div>
              <h2 style="margin-bottom:16px;">Enquiry Submitted Successfully</h2>
              <p style="color:#555;font-size:1.05rem;">Thank you, <strong><?= e($fields['name']) ?></strong>. Your message has been received and saved. We&apos;ll get back to you soon.</p>
              <div style="margin-top:28px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="../index.html" class="btn-primary-custom">Back to Home</a>
                <a href="../contact.html" class="btn-outline-custom">Send Another Message</a>
              </div>
            <?php else: ?>
              <div style="font-size:3rem;margin-bottom:10px;">&#10060;</div>
              <h2 style="margin-bottom:16px;">Something Went Wrong</h2>
              <p style="color:#555;">We couldn&apos;t save your enquiry right now. Please try again later.</p>
              <a href="../contact.html" class="btn-primary-custom" style="margin-top:10px;">Back to Contact Form</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div class="container">
      <div class="footer-bottom" style="margin-top:0;border-top:0;">
        <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved. | Developed by Aman Maurya</p>
      </div>
    </div>
  </footer>
</body>
</html>

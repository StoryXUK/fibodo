<?php
declare(strict_types=1);
require_once __DIR__ . '/lead-delivery.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$types = ['Book a demo', 'Operator enquiry', 'Partner enquiry', 'Public sector enquiry', 'General enquiry'];
$type = fibodo_input($_POST, 'enquiry_type', 80);
$first = fibodo_input($_POST, 'first_name', 120);
$last = fibodo_input($_POST, 'last_name', 120);
$email = fibodo_input($_POST, 'email', 254);
$phone = fibodo_input($_POST, 'phone', 40, false);
$message = fibodo_input($_POST, 'message', 4000, false, true);
$status = 422;
$heading = 'Please check your details';
$notice = 'Please provide your name, a valid email address and a valid enquiry type.';
if ($type !== null && in_array($type, $types, true) && $first !== null && $last !== null &&
    $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone !== null && $message !== null) {
    $body = "Enquiry type: $type\nFirst name: $first\nLast name: $last\nEmail: $email\nPhone: $phone\n\nMessage:\n$message\n";
    $headers = "From: fibodo <noreply@fibodo.com>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    $result = fibodo_mail_then_sheet('contact@fibodo.com', 'fibodo contact enquiry', $body, $headers, [
        'sourcePage' => 'https://fibodo.com/contact-us.html',
        'formType' => 'Contact enquiry',
        'firstName' => $first,
        'lastName' => $last,
        'email' => $email,
        'phone' => $phone,
        'enquiryType' => $type,
        'message' => $message,
        'consentDetails' => '',
    ]);
    if ($result === 'ok') {
        $status = 200;
        $heading = 'Thank you';
        $notice = 'Your message has been received.';
    } elseif ($result === 'sheet_unconfirmed') {
        $status = 502;
        $heading = 'We could not confirm your enquiry';
        $notice = 'Your message was accepted for email, but we could not confirm that it was saved. Please do not resubmit; contact us if you need help.';
    } else {
        $status = $result === 'unavailable' ? 503 : 502;
        $heading = 'Your enquiry could not be sent';
        $notice = 'Please try again later or email contact@fibodo.com directly.';
    }
}
http_response_code($status);
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en-GB">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact fibodo</title>
  <link rel="stylesheet" href="fibodo-brand.css">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div data-root="./" id="core-navigation"></div>
<main id="main" class="wrap block">
  <h1><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
  <p role="status"><?= htmlspecialchars($notice, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
  <p><a href="contact-us.html">Back to contact</a></p>
</main>
<footer data-site-footer></footer>
<script src="navigation.js"></script>
</body>
</html>

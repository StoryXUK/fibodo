<?php
declare(strict_types=1);
require_once __DIR__ . '/contact-enquiry-handler.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

[$status, $heading, $notice] = fibodo_handle_contact($_POST);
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

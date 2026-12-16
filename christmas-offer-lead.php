<?php
declare(strict_types=1);

$offers = [
    'core' => 'https://web.fibodo.com/signup/information/?app=c2&p=2026-christmas-offer',
    'galaxy' => 'https://web.fibodo.com/signup/information/?app=g2&p=galaxy-2026-christmas-offer',
];
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$offer = $method === 'POST' ? ($_POST['offer'] ?? '') : ($_GET['offer'] ?? '');
if (!is_string($offer) || !isset($offers[$offer])) {
    http_response_code(400);
    exit('Invalid offer.');
}
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$fields = ['name' => '', 'business' => '', 'email' => '', 'phone' => ''];
$error = '';
if ($method === 'POST') {
    foreach ($fields as $key => $_) {
        $value = $_POST[$key] ?? '';
        $fields[$key] = is_string($value) ? trim($value) : '';
    }
    $valid = true;
    foreach ($fields as $key => $value) {
        $limit = $key === 'email' ? 254 : ($key === 'phone' ? 40 : 120);
        if ($value === '' || strlen($value) > $limit || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            $valid = false;
        }
    }
    if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $valid = false;
    }
    if (!$valid) {
        http_response_code(422);
        $error = 'Please provide a valid name, business, email and phone number.';
    } else {
        $recipient = 'matt.ibbs@fibodo.com';
        $subject = strtoupper($offer) . ' Christmas offer enquiry';
        $body = "Christmas offer: " . strtoupper($offer) . "\n\nName: {$fields['name']}\nBusiness: {$fields['business']}\nEmail: {$fields['email']}\nPhone: {$fields['phone']}\n";
        $headers = "From: fibodo <noreply@fibodo.com>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        if (!function_exists('mail')) {
            error_log('Christmas offer lead email: PHP mail() is unavailable.');
            http_response_code(503);
            $error = 'Sorry, we cannot send your enquiry right now. Please try again later.';
        } else {
            try {
                $sent = mail($recipient, $subject, $body, $headers);
            } catch (\Throwable $exception) {
                error_log('Christmas offer lead email failed: ' . $exception->getMessage());
                $sent = false;
            }
            if ($sent) {
                header('Location: ' . $offers[$offer], true, 303);
                exit;
            }
            error_log('Christmas offer lead email could not be sent.');
            http_response_code(502);
            $error = 'Sorry, we could not send your enquiry. Please try again later.';
        }
    }
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Claim your Christmas offer | fibodo</title>
    <link rel="stylesheet" href="landing_pages/christmas-offer-lead.css">
</head>
<body class="christmas-lead-page">
    <main>
        <h1>Claim your Christmas offer</h1>
        <?php if ($error !== ''): ?><p class="christmas-lead-error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form class="christmas-lead-form" action="christmas-offer-lead.php" method="post">
            <input type="hidden" name="offer" value="<?= h($offer) ?>">
            <label for="lead-name">Name</label>
            <input id="lead-name" name="name" autocomplete="name" maxlength="120" value="<?= h($fields['name']) ?>" required>
            <label for="lead-business">Business</label>
            <input id="lead-business" name="business" autocomplete="organization" maxlength="120" value="<?= h($fields['business']) ?>" required>
            <label for="lead-email">Email</label>
            <input id="lead-email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= h($fields['email']) ?>" required>
            <label for="lead-phone">Phone number</label>
            <input id="lead-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" value="<?= h($fields['phone']) ?>" required>
            <p>We’ll use your details to respond to your offer enquiry. See our <a href="privacy-policy.html">privacy policy</a>.</p>
            <div class="christmas-lead-actions"><button type="submit">Claim Christmas offer</button></div>
        </form>
    </main>
</body>
</html>

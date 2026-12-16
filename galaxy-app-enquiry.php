<?php
declare(strict_types=1);
require_once __DIR__ . '/lead-delivery.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'retryable' => false, 'message' => 'Method not allowed.']);
    exit;
}

$name = fibodo_input($_POST, 'name', 250);
$business = fibodo_input($_POST, 'business', 250);
$email = fibodo_input($_POST, 'email', 250);
$phone = fibodo_input($_POST, 'phone', 250);
$website = fibodo_input($_POST, 'website', 250, false);
$source = fibodo_input($_POST, 'source', 10);
if ($name === null || $business === null || $email === null || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $phone === null || preg_match_all('/[0-9]/', $phone) < 7 ||
    $website !== '' || !in_array($source, ['footer', 'popup'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'retryable' => true, 'message' => 'Please check your details and try again.']);
    exit;
}
$result = fibodo_galaxy_app_deliver([
    'name' => $name, 'business' => $business, 'email' => $email, 'phone' => $phone, 'source' => $source,
]);
if ($result === 'unavailable') {
    http_response_code(503);
    echo json_encode(['success' => false, 'retryable' => true, 'message' => 'The form is temporarily unavailable. Please contact sales@fibodo.com.']);
    exit;
}
if ($result === 'original_unconfirmed') {
    http_response_code(502);
    echo json_encode(['success' => false, 'retryable' => false, 'message' => 'We couldn’t confirm your request. Please contact sales@fibodo.com before retrying, as it may already have been received.']);
    exit;
}
if ($result === 'sheet_unconfirmed') {
    http_response_code(502);
    echo json_encode(['success' => false, 'retryable' => false, 'message' => 'Your request was received, but we could not confirm that it was saved to our records. Please do not resubmit; contact sales@fibodo.com if you need help.']);
    exit;
}
echo json_encode(['success' => true]);

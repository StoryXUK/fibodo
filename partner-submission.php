<?php
declare(strict_types=1);
require_once __DIR__ . '/partner-request.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'retryable' => false, 'message' => 'Method not allowed.']);
    exit;
}
$request = fibodo_partner_request($_POST);
if ($request['fields'] === null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'retryable' => true, 'message' => $request['invalid']]);
    exit;
}
if (!fibodo_lead_ready()) {
    http_response_code(503);
    echo json_encode(['success' => false, 'retryable' => true, 'message' => 'This form is temporarily unavailable. Please contact the organiser.']);
    exit;
}
if ($request['oldKind'] !== '') {
    $endpoint = fibodo_existing_endpoint($request['oldKind']);
    if ($endpoint === null) {
        http_response_code(503);
        echo json_encode(['success' => false, 'retryable' => true, 'message' => 'This form is temporarily unavailable. Please contact the organiser.']);
        exit;
    }
    $result = fibodo_existing_then_sheet($endpoint, $request['oldBody'], $request['oldType'], $request['successKey'], $request['category'], $request['fields']);
} else {
    $result = fibodo_sheet_send($request['fields'], null, $request['category']) ? 'ok' : 'sheet_unconfirmed';
}
if ($result === 'original_unconfirmed') {
    http_response_code(502);
    $retryable = $request['kind'] === 'prize';
    $message = $retryable
        ? 'We could not confirm your entry with the original receiver. You may retry here using the same entry ID, or contact the organiser.'
        : 'We could not confirm your submission with the original receiver. Please contact the organiser before retrying.';
    echo json_encode(['success' => false, 'retryable' => $retryable, 'message' => $message]);
    exit;
}
if ($result !== 'ok') {
    http_response_code(502);
    $message = $request['oldKind'] !== ''
        ? 'Your submission was accepted by the original receiver, but saving to the new records could not be confirmed. Please do not resubmit; contact the organiser.'
        : 'We could not confirm that your submission was saved. Please do not resubmit; contact the organiser.';
    echo json_encode(['success' => false, 'retryable' => false, 'message' => $message]);
    exit;
}
echo json_encode(['success' => true]);

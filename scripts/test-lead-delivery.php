<?php
declare(strict_types=1);
require_once __DIR__ . '/../lead-delivery.php';

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$secret = 'test-secret-not-a-credential';
putenv('FIBODO_FORM_SECRET=' . $secret);
$lead = ['name' => 'Test Person', 'business' => 'Test Business', 'email' => 'test@example.test', 'phone' => '07123456789'];
$calls = [];
$transport = function ($url, $body, $type) use (&$calls, $secret): array {
    $calls[] = [$url, $body, $type];
    if ($url === FIBODO_GALAXY_ENDPOINT) {
        parse_str($body, $fields);
        check(!isset($fields['secret']), 'Secret sent to old endpoint');
        check($type === 'application/x-www-form-urlencoded', 'Old endpoint content type');
        return ['success' => true];
    }
    check($url === FIBODO_SHEET_ENDPOINT && $type === 'application/json', 'Sheet endpoint or content type');
    $fields = json_decode($body, true);
    check(($fields['secret'] ?? null) === $secret && $fields['category'] === 'enquiries', 'Sheet authentication or category');
    check($fields['website'] === '' && strpos($fields['sourcePage'], 'https://fibodo.com/') === 0, 'Sheet source or honeypot');
    return ['success' => true, 'submissionId' => 'test-id'];
};
$mail = function ($to, $subject, $body, $headers): bool {
    check($to === 'matt.ibbs@fibodo.com', 'Original recipient changed');
    return true;
};

foreach (['core', 'galaxy'] as $offer) {
    $calls = [];
    $fields = fibodo_christmas_fields($offer, $lead);
    $result = fibodo_mail_then_sheet('matt.ibbs@fibodo.com', 'subject', 'body', 'headers', $fields, $mail, $transport);
    check($result === 'ok' && count($calls) === 1, 'Christmas delivery failed');
    $saved = json_decode($calls[0][1], true);
    check($saved['productOrOffer'] === strtoupper($offer) . ' Christmas offer', 'Wrong Christmas offer');
    check($saved['sourcePage'] === 'https://fibodo.com/landing_pages/' . $offer . '-christmas-offer.html', 'Wrong Christmas source');
    check($saved['email'] === $lead['email'] && $saved['consentDetails'] !== '', 'Missing Christmas fields');
}

$calls = [];
$result = fibodo_mail_then_sheet('matt.ibbs@fibodo.com', 'subject', 'body', 'headers', fibodo_christmas_fields('core', $lead), fn() => false, $transport);
check($result === 'mail_failed' && $calls === [], 'Sheet called after email failure');
$count = 0;
$failedSheet = function () use (&$count): array { $count++; return ['success' => false, 'error' => 'failure']; };
check(fibodo_mail_then_sheet('matt.ibbs@fibodo.com', 'subject', 'body', 'headers', fibodo_christmas_fields('core', $lead), $mail, $failedSheet) === 'sheet_unconfirmed', 'Partial delivery not surfaced');
check($count === 1, 'Sheet failure retried');
check(!fibodo_sheet_send(['sourcePage' => 'https://fibodo.com/contact-us.html'], fn() => ['success' => true]), 'Missing submission ID accepted');
check(!fibodo_sheet_send(['sourcePage' => 'https://fibodo.com/contact-us.html'], fn() => null), 'Unconfirmed response accepted');

foreach (['footer', 'popup'] as $source) {
    $calls = [];
    check(fibodo_galaxy_app_deliver($lead + ['source' => $source], $transport) === 'ok', 'GALAXY delivery failed');
    check(count($calls) === 2 && $calls[0][0] === FIBODO_GALAXY_ENDPOINT && $calls[1][0] === FIBODO_SHEET_ENDPOINT, 'GALAXY delivery order');
    parse_str($calls[0][1], $original);
    $saved = json_decode($calls[1][1], true);
    check($original['source'] === $source && $saved['formType'] === 'GALAXY free app request (' . $source . ')', 'GALAXY source missing');
}
$count = 0;
$failure = function () use (&$count) { $count++; return null; };
check(fibodo_galaxy_app_deliver($lead + ['source' => 'footer'], $failure) === 'original_unconfirmed' && $count === 1, 'Unconfirmed old endpoint retried or forwarded');
$count = 0;
$partial = function ($url) use (&$count): array { $count++; return $url === FIBODO_GALAXY_ENDPOINT ? ['success' => true] : ['success' => false]; };
check(fibodo_galaxy_app_deliver($lead + ['source' => 'footer'], $partial) === 'sheet_unconfirmed' && $count === 2, 'GALAXY partial result not surfaced');
check(fibodo_input(['name' => ['bad']], 'name', 120) === null, 'Array input accepted');
check(fibodo_input(['name' => "bad\r\nvalue"], 'name', 120) === null, 'Control character accepted');
check(fibodo_input(['message' => "line one\nline two"], 'message', 4000, false, true) !== null, 'Valid multiline message rejected');
putenv('FIBODO_FORM_SECRET');
$calls = [];
check(fibodo_mail_then_sheet('matt.ibbs@fibodo.com', 'subject', 'body', 'headers', fibodo_christmas_fields('core', $lead), $mail, $transport) === 'unavailable' && $calls === [], 'Missing secret allowed delivery');
echo "Lead delivery tests passed.\n";

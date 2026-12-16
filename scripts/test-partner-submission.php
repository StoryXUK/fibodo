<?php
declare(strict_types=1);
require_once __DIR__ . '/../partner-request.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
putenv('FIBODO_FORM_SECRET=test-secret-not-a-credential');
foreach (['offer', 'prize', 'meeting'] as $kind) {
    check(fibodo_existing_endpoint($kind) !== null, 'Existing receiver missing: ' . $kind);
}
check(fibodo_existing_endpoint('invalid') === null, 'Unknown receiver accepted');

$base = ['name' => 'Test Person', 'email' => 'test@example.test'];
$offers = 0;
foreach (glob(__DIR__ . '/../offer/*.html') as $path) {
    $page = basename($path);
    $meta = fibodo_form_metadata('offer', $page);
    if ($meta === null) continue;
    $offers++;
    $request = fibodo_partner_request($base + [
        'kind' => 'offer', 'page' => $page, 'business' => 'Test Business', 'phone' => '07123456789',
        'consent_statement' => $meta['consent'], 'offerBusiness' => 'Untrusted', 'offer' => 'Untrusted',
    ]);
    check($request['category'] === 'partner_offers' && $request['oldKind'] === 'offer', 'Offer route: ' . $page);
    parse_str($request['oldBody'], $original);
    check($original['offerBusiness'] === $meta['partner'] && $original['offer'] === $meta['offer'], 'Offer original metadata: ' . $page);
    check($request['fields']['partner'] === $meta['partner'] && $request['fields']['consentDetails'] === $meta['consent'], 'Offer sheet metadata: ' . $page);
    check($request['fields']['sourcePage'] === 'https://fibodo.com/offer/' . $page, 'Offer source: ' . $page);
}
check($offers === 32, 'Unexpected number of partner offers');

$draws = 0;
foreach (glob(__DIR__ . '/../prizedraw/*.html') as $path) {
    $page = basename($path);
    $meta = fibodo_form_metadata('prize', $page);
    if ($meta === null) continue;
    $draws++;
    $request = fibodo_partner_request($base + [
        'kind' => 'prize', 'page' => $page, 'business_name' => 'Test Business',
        'answer' => $meta['answerRequired'] ? 'Walking' : '', 'submission_id' => 'test-submission-id-12345',
        'consent_statement' => $meta['consent'],
    ]);
    check($request['category'] === 'prize_draws' && $request['oldKind'] === 'prize', 'Draw route: ' . $page);
    parse_str($request['oldBody'], $original);
    check($original['submission_id'] === 'test-submission-id-12345' && $original['consent_statement'] === $meta['consent'], 'Draw deduplication or consent: ' . $page);
    check($request['fields']['prizeDraw'] === $meta['label'] && $request['fields']['consentStatement'] === $meta['consent'], 'Draw metadata: ' . $page);
}
check($draws === 76, 'Unexpected number of prize-draw forms');

foreach (['offer.html' => 'enquiries', 'fibodo-prize-draw.html' => 'prize_draws'] as $page => $category) {
    $meta = fibodo_form_metadata('standalone', $page);
    check($meta !== null && strpos($meta['consent'], 'fibodo') !== false && strpos($meta['consent'], 'Company name') === false, 'Standalone consent');
    $request = fibodo_partner_request($base + ['kind' => 'standalone', 'page' => $page, 'answer' => 'Walking', 'consent_statement' => $meta['consent']]);
    check($request['category'] === $category && $request['oldKind'] === '', 'Standalone route: ' . $page);
    check($request['fields']['sourcePage'] === 'https://fibodo.com/offer/' . $page, 'Standalone source');
}
foreach (['Operator' => 'operators.html', 'Supplier' => 'suppliers.html'] as $role => $page) {
    $request = fibodo_partner_request([
        'kind' => 'meeting', 'attendeeType' => $role, 'business' => 'Test Business',
        'primaryAttendee' => 'Test Person', 'secondAttendee' => '', 'selections' => '["First","Second"]',
    ]);
    $original = json_decode($request['oldBody'], true);
    check($request['category'] === 'meeting_preferences' && $request['oldKind'] === 'meeting', 'Meeting route');
    check($original['company'] === 'Test Business' && $original['selections'] === ['First', 'Second'], 'Original meeting payload');
    check($request['fields']['meetingPreferences'] === 'First, Second' && $request['fields']['sourcePage'] === 'https://fibodo.com/' . $page, 'Meeting sheet payload');
}
$meta = fibodo_form_metadata('prize', 'ig-prize-draw.html');
$bad = $base + ['kind' => 'prize', 'page' => 'ig-prize-draw.html', 'answer' => 'Walking', 'submission_id' => 'test-submission-id-12345', 'consent_statement' => 'Altered'];
check(fibodo_partner_request($bad)['fields'] === null, 'Changed consent accepted');
$bad['consent_statement'] = $meta['consent'];
$bad['page'] = '../contact-us.html';
check(fibodo_partner_request($bad)['fields'] === null, 'Path traversal accepted');
$bad['page'] = 'ig-prize-draw.html';
$bad['submission_id'] = 'bad';
check(fibodo_partner_request($bad)['fields'] === null, 'Invalid retry ID accepted');
check(fibodo_partner_request(['kind' => 'meeting', 'attendeeType' => 'Operator', 'business' => 'A', 'primaryAttendee' => 'B', 'selections' => '["X","X"]'])['fields'] === null, 'Duplicate meeting choices accepted');

foreach (['offer' => ['partner_offers', 'success'], 'prize' => ['prize_draws', 'ok'], 'meeting' => ['meeting_preferences', 'ok']] as $kind => [$category, $key]) {
    $calls = [];
    $endpoint = fibodo_existing_endpoint($kind);
    $transport = function ($url, $body, $type) use (&$calls, $endpoint, $key, $category): array {
        $calls[] = [$url, $body, $type];
        if ($url === $endpoint) return [$key => true];
        $payload = json_decode($body, true);
        check($url === FIBODO_SHEET_ENDPOINT && $payload['category'] === $category && $payload['secret'] === 'test-secret-not-a-credential', 'Sheet category or secret');
        return ['success' => true, 'submissionId' => 'test-id'];
    };
    check(fibodo_existing_then_sheet($endpoint, 'test', 'text/plain', $key, $category, ['sourcePage' => 'https://fibodo.com/test'], $transport) === 'ok', 'Two-receiver success');
    check(count($calls) === 2, 'Unexpected retry');
    $calls = 0;
    $fail = function () use (&$calls) { $calls++; return null; };
    check(fibodo_existing_then_sheet($endpoint, 'test', 'text/plain', $key, $category, [], $fail) === 'original_unconfirmed' && $calls === 1, 'Original failure retried');
    $calls = 0;
    $partial = function ($url) use (&$calls, $endpoint, $key): array { $calls++; return $url === $endpoint ? [$key => true] : ['success' => false]; };
    check(fibodo_existing_then_sheet($endpoint, 'test', 'text/plain', $key, $category, [], $partial) === 'sheet_unconfirmed' && $calls === 2, 'Partial failure retried');
}
echo "Partner submission tests passed.\n";

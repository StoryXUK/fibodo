<?php
declare(strict_types=1);
require_once __DIR__ . '/lead-delivery.php';
require_once __DIR__ . '/form-metadata.php';

function fibodo_partner_request(array $post): array {
$kind = fibodo_input($post, 'kind', 20);
$page = fibodo_input($post, 'page', 120);
$fields = null;
$oldBody = null;
$oldType = '';
$successKey = '';
$category = '';
$oldKind = '';
$invalid = 'Please check your details and try again.';

if (in_array($kind, ['offer', 'prize', 'standalone'], true) && $page !== null) {
    $meta = fibodo_form_metadata($kind, $page);
    $name = fibodo_input($post, 'name', $kind === 'offer' ? 200 : 160);
    $email = fibodo_input($post, 'email', $kind === 'offer' ? 200 : 254);
    $notice = fibodo_input($post, 'consent_statement', 2000, true, true);
    if ($meta !== null && $name !== null && $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) &&
        $notice !== null && hash_equals($meta['consent'], $notice)) {
        if ($kind === 'offer') {
            $business = fibodo_input($post, 'business', 200);
            $phone = fibodo_input($post, 'phone', 200);
            if ($business !== null && $phone !== null) {
                $fields = [
                    'sourcePage' => 'https://fibodo.com/offer/' . $page,
                    'partner' => $meta['partner'], 'offer' => $meta['offer'], 'name' => $name,
                    'business' => $business, 'email' => $email, 'phone' => $phone, 'consentDetails' => $meta['consent'],
                ];
                $oldBody = http_build_query(['offerBusiness' => $meta['partner'], 'offer' => $meta['offer'],
                    'name' => $name, 'business' => $business, 'email' => $email, 'phone' => $phone]);
                $category = 'partner_offers'; $oldKind = 'offer'; $oldType = 'application/x-www-form-urlencoded'; $successKey = 'success';
            }
        } else {
            $business = fibodo_input($post, 'business_name', 160, $meta['businessRequired']);
            $answer = fibodo_input($post, 'answer', 2000, $meta['answerRequired'], true);
            $id = $kind === 'prize' ? fibodo_input($post, 'submission_id', 80) : '';
            if ($business !== null && $answer !== null &&
                ($kind !== 'prize' || ($id !== null && preg_match('/^[a-zA-Z0-9-]{16,80}$/', $id)))) {
                $isOffer = $kind === 'standalone' && $page === 'offer.html';
                $category = $isOffer ? 'enquiries' : 'prize_draws';
                $fields = [
                    'sourcePage' => 'https://fibodo.com/' . ($kind === 'prize' ? 'prizedraw/' : 'offer/') . $page,
                    'name' => $name, 'email' => $email,
                ];
                if ($isOffer) {
                    $fields += ['formType' => 'GALAXY free app offer', 'productOrOffer' => $meta['label'], 'consentDetails' => $meta['consent']];
                } else {
                    $fields += ['prizeDraw' => $meta['label'], 'business' => $business, 'answer' => $answer, 'consentStatement' => $meta['consent']];
                }
                if ($kind === 'prize') {
                    $oldBody = http_build_query([
                        'prize_draw_page' => $page, 'name' => $name, 'business_name' => $business, 'email' => $email,
                        'answer' => $answer, 'submission_id' => $id, 'consent_statement' => $meta['consent'],
                    ]);
                    $oldKind = 'prize'; $oldType = 'application/x-www-form-urlencoded'; $successKey = 'ok';
                }
            }
        }
    } elseif ($meta !== null && $notice !== null && !hash_equals($meta['consent'], $notice)) {
        $invalid = 'The form wording has changed. Please refresh the page before submitting.';
    }
} elseif ($kind === 'meeting') {
    $role = fibodo_input($post, 'attendeeType', 20);
    $business = fibodo_input($post, 'business', 160);
    $primary = fibodo_input($post, 'primaryAttendee', 120);
    $second = fibodo_input($post, 'secondAttendee', 120, false);
    $raw = fibodo_input($post, 'selections', 10000, true);
    $selections = $raw === null ? null : json_decode($raw, true);
    if (in_array($role, ['Operator', 'Supplier'], true) && $business !== null && $primary !== null && $second !== null &&
        is_array($selections) && array_values($selections) === $selections && count($selections) > 0 && count($selections) <= 50) {
        $clean = [];
        foreach ($selections as $selection) {
            $value = fibodo_input(['value' => $selection], 'value', 160);
            if ($value === null || in_array($value, $clean, true)) { $clean = []; break; }
            $clean[] = $value;
        }
        if ($clean) {
            $source = $role === 'Operator' ? 'operators.html' : 'suppliers.html';
            $fields = [
                'sourcePage' => 'https://fibodo.com/' . $source, 'attendeeType' => $role, 'business' => $business,
                'primaryAttendee' => $primary, 'secondAttendee' => $second, 'meetingPreferences' => implode(', ', $clean),
            ];
            $oldBody = json_encode([
                'submittedAt' => gmdate('c'), 'attendeeType' => $role, 'primaryAttendee' => $primary,
                'secondAttendee' => $second, 'company' => $business, 'selections' => $clean,
            ]);
            if ($oldBody === false) $fields = null;
            $category = 'meeting_preferences'; $oldKind = 'meeting'; $oldType = 'text/plain;charset=utf-8'; $successKey = 'ok';
        }
    }
}

return [
    'fields' => $fields, 'invalid' => $invalid, 'kind' => $kind, 'category' => $category,
    'oldKind' => $oldKind, 'oldBody' => $oldBody, 'oldType' => $oldType, 'successKey' => $successKey,
];
}

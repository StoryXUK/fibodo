<?php
declare(strict_types=1);
require_once __DIR__ . '/../contact-enquiry-handler.php';

function checkContact(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$post = ['first_name' => 'Test', 'last_name' => 'Person', 'email' => 'test@example.test', 'phone' => '', 'message' => 'Hello'];
putenv('FIBODO_FORM_SECRET=test-secret-not-a-credential');
foreach (['CORE', 'GALAXY', 'PULSAR', 'ENTERPRISE', 'ANYTHING ELSE'] as $type) {
    $mail = [];
    $sheet = [];
    $mailer = function ($recipient, $subject, $body, $headers) use (&$mail): bool {
        $mail[] = compact('recipient', 'subject', 'body', 'headers');
        return true;
    };
    $transport = function ($url, $body, $contentType) use (&$sheet): array {
        $sheet[] = [$url, json_decode($body, true), $contentType];
        return ['success' => true, 'submissionId' => 'test-id'];
    };
    $delivery = function ($recipient, $subject, $body, $headers, $fields) use ($mailer, $transport): string {
        return fibodo_mail_then_sheet($recipient, $subject, $body, $headers, $fields, $mailer, $transport);
    };
    [$status] = fibodo_handle_contact(['enquiry_type' => $type] + $post, $delivery);
    checkContact($status === 200 && count($mail) === 1 && count($sheet) === 1, 'Contact delivery failed for ' . $type);
    checkContact($mail[0]['recipient'] === 'contact@fibodo.com', 'Contact recipient changed');
    checkContact(strpos($mail[0]['body'], "Enquiry type: $type\n") !== false, 'Email enquiry type missing');
    checkContact($sheet[0][0] === FIBODO_SHEET_ENDPOINT && $sheet[0][2] === 'application/json', 'Wrong sheet destination');
    checkContact($sheet[0][1]['category'] === 'enquiries' && $sheet[0][1]['enquiryType'] === $type, 'Sheet enquiry type missing');
    checkContact($sheet[0][1]['email'] === $post['email'], 'Sheet email changed');
}
$calls = 0;
$delivery = function () use (&$calls): string { $calls++; return 'ok'; };
[$status] = fibodo_handle_contact(['enquiry_type' => 'General enquiry'] + $post, $delivery);
checkContact($status === 422 && $calls === 0, 'Invalid enquiry type accepted');
[$status, , $notice] = fibodo_handle_contact(['enquiry_type' => 'CORE'] + $post, fn() => 'sheet_unconfirmed');
checkContact($status === 502 && strpos($notice, 'do not resubmit') !== false, 'Partial delivery not surfaced');
[$status] = fibodo_handle_contact(['enquiry_type' => 'CORE'] + $post, fn() => 'unavailable');
checkContact($status === 503, 'Unavailable delivery not surfaced');
putenv('FIBODO_FORM_SECRET');
echo "Contact enquiry tests passed.\n";

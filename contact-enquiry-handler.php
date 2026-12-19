<?php
declare(strict_types=1);
require_once __DIR__ . '/lead-delivery.php';

function fibodo_handle_contact(array $post, ?callable $deliver = null): array {
    $types = ['CORE', 'GALAXY', 'PULSAR', 'ENTERPRISE', 'ANYTHING ELSE'];
    $type = fibodo_input($post, 'enquiry_type', 80);
    $first = fibodo_input($post, 'first_name', 120);
    $last = fibodo_input($post, 'last_name', 120);
    $email = fibodo_input($post, 'email', 254);
    $phone = fibodo_input($post, 'phone', 40, false);
    $message = fibodo_input($post, 'message', 4000, false, true);
    if ($type === null || !in_array($type, $types, true) || $first === null || $last === null ||
        $email === null || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === null || $message === null) {
        return [422, 'Please check your details', 'Please provide your name, a valid email address and a valid enquiry type.'];
    }

    $body = "Enquiry type: $type\nFirst name: $first\nLast name: $last\nEmail: $email\nPhone: $phone\n\nMessage:\n$message\n";
    $headers = "From: fibodo <noreply@fibodo.com>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    $result = ($deliver ?? 'fibodo_mail_then_sheet')('contact@fibodo.com', 'fibodo contact enquiry', $body, $headers, [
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
        return [200, 'Thank you', 'Your message has been received.'];
    }
    if ($result === 'sheet_unconfirmed') {
        return [502, 'We could not confirm your enquiry', 'Your message was accepted for email, but we could not confirm that it was saved. Please do not resubmit; contact us if you need help.'];
    }
    return [$result === 'unavailable' ? 503 : 502, 'Your enquiry could not be sent', 'Please try again later or email contact@fibodo.com directly.'];
}

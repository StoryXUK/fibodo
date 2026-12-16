<?php
declare(strict_types=1);

const FIBODO_SHEET_ENDPOINT = 'https://script.google.com/macros/s/AKfycbyz9-Z2HQ3SwR5ELUuWU3vqT6qzUmphja7NPTPGoArvM1EsfsybU-hrpVQQ14V60jpM/exec';
const FIBODO_GALAXY_ENDPOINT = 'https://script.google.com/macros/s/AKfycbzenIn_E-pbUw4fqXVHUr-NQ2B7yLYJNNbPZY0Kk_Na3_Id1W1o0aJEiv5Ev7GptF7i/exec';

function fibodo_lead_ready(): bool {
    $secret = getenv('FIBODO_FORM_SECRET');
    return is_string($secret) && $secret !== '' && function_exists('curl_init');
}

function fibodo_google_request(string $url, string $body, string $contentType): ?array {
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: ' . $contentType],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirect = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    if (PHP_VERSION_ID < 80500) {
        curl_close($ch);
    }
    if ($response === false) {
        return null;
    }
    if (in_array($status, [302, 303], true)) {
        $parts = is_string($redirect) ? parse_url($redirect) : false;
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' ||
            ($parts['host'] ?? '') !== 'script.googleusercontent.com' ||
            isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) ||
            ($parts['path'] ?? '') !== '/macros/echo') {
            return null;
        }
        $ch = curl_init($redirect);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80500) {
            curl_close($ch);
        }
    }
    if ($response === false || $status < 200 || $status >= 300) {
        return null;
    }
    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function fibodo_sheet_send(array $fields, ?callable $transport = null, string $category = 'enquiries'): bool {
    $secret = getenv('FIBODO_FORM_SECRET');
    if (!is_string($secret) || $secret === '') {
        error_log('Lead sheet is not configured.');
        return false;
    }
    if (!in_array($category, ['enquiries', 'partner_offers', 'prize_draws', 'meeting_preferences'], true)) {
        error_log('Invalid lead category.');
        return false;
    }
    $payload = json_encode(['secret' => $secret, 'category' => $category, 'website' => ''] + $fields);
    if ($payload === false) {
        error_log('Lead sheet payload could not be encoded.');
        return false;
    }
    $result = ($transport ?? 'fibodo_google_request')(FIBODO_SHEET_ENDPOINT, $payload, 'application/json');
    if (!is_array($result) || ($result['success'] ?? null) !== true ||
        !isset($result['submissionId']) || !is_string($result['submissionId']) || $result['submissionId'] === '') {
        error_log('Lead sheet submission could not be confirmed.');
        return false;
    }
    return true;
}

function fibodo_input(array $source, string $key, int $limit, bool $required = true, bool $multiline = false): ?string {
    $value = $source[$key] ?? '';
    if (!is_string($value)) {
        return null;
    }
    $value = trim($value);
    $controls = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if (($required && $value === '') || strlen($value) > $limit || preg_match($controls, $value)) {
        return null;
    }
    return $value;
}

function fibodo_mail_then_sheet(string $recipient, string $subject, string $body, string $headers, array $fields, ?callable $mailer = null, ?callable $transport = null): string {
    if (!fibodo_lead_ready()) {
        error_log('Lead delivery is not configured.');
        return 'unavailable';
    }
    if ($mailer === null && !function_exists('mail')) {
        error_log('Lead email is unavailable.');
        return 'unavailable';
    }
    try {
        $sent = ($mailer ?? 'mail')($recipient, $subject, $body, $headers);
    } catch (Throwable $exception) {
        error_log('Lead email could not be sent.');
        return 'mail_failed';
    }
    if (!$sent) {
        error_log('Lead email could not be sent.');
        return 'mail_failed';
    }
    return fibodo_sheet_send($fields, $transport) ? 'ok' : 'sheet_unconfirmed';
}

function fibodo_christmas_fields(string $offer, array $fields): array {
    return [
        'sourcePage' => 'https://fibodo.com/landing_pages/' . $offer . '-christmas-offer.html',
        'formType' => 'Christmas offer enquiry',
        'productOrOffer' => strtoupper($offer) . ' Christmas offer',
        'name' => $fields['name'], 'business' => $fields['business'],
        'email' => $fields['email'], 'phone' => $fields['phone'],
        'consentDetails' => 'We’ll use your details to respond to your offer enquiry. See our privacy policy.',
    ];
}

function fibodo_galaxy_app_deliver(array $fields, ?callable $transport = null): string {
    if (!fibodo_lead_ready()) {
        error_log('GALAXY lead delivery is not configured.');
        return 'unavailable';
    }
    $result = ($transport ?? 'fibodo_google_request')(FIBODO_GALAXY_ENDPOINT, http_build_query([
        'name' => $fields['name'], 'business' => $fields['business'],
        'email' => $fields['email'], 'phone' => $fields['phone'],
        'website' => '', 'source' => $fields['source'],
    ]), 'application/x-www-form-urlencoded');
    if (!is_array($result) || ($result['success'] ?? null) !== true) {
        error_log('GALAXY existing lead submission could not be confirmed.');
        return 'original_unconfirmed';
    }
    return fibodo_sheet_send([
        'sourcePage' => 'https://fibodo.com/products/galaxy-landing.html',
        'formType' => 'GALAXY free app request (' . $fields['source'] . ')',
        'productOrOffer' => 'GALAXY free app',
        'name' => $fields['name'], 'business' => $fields['business'],
        'email' => $fields['email'], 'phone' => $fields['phone'],
        'consentDetails' => 'We’ll use your details to contact you about claiming your free app.',
    ], $transport) ? 'ok' : 'sheet_unconfirmed';
}

function fibodo_existing_endpoint(string $kind): ?string {
    $sources = [
        'offer' => [__DIR__ . '/offer/config.js', '/window\.OFFERS_FORM_ENDPOINT\s*=\s*["\'](https:\/\/script\.google\.com\/macros\/s\/[A-Za-z0-9_-]+\/exec)["\']/'],
        'prize' => [__DIR__ . '/prizedraw/prize-draw-config.js', '/window\.PRIZE_DRAW_ENDPOINT\s*=\s*["\'](https:\/\/script\.google\.com\/macros\/s\/[A-Za-z0-9_-]+\/exec)["\']/'],
        'meeting' => [__DIR__ . '/script.js', '/const GOOGLE_SCRIPT_URL\s*=\s*["\'](https:\/\/script\.google\.com\/macros\/s\/[A-Za-z0-9_-]+\/exec)["\']/'],
    ];
    if (!isset($sources[$kind]) || !is_readable($sources[$kind][0])) {
        error_log('Existing form receiver is not configured.');
        return null;
    }
    $content = file_get_contents($sources[$kind][0]);
    if (!is_string($content) || !preg_match($sources[$kind][1], $content, $matches)) {
        error_log('Existing form receiver is not configured.');
        return null;
    }
    return $matches[1];
}

function fibodo_existing_then_sheet(string $endpoint, string $body, string $contentType, string $successKey, string $category, array $fields, ?callable $transport = null): string {
    if (!fibodo_lead_ready()) {
        return 'unavailable';
    }
    $result = ($transport ?? 'fibodo_google_request')($endpoint, $body, $contentType);
    if (!is_array($result) || ($result[$successKey] ?? null) !== true) {
        error_log('Existing form submission could not be confirmed.');
        return 'original_unconfirmed';
    }
    return fibodo_sheet_send($fields, $transport, $category) ? 'ok' : 'sheet_unconfirmed';
}

<?php
declare(strict_types=1);

function fibodo_form_metadata(string $kind, string $page): ?array {
    if (!preg_match('/^[a-z0-9-]+\.html$/', $page) || !class_exists('DOMDocument')) {
        return null;
    }
    $directory = $kind === 'prize' ? 'prizedraw' : ($kind === 'offer' || $kind === 'standalone' ? 'offer' : '');
    if ($directory === '' || ($kind === 'standalone' && !in_array($page, ['offer.html', 'fibodo-prize-draw.html'], true))) {
        return null;
    }
    $path = __DIR__ . '/' . $directory . '/' . $page;
    if (!is_file($path) || !is_readable($path)) {
        return null;
    }
    $html = file_get_contents($path);
    if (!is_string($html)) {
        error_log('Form metadata could not be read.');
        return null;
    }
    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        error_log('Form metadata could not be parsed.');
        return null;
    }
    $xpath = new DOMXPath($doc);
    if ($kind === 'offer') {
        $form = $xpath->query('//form[@data-offer-form]')->item(0);
        if (!$form) return null;
        $partner = $xpath->query('.//input[@name="offerBusiness"]', $form)->item(0);
        $offer = $xpath->query('.//input[@name="offer"]', $form)->item(0);
        $consent = $xpath->query('.//p[contains(concat(" ", normalize-space(@class), " "), " note ")]', $form)->item(0);
        if (!$partner || !$offer || !$consent) return null;
        $result = ['partner' => $partner->getAttribute('value'), 'offer' => $offer->getAttribute('value'), 'consent' => trim($consent->textContent)];
        return in_array('', $result, true) ? null : $result;
    }
    $form = $xpath->query('//form[@id="entry-form"]')->item(0);
    $consent = $xpath->query('//p[@id="consent"]')->item(0);
    if (!$form || !$consent || ($kind === 'prize' && $form->getAttribute('data-prize-draw-page') !== $page)) return null;
    $business = $xpath->query('.//input[@name="business_name"]', $form)->item(0);
    $answer = $xpath->query('.//textarea[@name="exercise"]', $form)->item(0);
    $title = $xpath->query('//title')->item(0);
    if (!$title || trim($consent->textContent) === '') return null;
    if ($kind === 'prize') {
        if (!preg_match('/^Enter the (.+) prize draw$/u', trim($title->textContent), $match)) return null;
        $label = $match[1];
    } else {
        $label = $page === 'offer.html' ? 'GALAXY free app' : 'fibodo prize draw';
    }
    return [
        'label' => $label, 'consent' => trim($consent->textContent),
        'businessRequired' => $business && $business->hasAttribute('required'),
        'answerRequired' => $answer && $answer->hasAttribute('required'),
    ];
}

<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
$base = TEST_BASE_URL;
$checked = [];
function fetchPage(string $url): string {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 10]);
    $text = curl_exec($c);
    if (!is_string($text) || curl_getinfo($c, CURLINFO_HTTP_CODE) !== 200) { throw new RuntimeException('Broken URL: ' . $url); }
    curl_close($c);
    return $text;
}
foreach (['index.php', 'menu.php', 'cart.php', 'checkout.php', 'admin/login.php'] as $page) {
    $html = fetchPage($base . $page);
    if (preg_match('/Warning:|Fatal error/', $html)) { throw new RuntimeException('PHP error ' . $page); }
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xp = new DOMXPath($doc);
    if ($xp->query('//main')->length !== 1 || $xp->query('//h1')->length !== 1) { throw new RuntimeException('main/h1 ' . $page); }
    foreach ($xp->query('//img') as $img) { if (!$img->hasAttribute('alt')) { throw new RuntimeException('Missing alt'); } }
    foreach ($xp->query('//input[not(@type="hidden") and not(@type="submit")] | //select | //textarea') as $input) {
        $id = $input->getAttribute('id');
        $hasLabel = $input->hasAttribute('aria-label') || $xp->query('ancestor::label', $input)->length;
        foreach ($doc->getElementsByTagName('label') as $label) { if ($id !== '' && $label->getAttribute('for') === $id) { $hasLabel = true; } }
        if (!$hasLabel) { throw new RuntimeException('Missing input label ' . $page); }
    }
    foreach ($xp->query('//*[@href or @src]') as $node) {
        $path = $node->getAttribute($node->hasAttribute('src') ? 'src' : 'href');
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) { continue; }
        $url = rtrim($base, '/') . $path;
        if (!isset($checked[$url])) { fetchPage($url); $checked[$url] = true; }
    }
}
echo 'PASS: public pages, ' . count($checked) . " unique local links/assets, main/h1, image alt, input labels (not W3C validation)\n";

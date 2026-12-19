<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
function secureCheck(bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } }
$c = curl_init();
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 10]);
function getPage(string $path, ?array $post = null): string {
    global $c;
    curl_setopt($c, CURLOPT_URL, TEST_BASE_URL . $path);
    curl_setopt($c, CURLOPT_POST, $post !== null);
    if ($post !== null) { curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $html = curl_exec($c);
    secureCheck(is_string($html), curl_error($c));
    return $html;
}
foreach (['database/balsiu_kebabai.sql', 'database/create-admin.php', 'includes/functions.php', 'tests/admin.php', 'var/', 'admin/README.md'] as $path) {
    getPage($path);
    secureCheck(in_array(curl_getinfo($c, CURLINFO_HTTP_CODE), [403, 404], true), 'Private file accessible: ' . $path);
}
$username = 'audit-limit-' . bin2hex(random_bytes(6));
try {
    for ($i = 0; $i < 6; $i++) {
        curl_setopt($c, CURLOPT_COOKIELIST, 'ALL');
        $html = getPage('admin/login.php');
        preg_match('/name="admin_token" value="([a-f0-9]+)"/', $html, $m);
        $html = getPage('admin/login.php', ['username' => $username, 'password' => 'wrong', 'admin_token' => $m[1]]);
    }
    secureCheck(strpos($html, 'Per daug bandymų') !== false, 'Limiter bypassed with new cookies');
    echo "PASS: private files blocked; login rate limit persists across new sessions\n";
} finally {
    foreach (['127.0.0.1', '::1'] as $ip) {
        $file = dirname(__DIR__) . '/var/login-' . hash('sha256', $username . '|' . $ip) . '.json';
        if (is_file($file)) { unlink($file); }
    }
    curl_close($c);
}

<?php
// Only loaded by the dedicated localhost development server.
if (PHP_SAPI !== 'cli-server' || getenv('APP_ENV') !== 'test' || getenv('DB_NAME') !== 'balsiu_kebabai_test') {
    http_response_code(404); exit;
}
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$sessionDirectory = dirname(__DIR__) . '/storage/test-sessions';
if (!is_dir($sessionDirectory)) { mkdir($sessionDirectory, 0700, true); }
ini_set('session.save_path', $sessionDirectory);
if ($path === '/__test_environment') { echo 'balsiu_kebabai_test'; return true; }
if (preg_match('~^/(includes|database|tests|var|storage|config|vendor|bin)(/|$)|/\.|\.(sql|md|log|json|env|bak|lock)$~i', $path)) {
    http_response_code(403); return true;
}
return false;

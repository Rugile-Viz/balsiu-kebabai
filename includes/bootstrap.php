<?php
// Include before request handling and HTML output, including on admin pages.
require_once __DIR__ . '/functions.php';

date_default_timezone_set('Europe/Vilnius');
if (appConfig('APP_ENV','production') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('zend.exception_ignore_args','1');
    if(PHP_SAPI!=='cli' && !in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)){
        http_response_code(403);
        exit('HTTPS required');
    }
}
set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);
    http_response_code(500);
    echo '<!doctype html><html lang="'.language().'"><meta charset="UTF-8"><title>'.escape(t('server.error')).'</title><h1>'.escape(t('server.error')).'</h1><p>'.escape(t('server.retry')).'</p></html>';
});

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => appConfig('APP_ENV','production') === 'production' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}
initLanguage();
require_once __DIR__.'/recent-orders.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
// Every PHP response is session-dependent; only explicit static assets may cache.
header('Cache-Control: no-store');

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SESSION['cart'] && customerOrderingState()==='open') {
    $previousCart = $_SESSION['cart'];
    $_SESSION['cart'] = refreshCart($previousCart);
    if ($previousCart != $_SESSION['cart']) {
        $_SESSION['cart_message'] = t('cart.refreshed');
    }
}

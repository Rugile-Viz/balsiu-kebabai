<?php
require_once __DIR__ . '/config.php';
// Open a shared connection only when a database operation needs it.
function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = databaseConfig();
    $host = $config['host'];
    $dbName = $config['name'];
    $dbUser = $config['user'];
    $dbPassword = $config['password'];

    try {
        $pdo = new PDO(
            "mysql:host={$host};dbname={$dbName};charset=utf8mb4",
            $dbUser,
            $dbPassword,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $e) {
        if (PHP_SAPI === 'cli') { throw $e; }
        error_log((string) $e);
        http_response_code(503);
        exit(function_exists('t')?t('error.database'):'Duomenų bazė laikinai nepasiekiama. Bandykite vėliau.');
    }

    return $pdo;
}

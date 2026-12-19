<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('APP_ENV=test');
putenv('DB_NAME=balsiu_kebabai_test');
require_once dirname(__DIR__) . '/includes/config.php';
$config = databaseConfig();
$pdo = new PDO('mysql:host=' . $config['host'] . ';charset=utf8mb4', $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS balsiu_kebabai_test CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci');
require dirname(__DIR__) . '/database/migrate.php';

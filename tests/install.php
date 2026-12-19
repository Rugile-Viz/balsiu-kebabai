<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
$pdo = getDb();
$name = 'balsiu_audit_' . bin2hex(random_bytes(6));
if (!preg_match('/^balsiu_audit_[a-f0-9]{12}$/D', $name)) { throw new RuntimeException('Unsafe test DB name'); }
$created = false;
try {
    $pdo->exec('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci');
    $created = true;
    $sql = file_get_contents(dirname(__DIR__) . '/database/balsiu_kebabai.sql');
    $sql = str_replace('`balsiu_kebabai`', '`' . $name . '`', $sql);
    $pdo->exec($sql);
    foreach (['categories', 'products', 'orders', 'order_items', 'admins'] as $table) {
        dbStatement('SELECT * FROM `' . $table . '` LIMIT 1');
    }
    if ((int)dbStatement('SELECT COUNT(*) FROM products')->fetchColumn() !== 6) { throw new RuntimeException('Missing seed products'); }
    if ((int)dbStatement('SELECT COUNT(*) FROM admins')->fetchColumn() !== 0) { throw new RuntimeException('Unexpected default admin'); }
    dbStatement('INSERT INTO admins (username, password) VALUES (?, ?)', ['install-test', password_hash('install-test-secret', PASSWORD_DEFAULT)]);
    if (!password_verify('install-test-secret', dbStatement('SELECT password FROM admins WHERE username = ?', ['install-test'])->fetchColumn())) { throw new RuntimeException('Password hash'); }
    $foreignKeys = dbStatement('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ?', [$name])->fetchColumn();
    if ((int)$foreignKeys !== 3) { throw new RuntimeException('Missing foreign keys'); }
    echo "PASS: fresh SQL import, five tables, six products, three foreign keys, password hashing\n";
} finally {
    $pdo->exec('USE `balsiu_kebabai_test`');
    if ($created) { $pdo->exec('DROP DATABASE `' . $name . '`'); }
}

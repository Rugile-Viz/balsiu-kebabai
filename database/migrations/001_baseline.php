<?php
return function (PDO $pdo): void {
    $existing = $pdo->query("SHOW TABLES LIKE 'products'")->fetchColumn();
    if ($existing !== false) {
        foreach (['categories', 'orders', 'order_items', 'admins'] as $table) {
            $pdo->query('SELECT id FROM `' . $table . '` LIMIT 0');
        }
        return; // Existing business data and IDs are preserved.
    }
    $sql = file_get_contents(dirname(__DIR__) . '/balsiu_kebabai.sql');
    $sql = preg_replace('/^(CREATE DATABASE|USE ).*;\R/m', '', $sql);
    $pdo->exec($sql);
};

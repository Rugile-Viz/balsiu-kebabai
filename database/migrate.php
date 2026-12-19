<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/db.php';
$pdo = getDb();
$lock = 'balsiu:migrate:' . databaseConfig()['name'];
$stmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
$stmt->execute([$lock]);
if ((int)$stmt->fetchColumn() !== 1) { throw new RuntimeException('Migration already running.'); }
try {
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(150) PRIMARY KEY, checksum CHAR(64) NOT NULL, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
    foreach (glob(__DIR__ . '/migrations/*.php') as $file) {
        $version = basename($file);
        $checksum = hash_file('sha256', $file);
        $query = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE version = ?');
        $query->execute([$version]);
        $existing = $query->fetchColumn();
        if ($existing !== false) {
            if (!hash_equals($existing, $checksum)) { throw new RuntimeException('Applied migration changed: ' . $version); }
            continue;
        }
        // MariaDB DDL commits implicitly. Each migration must support safe restart.
        $migration = require $file;
        $migration($pdo);
        $query = $pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (?, ?)');
        $query->execute([$version, $checksum]);
        echo 'Applied ' . $version . PHP_EOL;
    }
} finally {
    $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
    $stmt->execute([$lock]);
}

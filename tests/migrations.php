<?php
require __DIR__.'/bootstrap.php';
$scratch='balsiu_audit_'.bin2hex(random_bytes(6));$pdo=getDb();
try {
    $pdo->exec('CREATE DATABASE `'.$scratch.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci');$pdo->exec('USE `'.$scratch.'`');
    ob_start(); require dirname(__DIR__).'/database/migrate.php'; $first=ob_get_clean();
    $schema=json_decode(file_get_contents(dirname(__DIR__).'/docs/DB_SCHEMA_ACTUAL.json'),true,512,JSON_THROW_ON_ERROR);
    $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);$expected=array_merge(array_keys($schema['tables']),['push_subscriptions','push_outbox','sauce_components','stock_resources','stock_products','stock_product_variants','stock_modifier_options']);sort($tables);sort($expected);
    if($tables!==$expected) throw new RuntimeException('Fresh migration table mismatch');
    foreach($schema['tables'] as $table=>$metadata) {
        $cols=$pdo->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_COLUMN);
        $expectedCols=array_column($metadata['columns'],'COLUMN_NAME'); if(in_array($table,['products','categories','product_variants','modifier_groups','modifier_options','allergens'],true)){$expectedCols[]='name_en';} if($table==='products'){$expectedCols[]='description_en';} if(in_array($table,['products','modifier_groups','modifier_options'],true)){$expectedCols[]='sort_order';} if($table==='products')$expectedCols[]='allergen_review_hash'; if($cols!==$expectedCols) throw new RuntimeException('Fresh migration columns mismatch: '.$table);
    }
    $fk=(int)dbStatement('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=?',[$scratch])->fetchColumn();
    if($fk!==26 || (int)dbStatement('SELECT COUNT(*) FROM schema_migrations')->fetchColumn()!==count(glob(dirname(__DIR__).'/database/migrations/*.php'))) throw new RuntimeException('Fresh migrations/FK count');
    ob_start();require dirname(__DIR__).'/database/migrate.php';$repeat=ob_get_clean();
    if($repeat!=='') throw new RuntimeException('Migrations not idempotent');
    dbStatement("INSERT INTO orders(customer_name,customer_phone,pickup_time,payment_method,total_price) VALUES ('','','2026-01-01 12:00:00','PAY_AT_PICKUP',0)");
    $legacyId=(int)$pdo->lastInsertId();
    dbStatement('UPDATE orders SET public_number=? WHERE id=?',['BK-'.$legacyId,$legacyId]);
    $normalize=require dirname(__DIR__).'/database/migrations/027_numeric_order_numbers.php';
    $normalize($pdo);
    if(dbStatement('SELECT public_number FROM orders WHERE id=?',[$legacyId])->fetchColumn()!==(string)$legacyId) throw new RuntimeException('Legacy order number not normalized');
    dbStatement("INSERT INTO orders(customer_name,customer_phone,pickup_time,payment_method,total_price) VALUES ('','','2026-01-01 12:00:00','PAY_AT_PICKUP',0)");
    $duplicateRejected=false;
    try { dbStatement('UPDATE orders SET public_number=? WHERE id=?',[(string)$legacyId,(int)$pdo->lastInsertId()]); }
    catch(PDOException $e) { $duplicateRejected=true; }
    if(!$duplicateRejected) throw new RuntimeException('Duplicate public order number was accepted');
    if(setting('online_enabled')!=='0' || setting('hours_confirmed')!=='0' || (int)dbStatement('SELECT COUNT(*) FROM allergens')->fetchColumn()!==7) throw new RuntimeException('Unsafe fresh defaults');
    echo "PASS: actual migration runner on disposable fresh DB: all migrations, 28 tables, 26 FK, matching column lists; numeric order numbers and unique constraint; repeat is idempotent; ordering OFF, unconfirmed hours, no invented allergens.\n";
} finally { $pdo->exec('USE balsiu_kebabai_test');$pdo->exec('DROP DATABASE `'.$scratch.'`'); }

<?php
require __DIR__.'/bootstrap.php';
$paths=glob(dirname(__DIR__).'/storage/checkpoints/*/database.sql'); sort($paths);$file=end($paths);
if(!$file) throw new RuntimeException('Checkpoint missing');
$sql=file_get_contents($file);
if(preg_match('/^\s*(CREATE DATABASE|USE\s)/mi',$sql)) throw new RuntimeException('Refusing dump with database selection');
$db='balsiu_audit_'.bin2hex(random_bytes(6));$pdo=getDb();
$source=json_decode(file_get_contents(dirname(__DIR__).'/docs/DB_SCHEMA_ACTUAL.json'),true,512,JSON_THROW_ON_ERROR);
try {
    $pdo->exec('CREATE DATABASE `'.$db.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci');
    $pdo->exec('USE `'.$db.'`');$pdo->exec($sql);
    foreach($source['tables'] as $table=>$metadata) {
        if((int)$pdo->query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn()!==$metadata['rows']) throw new RuntimeException('Restore count mismatch: '.$table);
        $columns=$pdo->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_COLUMN);
        if($columns!==array_column($metadata['columns'],'COLUMN_NAME')) throw new RuntimeException('Restore schema mismatch: '.$table);
        $restored=$pdo->query('CHECKSUM TABLE `'.$db.'`.`'.$table.'`')->fetch()['Checksum'];
        $live=$pdo->query('CHECKSUM TABLE `balsiu_kebabai`.`'.$table.'`')->fetch()['Checksum'];
        if($restored!==$live) throw new RuntimeException('Main DB changed since checkpoint: '.$table);
    }
    echo 'PASS: checkpoint restored into disposable DB; '.count($source['tables'])." tables, column lists and row counts match; all table checksums equal the main DB (business data unchanged).\n";
} finally { $pdo->exec('USE balsiu_kebabai_test');$pdo->exec('DROP DATABASE `'.$db.'`'); }

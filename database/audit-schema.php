<?php
// Read-only live schema inventory. Never exports customer rows or credentials.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/includes/functions.php';
$db = getDb();
$name = $db->query('SELECT DATABASE()')->fetchColumn();
$tables = dbStatement('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME', [$name])->fetchAll();
$result = ['database'=>$name, 'server'=>$db->getAttribute(PDO::ATTR_SERVER_VERSION), 'tables'=>[]];
foreach ($tables as $table) {
    $t = $table['TABLE_NAME'];
    $result['tables'][$t] = [
        'engine'=>$table['ENGINE'],
        'columns'=>dbStatement('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,COLUMN_KEY,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',[$name,$t])->fetchAll(),
        'indexes'=>dbStatement('SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY INDEX_NAME,SEQ_IN_INDEX',[$name,$t])->fetchAll(),
        'foreign_keys'=>dbStatement('SELECT k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=? AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL',[$name,$t])->fetchAll(),
        'rows'=>(int)$db->query('SELECT COUNT(*) FROM `'.$t.'`')->fetchColumn(),
    ];
}
echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),"\n";

<?php
if(PHP_SAPI!=='cli'){exit;}
require dirname(__DIR__).'/includes/functions.php';
$before=file(__DIR__.'/menu-redesign-backup/database-before.sql',FILE_IGNORE_NEW_LINES);
foreach(['orders','order_items','order_item_options','order_status_history','staff_users','opening_hours','opening_exceptions','pickup_slots'] as $table){
 $prefix='INSERT INTO `'.$table.'` VALUES (';
 $old=array_values(array_filter($before,fn($line)=>str_starts_with($line,$prefix)));$current=[];
 foreach(getDb()->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_NUM) as $row){$current[]=$prefix.implode(',',array_map(fn($v)=>$v===null?'NULL':getDb()->quote($v),$row)).');';}
 sort($old);sort($current);if($old!==$current){throw new RuntimeException('Existing rows changed: '.$table);}echo 'PRESERVED '.$table.' ('.count($current)." rows)\n";
}
echo 'ACTIVE MENU '.count(getMenuItems())." products\n";

<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/config.php';
$c=databaseConfig();
if(appConfig('APP_ENV')!=='development'||$c['host']!=='127.0.0.1'||$c['name']!=='balsiu_kebabai')exit(1);
$db=new PDO('mysql:host=127.0.0.1;dbname=balsiu_kebabai;charset=utf8mb4',$c['user'],$c['password']);
$tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$db->exec('CREATE DATABASE balsiu_kebabai_preview CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci');
$db->exec('USE balsiu_kebabai_preview');
$db->exec('SET FOREIGN_KEY_CHECKS=0');
foreach($tables as $t){
 if(!preg_match('/^[a-z_]+$/D',$t))exit(2);
 $db->exec($db->query("SHOW CREATE TABLE balsiu_kebabai.$t")->fetch()[1]);
 if(in_array($t,['admins','orders','order_items','order_item_options','order_status_history','pickup_slots','opening_exceptions','push_outbox','push_subscriptions']))continue;
 $db->exec("INSERT INTO $t SELECT * FROM balsiu_kebabai.$t");
}
$db->exec('SET FOREIGN_KEY_CHECKS=1');
$db->exec("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed')");
$db->exec("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
$db->exec("UPDATE opening_hours SET opens='00:00:00',closes='24:00:00',is_closed=0");

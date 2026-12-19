<?php
// Temporary synthetic hours for a university demonstration, NEVER for the main DB.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
putenv('APP_ENV=test');putenv('DB_NAME=balsiu_kebabai_test');
require dirname(__DIR__).'/includes/functions.php';
if(getDb()->query('SELECT DATABASE()')->fetchColumn()!=='balsiu_kebabai_test') throw new RuntimeException('Test DB required');
$file=dirname(__DIR__).'/storage/demo-ordering-restore.json';$action=$argv[1]??'';
if(!in_array($action,['on','off'],true)){fwrite(STDERR,"Usage: php database/demo-ordering.php on|off\nSynthetic DEMO windows only. Real opening hours remain TODO.\n");exit(1);}
if($action==='on'){
    if(is_file($file)){echo "DEMO ordering already enabled; restore file preserved.\n";exit;}
    $state=['settings'=>dbStatement('SELECT * FROM settings')->fetchAll(),'hours'=>dbStatement('SELECT * FROM opening_hours')->fetchAll()];
    if(file_put_contents($file,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false) throw new RuntimeException('Cannot save restore state');
    getDb()->beginTransaction();
    try {
        dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed')");
        dbStatement("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
        dbStatement("UPDATE settings SET setting_value='1000' WHERE setting_key='slot_capacity'");
        dbStatement("UPDATE opening_hours SET opens='00:00:00',closes='23:59:00',is_closed=0");
        getDb()->commit();
    }catch(Throwable $e){getDb()->rollBack();throw $e;}
    echo "DEMO ONLY: synthetic ordering window enabled in balsiu_kebabai_test. Use tomorrow 12:00 (15-min intervals). Real hours/legal/allergens remain TODO. Run off after demonstration.\n";
}else{
    if(!is_file($file)){echo "No DEMO override to restore.\n";exit;}
    $state=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);getDb()->beginTransaction();
    try {
        foreach($state['settings'] as $r)dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$r['setting_value'],$r['setting_key']]);
        foreach($state['hours'] as $r)dbStatement('UPDATE opening_hours SET opens=?,closes=?,is_closed=? WHERE weekday=?',[$r['opens'],$r['closes'],$r['is_closed'],$r['weekday']]);
        getDb()->commit();unlink($file);
    }catch(Throwable $e){if(getDb()->inTransaction())getDb()->rollBack();throw $e;}
    echo "PASS: original test DB settings and hours restored.\n";
}

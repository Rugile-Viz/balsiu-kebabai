<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('APP_ENV=test');
putenv('DB_NAME=balsiu_kebabai_test');
require_once dirname(__DIR__) . '/includes/functions.php';
if (getDb()->query('SELECT DATABASE()')->fetchColumn() !== 'balsiu_kebabai_test') {
    throw new RuntimeException('Refusing tests outside isolated database.');
}
const TEST_BASE_URL = 'http://127.0.0.1:8091/';
// The test-only router exposes an environment proof. Never fall back to the real website.
$proof = @file_get_contents(TEST_BASE_URL . '__test_environment');
if ($proof !== 'balsiu_kebabai_test') { throw new RuntimeException('Start the isolated test server first.'); }

// Isolated HTTP fixtures need committed hours visible to the second connection.
function openTestKitchen(): void {
    $settings=dbStatement("SELECT * FROM settings WHERE setting_key IN ('online_enabled','hours_confirmed','paused_until','cutoff','slot_capacity')")->fetchAll();
    $hours=dbStatement('SELECT * FROM opening_hours')->fetchAll();
    register_shutdown_function(static function() use($settings,$hours){
        foreach($settings as $r){dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$r['setting_value'],$r['setting_key']]);}
        foreach($hours as $r){dbStatement('UPDATE opening_hours SET opens=?,closes=?,is_closed=? WHERE weekday=?',[$r['opens'],$r['closes'],$r['is_closed'],$r['weekday']]);}
    });
    dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed')");
    dbStatement("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='cutoff'");
    dbStatement("UPDATE settings SET setting_value='1000' WHERE setting_key='slot_capacity'");
    dbStatement("UPDATE opening_hours SET opens='00:00:00',closes='23:59:00',is_closed=0");
}

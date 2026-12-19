<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
$settings=dbStatement('SELECT * FROM settings')->fetchAll();$hours=dbStatement('SELECT * FROM opening_hours')->fetchAll();$slots=dbStatement('SELECT * FROM pickup_slots')->fetchAll();
$marker='Browser-Checkout-'.bin2hex(random_bytes(4));
try{
 dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed')");
 dbStatement("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
 dbStatement("UPDATE settings SET setting_value='1000' WHERE setting_key='slot_capacity'");
 dbStatement("UPDATE opening_hours SET opens='00:00:00',closes='23:59:00',is_closed=0");
 file_put_contents(dirname(__DIR__).'/storage/checkout-browser-fixture.json',json_encode(['marker'=>$marker]));
 passthru('node tests/checkout-browser.mjs',$code);
 if($code!==0)throw new RuntimeException('Browser checkout failed');
 $order=dbStatement('SELECT * FROM orders WHERE customer_note=?',[$marker])->fetch();
 if(!$order || $order['customer_name']!=='' || $order['status']!=='PENDING' || $order['pickup_type']!=='AFTER_30')throw new RuntimeException('Optional name / pending / relative choice persistence');
 echo "PASS no customer name, PENDING staff approval and relative pickup persisted\n";
 passthru('node tests/kitchen.mjs',$code);
 if($code!==0)throw new RuntimeException('Kitchen test failed');
 $expected=getenv('TEST_REJECTION')==='1'?'REJECTED':'COMPLETED';
 if(dbStatement('SELECT status FROM orders WHERE id=?',[$order['id']])->fetchColumn()!==$expected)throw new RuntimeException('Unexpected final order state');
}finally{
 foreach($settings as $r)dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$r['setting_value'],$r['setting_key']]);
 foreach($hours as $r)dbStatement('UPDATE opening_hours SET opens=?,closes=?,is_closed=? WHERE weekday=?',[$r['opens'],$r['closes'],$r['is_closed'],$r['weekday']]);
 $ids=array_column($slots,'id');foreach(dbStatement('SELECT id FROM pickup_slots')->fetchAll(PDO::FETCH_COLUMN) as $id)if(!in_array($id,$ids))dbStatement('DELETE FROM pickup_slots WHERE id=?',[$id]);
 foreach($slots as $r)dbStatement('UPDATE pickup_slots SET reserved=? WHERE id=?',[$r['reserved'],$r['id']]);
 foreach(dbStatement('SELECT id FROM orders WHERE customer_note=?',[$marker])->fetchAll() as $o){dbStatement('DELETE FROM order_item_options WHERE order_item_id IN(SELECT id FROM order_items WHERE order_id=?)',[$o['id']]);dbStatement('DELETE FROM order_status_history WHERE order_id=?',[$o['id']]);dbStatement('DELETE FROM order_items WHERE order_id=?',[$o['id']]);dbStatement('DELETE FROM orders WHERE id=?',[$o['id']]);}
 @unlink(dirname(__DIR__).'/storage/checkout-browser-fixture.json');
}

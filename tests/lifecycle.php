<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
date_default_timezone_set('Europe/Vilnius');
function lifecycleCheck(bool $ok,string $message):void { if(!$ok) throw new RuntimeException($message); }
function requestAudit($client,string $path,?array $post=null):array {
    curl_setopt_array($client,[CURLOPT_URL=>TEST_BASE_URL.$path,CURLOPT_POST=>$post!==null,CURLOPT_HEADER=>true]);
    if($post!==null) curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($post));
    $response=curl_exec($client); lifecycleCheck(is_string($response),curl_error($client));
    return ['status'=>curl_getinfo($client,CURLINFO_HTTP_CODE),'raw'=>$response,'url'=>curl_getinfo($client,CURLINFO_EFFECTIVE_URL)];
}
function auditToken(string $html,string $name):string { lifecycleCheck((bool)preg_match('/name="'.$name.'" value="([a-f0-9]+)"/',$html,$m),'Missing '.$name); return $m[1]; }
$customer=curl_init();$staff=curl_init();
foreach([$customer,$staff] as $c) curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15]);
$marker='Lifecycle-'.bin2hex(random_bytes(6));$password=bin2hex(random_bytes(16));$staffId=null;$orderId=null;
$settings=dbStatement('SELECT * FROM settings')->fetchAll();$hours=dbStatement('SELECT * FROM opening_hours')->fetchAll();
$slots=dbStatement('SELECT * FROM pickup_slots')->fetchAll();$results=[];$paymentGap=false;
try {
    dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed')");
    dbStatement("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
    dbStatement("UPDATE settings SET setting_value='1000' WHERE setting_key='slot_capacity'");
    dbStatement("UPDATE opening_hours SET opens='00:00:00',closes='23:59:00',is_closed=0");
    $product=dbStatement("SELECT id FROM products WHERE menu_key='current-wrap' AND is_active=1 AND availability='AVAILABLE'")->fetchColumn();
    lifecycleCheck((bool)$product,'Supplied fixture product required');
    $configuration=productConfiguration((int)$product);$variant=(int)$configuration['variants'][0]['id'];$options=[];
    foreach($configuration['groups'] as $group) foreach($group['options'] as $option) if($option['availability']==='AVAILABLE') {$options[]=(int)$option['id'];break;}
    $expectedItem=configuredItem((int)$product,$variant,$options);
    $page=requestAudit($customer,'menu.php');
    requestAudit($customer,'menu.php',['cart_token'=>auditToken($page['raw'],'cart_token'),'product_id'=>$product,'variant_id'=>$variant,'options'=>$options]);
    $page=requestAudit($customer,'checkout.php');
    $form=['checkout_token'=>auditToken($page['raw'],'checkout_token'),'customer_phone'=>'+3706'.random_int(1000000,9999999),'pickup_choice'=>'30','customer_note'=>$marker,'place_order'=>'1'];
    $page=requestAudit($customer,'checkout.php',$form);
    $page=requestAudit($customer,'checkout.php',$form+['confirmed'=>'1']);
    $order=dbStatement('SELECT * FROM orders WHERE customer_note=?',[$marker])->fetch(); lifecycleCheck((bool)$order,'HTTP customer checkout');$orderId=(int)$order['id'];
    lifecycleCheck($order['status']==='PENDING' && $order['payment_status']==='UNPAID','New order PENDING/UNPAID');$results[]='PASS customer HTTP checkout -> PENDING/UNPAID';
    $originalStock=dbStatement("SELECT status FROM stock_resources WHERE name='Lavašas'")->fetchColumn();
    dbStatement("UPDATE stock_resources SET status='OUT' WHERE name='Lavašas'");
    $menu=requestAudit($customer,'menu.php');
    lifecycleCheck(!str_contains($menu['raw'],'data-dialog="product-'.$product.'"'),'No unavailable wrap in ordering mode');
    lifecycleCheck(dbStatement('SELECT * FROM orders WHERE id=?',[$orderId])->fetch()===$order,'Pending order unchanged');
    $results[]='PASS stock changes hide future orders only';
    $saved=dbStatement('SELECT * FROM order_items WHERE order_id=?',[$orderId])->fetch();
    lifecycleCheck($saved['variant_name']===$expectedItem['variant_name'] && $saved['unit_price']===$expectedItem['price'] && $saved['base_unit_price']===$expectedItem['base_price'] && $saved['line_total']===$expectedItem['price'],'Variant and prices snapshot');
    lifecycleCheck((int)dbStatement('SELECT COUNT(*) FROM order_item_options WHERE order_item_id=?',[$saved['id']])->fetchColumn()===count($options),'Option snapshots');
    $results[]='PASS configured size/options and DB prices preserved in order/item/option snapshots';
    lifecycleCheck((bool)preg_match('/data-tracking-url="([^\"]+)"/',$page['raw'],$m),'Tracking URL');$tracking=ltrim(html_entity_decode($m[1]),'/');
    $tracked=requestAudit($customer,$tracking);lifecycleCheck($tracked['status']===200 && str_contains($tracked['raw'],'PENDING'),'Tracking PENDING');
    $english=requestAudit($customer,'order-success.php?order_id='.$orderId.'&lang=en');lifecycleCheck(str_contains($english['raw'],'Order received.') && str_contains($english['raw'],'<html lang="en">'),'EN confirmation');
    $english=requestAudit($customer,$tracking);lifecycleCheck(str_contains($english['raw'],'Order received.'),'EN polling status');
    requestAudit($customer,'order-success.php?order_id='.$orderId.'&lang=lt');$results[]='PASS confirmation and tracking switch LT/EN without changing order';
    dbStatement("INSERT INTO staff_users(username,password_hash,role) VALUES (?,?,'STAFF')",[$marker,password_hash($password,PASSWORD_DEFAULT)]);$staffId=(int)getDb()->lastInsertId();
    $login=requestAudit($staff,'admin/login.php');requestAudit($staff,'admin/login.php',['admin_token'=>auditToken($login['raw'],'admin_token'),'username'=>$marker,'password'=>$password]);
    $detail=requestAudit($staff,'admin/order.php?id='.$orderId);$csrf=auditToken($detail['raw'],'admin_token');
    requestAudit($staff,'admin/order.php?id='.$orderId,['admin_token'=>$csrf,'status'=>'ACCEPTED','version'=>1]);
    lifecycleCheck(dbStatement('SELECT status FROM orders WHERE id=?',[$orderId])->fetchColumn()==='PENDING','Reject acceptance without estimate');$results[]='PASS approval without estimate rejected';
    foreach(['ACCEPTED','PREPARING','READY','COMPLETED'] as $status) {
        $old=dbStatement('SELECT * FROM orders WHERE id=?',[$orderId])->fetch();
        if($status==='PREPARING'){
            dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='online_enabled'");
            lifecycleCheck(str_contains(requestAudit($staff,'admin/orders.php')['raw'],'order.php?id='.$orderId),'Existing order accessible while offline');
            lifecycleCheck(!str_contains(requestAudit($staff,'admin/orders.php')['raw'],'enable-sound'),'No alerts while offline');
        }
        if($status==='COMPLETED'){
            requestAudit($staff,'admin/order.php?id='.$orderId,['admin_token'=>$csrf,'status'=>$status,'version'=>$old['version']]);
            lifecycleCheck(dbStatement('SELECT status FROM orders WHERE id=?',[$orderId])->fetchColumn()==='READY','Payment confirmation required');
        }
        requestAudit($staff,'admin/order.php?id='.$orderId,['admin_token'=>$csrf,'payment_received'=>$status==='COMPLETED'?'1':'0','status'=>$status,'version'=>$old['version'],'prep_minutes'=>$status==='ACCEPTED'?'20':'']);
        $current=dbStatement('SELECT * FROM orders WHERE id=?',[$orderId])->fetch();lifecycleCheck($current['status']===$status,'Transition '.$status);
        if($status==='ACCEPTED') lifecycleCheck((int)$current['estimated_prep_minutes']===20 && $current['accepted_at'] && $current['estimated_ready_at'],'Acceptance estimate');
        if($status==='READY') lifecycleCheck((bool)$current['ready_at'],'Ready timestamp');
        if($status==='COMPLETED') lifecycleCheck((bool)$current['completed_at'],'Completion timestamp');
        $tracked=requestAudit($customer,$tracking);lifecycleCheck(str_contains($tracked['raw'],'"status":"'.$status.'"'),'Tracking '.$status);
        lifecycleCheck(stripos($tracked['raw'],'no-store')!==false,'Tracking no-store');
        $results[]='PASS STAFF HTTP -> '.$status.'; customer tracking matches';
        if($status==='ACCEPTED') {
            requestAudit($staff,'admin/order.php?id='.$orderId,['admin_token'=>$csrf,'status'=>'PREPARING','version'=>$old['version']]);
            lifecycleCheck(dbStatement('SELECT status FROM orders WHERE id=?',[$orderId])->fetchColumn()==='ACCEPTED','Reject stale version');$results[]='PASS stale concurrent update rejected';
            $detail=requestAudit($staff,'admin/order.php?id='.$orderId);
            lifecycleCheck(str_contains($detail['raw'],'updated-prep'),'Staff ready-time form visible');
            requestAudit($staff,'admin/order.php?id='.$orderId,['admin_token'=>$csrf,'status'=>'ACCEPTED','version'=>$current['version'],'prep_minutes'=>'40','reason'=>'Busy kitchen']);
            $delayed=dbStatement('SELECT * FROM orders WHERE id=?',[$orderId])->fetch();
            lifecycleCheck($delayed['status']==='ACCEPTED' && $delayed['estimated_ready_at']>$current['estimated_ready_at'],'Staff postpones estimate without moving status');
            $tracked=requestAudit($customer,$tracking);lifecycleCheck(str_contains($tracked['raw'],$delayed['estimated_ready_at']),'Customer sees delayed estimate');
            lifecycleCheck((int)dbStatement('SELECT COUNT(*) FROM push_outbox WHERE order_id=?',[$orderId])->fetchColumn()===2,'Estimate update queues push event');
            $results[]='PASS STAFF postpones ready time; customer tracking updated; push event queued';
        }
    }
    $paymentGap=$current['payment_status']==='UNPAID';
    $results[]=$paymentGap?'FAIL completion without payment':'PASS payment marked PAID';
    lifecycleCheck((int)dbStatement('SELECT COUNT(*) FROM order_status_history WHERE order_id=?',[$orderId])->fetchColumn()===6,'History count');
    requestAudit($staff,'admin/order.php?id='.$orderId,['admin_token'=>$csrf,'status'=>'PENDING','version'=>$current['version']]);
    lifecycleCheck(dbStatement('SELECT status FROM orders WHERE id=?',[$orderId])->fetchColumn()==='COMPLETED','Terminal immutable');$results[]='PASS 6 history events and terminal state protection';
    foreach(['index.php','menu.php','cart.php','checkout.php','admin/login.php','admin/orders.php','api/orders.php','api/tracking.php?token=bad'] as $path) {
        $r=requestAudit($staff,$path);lifecycleCheck(stripos($r['raw'],'Cache-Control: no-store')!==false,'No-store '.$path);
    }
    $results[]='PASS no-store dynamic/customer/admin/API responses';
    $bad=requestAudit($customer,'api/tracking.php?token[]=bad');lifecycleCheck($bad['status']===404,'Malformed token returns 404');
    $guest=requestAudit($customer,'api/orders.php');$results[]='OBSERVATION guest staff API: HTTP '.$guest['status'].' after redirect to '.$guest['url'].' (HTML login, not JSON 401)';
    echo implode("\n",$results),"\n";
} finally {
    if(isset($originalStock))dbStatement("UPDATE stock_resources SET status=? WHERE name='Lavašas'",[$originalStock]);
    foreach($settings as $r) dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$r['setting_value'],$r['setting_key']]);
    foreach($hours as $r) dbStatement('UPDATE opening_hours SET opens=?,closes=?,is_closed=? WHERE weekday=?',[$r['opens'],$r['closes'],$r['is_closed'],$r['weekday']]);
    if($orderId) { foreach(['order_item_options'=>'order_item_id IN (SELECT id FROM order_items WHERE order_id=?)','order_status_history'=>'order_id=?','order_items'=>'order_id=?','orders'=>'id=?'] as $table=>$where) dbStatement('DELETE FROM '.$table.' WHERE '.$where,[$orderId]); }
    if($staffId) dbStatement('DELETE FROM staff_users WHERE id=?',[$staffId]);
    $known=array_column($slots,'id');foreach(dbStatement('SELECT id FROM pickup_slots')->fetchAll(PDO::FETCH_COLUMN) as $id) if(!in_array($id,$known)) dbStatement('DELETE FROM pickup_slots WHERE id=?',[$id]);
    foreach($slots as $r) dbStatement('UPDATE pickup_slots SET reserved=? WHERE id=?',[$r['reserved'],$r['id']]);
    curl_close($customer);curl_close($staff);
}
exit($paymentGap?1:0);

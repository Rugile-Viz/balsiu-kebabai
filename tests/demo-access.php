<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
if(stream_isatty(STDOUT)||trim(fgets(STDIN))!=='browser-fixture')exit(1);
$pdo=getDb();
$pdo->beginTransaction();
try{
    foreach(['ADMIN','STAFF'] as $role){
        $password=bin2hex(random_bytes(24));
        $username='demo_'.strtolower($role);
        $stmt=dbStatement('UPDATE staff_users SET password_hash=?,session_version=session_version+1 WHERE username=? AND role=?',
            [password_hash($password,PASSWORD_DEFAULT),$username,$role]);
        if($stmt->rowCount()!==1)throw new RuntimeException('Missing demo fixture');
        $accounts[$role]=compact('username','password');
    }
    foreach(['PENDING','ACCEPTED','PREPARING','READY','COMPLETED','REJECTED','CANCELLED','NO_SHOW'] as $status){
        $id=dbStatement('SELECT id FROM orders WHERE idempotency_key=?',[hash('sha256','demo-university-'.$status)])->fetchColumn();
        if(!$id)throw new RuntimeException('Missing demo order');
        $token=bin2hex(random_bytes(32));
        dbStatement('UPDATE orders SET tracking_token_hash=? WHERE id=?',[hash('sha256',$token),$id]);
        $orders[$status]=['id'=>$id,'tracking_url'=>TEST_BASE_URL.'order-success.php?token='.$token];
    }
    $product=dbStatement("SELECT p.id,MIN(v.id) variant_id,MIN(o.id) option_id FROM products p
        JOIN product_variants v ON v.product_id=p.id JOIN product_modifier_groups g ON g.product_id=p.id
        JOIN modifier_options o ON o.group_id=g.group_id WHERE p.menu_key='demo-university' GROUP BY p.id")->fetch();
    $pdo->commit();
    echo json_encode(compact('orders','product','accounts'),JSON_THROW_ON_ERROR);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

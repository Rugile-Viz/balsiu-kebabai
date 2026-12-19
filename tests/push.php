<?php
require __DIR__.'/bootstrap.php';
require_once dirname(__DIR__).'/includes/push.php';
configurePushOpenSSL();
require_once dirname(__DIR__).'/vendor/autoload.php';
function pushCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
pushCheck(validPushEndpoint('https://fcm.googleapis.com/fcm/send/test'),'Browser push endpoint accepted');
foreach(['https://127.0.0.1/test','http://fcm.googleapis.com/test','https://fcm.googleapis.com.evil.test/a','https://user@fcm.googleapis.com/a','https://fcm.googleapis.com:444/a'] as $url)pushCheck(!validPushEndpoint($url),'Unsafe endpoint rejected');
$id=null;
try {
 dbStatement("INSERT INTO orders(customer_name,customer_phone,pickup_time,payment_method,total_price,status) VALUES('Push-Test','0000000000',NOW(),'PAY_AT_PICKUP',1,'ACCEPTED')");$id=(int)getDb()->lastInsertId();
 $recipient=Minishlink\WebPush\VAPID::createVapidKeys();
 $auth=rtrim(strtr(base64_encode(random_bytes(16)),'+/','-_'),'=');
 dbStatement('INSERT INTO push_subscriptions(order_id,endpoint_hash,endpoint,public_key,auth_token,language) VALUES(?,?,?,?,?,?)',[$id,hash('sha256','https://fcm.googleapis.com/fcm/send/test'),'https://fcm.googleapis.com/fcm/send/test',$recipient['publicKey'],$auth,'lt']);
 dbStatement('INSERT INTO push_outbox(order_id,order_version) VALUES(?,1)',[$id]);
 $history=[];
 $mock=new GuzzleHttp\Handler\MockHandler([new GuzzleHttp\Psr7\Response(201),new GuzzleHttp\Psr7\Response(503),new GuzzleHttp\Psr7\Response(410)]);
 $stack=GuzzleHttp\HandlerStack::create($mock);$stack->push(GuzzleHttp\Middleware::history($history));
 $sender=new Minishlink\WebPush\WebPush(['VAPID'=>pushConfig()],['TTL'=>3600],5,['handler'=>$stack]);
 sendPendingPush($id,$sender);
 pushCheck(count($history)===1 && $history[0]['request']->hasHeader('Authorization') && $history[0]['request']->getHeaderLine('Content-Encoding')==='aes128gcm','Real VAPID signing and encrypted Web Push request (mock HTTP transport)');
 pushCheck(!str_contains((string)$history[0]['request']->getBody(),'Push-Test'),'No customer name in transmitted payload');
 pushCheck((bool)dbStatement('SELECT delivered_at FROM push_outbox WHERE order_id=?',[$id])->fetchColumn(),'Successful delivery acknowledged');
 dbStatement('INSERT INTO push_outbox(order_id,order_version) VALUES(?,2)',[$id]);
 sendPendingPush($id,$sender);
 pushCheck(!dbStatement('SELECT delivered_at FROM push_outbox WHERE order_id=? AND order_version=2',[$id])->fetchColumn(),'Temporary push failure retained for retry');
 sendPendingPush($id,$sender);
 pushCheck((int)dbStatement('SELECT COUNT(*) FROM push_subscriptions WHERE order_id=?',[$id])->fetchColumn()===0,'Expired browser subscription removed');
 pushCheck((int)dbStatement('SELECT attempts FROM push_outbox WHERE order_id=? AND order_version=2',[$id])->fetchColumn()===2,'Retry counted');
} finally {if($id)dbStatement('DELETE FROM orders WHERE id=?',[$id]);}

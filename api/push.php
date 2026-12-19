<?php
require_once dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/push.php';
header('Content-Type: application/json');
try {
 if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit;}
 if((int)($_SERVER['CONTENT_LENGTH']??0)>8192) throw new InvalidArgumentException('Too large');
 $raw=file_get_contents('php://input',false,null,0,8193);
 if(strlen($raw)>8192)throw new InvalidArgumentException('Too large');
 $data=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
 if(!is_array($data))throw new InvalidArgumentException('Invalid request');
 validateCartToken($data['csrf']??null);
 $token=$data['token']??'';
 if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new InvalidArgumentException('Invalid tracking link');
 $order=dbStatement('SELECT id FROM orders WHERE tracking_token_hash=? AND anonymized_at IS NULL AND created_at>DATE_SUB(NOW(),INTERVAL 7 DAY)',[hash('sha256',$token)])->fetch();
 if(!$order) throw new InvalidArgumentException('Order unavailable');
 $sub=$data['subscription']??[];
 if(!is_array($sub))throw new InvalidArgumentException('Invalid subscription');
 $endpoint=$sub['endpoint']??'';
 if(!is_string($endpoint)||!validPushEndpoint($endpoint)) throw new InvalidArgumentException('Unsupported push endpoint');
 $action=$data['action']??'';
 if(!in_array($action,['subscribe','remove','status'],true)) throw new InvalidArgumentException('Invalid action');
 if($action==='status'){
  echo json_encode(['ok'=>true,'subscribed'=>(bool)dbStatement('SELECT id FROM push_subscriptions WHERE order_id=? AND endpoint_hash=?',[$order['id'],hash('sha256',$endpoint)])->fetchColumn()]);exit;
 }
 if($action==='remove'){
  dbStatement('DELETE FROM push_subscriptions WHERE order_id=? AND endpoint_hash=?',[$order['id'],hash('sha256',$endpoint)]);
 }else{
  foreach(['p256dh'=>[87,87],'auth'=>[22,24]] as $key=>$length){$v=$sub['keys'][$key]??'';if(!is_string($v)||strlen($v)<$length[0]||strlen($v)>$length[1]||!preg_match('/^[A-Za-z0-9_-]+={0,2}$/D',$v))throw new InvalidArgumentException('Invalid subscription key');}
  if(!pushConfig()) throw new InvalidArgumentException('Push not configured');
  $count=(int)dbStatement('SELECT COUNT(*) FROM push_subscriptions WHERE order_id=?',[$order['id']])->fetchColumn();
  if($count>=10 && !dbStatement('SELECT id FROM push_subscriptions WHERE order_id=? AND endpoint_hash=?',[$order['id'],hash('sha256',$endpoint)])->fetch())throw new InvalidArgumentException('Subscription limit');
  dbStatement('INSERT INTO push_subscriptions(order_id,endpoint_hash,endpoint,public_key,auth_token,language) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE public_key=VALUES(public_key),auth_token=VALUES(auth_token),language=VALUES(language)',[$order['id'],hash('sha256',$endpoint),$endpoint,$sub['keys']['p256dh'],$sub['keys']['auth'],language()]);
 }
 echo '{"ok":true}';
}catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo '{"ok":false}';}

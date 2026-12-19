<?php
require dirname(__DIR__).'/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
$token=$_GET['token']??'';
if(!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)) {http_response_code(404);echo '{}';exit;}
$order=dbStatement('SELECT CAST(id AS CHAR) AS public_number,status,payment_status,requested_pickup_at,estimated_prep_minutes,estimated_ready_at,version FROM orders WHERE tracking_token_hash=? AND anonymized_at IS NULL',[hash('sha256',$token)])->fetch();
if(!$order){http_response_code(404);echo '{}';exit;}
$order['message']=t('status.'.$order['status']);
echo json_encode($order,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);

<?php
// Browser subscriptions are scoped to the secret tracking link, never a phone lookup.
function pushConfig(): array {
    $file=dirname(__DIR__).'/config/push.php';
    return is_file($file) ? require $file : [];
}
function validPushEndpoint(string $endpoint): bool {
    $p=parse_url($endpoint);
    return strlen($endpoint)<=2048 && is_array($p) && ($p['scheme']??'')==='https'
        && !isset($p['user']) && !isset($p['pass']) && !isset($p['fragment']) && ($p['port']??443)===443
        && in_array(strtolower($p['host']??''),['fcm.googleapis.com','updates.push.services.mozilla.com','web.push.apple.com'],true);
}
function sendPendingPush(?int $orderId=null, ?Minishlink\WebPush\WebPush $transport=null): void {
    $config=pushConfig(); if(empty($config['publicKey']) || empty($config['privateKey'])) return;
    require_once dirname(__DIR__).'/vendor/autoload.php';
    $lock='balsiu:push:'.databaseConfig()['name'];
    if((int)dbStatement('SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()!==1) return;
    try {
        // XAMPP ships OpenSSL configuration outside PHP's default search path.
        configurePushOpenSSL();
        $push=$transport??new Minishlink\WebPush\WebPush(['VAPID'=>$config],['TTL'=>3600,'urgency'=>'high'],5);
        $events=dbStatement('SELECT * FROM push_outbox WHERE delivered_at IS NULL AND attempts<5'.($orderId===null?'':' AND order_id='.(int)$orderId).' ORDER BY id LIMIT 30')->fetchAll();
        foreach($events as $event){
            dbStatement('UPDATE push_outbox SET attempts=attempts+1 WHERE id=?',[$event['id']]);
            $order=dbStatement('SELECT status,estimated_ready_at FROM orders WHERE id=? AND anonymized_at IS NULL',[$event['order_id']])->fetch();
            $subs=$order?dbStatement('SELECT * FROM push_subscriptions WHERE order_id=?',[$event['order_id']])->fetchAll():[];
            $ok=true;
            foreach($subs as $sub){
                if(!validPushEndpoint($sub['endpoint'])){dbStatement('DELETE FROM push_subscriptions WHERE id=?',[$sub['id']]);continue;}
                $en=$sub['language']==='en';
                $labels=translations();
                $body=$labels['status.'.$order['status']][$en?1:0]??$order['status'];
                if($order['estimated_ready_at']) $body.=' '.($en?'Estimated ready: ':'Planuojama paruošti: ').$order['estimated_ready_at'];
                $payload=json_encode(['title'=>dbStatement("SELECT setting_value FROM settings WHERE setting_key='business_name'")->fetchColumn(). ' '.$event['order_id'],'body'=>$body,'order_id'=>(int)$event['order_id']],JSON_UNESCAPED_UNICODE);
                try {
                    $subscription=Minishlink\WebPush\Subscription::create(['endpoint'=>$sub['endpoint'],'contentEncoding'=>'aes128gcm','keys'=>['p256dh'=>$sub['public_key'],'auth'=>$sub['auth_token']]]);
                    $report=$push->sendOneNotification($subscription,$payload);
                    if($report->isSubscriptionExpired()) dbStatement('DELETE FROM push_subscriptions WHERE id=?',[$sub['id']]);
                    elseif(!$report->isSuccess()) $ok=false;
                } catch(Throwable $e){$ok=false;error_log('Web Push delivery failed for subscription '.(int)$sub['id']);}
            }
            if($ok) dbStatement('UPDATE push_outbox SET delivered_at=NOW() WHERE id=?',[$event['id']]);
        }
        dbStatement('DELETE s FROM push_subscriptions s JOIN orders o ON o.id=s.order_id WHERE o.anonymized_at IS NOT NULL OR o.created_at<DATE_SUB(NOW(),INTERVAL 7 DAY)');
    } finally {dbStatement('SELECT RELEASE_LOCK(?)',[$lock]);}
}
function configurePushOpenSSL(): void {
    if(getenv('OPENSSL_CONF')) return;
    $path=dirname(__DIR__,3).'/apache/conf/openssl.cnf';
    if(is_file($path)) putenv('OPENSSL_CONF='.$path);
}
function dispatchPushQueue(int $orderId): void {
    configurePushOpenSSL();
    // Windows OpenSSL needs its configuration before a PHP process starts.
    $cli=dirname(__DIR__,3).'/php/php.exe';
    if(PHP_OS_FAMILY==='Windows' && is_file($cli)){
        $process=proc_open([$cli,dirname(__DIR__).'/bin/push.php','--order='.$orderId],
            [0=>['file','NUL','r'],1=>['file','NUL','w'],2=>['file',dirname(__DIR__).'/var/push-worker.log','a']],$pipes,
            dirname(__DIR__),null,['bypass_shell'=>true,'create_no_window'=>true]);
        if(!is_resource($process) || proc_close($process)!==0) error_log('Web Push queue delivery deferred');
    }else{sendPendingPush($orderId);}
}

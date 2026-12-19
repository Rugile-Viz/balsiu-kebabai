<?php
require __DIR__ . '/bootstrap.php';
function assertRole(bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } }
$username = 'staff_test_' . bin2hex(random_bytes(6));
$password = bin2hex(random_bytes(16));
$oldOnlineEnabled=setting('online_enabled');
$oldPause=setting('paused_until');
dbStatement("INSERT INTO staff_users(username,password_hash,role) VALUES (?,?,'STAFF')", [$username,password_hash($password,PASSWORD_DEFAULT)]);
$id = (int)getDb()->lastInsertId();
$client = curl_init();
curl_setopt_array($client,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>10]);
function roleRequest(string $path, ?array $post=null): string {
    global $client;
    curl_setopt($client,CURLOPT_URL,TEST_BASE_URL.$path);
    curl_setopt($client,CURLOPT_POST,$post!==null);
    if ($post!==null) { curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($post)); }
    $body=curl_exec($client);
    assertRole(is_string($body),'HTTP failed');
    return $body;
}
try {
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='online_enabled'");
    $html=roleRequest('admin/login.php');
    preg_match('/name="admin_token" value="([a-f0-9]+)"/',$html,$match);
    roleRequest('admin/login.php',['admin_token'=>$match[1],'username'=>$username,'password'=>$password]);
    assertRole(str_ends_with(curl_getinfo($client,CURLINFO_EFFECTIVE_URL),'/admin/index.php'),'Staff login');
    foreach(['products.php','product-add.php','product-edit.php?id=1','categories.php','catalog.php','relations.php','settings.php','hours.php','staff.php','resources.php'] as $path) {
        roleRequest('admin/'.$path);
        assertRole(curl_getinfo($client,CURLINFO_HTTP_CODE)===403,'STAFF endpoint denied: '.$path);
    }
    roleRequest('admin/orders.php');
    assertRole(curl_getinfo($client,CURLINFO_HTTP_CODE)===200,'Staff order access');
    $html=roleRequest('admin/index.php');
    assertRole(str_contains($html,'Užsakymai internetu šiuo metu neaktyvuoti.')
        && (str_contains($html,'admin/orders.php')===hasActiveOrders()) && !str_contains($html,'admin/online.php')
        && str_contains($html,'Atsargos ir prieinamumas'),'STAFF menu-only dashboard');
    $html=roleRequest('admin/orders.php');
    assertRole(!str_contains($html,'data-poll-url') && !str_contains($html,'enable-sound'),'No live alerts');
    foreach(dashboardOrders(false) as $order){
        assertRole((bool)allowedOrderTransitions($order['status']),'Only active orders');
    }
    $html=roleRequest('admin/availability.php');
    preg_match('/name="admin_token" value="([a-f0-9]+)"/',$html,$match);
    $product=dbStatement("SELECT id,availability FROM products WHERE menu_key='current-wrap'")->fetch();
    $stock=dbStatement("SELECT id,status FROM stock_resources WHERE name='Falafeliai'")->fetch();
    $availability=$stock['status']==='LOW'?'AVAILABLE':'LOW';
    try {
        roleRequest('admin/availability.php',['admin_token'=>$match[1],'resource'=>$stock['id'],'status'=>$availability]);
        assertRole(dbStatement('SELECT status FROM stock_resources WHERE id=?',[$stock['id']])->fetchColumn()===$availability,'STAFF availability');
    } finally {dbStatement('UPDATE stock_resources SET status=? WHERE id=?',[$stock['status'],$stock['id']]);}
    roleRequest('admin/relations.php',['admin_token'=>$match[1],'kind'=>'product_allergens','action'=>'save_allergens','left_id'=>$product['id'],'assignments'=>[1]]);
    assertRole(curl_getinfo($client,CURLINFO_HTTP_CODE)===403,'STAFF cannot change allergens');
    roleRequest('admin/settings.php',['admin_token'=>$match[1],'mode_action'=>'activation_start']);
    assertRole(curl_getinfo($client,CURLINFO_HTTP_CODE)===403 && !globalOrderingEnabled(),'STAFF activation denied');
    roleRequest('api/orders.php');
    assertRole(curl_getinfo($client,CURLINFO_HTTP_CODE)===403,'Disabled polling blocked');
    dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='online_enabled'");
    roleRequest('admin/online.php',['admin_token'=>$match[1],'pause'=>'manual']);
    assertRole(setting('paused_until')==='manual','STAFF can pause');
    roleRequest('admin/online.php',['admin_token'=>$match[1],'pause'=>'resume']);
    assertRole(setting('paused_until')==='','STAFF can resume');
    dbStatement('UPDATE staff_users SET session_version=session_version+1 WHERE id=?',[$id]);
    roleRequest('admin/orders.php');
    assertRole(str_ends_with(curl_getinfo($client,CURLINFO_EFFECTIVE_URL),'/admin/login.php'),'Revoke existing session');
    foreach (['staff_last_activity'=>time()-1801,'staff_authenticated_at'=>time()-43201] as $field=>$expired) {
        $_SESSION=['admin_id'=>$id,'staff_session_version'=>2,'staff_last_activity'=>time(),'staff_authenticated_at'=>time()];
        $_SESSION[$field]=$expired;
        assertRole(!adminLoggedIn(),'Timeout '.$field);
    }
    echo "PASS: STAFF permissions, session revoke, inactivity and absolute expiry\n";
} finally {
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldPause,'paused_until']);
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldOnlineEnabled,'online_enabled']);
    dbStatement('DELETE FROM staff_users WHERE id=?',[$id]);
    curl_close($client);
}

<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
openTestKitchen();
date_default_timezone_set('Europe/Vilnius');
function ensure(bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } }
$client = curl_init();
curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 10]);
function visit(string $page, ?array $data = null, int $status = 200): string {
    global $client;
    curl_setopt($client, CURLOPT_URL, TEST_BASE_URL . $page);
    curl_setopt($client, CURLOPT_POST, $data !== null);
    if ($data !== null) { curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($data)); }
    $html = curl_exec($client);
    ensure(is_string($html), curl_error($client));
    ensure(curl_getinfo($client, CURLINFO_HTTP_CODE) === $status, 'HTTP status: ' . $page . ' ' . $html);
    ensure(!preg_match('/Warning:|Fatal error|Parse error/', $html), 'PHP runtime error');
    return $html;
}
function checkoutToken(): string {
    $html = visit('checkout.php');
    ensure((bool)preg_match('/name="checkout_token" value="([a-f0-9]+)"/', $html, $match), 'checkout token');
    return $match[1];
}
$product=dbStatement("SELECT p.*,o.id sauce FROM products p JOIN product_modifier_groups m ON p.id=m.product_id JOIN modifier_options o ON o.group_id=m.group_id WHERE p.menu_key='current-fries-cone' AND o.name_en='No sauce'")->fetch();
$marker = 'Audit-' . bin2hex(random_bytes(8));
$form = ['customer_note' => $marker, 'customer_name'=>'Ignored', 'customer_phone' => '0 600-00000', 'pickup_choice' => '30', 'payment_method' => 'PAY_AT_PICKUP', 'place_order' => '1'];
$oldSettings=dbStatement('SELECT * FROM settings')->fetchAll();
$oldHours=dbStatement('SELECT * FROM opening_hours')->fetchAll();
dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed')");
dbStatement("UPDATE settings SET setting_value='1000' WHERE setting_key='slot_capacity'");
dbStatement("UPDATE opening_hours SET opens='00:00:00',closes='23:59:00',is_closed=0");
$orderId = null;
try {
    visit('order-success.php?order_id=1', null, 404);
    $html = visit('menu.php');
    preg_match('/name="cart_token" value="([a-f0-9]+)"/', $html, $match);
    visit('menu.php', ['options'=>[$product['sauce']],'product_id' => $product['id'], 'cart_token' => $match[1]]);
    $resource=dbStatement('SELECT r.id,r.status FROM stock_resources r JOIN stock_products s ON s.resource_id=r.id WHERE target_id=?',[$product['id']])->fetch();
    ensure((bool)$resource,'Checkout fixture has a resource');
    $stale=$form+['checkout_token'=>checkoutToken()];
    visit('checkout.php',$stale);
    try{
        dbStatement("UPDATE stock_resources SET status='OUT' WHERE id=?",[$resource['id']]);
        visit('checkout.php',$stale+['confirmed'=>'1']);
        ensure(!dbStatement('SELECT id FROM orders WHERE customer_note=?',[$marker])->fetchColumn(),'Stale checkout rejected');
        echo "PASS: stale checkout blocked after ingredient shortage\n";
    }finally{
        dbStatement('UPDATE stock_resources SET status=? WHERE id=?',[$resource['status'],$resource['id']]);
    }
    visit('menu.php', ['options'=>[$product['sauce']],'product_id'=>$product['id'],'cart_token'=>$match[1]]);
    foreach ([['customer_phone' => 'abc'],['customer_phone'=>'1234567'],['customer_phone'=>'+37051234567'],['customer_phone'=>'+370612345678'],['customer_phone'=>'861234567'],['phone_prefix'=>'+44'], ['customer_note' => ['bad']], ['pickup_choice' => ''], ['pickup_choice' => '60'], ['payment_method' => 'hacked'], ['checkout_token' => 'wrong']] as $invalid) {
        $post = array_merge($form, ['checkout_token' => checkoutToken()], $invalid);
        $html = visit('checkout.php', $post);
        ensure(strpos($html, 'role="alert"') !== false, 'Invalid input rejected');
        ensure((int)dbStatement('SELECT COUNT(*) FROM orders WHERE customer_note = ?', [$marker])->fetchColumn() === 0, 'No invalid order saved');
    }
    $form['checkout_token'] = checkoutToken();
    $html = visit('checkout.php', $form + ['price' => '0.01', 'total_price' => '0.01']);
    ensure((int)dbStatement('SELECT COUNT(*) FROM orders WHERE customer_note = ?', [$marker])->fetchColumn()===0, 'Review does not create order');
    $html=visit('checkout.php',$form+['confirmed'=>'1']);
    $order = dbStatement('SELECT * FROM orders WHERE customer_note = ?', [$marker])->fetch();
    ensure((bool)$order, 'Order saved');
    $orderId = (int)$order['id'];
    ensure($order['customer_phone']==='+37060000000','Normalized mobile number');
    ensure($order['customer_name']==='','Ignore unrequested customer names');
    ensure($order['total_price'] === $product['price'], 'Price from DB');
    $items = dbStatement('SELECT * FROM order_items WHERE order_id = ?', [$orderId])->fetchAll();
    ensure(count($items) === 1 && (int)$items[0]['product_id'] === (int)$product['id'], 'Order items saved');
    ensure($order['public_number']===(string)$orderId && str_contains($html,'id="order-code">'.$orderId.'</strong>'), 'Numeric order confirmation');
    visit('checkout.php', $form);
    ensure((int)dbStatement('SELECT COUNT(*) FROM orders WHERE customer_note = ?', [$marker])->fetchColumn() === 1, 'Replay does not duplicate order');
    $history=dbStatement('SELECT from_status,to_status,staff_user_id FROM order_status_history WHERE order_id=?',[$orderId])->fetchAll();
    ensure($history===[['from_status'=>null,'to_status'=>'PENDING','staff_user_id'=>null]],'One initial event after replay');
    ensure(strpos(strip_tags(visit('cart.php')), 'Krepšelis (0)') !== false, 'Cart cleared');
    curl_setopt($client, CURLOPT_COOKIELIST, 'ALL');
    visit('order-success.php?order_id=' . $orderId, null, 404);
    echo "PASS: checkout validation, CSRF, real order/items, DB price, confirmation ownership, replay, empty cart\n";
} finally {
    foreach($oldSettings as $row){dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$row['setting_value'],$row['setting_key']]);}
    foreach($oldHours as $row){dbStatement('UPDATE opening_hours SET opens=?,closes=?,is_closed=? WHERE weekday=?',[$row['opens'],$row['closes'],$row['is_closed'],$row['weekday']]);}
    // Only delete the unique test order, including if a later assertion failed.
    foreach (dbStatement('SELECT id FROM orders WHERE customer_note = ?', [$marker])->fetchAll() as $row) {
        dbStatement('DELETE FROM order_status_history WHERE order_id=?',[$row['id']]);
        dbStatement('DELETE FROM order_item_options WHERE order_item_id IN (SELECT id FROM order_items WHERE order_id=?)',[$row['id']]);
        dbStatement('DELETE FROM order_items WHERE order_id = ?', [$row['id']]);
        dbStatement('DELETE FROM orders WHERE id = ?', [$row['id']]);
    }
    curl_close($client);
}

<?php
// Run: C:\xampp\php\php.exe tests/cart.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
openTestKitchen();
function check(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
// Exercise plain cart lines independently of the current menu's required modifiers.
$fixture='cart-test-'.bin2hex(random_bytes(6));
register_shutdown_function(static function()use($fixture){
    dbStatement('DELETE FROM products WHERE menu_key IN (?,?)',[$fixture.'1',$fixture.'2']);
});
foreach([1,2] as $i){
    dbStatement('INSERT INTO products(category_id,name,price,menu_key) SELECT id,?,?,? FROM categories LIMIT 1',[$fixture.$i,2+$i,$fixture.$i]);
}
$products = array_values(array_filter(getMenuItems(), fn($p)=>!productConfiguration((int)$p['id'])['variants'] && !productConfiguration((int)$p['id'])['groups']));
check(count($products) >= 2, 'Need two active products for integration test');
$id = (int) $products[0]['id'];
$other = (int) $products[1]['id'];
$price = (float) $products[0]['price'];
$oldOnlineEnabled=setting('online_enabled');
dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='online_enabled'");
$client = curl_init();
curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 10]);
function request(string $page, ?array $data = null): string {
    global $client;
    curl_setopt($client, CURLOPT_URL, TEST_BASE_URL . $page);
    curl_setopt($client, CURLOPT_POST, $data !== null);
    if ($data !== null) { curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($data)); }
    $html = curl_exec($client);
    check(is_string($html), 'HTTP request: ' . curl_error($client));
    check(curl_getinfo($client, CURLINFO_HTTP_CODE) === 200, 'HTTP status');
    check(!preg_match('/Fatal error|Warning:|Parse error/', $html), 'PHP runtime error');
    return $html;
}
function countIs(string $html, int $count): void {
    check(strpos(strip_tags($html), 'Krepšelis (' . $count . ')') !== false, 'Navigation count ' . $count);
}
$token='';
function action(string $action, int $id = 0, array $extra = []): string {
    global $token;
    return request('cart.php', array_merge(['action' => $action, 'product_id' => $id, 'cart_token' => $token], $extra));
}
try {
    $html = request('menu.php');
    check((bool) preg_match('/name="cart_token" value="([a-f0-9]+)"/', $html, $match), 'CSRF token');
    $token = $match[1];
    $html = request('menu.php', ['product_id' => $id, 'cart_token' => $token, 'price' => '0.01']);
    countIs($html, 1);
    check(strpos($html, money($price)) !== false, 'DB price, ignoring POST price');
    countIs(request('menu.php', ['product_id' => $id, 'cart_token' => $token]), 2);
    countIs(action('increase', $id), 3);
    countIs(action('decrease', $id), 2);
    countIs(action('update', $id, ['quantity' => '4']), 4);
    $html = action('add', $other);
    countIs($html, 5);
    $total = $price * 4 + (float)$products[1]['price'];
    check(strpos(strip_tags($html), 'Bendra suma: ' . money($total)) !== false, 'Cart total');
    countIs(request('cart.php'), 5); // Refresh must not repeat last operation.
    countIs(request('checkout.php'), 5);
    foreach (['1abc', '-1', '0', '999999999999999999999', ['bad']] as $badId) {
        countIs(request('menu.php', ['product_id' => $badId, 'cart_token' => $token]), 5);
    }
    countIs(request('menu.php', ['product_id' => 2147483647, 'cart_token' => $token]), 5);
    foreach (['-1', '100', '1.5', 'oops', ['bad']] as $badQuantity) {
        countIs(action('update', $id, ['quantity' => $badQuantity]), 5);
    }
    countIs(action('clear', 0, ['cart_token' => 'wrong']), 5);
    countIs(action('remove', $other), 4);
    countIs(action('update', $id, ['quantity' => 0]), 0);
    countIs(action('add', $id), 1);
    countIs(action('decrease', $id), 0);
    countIs(action('add', $id), 1);
    countIs(action('update', $id, ['quantity' => 99]), 99);
    countIs(action('increase', $id), 99);
    countIs(action('clear'), 0);
    echo "PASS HTTP: add, repeat add, +, -, update, remove, clear, zero, limits, counts, totals, redirect refresh, checkout, invalid ID/quantity, POST price, CSRF\n";
} finally {
    if($token!==''){action('clear');}
    curl_close($client);
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldOnlineEnabled,'online_enabled']);
}

$pdo = getDb();
$pdo->beginTransaction();
try {
    $cart = addProductToCart([], $id, 2);
    $stmt = $pdo->prepare('UPDATE products SET price = :price WHERE id = :id');
    $stmt->execute([':price' => '12.34', ':id' => $id]);
    $cart = refreshCart($cart);
    check(getCartTotal($cart) === 24.68, 'Refresh DB price');
    $stmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = :id');
    $stmt->execute([':id' => $id]);
    check(refreshCart($cart) === [], 'Remove inactive product');
    $rejected = false;
    try { addProductToCart([], $id); } catch (InvalidArgumentException $e) { $rejected = true; }
    check($rejected, 'Reject inactive product');
    echo "PASS DB: changed price, inactive product, monetary total; all DB test changes rolled back\n";
} finally { $pdo->rollBack(); }

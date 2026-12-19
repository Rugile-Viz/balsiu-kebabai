<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
openTestKitchen();
function verify(bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } }
$suffix = bin2hex(random_bytes(6));
$username = 'test_' . $suffix;
$password = bin2hex(random_bytes(16));
$categoryId = $productId = $orderId = $adminId = null;
$allergenIds=[];
$productAllergenLinks=[];
$variantAllergenLinks=[];
$optionAllergenLinks=[];
$oldOnlineEnabled=setting('online_enabled');
$oldHoursConfirmed=setting('hours_confirmed');
$oldPausedUntil=setting('paused_until');
$client = curl_init();
curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 10]);
function web(string $page, ?array $data = null, int $status = 200): string {
    global $client;
    curl_setopt($client, CURLOPT_URL, TEST_BASE_URL . $page);
    curl_setopt($client, CURLOPT_POST, $data !== null);
    if ($data !== null) { curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($data)); }
    $html = curl_exec($client);
    verify(is_string($html), 'HTTP ' . curl_error($client));
    verify(curl_getinfo($client, CURLINFO_HTTP_CODE) === $status, 'Status ' . $page);
    verify(!preg_match('/Fatal error|Warning:|Parse error/', $html), 'Runtime error ' . $page);
    return $html;
}
function token(string $html): string {
    verify((bool)preg_match('/name="admin_token" value="([a-f0-9]+)"/', $html, $match), 'Token missing');
    return $match[1];
}
try {
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='online_enabled'");
    dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='hours_confirmed'");
    foreach (['index.php', 'orders.php', 'order.php?id=1', 'products.php', 'product-add.php', 'product-edit.php?id=1', 'categories.php', 'logout.php'] as $page) {
        web('admin/' . $page);
        verify(strpos(curl_getinfo($client, CURLINFO_EFFECTIVE_URL), '/admin/login.php') !== false, 'Access control ' . $page);
    }
    dbStatement("INSERT INTO staff_users (username, password_hash, role) VALUES (?, ?, 'ADMIN')", [$username, password_hash($password, PASSWORD_DEFAULT)]);
    $adminId = (int)getDb()->lastInsertId();
    $html = web('admin/login.php');
    $html = web('admin/login.php', ['username' => $username, 'password' => 'wrong', 'admin_token' => token($html)]);
    verify(strpos($html, 'Neteisingas') !== false, 'Wrong password');
    $html = web('admin/login.php', ['username' => $username, 'password' => $password, 'admin_token' => token($html)]);
    verify(strpos(curl_getinfo($client, CURLINFO_EFFECTIVE_URL), '/admin/index.php') !== false, 'Login');
    $csrf = token($html);
    foreach(['catalog.php','relations.php','settings.php','hours.php','staff.php','availability.php','online.php'] as $page) { web('admin/'.$page); }
    web('admin/hours.php',['admin_token'=>$csrf,'action'=>'weekly','weekday'=>'1','opens'=>'09:00','closes'=>'18:00']);
    verify(dbStatement('SELECT opens FROM opening_hours WHERE weekday=1')->fetchColumn()==='09:00:00','ADMIN can update opening hours');
    web('admin/hours.php',['admin_token'=>$csrf,'action'=>'weekly','weekday'=>'1','opens'=>'00:00','closes'=>'23:30']);
    $html=web('admin/settings.php');
    verify(strpos($html,'NEAKTYVUOTA')!==false && strpos($html,'name="online_enabled"')===false,'Global ordering is not a one-click setting');
    $html=web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'activation_start']);
    verify(strpos($html,'Įjungus šią funkciją klientai galės pateikti realius užsakymus')!==false,'Activation explanation');
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='hours_confirmed'");
    $html=web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'activation_begin']);
    verify(strpos($html,'ready_menu')!==false && strpos($html,'ready_staff')!==false,'Readiness checklist');
    $html=web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'activation_readiness','ready_menu'=>1]);
    verify(!str_contains($html,'name="activation_word"') && setting('online_enabled')==='0' && setting('hours_confirmed')==='0','Partial readiness rejected');
    $html=web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'activation_readiness','ready_menu'=>1,'ready_availability'=>1,'ready_hours'=>1,'ready_staff'=>1]);
    verify(strpos($html,'name="activation_word"')!==false && setting('hours_confirmed')==='1' && setting('online_enabled')==='0','Final typed confirmation');
    $html=web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'activation_confirm','activation_word'=>'ON']);
    verify(setting('online_enabled')==='0' && strpos($html,'ĮJUNGTI')!==false,'Incorrect final confirmation rejected');
    web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'activation_confirm','activation_word'=>'ĮJUNGTI']);
    verify(setting('online_enabled')==='1','Admin activation confirmed');
    $html=web('menu.php');
    verify(strpos($html,'name="variant_id"')!==false && strpos($html,'modal-add')!==false
        && strpos($html,'data-ordering-enabled="1"')!==false,'Ordering mode enables dish selection and cart action');
    web('admin/online.php',['admin_token'=>$csrf,'pause'=>'15']);
    verify(str_contains(web('menu.php'),'laikinai pristabdyti iki') && !str_contains(web('menu.php'),'modal-add'),'Timed pause');
    web('admin/online.php',['admin_token'=>$csrf,'pause'=>'resume']);
    verify(setting('paused_until')==='','Resume ordering');
    $categoryName = 'Test ' . $suffix . ' <script>alert(1)</script>';
    web('admin/categories.php', ['admin_token' => 'bad', 'name' => $categoryName, 'sort_order' => 3]);
    verify(!dbStatement('SELECT id FROM categories WHERE name = ?', [$categoryName])->fetch(), 'CSRF write');
    $html = web('admin/categories.php', ['admin_token' => $csrf, 'name' => $categoryName, 'sort_order' => 3]);
    $categoryId = (int)dbStatement('SELECT id FROM categories WHERE name = ?', [$categoryName])->fetchColumn();
    verify($categoryId > 0 && strpos($html, '&lt;script&gt;') !== false, 'Category create and escape');
    web('admin/categories.php?id=' . $categoryId, ['admin_token' => $csrf, 'name' => 'Updated ' . $suffix, 'sort_order' => 5]);
    verify((int)dbStatement('SELECT sort_order FROM categories WHERE id = ?', [$categoryId])->fetchColumn() === 5, 'Category edit');
    $form = ['admin_token' => $csrf, 'name' => 'Product ' . $suffix, 'category_id' => $categoryId, 'description' => '<b>Test</b>', 'price' => '9.45', 'image' => '', 'is_active' => 1];
    web('admin/product-add.php', $form);
    $productId = (int)dbStatement('SELECT id FROM products WHERE name = ?', [$form['name']])->fetchColumn();
    verify($productId > 0, 'Product add');
    foreach([
        ['name'=>'Test base '.$suffix,'name_en'=>'Test base EN '.$suffix,'relation'=>'product'],
    ] as $allergenFixture) {
        dbStatement('INSERT INTO allergens(name,name_en) VALUES(?,?)',[$allergenFixture['name'],$allergenFixture['name_en']]);
        $allergenId=(int)getDb()->lastInsertId();$allergenIds[]=$allergenId;
        dbStatement('INSERT INTO product_allergens(product_id,allergen_id) VALUES(?,?)',[$productId,$allergenId]);
        $productAllergenLinks[]=[$productId,$allergenId];
    }
    foreach(getMenuItems() as $configuredProduct) {
        $configured=productConfiguration((int)$configuredProduct['id']);
        if(!$configured['variants'] || !$configured['groups'] || !$configured['groups'][0]['options']){continue;}
        $variant=(int)$configured['variants'][0]['id'];$option=(int)$configured['groups'][0]['options'][0]['id'];
        foreach([
            ['name'=>'Test size '.$suffix,'name_en'=>'Test size EN '.$suffix,'table'=>'variant_allergens','owner'=>$variant],
            ['name'=>'Test extra '.$suffix,'name_en'=>'Test extra EN '.$suffix,'table'=>'modifier_option_allergens','owner'=>$option],
        ] as $fixture) {
            dbStatement('INSERT INTO allergens(name,name_en) VALUES(?,?)',[$fixture['name'],$fixture['name_en']]);
            $allergenId=(int)getDb()->lastInsertId();$allergenIds[]=$allergenId;
            if($fixture['table']==='variant_allergens') {
                dbStatement('INSERT INTO variant_allergens(variant_id,allergen_id) VALUES(?,?)',[$fixture['owner'],$allergenId]);
                $variantAllergenLinks[]=[$fixture['owner'],$allergenId];
            }else{
                dbStatement('INSERT INTO modifier_option_allergens(option_id,allergen_id) VALUES(?,?)',[$fixture['owner'],$allergenId]);
                $optionAllergenLinks[]=[$fixture['owner'],$allergenId];
            }
        }
        break;
    }
    $html=web('menu.php');
    verify(strpos($html,'allergen-popup')!==false && strpos($html,'allergen-trigger')!==false
        && strpos($html,'Jūsų pasirinkimuose')!==false && strpos($html,'Test base '.$suffix)!==false
        && strpos($html,'Test size '.$suffix)!==false && strpos($html,'Test extra '.$suffix)!==false
        && strpos($html,'class="configuration-form"')!==false,'Ordering configurator shows base and choice allergens');
    $html=web('menu.php?lang=en');
    verify(strpos($html,'Test base EN '.$suffix)!==false && strpos($html,'Test size EN '.$suffix)!==false
        && strpos($html,'Test extra EN '.$suffix)!==false,'Allergen names are localized');
    web('menu.php?lang=lt');
    $form['price'] = '-2';
    web('admin/product-edit.php?id=' . $productId, $form);
    verify(dbStatement('SELECT price FROM products WHERE id = ?', [$productId])->fetchColumn() === '9.45', 'Negative price rejected');
    $form['price'] = '10.25';
    web('admin/product-edit.php?id=' . $productId, $form);
    verify(dbStatement('SELECT price FROM products WHERE id = ?', [$productId])->fetchColumn() === '10.25', 'Product edit');
    web('admin/products.php', ['admin_token' => $csrf, 'id' => $productId, 'is_active' => 0]);
    verify(getProductById($productId) === null, 'Hide product');
    web('admin/products.php', ['admin_token' => $csrf, 'id' => $productId, 'is_active' => 1]);
    verify(getProductById($productId) !== null, 'Activate product');
    $html=web('menu.php');
    verify((bool)preg_match('/name="cart_token" value="([a-f0-9]+)"/',$html,$cartTokenMatch),'Menu cart token');
    web('menu.php',['cart_token'=>$cartTokenMatch[1],'product_id'=>$productId]);
    dbStatement('INSERT INTO orders (customer_name, customer_phone, pickup_time, payment_method, total_price) VALUES (?, ?, ?, ?, ?)', ['Test ' . $suffix, '123456789', '2030-01-01 12:00:00', 'Test', '10.25']);
    $orderId = (int)getDb()->lastInsertId();
    dbStatement('UPDATE orders SET customer_note=? WHERE id=?',['<b>Pastaba & test</b>',$orderId]);
    dbStatement('INSERT INTO order_items (order_id, product_id, product_name, quantity, price, options) VALUES (?, ?, ?, ?, ?, ?)', [$orderId, $productId, $form['name'], 1, '10.25', '<script>test</script>']);
    $html = web('admin/order.php?id=' . $orderId);
    verify(strpos($html, '&lt;script&gt;test&lt;/script&gt;') !== false, 'Order escaping');
    verify(str_contains($html,'&lt;b&gt;Pastaba &amp; test&lt;/b&gt;'),'Customer note escapes markup');
    foreach (['ACCEPTED','PREPARING','READY','COMPLETED'] as $status) {
        $version = dbStatement('SELECT version FROM orders WHERE id=?',[$orderId])->fetchColumn();
        web('admin/order.php?id=' . $orderId, ['admin_token' => $csrf, 'status' => $status, 'payment_received'=>'1', 'version'=>$version, 'prep_minutes'=>20]);
        verify(dbStatement('SELECT status FROM orders WHERE id = ?', [$orderId])->fetchColumn() === $status, 'Status update');
    }
    web('admin/order.php?id=' . $orderId, ['admin_token' => $csrf, 'status' => 'INVALID']);
    verify(dbStatement('SELECT status FROM orders WHERE id = ?', [$orderId])->fetchColumn() === 'COMPLETED', 'Invalid status rejected');
    web('admin/orders.php');
    web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'deactivation_start']);
    $html=web('admin/settings.php');
    verify(strpos($html,'Esami užsakymai nebus ištrinti')!==false,'Deactivation warning');
    web('admin/settings.php',['admin_token'=>$csrf,'mode_action'=>'deactivation_confirm']);
    verify(setting('online_enabled')==='0' && dbStatement('SELECT COUNT(*) FROM orders WHERE id=?',[$orderId])->fetchColumn()==1,'Deactivation preserves orders');
    $html=web('admin/orders.php');
    verify(strpos($html,'Užsakymų istorija')!==false && strpos($html,'data-poll-url')===false,'Admin sees history, not live dashboard');
    $html=web('admin/order.php?id='.$orderId);
    verify(strpos($html,'užsakymo būsenos keisti negalima')!==false && strpos($html,'name="status"')===false
        && strpos($html,'prep_minutes')===false && strpos($html,'Būsenų istorija')!==false,'Historical detail is read-only');
    web('api/orders.php',null,403);
    $html=web('admin/online.php');
    verify(strpos($html,'Užsakymų internetu funkcija šiuo metu išjungta')!==false && strpos($html,'Pristabdyti 15 min.')===false,'Pause controls hidden when globally off');
    web('admin/online.php',['admin_token'=>$csrf,'pause'=>'15'],403);
    verify(setting('paused_until')==='','Pause route cannot modify global-off mode');
    $html=web('menu.php');
    verify(strpos(explode('</main>',$html,2)[0],'Užsakymai internetu šiuo metu nepriimami')===false
        && strpos($html,'data-dialog=')!==false && strpos($html,'class="product-dialog product-info-dialog"')!==false
        && strpos($html,'product-info-view')!==false && strpos($html,'class="configuration-form"')===false
        && strpos($html,'name="variant_id"')===false && strpos($html,'modal-add')===false && strpos($html,'name="quantity"')===false
        && strpos($html,'Test base '.$suffix)!==false && strpos($html,'Test size '.$suffix)!==false
        && strpos($html,'Test extra '.$suffix)!==false && strpos($html,'allergen-trigger')!==false
        && strpos($html,'Alergenai pagal pasirinkimą')!==false && strpos($html,'info-choice')!==false
        && strpos($html,'Mėsos pasirinkimai')!==false && strpos($html,'Padažai')!==false
        && strpos($html,'Krepšelis (')===false,'Menu-only dishes open read-only configuration details');
    $html=web('menu.php?lang=en');
    verify(strpos($html,'Test base EN '.$suffix)!==false && strpos($html,'Test size EN '.$suffix)!==false
        && strpos($html,'Test extra EN '.$suffix)!==false && strpos($html,'product-info-view')!==false,
        'Menu-only allergen details retain English names');
    web('menu.php?lang=lt');
    $html=web('index.php');
    verify(strpos($html,'Krepšelis (')===false && strpos($html,'floating-cart')===false
        && strpos($html,'data-dialog=')!==false && strpos($html,'product-info-view')!==false
        && strpos($html,'modal-add')===false,'Menu-only home shows dish details without cart actions');
    $html=web('cart.php');
    verify(strpos($html,'Meniu galite toliau peržiūrėti')!==false && strpos($html,'checkout.php')===false,'Cart route is menu-only while ordering is off');
    $html=web('checkout.php');
    verify(strpos($html,'Užsakymai internetu šiuo metu nepriimami')!==false && strpos($html,'checkout_token')===false,'Checkout route blocks direct order submission');
    web('admin/order.php?id=bad', null, 404);
    web('admin/product-edit.php?id=bad', null, 404);
    web('admin/categories.php?id=bad', null, 404);
    web('admin/logout.php', ['admin_token' => $csrf]);
    web('admin/products.php');
    verify(strpos(curl_getinfo($client, CURLINFO_EFFECTIVE_URL), '/admin/login.php') !== false, 'Logout access control');
    echo "PASS: protected routes, login/logout, CSRF, categories add/edit, products add/edit/hide/activate, orders, all statuses, validation, HTML escaping, 404s\n";
} finally {
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldOnlineEnabled,'online_enabled']);
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldHoursConfirmed,'hours_confirmed']);
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldPausedUntil,'paused_until']);
    // Delete only fixtures created by this run; existing business data is untouched.
    if ($orderId) { dbStatement('DELETE FROM order_status_history WHERE order_id = ?', [$orderId]); dbStatement('DELETE FROM order_items WHERE order_id = ?', [$orderId]); dbStatement('DELETE FROM orders WHERE id = ?', [$orderId]); }
    foreach($productAllergenLinks as [$owner,$allergen]){dbStatement('DELETE FROM product_allergens WHERE product_id=? AND allergen_id=?',[$owner,$allergen]);}
    foreach($variantAllergenLinks as [$owner,$allergen]){dbStatement('DELETE FROM variant_allergens WHERE variant_id=? AND allergen_id=?',[$owner,$allergen]);}
    foreach($optionAllergenLinks as [$owner,$allergen]){dbStatement('DELETE FROM modifier_option_allergens WHERE option_id=? AND allergen_id=?',[$owner,$allergen]);}
    foreach($allergenIds as $allergenId){dbStatement('DELETE FROM allergens WHERE id=?',[$allergenId]);}
    if ($productId) { dbStatement('DELETE FROM products WHERE id = ?', [$productId]); }
    if ($categoryId) { dbStatement('DELETE FROM categories WHERE id = ?', [$categoryId]); }
    if ($adminId) { dbStatement('DELETE FROM staff_users WHERE id = ?', [$adminId]); }
    curl_close($client);
}

<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/pickup.php';
require_once __DIR__ . '/catalog.php';

function dialNumber(string $phone): string
{
    $number=preg_replace('/[^+0-9]/','',$phone);
    return preg_replace('/^0([0-9]{8})$/','+370$1',$number);
}

function publicBusinessName(): string
{
    $name=setting('business_name');
    return $name==='Balsių kebabai' ? t('home.first').' '.t('home.second') : $name;
}

function escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Rate limit survives clearing cookies; file locks serialize concurrent attempts. */
function adminLoginAttempt(string $username, bool $reset = false): void
{
    $key = hash('sha256', mb_strtolower($username, 'UTF-8') . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
    $file = fopen(dirname(__DIR__) . '/var/login-' . $key . '.json', 'c+');
    if (!$file || !flock($file, LOCK_EX)) { throw new RuntimeException('Cannot open login rate limiter'); }
    try {
        $data = json_decode(stream_get_contents($file), true) ?: ['start' => time(), 'count' => 0];
        if ($reset || time() - $data['start'] >= 300) { $data = ['start' => time(), 'count' => 0]; }
        if (!$reset && $data['count'] >= 5) { throw new InvalidArgumentException('Per daug bandymų. Pabandykite po 5 minučių.'); }
        if (!$reset) { $data['count']++; }
        rewind($file); ftruncate($file, 0); fwrite($file, json_encode($data)); fflush($file);
    } finally { flock($file, LOCK_UN); fclose($file); }
}

function checkoutSignature(array $cart): string
{
    ksort($cart);
    return hash('sha256', json_encode($cart, JSON_UNESCAPED_UNICODE));
}

function checkoutData(array $post): array
{
    // Keep the legacy non-null column for old orders, never collect a new name.
    $name = '';
    $raw=$post['customer_phone']??null;
    $prefix=$post['phone_prefix']??'+370';
    if(!is_string($raw) || strlen($raw)>60 || !in_array($prefix,['+370','0'],true)){
        throw new InvalidArgumentException(t('error.phone'));
    }
    $digits=preg_replace('/[\s\x{00A0}-]+/u','',$raw);
    if(!preg_match('/^(?:\+370|370|0)?(6[0-9]{7})$/D',$digits??'',$match)){
        throw new InvalidArgumentException(t('error.phone'));
    }
    $phone='+370'.$match[1];
    $choice=adminText($post,'pickup_choice',4);
    $time=relativePickupTime($choice);
    $payment = $post['payment_method'] ?? 'PAY_AT_PICKUP';
    if ($payment !== 'PAY_AT_PICKUP') {
        throw new InvalidArgumentException('Pasirinkite leistiną atsiskaitymo būdą.');
    }
    return ['customer_name' => $name, 'customer_phone' => $phone, 'pickup_time' => $time->format('Y-m-d H:i:s'), 'pickup_type'=>$choice==='ASAP'?'ASAP':'AFTER_'.$choice, 'payment_method' => $payment, 'customer_note'=>adminText($post,'customer_note',1000,false)];
}

function saveOrder(array $cart, array $customer, string $expectedSignature): int
{
    if (!$cart) { throw new InvalidArgumentException('Krepšelis yra tuščias.'); }
    $pdo = getDb();
    $pdo->beginTransaction();
    try {
        $key=hash('sha256',$_SESSION['checkout_token']??bin2hex(random_bytes(32)));
        $existing=dbStatement('SELECT id FROM orders WHERE idempotency_key=?',[$key])->fetchColumn();
        if($existing) { $pdo->commit();return (int)$existing; }
        reservePickup($customer['pickup_time'],true);
        $recent=dbStatement('SELECT COUNT(*) FROM orders WHERE customer_phone=? AND created_at > DATE_SUB(NOW(),INTERVAL 5 MINUTE)',[$customer['customer_phone']])->fetchColumn();
        if((int)$recent>=3) { throw new InvalidArgumentException('Per daug užsakymų. Pabandykite po kelių minučių.'); }
        ksort($cart);
        $verified = [];
        foreach ($cart as $id => $item) {
            $verified[$id] = configuredItem($item['id'],$item['variant_id']??null,$item['selected_options']??[],$item['quantity'],true,$item['item_note']??'');
        }
        if (!hash_equals($expectedSignature, checkoutSignature($verified))) {
            throw new InvalidArgumentException('Krepšelis arba kainos pasikeitė. Peržiūrėkite sumą ir pateikite užsakymą dar kartą.');
        }
        $total = getCartTotal($verified);
        if ($total > 99999999.99) { throw new InvalidArgumentException('Užsakymo suma per didelė.'); }
        $customer['total_price'] = number_format($total, 2, '.', '');
        dbStatement('INSERT INTO orders (customer_name, customer_phone, pickup_time, pickup_type, payment_method, total_price,customer_note) VALUES (:customer_name, :customer_phone, :pickup_time, :pickup_type, :payment_method, :total_price,:customer_note)', $customer);
        $id = (int)$pdo->lastInsertId();
        dbStatement("INSERT INTO order_status_history(order_id,from_status,to_status,staff_user_id) VALUES (?,NULL,'PENDING',NULL)",[$id]);
        dbStatement("UPDATE orders SET public_number=?, requested_pickup_at=pickup_time, payment_method='PAY_AT_PICKUP' WHERE id=?", [(string)$id, $id]);
        $tracking=bin2hex(random_bytes(32));
        dbStatement('UPDATE orders SET tracking_token_hash=?,idempotency_key=? WHERE id=?',[hash('sha256',$tracking),$key,$id]);
        $_SESSION['last_tracking_token']=$tracking;
        foreach ($verified as $item) {
            $description=implode(', ',array_map(fn($option)=>$option['group_name'].': '.$option['name'],$item['options']));
            dbStatement('INSERT INTO order_items (order_id, product_id, product_name, quantity, price, options,variant_name,base_unit_price,unit_price,line_total,item_note) VALUES (?, ?, ?, ?, ?, ?,?,?,?,?,?)', [$id, $item['id'], $item['name'], $item['quantity'], $item['price'], $description,$item['variant_name'],$item['base_price'],$item['price'],number_format(getCartTotal([$item]),2,'.',''),$item['item_note']===''?null:$item['item_note']]);
            $itemId=(int)$pdo->lastInsertId();
            foreach($item['options'] as $option) { dbStatement('INSERT INTO order_item_options(order_item_id,group_name,option_name,quantity,unit_price_delta) VALUES (?,?,?,1,?)',[$itemId,$option['group_name'],$option['name'],$option['price_delta']]); }
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function dbStatement(string $sql, array $parameters = []): PDOStatement
{
    $statement = getDb()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function adminLoggedIn(): bool
{
    if (!isset($_SESSION['admin_id']) || !is_int($_SESSION['admin_id'])) { return false; }
    $staff = dbStatement('SELECT id, username, role, session_version FROM staff_users WHERE id = ? AND is_active = 1', [$_SESSION['admin_id']])->fetch();
    if (!$staff || (int)$staff['session_version'] !== ($_SESSION['staff_session_version'] ?? 0)
        || time() - ($_SESSION['staff_last_activity'] ?? 0) > 1800
        || time() - ($_SESSION['staff_authenticated_at'] ?? 0) > 43200) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['staff_role'], $_SESSION['admin_token']);
        return false;
    }
    $_SESSION['staff_role'] = $staff['role'];
    $_SESSION['staff_last_activity'] = time();
    return true;
}

function requireAdmin(): void
{
    if (!adminLoggedIn()) {
        header('Location: ' . siteUrl('admin/login.php'), true, 303);
        exit;
    }
}

function requireRole(string $role = 'ADMIN'): void
{
    requireAdmin();
    if (($_SESSION['staff_role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Šiam veiksmui neturite teisių.');
    }
}

function adminToken(): string
{
    if (!isset($_SESSION['admin_token'])) {
        $_SESSION['admin_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_token'];
}

function adminCheckToken(): void
{
    $token = $_POST['admin_token'] ?? null;
    if (!is_string($token) || !hash_equals(adminToken(), $token)) {
        throw new InvalidArgumentException('Forma nebegalioja. Atnaujinkite puslapį ir bandykite dar kartą.');
    }
}

function adminRedirect(string $page, string $message = ''): void
{
    if ($message !== '') { $_SESSION['admin_message'] = $message; }
    header('Location: ' . siteUrl('admin/' . $page), true, 303);
    exit;
}

function adminText(array $data, string $key, int $max, bool $required = true): string
{
    $value = $data[$key] ?? '';
    if (!is_string($value)) { throw new InvalidArgumentException('Netinkami formos duomenys.'); }
    $value = trim($value);
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $max) {
        throw new InvalidArgumentException('Patikrinkite laukus: būtini laukai negali būti tušti, tekstas negali viršyti leidžiamo ilgio.');
    }
    return $value;
}

function orderStatuses(): array
{
    return ['PENDING', 'ACCEPTED', 'PREPARING', 'READY', 'COMPLETED', 'REJECTED', 'CANCELLED', 'NO_SHOW'];
}

function adminProductData(array $post): array
{
    $name = adminText($post, 'name', 150);
    $nameEn = adminText($post, 'name_en', 150, false);
    $description = adminText($post, 'description', 10000, false);
    $descriptionEn = adminText($post, 'description_en', 10000, false);
    $price = str_replace(',', '.', adminText($post, 'price', 11));
    if (!preg_match('/^(0|[1-9][0-9]{0,7})(\.[0-9]{1,2})?$/D', $price)) {
        throw new InvalidArgumentException('Kaina turi būti neneigiamas skaičius su ne daugiau kaip 2 skaitmenimis po kablelio.');
    }
    $categoryId = cartInteger($post['category_id'] ?? null);
    if (!dbStatement('SELECT id FROM categories WHERE id = ?', [$categoryId])->fetch()) {
        throw new InvalidArgumentException('Pasirinkite egzistuojančią kategoriją.');
    }
    $image = adminText($post, 'image', 255, false);
    if ($image !== '' && (!preg_match('/^[\p{L}\p{N} _+.\-]+\.(jpg|jpeg|png|webp|gif)$/iuD', $image)
        || basename($image) !== $image || !is_file(dirname(__DIR__) . '/images/' . $image))) {
        throw new InvalidArgumentException('Nuotrauka turi būti esamas JPG, PNG, WEBP arba GIF failas images aplanke. Galite palikti lauką tuščią.');
    }
    $active = cartInteger($post['is_active'] ?? null, 0, 1);
    $availability=$post['availability']??'AVAILABLE';
    if(!in_array($availability,['AVAILABLE','SOLD_OUT'],true)){throw new InvalidArgumentException('Netinkamas prieinamumas.');}
    return ['name' => $name, 'name_en'=>$nameEn===''?null:$nameEn, 'description' => $description, 'description_en'=>$descriptionEn===''?null:$descriptionEn,'price' => $price,
        'category_id' => $categoryId, 'image' => $image === '' ? null : $image, 'is_active' => $active,'availability'=>$availability,'sort_order'=>cartInteger($post['sort_order']??'0',0,2147483647)];
}

/** Build a URL relative to the application root, also from admin subfolders. */
function siteUrl(string $path = ''): string
{
    static $basePath = null;

    if ($basePath === null) {
        $projectRoot = str_replace('\\', '/', dirname(__DIR__));
        $scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $relativeScript = substr($scriptFile, strlen($projectRoot));

        if (strpos($scriptFile, $projectRoot . '/') === 0
            && $relativeScript !== ''
            && substr($scriptName, -strlen($relativeScript)) === $relativeScript) {
            $basePath = substr($scriptName, 0, -strlen($relativeScript));
        } else {
            // CLI does not have a public URL.
            $basePath = '';
        }
    }

    return $basePath . '/' . ltrim($path, '/');
}

function getMenuItems(bool $public=true,?array $menuKeys=null): array
{
    $pdo = getDb();

    $sql = 'SELECT p.*, c.name AS category_name, c.name_en AS category_name_en
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = :is_active';
    $parameters=[':is_active'=>1];
    if($menuKeys!==null){
        $menuKeys=array_values(array_unique(array_filter($menuKeys,static fn($key)=>is_string($key)&&$key!=='')));
        if(!$menuKeys)return [];
        $keys=[];
        foreach($menuKeys as $index=>$key){$placeholder=':menu_key_'.$index;$keys[]=$placeholder;$parameters[$placeholder]=$key;}
        $sql.=' AND p.menu_key IN ('.implode(',',$keys).')';
    }
    $sql.=' ORDER BY c.sort_order ASC, c.id ASC, p.sort_order ASC, p.id ASC';

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    $items=$statement->fetchAll();
    if(!$public)return $items;
    $state=stockState();
    $configurations=productConfigurations(array_column($items,'id'),$state);
    $allergenDetails=productAllergenDetailsForProducts(array_column($items,'id'));
    $visible=[];
    foreach($items as $item){
        $item['configuration']=$configurations[(int)$item['id']];
        $item['allergen_details']=$allergenDetails[(int)$item['id']]??['base'=>[],'variants'=>[],'options'=>[]];
        if(!$item['configuration']['blocked'])$visible[]=$item;
    }
    return $visible;
}

function getMenuByCategory(): array
{
    $categories = [];
    foreach (getMenuItems() as $product) {
        $categoryId = (int) $product['category_id'];
        if (!isset($categories[$categoryId])) {
            $categories[$categoryId] = [
                'id' => $categoryId,
                'name' => $product['category_name'],
                'name_en' => $product['category_name_en'],
                'products' => [],
            ];
        }
        $categories[$categoryId]['products'][] = $product;
    }
    return array_values($categories);
}

/** Product images are local filenames; missing files use a local placeholder. */
function productImageUrl(?string $filename): string
{
    $filename = $filename ?? '';
    if ($filename !== '' && basename($filename) === $filename
        && strpos($filename, '\\') === false
        && strpos($filename, "\0") === false
        && is_file(dirname(__DIR__) . '/images/' . $filename)) {
        return siteUrl('images/' . rawurlencode($filename));
    }
    return siteUrl('images/product-placeholder.svg');
}

function responsiveImageSrcset(?string $filename): ?string
{
    static $cache=[];
    $filename=$filename??'';
    if(array_key_exists($filename,$cache))return $cache[$filename];
    if($filename==='' || basename($filename)!==$filename || strpos($filename,'\\')!==false
        || strpos($filename,"\0")!==false)return $cache[$filename]=null;
    $sourcePath=dirname(__DIR__).'/images/'.$filename;
    if(!is_file($sourcePath))return $cache[$filename]=null;
    $dimensions=@getimagesize($sourcePath);
    if(!$dimensions || empty($dimensions[0]))return $cache[$filename]=null;
    $sourceWidth=(int)$dimensions[0];
    $widths=[160,320,640,960];
    if($sourceWidth>640 && $sourceWidth<=2000)$widths[]=$sourceWidth;
    $stem=pathinfo($filename,PATHINFO_FILENAME);
    $sources=[];
    foreach(array_unique($widths) as $width){
        if($width>$sourceWidth)continue;
        $variant=$stem.'-'.$width.'.webp';
        $variantPath=dirname(__DIR__).'/images/optimized/'.$variant;
        if(!is_file($variantPath))continue;
        $sources[]=siteUrl('images/optimized/'.rawurlencode($variant)).'?v='.filemtime($variantPath).' '.$width.'w';
    }
    return $cache[$filename]=$sources?implode(', ',$sources):null;
}

function getProductById(int $productId): ?array
{
    $pdo = getDb();

    $sql = 'SELECT id, name, price, description, image, is_active
            FROM products
            WHERE id = :id AND is_active = 1
            LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute([':id' => $productId]);

    $product = $statement->fetch();
    return $product ?: null;
}

function addProductToCart(array $cart, int $productId, int $quantity = 1, ?int $variantId = null, array $options = [], mixed $note = ''): array
{
    $item=configuredItem($productId,$variantId,$options,$quantity,false,$note);
    $key=$item['line_id'];
    $item['quantity']=cartInteger(($cart[$key]['quantity']??0)+$quantity,1,99);
    $cart[$key]=$item;
    return $cart;
}

function updateCartItemQuantity(array $cart, int|string $productId, int $quantity): array
{
    if (!isset($cart[$productId])) {
        throw new InvalidArgumentException('Produkto krepšelyje nėra.');
    }

    if ($quantity < 0 || $quantity > 99) {
        throw new InvalidArgumentException('Kiekis turi būti sveikasis skaičius nuo 0 iki 99.');
    }

    if ($quantity === 0) {
        unset($cart[$productId]);
        return $cart;
    }

    $old=$cart[$productId];
    $cart[$productId]=configuredItem($old['id'],$old['variant_id']??null,$old['selected_options']??[],$quantity,false,$old['item_note']??'');
    return $cart;
}

function removeCartItem(array $cart, int|string $productId): array
{
    unset($cart[$productId]);
    return $cart;
}

function clearCart(): array
{
    return [];
}

function getCartCount(array $cart): int
{
    $count = 0;

    foreach ($cart as $item) {
        $count += (int) ($item['quantity'] ?? 0);
    }

    return $count;
}

function getCartTotal(array $cart): float
{
    $total = 0;

    foreach ($cart as $item) {
        $price = (int) round((float) ($item['price'] ?? 0) * 100);
        $qty = (int) ($item['quantity'] ?? 0);
        $total += $price * $qty;
    }

    return $total / 100;
}

function cartInteger($value, int $minimum = 1, int $maximum = PHP_INT_MAX): int
{
    if ((!is_string($value) && !is_int($value))
        || !preg_match('/^(0|[1-9][0-9]*)$/D', (string) $value)) {
        throw new InvalidArgumentException('Netinkamas produkto ID arba kiekis.');
    }
    $result = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => $maximum]]);
    if ($result === false) {
        throw new InvalidArgumentException('Netinkamas produkto ID arba kiekis.');
    }
    return $result;
}

/** Refresh session snapshots from DB; never use a submitted name or price. */
function refreshCart(array $cart): array
{
    $result = [];
    foreach ($cart as $id => $item) {
        try {
            $quantity = cartInteger(is_array($item) ? ($item['quantity'] ?? null) : null, 1, 99);
            $fresh=configuredItem(cartInteger($item['id']??$id),$item['variant_id']??null,$item['selected_options']??[],$quantity,false,$item['item_note']??'');
            $result[$fresh['line_id']]=$fresh;
        } catch (InvalidArgumentException $e) {
            continue;
        }
    }
    return $result;
}

function cartToken(): string
{
    if (!isset($_SESSION['cart_token'])) {
        $_SESSION['cart_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['cart_token'];
}

function validateCartToken($token): void
{
    if (!is_string($token) || !hash_equals(cartToken(), $token)) {
        throw new InvalidArgumentException('Forma nebegalioja. Bandykite dar kartą.');
    }
}

function handleCartAction(array $cart, array $post): array
{
    validateCartToken($post['cart_token'] ?? null);
    $action = $post['action'] ?? null;
    if ($action === 'clear') {
        return clearCart();
    }
    if ($action === 'add') {
        return addProductToCart($cart, cartInteger($post['product_id'] ?? null));
    }
    $id=$post['line_id']??$post['product_id']??null;
    if ((!is_string($id) && !is_int($id)) || !preg_match('/^([a-f0-9]{64}|[1-9][0-9]*)$/D',(string)$id)) { throw new InvalidArgumentException('Netinkama krepšelio eilutė.'); }
    if (!isset($cart[$id])) {
        throw new InvalidArgumentException('Produkto krepšelyje nėra.');
    }
    if ($action === 'configure') {
        $variant=($post['variant_id']??'')!==''?cartInteger($post['variant_id']):null;
        $options=$post['options']??[];
        if(!is_array($options)){throw new InvalidArgumentException('Netinkami pasirinkimai.');}
        $options=array_values(array_filter($options,fn($value)=>$value!==''));
        $replacement=configuredItem((int)$cart[$id]['id'],$variant,$options,cartInteger($post['quantity']??null,1,99),false,$post['item_note']??$cart[$id]['item_note']??'');
        $key=$replacement['line_id'];
        $updated=[];
        if((string)$key!==(string)$id && isset($cart[$key])){
            $replacement['quantity']=cartInteger($replacement['quantity']+$cart[$key]['quantity'],1,99);
        }
        foreach($cart as $line=>$item){
            if((string)$line===(string)$id)$updated[$key]=$replacement;
            elseif((string)$line!==(string)$key)$updated[$line]=$item;
        }
        return $updated;
    }
    if ($action === 'remove') {
        return removeCartItem($cart, $id);
    }
    if ($action === 'increase' || $action === 'decrease') {
        return updateCartItemQuantity($cart, $id, $cart[$id]['quantity'] + ($action === 'increase' ? 1 : -1));
    }
    if ($action === 'update') {
        return updateCartItemQuantity($cart, $id, cartInteger($post['quantity'] ?? null, 0, 99));
    }
    throw new InvalidArgumentException('Nežinomas krepšelio veiksmas.');
}

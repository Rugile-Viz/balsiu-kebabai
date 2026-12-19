<?php
// Disposable university fixtures. Hard refusal outside the isolated test database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('APP_ENV=test'); putenv('DB_NAME=balsiu_kebabai_test');
require dirname(__DIR__).'/includes/functions.php';
date_default_timezone_set('Europe/Vilnius');
if (getDb()->query('SELECT DATABASE()')->fetchColumn() !== 'balsiu_kebabai_test') { throw new RuntimeException('Test DB required'); }
if (dbStatement("SELECT id FROM categories WHERE name='DEMO – universitetui'")->fetchColumn()) {
    echo "DEMO already exists. Browser tests provision their own access.\n"; exit;
}
$pdo=getDb(); $pdo->beginTransaction();
try {
    $access=['database'=>'balsiu_kebabai_test','base_url'=>'http://127.0.0.1:8091/','accounts'=>[], 'orders'=>[],
        'TODO'=>['Real allergens','Legal entity / code / VMVT','Real address / phone / email','Final opening hours','Approved sauce rules'],
        'notice'=>'DEMO ONLY. Ordering remains OFF. No real customer data. Completed orders deliberately retain actual application payment behaviour.'];
    foreach(['ADMIN','STAFF'] as $role) {
        $username='demo_'.strtolower($role); $password=bin2hex(random_bytes(16));
        dbStatement('INSERT INTO staff_users(username,password_hash,role) VALUES (?,?,?)',[$username,password_hash($password,PASSWORD_DEFAULT),$role]);
        $access['accounts'][$role]=['id'=>(int)$pdo->lastInsertId()];
    }
    dbStatement("INSERT INTO categories(name,sort_order) VALUES ('DEMO – universitetui',999)"); $category=(int)$pdo->lastInsertId();
    dbStatement("INSERT INTO products(category_id,name,description,price,is_active,menu_key) VALUES (?,?,?,?,1,?)",[$category,'DEMO kebabas','Mokomasis produktas. Sudėtis ir alergenai: TODO.','6.00','demo-university']); $product=(int)$pdo->lastInsertId();
    dbStatement("INSERT INTO products(category_id,name,description,price,is_active,availability,menu_key) VALUES (?,?,?,?,1,'SOLD_OUT',?)",[$category,'DEMO išparduotas produktas','Tik prieinamumo demonstracijai. Alergenai: TODO.','3.00','demo-sold-out']);
    dbStatement('INSERT INTO product_variants(product_id,name,price) VALUES (?,?,?)',[$product,'DEMO mažas','6.00']); $variant=(int)$pdo->lastInsertId();
    dbStatement('INSERT INTO product_variants(product_id,name,price) VALUES (?,?,?)',[$product,'DEMO didelis','8.00']);
    dbStatement("INSERT INTO modifier_groups(name,selection_type,min_selected,max_selected) VALUES ('DEMO pasirinkimai – nepatvirtintos realaus meniu taisyklės','MULTIPLE',0,2)"); $group=(int)$pdo->lastInsertId();
    dbStatement('INSERT INTO product_modifier_groups VALUES (?,?)',[$product,$group]);
    dbStatement('INSERT INTO modifier_options(group_id,name,price_delta) VALUES (?,?,?)',[$group,'DEMO priedas A','0.50']); $option=(int)$pdo->lastInsertId();
    dbStatement("INSERT INTO modifier_options(group_id,name,price_delta,availability) VALUES (?,?,?,'SOLD_OUT')",[$group,'DEMO išparduotas priedas','1.00']);
    $access['product']=['id'=>$product,'variant_id'=>$variant,'option_id'=>$option];
    $_SESSION=['admin_id'=>$access['accounts']['STAFF']['id'],'staff_session_version'=>1,'staff_last_activity'=>time(),'staff_authenticated_at'=>time()];
    // Commit catalog first: changeOrderStatus owns its own transactions.
    $pdo->commit();
    foreach(['PENDING','ACCEPTED','PREPARING','READY','COMPLETED','REJECTED','CANCELLED','NO_SHOW'] as $index=>$status) {
        $token=bin2hex(random_bytes(32)); $pickup=(new DateTimeImmutable('tomorrow 12:00'))->format('Y-m-d H:i:s');
        $pdo->beginTransaction();
        dbStatement('INSERT INTO orders(customer_name,customer_phone,pickup_time,requested_pickup_at,payment_method,total_price,customer_note,tracking_token_hash,idempotency_key) VALUES (?,?,?,?,?,?,?,?,?)',
            ['DEMO '.$status,'000000'.str_pad((string)$index,3,'0',STR_PAD_LEFT),$pickup,$pickup,'PAY_AT_PICKUP','6.50','DEMO: ne tikras užsakymas; kontaktai sintetiniai.',hash('sha256',$token),hash('sha256','demo-university-'.$status)]);
        $id=(int)$pdo->lastInsertId(); dbStatement('UPDATE orders SET public_number=? WHERE id=?',[(string)$id,$id]);
        dbStatement("INSERT INTO order_status_history(order_id,to_status) VALUES (?,'PENDING')",[$id]);
        dbStatement('INSERT INTO order_items(order_id,product_id,product_name,quantity,price,options,variant_name,base_unit_price,unit_price,line_total) VALUES (?,?,?,1,?,?,?,?,?,?)',[$id,$product,'DEMO kebabas','6.50','DEMO pasirinkimai: DEMO priedas A','DEMO mažas','6.00','6.50','6.50']); $item=(int)$pdo->lastInsertId();
        dbStatement('INSERT INTO order_item_options(order_item_id,group_name,option_name,unit_price_delta) VALUES (?,?,?,?)',[$item,'DEMO pasirinkimai','DEMO priedas A','0.50']);
        $pdo->commit();
        $path=match($status) {
            'PENDING'=>[], 'REJECTED'=>['REJECTED'], 'CANCELLED'=>['CANCELLED'],
            'NO_SHOW'=>['ACCEPTED','PREPARING','READY','NO_SHOW'],
            default=>array_slice(['ACCEPTED','PREPARING','READY','COMPLETED'],0,array_search($status,['ACCEPTED','PREPARING','READY','COMPLETED'],true)+1)
        };
        foreach($path as $next) { $version=(int)dbStatement('SELECT version FROM orders WHERE id=?',[$id])->fetchColumn(); changeOrderStatus($id,$version,$next,'DEMO būsena',$next==='ACCEPTED'?20:null); }
    }
    echo "PASS: isolated DEMO fixtures created without a credentials file.\n";
} catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }

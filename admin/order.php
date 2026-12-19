<?php
require_once dirname(__DIR__) . '/includes/admin-bootstrap.php';
$orderingActive=globalOrderingEnabled();
$isStaff=($_SESSION['staff_role']??'')==='STAFF';

try { $id = cartInteger($_GET['id'] ?? null); } catch (InvalidArgumentException $e) { $id = 0; }
$order = dbStatement('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
if (!$order) {
    http_response_code(404);
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main id="main-content" class="container"><h1>Užsakymas nerastas</h1></main>';
    require dirname(__DIR__) . '/includes/footer.php'; exit;
}
$canManage = (bool)allowedOrderTransitions($order['status']);
if (!$orderingActive && $isStaff && !$canManage) {
    header('Location: '.siteUrl('admin/orders.php'),true,303);
    exit;
}
$pageTitle=$canManage?'Užsakymas':'Užsakymų istorija';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        adminCheckToken();
        $status = adminText($_POST, 'status', 50);
        if (!in_array($status, orderStatuses(), true)) { throw new InvalidArgumentException('Neleistina užsakymo būsena.'); }
        $prep=($_POST['prep_minutes'] ?? '')!=='' ? cartInteger($_POST['prep_minutes'],1,240) : null;
        changeOrderStatus($id, cartInteger($_POST['version'] ?? null), $status, adminText($_POST, 'reason', 1000, false), $prep, ($_POST['payment_received']??'')==='1', ($_POST['dashboard']??'')==='1' || ($_POST['start_cooking']??'')==='1');
        if(($_POST['dashboard']??'')==='1'){
            if(($_SERVER['HTTP_ACCEPT']??'')==='application/json'){http_response_code(204);exit;}
            adminRedirect('index.php');
        }
        adminRedirect(!$orderingActive && $isStaff && !allowedOrderTransitions($status)?'orders.php':'order.php?id=' . $id, 'Užsakymo būsena pakeista.');
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
if($error!=='' && ($_SERVER['HTTP_ACCEPT']??'')==='application/json'){
    http_response_code(422);
    header('Content-Type: application/json');
    echo json_encode(['error'=>$error]);exit;
}
$items = dbStatement('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id])->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<main id="main-content" class="container"><h1><?php echo $canManage?'Užsakymas':'Užsakymų istorija';?> <?php echo $id; ?></h1>
<?php if ($error): ?><p class="error-message" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
<dl class="order-details">
<?php foreach (['customer_name' => 'Klientas', 'customer_phone' => 'Telefonas', 'customer_note'=>'Pastaba', 'pickup_time' => 'Atsiėmimo laikas', 'payment_method' => 'Atsiskaitymo būdas', 'status' => 'Būsena', 'created_at' => 'Sukūrimo data'] as $key => $label):
if(in_array($key,['customer_name','customer_note'],true) && ($order[$key]??'')==='')continue; ?>
<dt><?php echo escape($label); ?></dt><dd><?php echo escape($order[$key]); ?></dd><?php endforeach; ?>
<dt>Bendra suma</dt><dd><?php echo number_format((float)$order['total_price'], 2); ?> €</dd></dl>
<h2>Produktai</h2><div class="cart-table-wrap"><table class="cart-table"><thead><tr><th scope="col">Produktas</th><th scope="col">Kiekis</th><th scope="col">Vieneto kaina</th><th scope="col">Suma</th><th scope="col">Pasirinkimai</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><th scope="row"><?php echo escape($item['product_name']); ?><?php if($item['variant_name']??''): ?><br><small><?php echo escape($item['variant_name']); ?></small><?php endif; ?></th><td><?php echo (int)$item['quantity']; ?></td><td><?php echo number_format((float)$item['price'], 2); ?> €</td><td><?php echo number_format(getCartTotal([$item]), 2); ?> €</td><td><?php echo escape($item['options'] ?? ''); ?><?php if(($item['item_note']??'')!==''): ?><br><small class="item-note"><?=escape(t('cart.note').': '.$item['item_note'])?></small><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p>Apmokėjimas: <?php echo $order['payment_status']==='PAID'?'Apmokėta':'Neapmokėta'; ?></p>
<?php if(!$canManage): ?><p>Šio užsakymo būsenos keisti negalima.</p><?php else: ?>
<h2>Keisti būseną</h2><form method="post" class="admin-form"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>">
<input type="hidden" name="version" value="<?php echo (int)$order['version']; ?>">
<?php if($order['status']==='PENDING'): ?><label for="prep_minutes">Numatomas gaminimo laikas minutėmis (priimant būtina)</label><input id="prep_minutes" name="prep_minutes" type="number" min="1" max="240" list="prep-times"><datalist id="prep-times"><option value="10"><option value="15"><option value="20"><option value="30"><option value="45"></datalist><?php endif; ?>
<p>Prognozuojama paruošti: <?php echo escape($order['estimated_ready_at'] ?? 'Dar nepatvirtinta'); ?>. Tai prognozė, ne garantija.</p>
<input type="hidden" name="start_cooking" value="1">
<label for="status">Būsena</label><select id="status" name="status" required><?php foreach (array_diff(allowedOrderTransitions($order['status']),['PREPARING']) as $status): ?><option value="<?php echo escape($status); ?>"><?php echo escape($status); ?></option><?php endforeach; ?></select>
<?php if($order['status']==='READY'): ?>
<label><input type="checkbox" name="payment_received" value="1"> Patvirtinu, kad gavau <?php echo money($order['total_price']); ?>. Būtina tik užbaigiant užsakymą.</label>
<?php endif; ?>
<label for="reason">Pakeitimo priežastis / pastaba</label><textarea id="reason" name="reason" maxlength="1000"></textarea><button class="btn" type="submit" <?php echo allowedOrderTransitions($order['status']) ? '' : 'disabled'; ?>>Išsaugoti būseną</button></form>
<?php if(in_array($order['status'],['ACCEPTED','PREPARING'],true)): ?>
<h2>Atnaujinti paruošimo laiką</h2><form method="post" class="admin-form">
<input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>"><input type="hidden" name="version" value="<?php echo (int)$order['version']; ?>"><input type="hidden" name="status" value="<?php echo escape($order['status']); ?>">
<label for="updated-prep">Planuojama paruošti po (minučių nuo dabar)</label><input id="updated-prep" name="prep_minutes" type="number" min="1" max="240" required>
<label for="updated-reason">Paaiškinimas</label><input id="updated-reason" name="reason" maxlength="1000">
<p>Naujas laikas bus matomas klientui. Prenumeravusiam klientui siunčiamas pranešimas.</p><button class="btn" type="submit">Atnaujinti laiką</button></form>
<?php endif; ?>
<?php endif; ?>
<h2>Būsenų istorija</h2><ol><?php foreach (dbStatement('SELECT * FROM order_status_history WHERE order_id=? ORDER BY id',[$id])->fetchAll() as $event): ?><li><?php echo escape($event['created_at'].' · '.($event['from_status']===null?'':$event['from_status'].' → ').$event['to_status'].' '.$event['reason']); ?></li><?php endforeach; ?></ol>
<p><a href="<?php echo escape(siteUrl('admin/orders.php')); ?>">Grįžti į <?php echo $orderingActive?'užsakymus':'užsakymų istoriją';?></a></p></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

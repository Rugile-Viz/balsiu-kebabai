<?php
function orderStatusLabel(string $status):string {
    return t('status.'.$status);
}

const ACTIVE_ORDER_STATUSES = "'PENDING','ACCEPTED','PREPARING','READY'";
function hasActiveOrders(): bool {
    return (bool)dbStatement('SELECT 1 FROM orders WHERE status IN ('.ACTIVE_ORDER_STATUSES.') LIMIT 1')->fetchColumn();
}
function dashboardOrders(bool $online): array {
    $active = dbStatement('SELECT * FROM orders WHERE status IN ('.ACTIVE_ORDER_STATUSES.') ORDER BY created_at DESC,id DESC')->fetchAll();
    if (!$online && ($_SESSION['staff_role']??'') !== 'ADMIN') { return $active; }
    return array_merge($active,dbStatement('SELECT * FROM orders WHERE status NOT IN ('.ACTIVE_ORDER_STATUSES.') ORDER BY created_at DESC,id DESC LIMIT 100')->fetchAll());
}

function allowedOrderTransitions(string $status): array
{
    return ['PENDING'=>['ACCEPTED','REJECTED','CANCELLED'], 'ACCEPTED'=>['PREPARING','READY','CANCELLED'],
        'PREPARING'=>['READY','CANCELLED'], 'READY'=>['COMPLETED','NO_SHOW']][$status] ?? [];
}

function changeOrderStatus(int $id, int $version, string $next, string $reason='', ?int $prep=null, bool $paymentReceived=false, bool $startCooking=false): void
{
    if (!adminLoggedIn()) { throw new InvalidArgumentException('Prisijunkite iš naujo.'); }
    $pdo=getDb();
    $pdo->beginTransaction();
    try {
        $order=dbStatement('SELECT status,version FROM orders WHERE id=? FOR UPDATE',[$id])->fetch();
        if (!$order || (int)$order['version']!==$version) { throw new InvalidArgumentException('Užsakymą jau pakeitė kitas darbuotojas. Atnaujinkite puslapį.'); }
        $estimateOnly=$next===$order['status'] && in_array($next,['ACCEPTED','PREPARING'],true) && $prep!==null;
        if (!$estimateOnly && !in_array($next,allowedOrderTransitions($order['status']),true)) { throw new InvalidArgumentException('Neleistinas būsenos perėjimas.'); }
        if ($next==='ACCEPTED' || $estimateOnly) {
            if ($prep===null || $prep<1 || $prep>240) { throw new InvalidArgumentException('Nurodykite gaminimo laiką (1–240 min.).'); }
            $ready=(new DateTimeImmutable())->modify('+'.$prep.' minutes')->format('Y-m-d H:i:s');
            dbStatement('UPDATE orders SET accepted_at=COALESCE(accepted_at,NOW()),estimated_prep_minutes=?,estimated_ready_at=? WHERE id=?',[$prep,$ready,$id]);
        }
        if ($next==='READY') { dbStatement('UPDATE orders SET ready_at=NOW() WHERE id=?',[$id]); }
        if ($next==='COMPLETED') {
            if (!$paymentReceived) { throw new InvalidArgumentException('Prieš užbaigdami patvirtinkite, kad gavote apmokėjimą.'); }
            dbStatement("UPDATE orders SET completed_at=NOW(), payment_status='PAID' WHERE id=?",[$id]);
        }
        if ($startCooking && $next==='ACCEPTED' && $order['status']==='PENDING') {
            dbStatement('INSERT INTO order_status_history(order_id,from_status,to_status,staff_user_id,reason) VALUES (?,?,?,?,?)',[$id,'PENDING','ACCEPTED',$_SESSION['admin_id'],$reason]);
            $order['status']='ACCEPTED';
            $next='PREPARING';
            $reason='';
        }
        dbStatement('UPDATE orders SET status=?, version=version+1 WHERE id=? AND version=?',[$next,$id,$version]);
        dbStatement('INSERT INTO order_status_history(order_id,from_status,to_status,staff_user_id,reason) VALUES (?,?,?,?,?)',[$id,$order['status'],$next,$_SESSION['admin_id'],$reason]);
        dbStatement('INSERT INTO push_outbox(order_id,order_version) VALUES(?,?)',[$id,$version+1]);
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction()){$pdo->rollBack();} throw $e; }
    try { require_once __DIR__.'/push.php'; dispatchPushQueue($id); }
    catch(Throwable $e){error_log('Web Push queue delivery deferred');}
}

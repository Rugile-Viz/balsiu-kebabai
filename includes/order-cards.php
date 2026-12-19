<?php
$steps=['PENDING'=>['ACCEPTED','Priimti'],'ACCEPTED'=>['READY','Paruošta'],'PREPARING'=>['READY','Paruošta'],'READY'=>['COMPLETED','Atiduoti']];
$groups=['Nauji'=>['PENDING'],'Virtuvėje'=>['ACCEPTED','PREPARING'],'Laukia atsiėmimo'=>['READY']];
$prep=max(1,min(240,(int)setting('default_prep','20')));
$history=array_filter($orders,fn($o)=>!isset($steps[$o['status']]));
$clock=static function($time){
    $date=new DateTimeImmutable($time);
    return $date->format($date->format('Y-m-d')===date('Y-m-d')?'H:i':'m-d H:i');
};
?>
<div class="kitchen-columns">
<?php foreach($groups as $title=>$states):
$group=array_filter($orders,fn($o)=>in_array($o['status'],$states,true));
usort($group,fn($a,$b)=>strcmp($a['pickup_time'],$b['pickup_time']));
?>
<section><h2><?=escape($title)?> <small><?=count($group)?></small></h2>
<?php if(!$group):?><p class="kitchen-empty">Užsakymų nėra</p><?php endif;?>
<?php foreach($group as $order):
$id=(int)$order['id'];
$status=$order['status'];
[$next,$action]=$steps[$status];
$url=escape(siteUrl('admin/order.php').'?id='.$id);
?>
<article class="order-card" data-order-id="<?=$id?>" data-order-status="<?=$status?>">
<h3><?=$id?> <small>Atsiimti <?=$clock($order['pickup_time'])?></small></h3>
<?php if($order['estimated_ready_at'] && $status!=='READY'):?>
<p><?=$status==='ACCEPTED'?'Priimta':'Gaminama'?> · iki <?=$clock($order['estimated_ready_at'])?></p>
<?php endif;?>
<ul>
<?php foreach(dbStatement('SELECT quantity,product_name,variant_name,options,item_note FROM order_items WHERE order_id=? ORDER BY id',[$id])->fetchAll() as $item):?>
<li><strong><?=escape(trim($item['quantity'].' × '.$item['product_name'].' '.$item['variant_name']))?></strong>
<?php if(!empty($item['options'])):?><small><?=escape($item['options'])?></small><?php endif;?>
<?php if(($item['item_note']??'')!==''):?><p class="kitchen-note"><?=escape($item['item_note'])?></p><?php endif;?></li>
<?php endforeach;?>
</ul>
<?php if(trim($order['customer_note']??'')!==''):?><p class="kitchen-note"><?=escape($order['customer_note'])?></p><?php endif;?>
<div class="kitchen-buttons">
<form class="kitchen-action" method="post" action="<?=$url?>">
<input type="hidden" name="admin_token" value="<?=escape(adminToken())?>">
<input type="hidden" name="version" value="<?=(int)$order['version']?>">
<input type="hidden" name="status" value="<?=$next?>">
<input type="hidden" name="dashboard" value="1">
<?php if($status==='PENDING'):?>
<label>Paruošti per <input type="number" name="prep_minutes" value="<?=$prep?>" min="1" max="240" required> min.</label>
<?php elseif($status==='READY'):?>
<label><input type="checkbox" name="payment_received" value="1" required> Gauta <?=money($order['total_price'])?></label>
<?php endif;?>
<button type="submit" class="btn"><?=$action?></button>
</form>
<?php if($status==='PENDING'):?>
<form class="kitchen-action kitchen-reject" method="post" action="<?=$url?>">
<input type="hidden" name="admin_token" value="<?=escape(adminToken())?>">
<input type="hidden" name="version" value="<?=(int)$order['version']?>">
<input type="hidden" name="status" value="REJECTED">
<input type="hidden" name="dashboard" value="1">
<button type="submit" class="btn btn-secondary">Atmesti</button>
</form>
<?php endif;?>
</div>
<a href="<?=$url?>">Išsamiau</a>
</article>
<?php endforeach;?></section>
<?php endforeach;?></div>
<?php if($history || $_SESSION['staff_role']==='ADMIN'):?>
<details class="kitchen-history"><summary>Užsakymų istorija</summary>
<?php foreach($history as $past):?>
<a href="<?=escape(siteUrl('admin/order.php').'?id='.(int)$past['id'])?>"><?=escape((int)$past['id'].' · '.$past['created_at'].' · '.orderStatusLabel($past['status']))?></a>
<?php endforeach;?></details>
<?php endif;?>

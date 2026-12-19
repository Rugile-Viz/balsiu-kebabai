<?php
$orderingModuleActive=$orderingActive;
$orders=dashboardOrders($orderingActive);
$state=customerOrderingState();
require __DIR__.'/header.php';
?>
<main id="main-content" class="container kitchen">
<aside>
<details open class="kitchen-nav">
<summary>Darbo vieta</summary>
<nav aria-label="Darbo vietos skyriai">
<?php foreach($sections as $title=>$links): ?>
<h2><?=escape($title)?></h2>
<?php foreach($links as $path=>[$label]): ?>
<a href="<?=escape(siteUrl('admin/'.$path))?>" <?=$path==='orders.php'?'aria-current="page"':''?>><?=escape($label)?></a>
<?php endforeach;endforeach;?>
</nav></details>
</aside>
<div class="kitchen-board">
<div class="kitchen-head"><h1>Užsakymai</h1>
<?php if($orderingActive):?><button class="btn btn-secondary" id="enable-sound" type="button" aria-pressed="false">Įjungti garsą</button><?php endif;?>
</div>
<p class="kitchen-info"><?=escape(match($state){
'open'=>'Priimame užsakymus','off'=>'Užsakymai internetu šiuo metu neaktyvuoti.',
'pause'=>'Priėmimas pristabdytas','closed'=>'Ne darbo laikas','full'=>'Nėra laisvų laikų',default=>'Nepatvirtintas darbo laikas'})?>
<?php if($orderingActive):?><span id="sync-status" role="status">Atnaujinta <?=date('H:i:s')?></span><?php endif;?></p>
<div id="order-dashboard" <?=$orderingActive?'data-poll-url="'.escape(siteUrl('api/orders.php')).'"':''?>>
<?php require __DIR__.'/order-cards.php';?>
</div></div></main>
<script>
const compactKitchen=matchMedia('(max-width: 1100px)');
function toggleKitchenMenu(){document.querySelector('.kitchen-nav').open=!compactKitchen.matches;}
toggleKitchenMenu();
compactKitchen.addEventListener('change',toggleKitchenMenu);
</script>
<?php require __DIR__.'/footer.php';?>

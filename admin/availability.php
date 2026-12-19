<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
$pageTitle='Atsargos ir prieinamumas';
$admin=$_SESSION['staff_role']==='ADMIN';
$token=adminToken();
$error='';
$preview=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
    $pdo=getDb();
    try{
        adminCheckToken();
        $id=cartInteger($_POST['resource']??null);
        $status=adminText($_POST,'status',12);
        if(!isset(STOCK_LABELS[$status]))throw new InvalidArgumentException('Nežinoma būsena.');
        $pdo->beginTransaction();
        $item=dbStatement('SELECT * FROM stock_resources WHERE id=? FOR UPDATE',[$id])->fetch();
        if(!$item)throw new InvalidArgumentException('Atsarga nerasta.');
        if($status==='OUT' && $item['status']!=='OUT'){
            $impact=stockPreview($id,stockState());
            $signature=hash_hmac('sha256',serialize([$item,$impact]),$token);
            if(!hash_equals($signature,adminText($_POST,'confirm',64,false)))$preview=$impact;
        }
        if($preview===null){
            dbStatement('UPDATE stock_resources SET status=? WHERE id=?',[$status,$id]);
            $pdo->commit();
            adminRedirect(isset($_GET['restock'])?'availability.php#needs':'availability.php#stock-'.$id);
        }
        $pdo->rollBack();
    }catch(InvalidArgumentException $e){
        if($pdo->inTransaction())$pdo->rollBack();
        $error=$e->getMessage();
    }
}
$groups=[];
$counts=array_fill_keys(array_keys(STOCK_LABELS),0);
$needs=[];
foreach(dbStatement("SELECT * FROM stock_resources ORDER BY category,name") as $entry){
    $groups[$entry['category']][]=$entry;
    $counts[$entry['status']]++;
    if($entry['status']!=='AVAILABLE')$needs[$entry['status']][$entry['id']]=$entry['name'];
}
require dirname(__DIR__).'/includes/header.php';?>
<main id="main-content" class="container stock">
<?php if($error):?><p role="alert"><?=escape($error)?></p><?php endif;?>
<?php if($preview!==null):?>
<section class="stock-box stock-confirm">
<h2><?=escape($item['name'])?> – pažymėti, kad pasibaigė?</h2>
<?php if(isset($_POST['confirm'])):?><p>Duomenys pasikeitė. Patikrinkite dar kartą.</p><?php endif;?>
<?php foreach(['hidden'=>'Laikinai paslėpsime šiuos patiekalus','notice'=>'Patiekalai liks meniu su pranešimu apie trūkstamą ingredientą','choices'=>'Patiekalai liks meniu, bet nebus šių pasirinkimų'] as $type=>$title):
if(!$preview[$type])continue;?>
<strong><?=escape($title)?> (<?=count($preview[$type])?>)</strong>
<ul><?php foreach($preview[$type] as $line):?><li><?=escape($line)?></li><?php endforeach;?></ul>
<?php endforeach;?>
<?php if(!array_filter($preview)):?><p>Šiuo metu klientų meniu nesikeis.</p><?php endif;?>
<form method="post" action="availability.php" class="stock-actions">
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="resource" value="<?=$id?>">
<input type="hidden" name="status" value="OUT">
<a class="btn btn-secondary" href="availability.php?cancel=<?=$id?>#stock-<?=$id?>">Atšaukti</a>
<button class="btn" name="confirm" value="<?=$signature?>">Patvirtinti</button>
</form>
</section>
<?php else:?>
<div class="account-heading"><h1><?=$pageTitle?></h1>
<?php if($admin):?><a class="btn btn-secondary" href="resources.php">Tvarkyti atsargas</a><?php endif;?></div>
<div class="stock-actions">
<?php foreach(STOCK_LABELS as $code=>$label):?>
<a href="#<?=$code==='AVAILABLE'?'stock-list':'needs'?>" class="stock-pill <?=$code?>"><?=$label?> <b><?=$counts[$code]?></b></a>
<?php endforeach;?>
</div>
<section id="needs" class="stock-box">
<div class="stock-head"><h2>Reikia papildyti</h2>
<?php if($needs):?><button type="button" class="btn btn-secondary" id="copy-stock">Kopijuoti sąrašą</button><?php endif;?></div>
<?php if(!$needs):?><p>Visų atsargų yra.</p><?php endif;?>
<?php foreach(['OUT','LOW'] as $code):if(empty($needs[$code]))continue;?>
<div class="stock-shortage" role="group" aria-label="<?=STOCK_LABELS[$code]?>">
<?php foreach($needs[$code] as $resourceId=>$name):?>
<button type="submit" form="stock-<?=$resourceId?>" formaction="availability.php?restock=1" name="status" value="AVAILABLE"
 class="stock-pill <?=$code?>" title="Pažymėti „Yra“" aria-label="<?=escape($name)?> – pažymėti „Yra“"><?=escape($name)?> <span aria-hidden="true">×</span></button>
<?php endforeach;?></div>
<?php endforeach;?>
<textarea id="stock-text" hidden readonly aria-label="Papildymo sąrašas"><?php
foreach(['OUT'=>'🔴','LOW'=>'🟡'] as $code=>$dot)foreach($needs[$code]??[] as $name)echo escape("$dot $name\n");
?></textarea>
<span id="copy-result" role="status"></span>
</section>
<div id="stock-list" class="stock-search">
<label for="availability-search">Ieškoti atsargos</label>
<input type="search" id="availability-search" placeholder="Pvz., falafeliai">
</div>
<p id="stock-empty" hidden>Nieko nerasta.</p>
<?php foreach($groups as $group=>$entries):?>
<section class="stock-group"><h2><?=escape($group)?></h2>
<div class="stock-box">
<?php foreach($entries as $entry):?>
<form method="post" action="availability.php" class="stock-row" id="stock-<?=$entry['id']?>" data-admin-row>
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="resource" value="<?=$entry['id']?>">
<strong><?=escape($entry['name'])?></strong>
<div class="stock-toggle" role="group" aria-label="<?=escape($entry['name'])?>">
<?php foreach(STOCK_LABELS as $code=>$label):$active=$code===$entry['status'];?>
<button name="status" value="<?=$code?>" class="<?=$code?>" aria-pressed="<?=$active?'true':'false'?>" <?=$active?'disabled':''?>><?=$label?></button>
<?php endforeach;?>
</div></form>
<?php endforeach;?></div></section>
<?php endforeach;?>
<script defer src="<?=escape(siteUrl('js/stock.js').'?v='.filemtime(__DIR__.'/../js/stock.js'))?>"></script>
<?php endif;?>
</main>
<?php require dirname(__DIR__).'/includes/footer.php';?>

<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
requireRole();
$pageTitle='Atsargų valdymas';
$token=adminToken();
$error='';
$resources=array_column(dbStatement('SELECT * FROM stock_resources ORDER BY category,name')->fetchAll(),null,'id');
$labels=['products'=>'Patiekalai','product_variants'=>'Dydžiai ir variantai','modifier_options'=>'Pasirinkimai ir priedai'];
$targets=[
    'products'=>"SELECT p.id,CONCAT(c.name,' · ',p.name) label FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1",
    'product_variants'=>"SELECT v.id,CONCAT(p.name,' · ',v.name) label FROM product_variants v JOIN products p ON p.id=v.product_id WHERE p.is_active=1 AND v.is_active=1",
    'modifier_options'=>"SELECT o.id,CONCAT(g.name,' · ',o.name,' — ',GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ', ')) label
        FROM modifier_options o JOIN modifier_groups g ON g.id=o.group_id
        JOIN product_modifier_groups pg ON pg.group_id=g.id JOIN products p ON p.id=pg.product_id
        WHERE p.is_active=1 AND g.is_active=1 AND o.is_active=1 GROUP BY o.id,g.name,o.name",
];
$id=(int)($_GET['id']??0);
if($id && !isset($resources[$id])){http_response_code(404);exit;}
$links=[];
foreach($targets as $type=>$sql){
    $targets[$type]=dbStatement($sql.' ORDER BY label')->fetchAll(PDO::FETCH_KEY_PAIR);
    $links[$type]=dbStatement("SELECT target_id FROM stock_$type WHERE resource_id=?",[$id])->fetchAll(PDO::FETCH_COLUMN);
}
$resource=$resources[$id]??['name'=>'','category'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $pdo=getDb();
    try{
        adminCheckToken();
        $name=adminText($_POST,'name',120);
        $category=adminText($_POST,'category',100);
        $notice=isset($_POST['notice_only'])?1:0;
        $english=adminText($_POST,'name_en',120,false);
        $pdo->beginTransaction();
        if($id){
            dbStatement('UPDATE stock_resources SET name=?,category=? WHERE id=?',[$name,$category,$id]);
        }else{
            dbStatement('INSERT INTO stock_resources(name,category) VALUES (?,?)',[$name,$category]);
        }
        $saved=$id?:$pdo->lastInsertId();
        dbStatement('UPDATE stock_resources SET notice_only=?,name_en=? WHERE id=?',[$notice,$english,$saved]);
        foreach($targets as $type=>$options){
            // Preserve assignments to hidden catalog entries.
            $values=$_POST[$type]??[];
            if(!is_array($values))throw new InvalidArgumentException('Netinkami ryšiai.');
            $ids=[];
            foreach($values as $v){
                $key=cartInteger($v);
                if(!isset($options[$key]))throw new InvalidArgumentException('Pasikeitė meniu. Atnaujinkite puslapį.');
                $ids[$key]=$key;
            }
            foreach(array_diff(array_intersect($links[$type],array_keys($options)),$ids) as $key){
                dbStatement("DELETE FROM stock_$type WHERE resource_id=? AND target_id=?",[$saved,$key]);
            }
            foreach(array_diff($ids,$links[$type]) as $key){
                dbStatement("INSERT INTO stock_$type(resource_id,target_id) VALUES (?,?)",[$saved,$key]);
            }
        }
        $pdo->commit();
        adminRedirect('resources.php?id='.$saved,'Atsarga ir ryšiai išsaugoti.');
    }catch(Throwable $e){
        if($pdo->inTransaction())$pdo->rollBack();
        if($e instanceof InvalidArgumentException)$error=$e->getMessage();
        elseif($e instanceof PDOException && ($e->errorInfo[1]??0)===1062)$error='Toks pavadinimas jau yra.';
        else throw $e;
    }
}
require dirname(__DIR__).'/includes/header.php';?>
<main id="main-content" class="container stock">
<a href="availability.php">← Atsargos ir prieinamumas</a>
<h1><?=$pageTitle?></h1>
<details class="stock-picker">
<summary><?=escape($id?$resource['name']:'Pasirinkti atsargą')?></summary>
<input type="search" aria-label="Ieškoti atsargos" placeholder="Ieškoti atsargos" id="resource-search">
<div class="stock-menu">
<?php $last=null; foreach($resources as $r):?>
<?php if($last!==$r['category']):$last=$r['category'];?>
<strong><?=escape($last)?></strong>
<?php endif;?>
<a href="?id=<?=$r['id']?>" <?=$id==$r['id']?'aria-current="page"':''?>><?=escape($r['name'])?></a>
<?php endforeach;?>
</div>
<p hidden>Nerasta atsargų.</p>
</details>
<?php if($id):?><a href="resources.php">+ Nauja atsarga</a><?php else:?><h2>Nauja atsarga</h2><?php endif;?>
<?php if($error):?><p role="alert"><?=escape($error)?></p><?php endif;?>
<form method="post" class="admin-form">
<input type="hidden" name="admin_token" value="<?=$token?>">
<label for="resource-name">Pavadinimas</label>
<input id="resource-name" name="name" maxlength="120" required value="<?=escape($resource['name'])?>">
<label for="resource-category">Grupė</label>
<input id="resource-category" name="category" maxlength="100" required autocomplete="off" placeholder="Pasirinkite arba įrašykite naują grupę" value="<?=escape($resource['category'])?>" aria-controls="categories" aria-expanded="false">
<div id="categories" class="stock-menu" hidden>
<?php foreach(array_unique(array_column($resources,'category')) as $cat):?>
<button type="button"><?=escape($cat)?></button>
<?php endforeach;?></div>
<label><input type="checkbox" name="notice_only" <?=!empty($resource['notice_only'])?'checked':''?>> Pasibaigus rodyti pranešimą ir palikti patiekalą meniu</label>
<small>Taikoma tik patiekalams. Atskirai susieti priedai ir dydžiai liks neprieinami.</small>
<label for="resource-en">Pavadinimas anglų kalba (nebūtina)</label>
<input id="resource-en" name="name_en" maxlength="120" value="<?=escape($resource['name_en']??'')?>">
<h2>Kur naudojama ši atsarga?</h2>
<p>Pakuotėms ir kitoms priemonėms, kurias tik įtraukiate į papildymo sąrašą, nieko nežymėkite. Jei atsargos reikia tik konkrečiam dydžiui ar priedui, pažymėkite tik jį.</p>
<details><summary>Patikrinti sudėtį</summary>
<p>Patikslinkite dešrainio dešrelę, daržovių rinkinius, papildomą kepsnį ir padažą. Padažų mišinių sudėtis tvarkoma <a href="relations.php">alergenų skiltyje</a>. Dydžiai paveldi patiekalo atsargas.</p></details>
<label for="link-search">Ieškoti meniu įrašo</label><input id="link-search" type="search">
<?php foreach($targets as $type=>$options):?>
<details class="stock-links"><summary><?=escape($labels[$type])?> (<?=count($links[$type])?>)</summary>
<?php foreach($options as $key=>$label):?>
<label><input type="checkbox" name="<?=$type?>[]" value="<?=$key?>" <?=in_array($key,$links[$type])?'checked':''?>>
<?=escape($label)?></label>
<?php endforeach;?></details>
<?php endforeach;?>
<button class="btn">Išsaugoti</button>
</form>
<script defer src="<?=escape(siteUrl('js/stock.js').'?v='.filemtime(__DIR__.'/../js/stock.js'))?>"></script>
</main><?php require dirname(__DIR__).'/includes/footer.php';?>

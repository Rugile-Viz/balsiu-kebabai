<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';requireRole();$pageTitle='Alergenai';$error='';
$relations=['product_modifier_groups'=>['product_id','group_id'],'product_allergens'=>['product_id','allergen_id'],'variant_allergens'=>['variant_id','allergen_id'],'modifier_option_allergens'=>['option_id','allergen_id']];
$owners=['product_allergens'=>'products','variant_allergens'=>'product_variants','modifier_option_allergens'=>'modifier_options'];
$mixes=[];
$sauces=[];
$origin=filter_var($_GET['from']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
foreach(dbStatement("SELECT o.id,o.group_id,o.name FROM modifier_options o JOIN modifier_groups g ON g.id=o.group_id
 WHERE g.name IN ('Pasirinkite padažą','Padažas') ORDER BY o.sort_order,o.id")->fetchAll() as $row){
    if($row['name']==="Mix'as"){$mixes[$row['id']]=$row['group_id'];}
    elseif($row['name']!=='Be padažo'){$sauces[$row['group_id']][$row['id']]=$row['name'];}
}
if($_SERVER['REQUEST_METHOD']==='POST'){try{
 adminCheckToken();
 if(($_POST['action']??'')==='name'){
    $name=adminText($_POST,'name',150);
    $en=adminText($_POST,'name_en',150,false);
    $edit=cartInteger($_POST['edit']??0,0);
    if(dbStatement('SELECT id FROM allergens WHERE name=? AND id<>?',[$name,$edit])->fetchColumn()){
        throw new InvalidArgumentException('Toks alergenas jau yra.');
    }
    if($edit)dbStatement('UPDATE allergens SET name=?,name_en=? WHERE id=?',[$name,$en===''?null:$en,$edit]);
    else dbStatement('INSERT INTO allergens(name,name_en) VALUES (?,?)',[$name,$en===''?null:$en]);
    markAllergensForReview();
    $back=adminText($_POST,'target',80,false);
    adminRedirect('relations.php?target='.rawurlencode($back).($origin?'&from='.$origin:'').'#editor','Alergenas išsaugotas.');
 }
 $kind=adminText($_POST,'kind',40);if(!isset($relations[$kind])){throw new InvalidArgumentException('Neleistinas ryšys.');}
 [$left,$right]=$relations[$kind];$a=cartInteger($_POST['left_id']??null);
 $mix=$kind==='modifier_option_allergens' && isset($mixes[$a]);
 if(($_POST['action']??'')==='review' && $kind==='product_allergens'){
    $snapshot=allergenSnapshot($a);
    $state=adminText($_POST,'state',12);
    if(!isset(ALLERGEN_STATES[$state]) || ($state!=='pending' && ($state!==$snapshot['state'] ||
        !hash_equals($snapshot['hash'],adminText($_POST,'snapshot',64))))){
        throw new InvalidArgumentException('Sudėtis pasikeitė arba būsena neatitinka priskyrimų. Patikrinkite iš naujo.');
    }
    dbStatement('UPDATE products SET allergen_review_hash=? WHERE id=?',[$state==='pending'?null:$snapshot['hash'],$a]);
    adminRedirect('relations.php?target=product_allergens-'.$a.'#editor','Patikros būsena išsaugota.');
 }
 if(($_POST['action']??'')==='save_allergens'){
    if(!isset($owners[$kind])){throw new InvalidArgumentException('Netinkamas pasirinkimas.');}
    $ids=$_POST['assignments']??[];
    if(!is_array($ids)){throw new InvalidArgumentException('Netinkamas sąrašas.');}
    $allowed=$mix?($sauces[$mixes[$a]]??[]):array_flip(dbStatement('SELECT id FROM allergens')->fetchAll(PDO::FETCH_COLUMN));
    $ids=array_unique(array_map(static fn($id)=>cartInteger($id),$ids));
    foreach($ids as $id){if(!isset($allowed[$id])){throw new InvalidArgumentException('Netinkamas įrašas.');}}
    $table=$mix?'sauce_components':$kind;
    if($mix){$left='mix_id';$right='sauce_id';}
    $pdo=getDb();
    $pdo->beginTransaction();
    try{
        if(!dbStatement('SELECT id FROM '.$owners[$kind].' WHERE id=? FOR UPDATE',[$a])->fetchColumn()){
            throw new InvalidArgumentException('Įrašas nerastas.');
        }
        dbStatement("DELETE FROM $table WHERE $left=?",[$a]);
        foreach($ids as $id){dbStatement("INSERT INTO $table ($left,$right) VALUES (?,?)",[$a,$id]);}
        if($kind==='product_allergens')dbStatement('UPDATE products SET allergen_review_hash=NULL WHERE id=?',[$a]);
        markAllergensForReview();
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
    adminRedirect('relations.php?target='.$kind.'-'.$a.($origin?'&from='.$origin:'').'#editor','Priskyrimai išsaugoti.');
 }
 if($mix){throw new InvalidArgumentException('Mišiniui nurodykite jo sudėtį.');}
 $b=cartInteger($_POST['right_id']??null);
 if(($_POST['action']??'')==='remove'){dbStatement('DELETE FROM '.$kind.' WHERE '.$left.'=? AND '.$right.'=?',[$a,$b]);}
 else{dbStatement('INSERT IGNORE INTO '.$kind.' ('.$left.','.$right.') VALUES (?,?)',[$a,$b]);}
 markAllergensForReview();
 adminRedirect($kind==='product_modifier_groups'?'product-edit.php?id='.$a.'&groups=1#groups':'relations.php?target='.$kind.'-'.$a,'Išsaugota.');
}catch(InvalidArgumentException $e){$error=$e->getMessage();}catch(PDOException $e){$error='Nepavyko išsaugoti. Patikrinkite įrašus.';}}
$token=escape(adminToken());
$allergens=array_column(dbStatement('SELECT id,name,name_en FROM allergens ORDER BY name')->fetchAll(),null,'id');
$labels=['product_allergens'=>'Patiekalai','modifier_option_allergens'=>'Priedai ir padažai','variant_allergens'=>'Dydžiai'];
$items=[];
foreach(dbStatement('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.is_active DESC,c.sort_order,p.sort_order,p.id') as $p){
    $items['product_allergens-'.$p['id']]=[$p['name'],$p['category'],!$p['is_active'],allergenState($p)];
}
foreach(dbStatement("SELECT o.id,o.name,g.name grp,o.is_active AND g.is_active AND MAX(COALESCE(p.is_active,0)) active,
    GROUP_CONCAT(DISTINCT IF(p.is_active,p.name,NULL) ORDER BY p.name SEPARATOR ', ') dishes
    FROM modifier_options o JOIN modifier_groups g ON g.id=o.group_id
    LEFT JOIN product_modifier_groups pg ON pg.group_id=g.id LEFT JOIN products p ON p.id=pg.product_id
    GROUP BY o.id,o.name,g.name,g.id,o.is_active,g.is_active,g.sort_order,o.sort_order ORDER BY g.sort_order,g.id,o.sort_order,o.id") as $o){
    $items['modifier_option_allergens-'.$o['id']]=[$o['name'],$o['grp'].($o['dishes']?' · '.$o['dishes']:''),!$o['active'],''];
}
foreach(dbStatement('SELECT v.id,v.name,p.name dish,v.is_active AND p.is_active active FROM product_variants v JOIN products p ON p.id=v.product_id ORDER BY p.name,v.sort_order') as $v){
    $items['variant_allergens-'.$v['id']]=[$v['name'],$v['dish'],!$v['active'],''];
}
$target=is_string($_GET['target']??null)?$_GET['target']:'product_allergens-'.(int)($_GET['product_id']??0);
if(!isset($items[$target]))$target=array_key_first($items)??'';
[$key,$id]=array_pad(explode('-',$target,2),2,'0');
$id=(int)$id;
$section=$key?:'product_allergens';
require dirname(__DIR__).'/includes/header.php';?>
<main id="main-content" class="container allergy-page">
<h1>Alergenai</h1>
<?php if($error):?><p role="alert"><?=escape($error)?></p><?php endif;?>
<details class="allergy-names" <?=($error && ($_POST['action']??'')==='name')?'open':''?>>
<summary>Pridėti arba pervadinti alergeną</summary>
<form method="post" class="allergy-name-form">
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="action" value="name">
<input type="hidden" name="target" value="<?=escape($target)?>">
<label>Alergenas<select name="edit" id="allergy-edit">
<option value="0">+ Naujas alergenas</option>
<?php foreach($allergens as $a):?>
<option value="<?=$a['id']?>" data-en="<?=escape($a['name_en']??'')?>"><?=escape($a['name'])?></option>
<?php endforeach;?></select></label>
<label>Pavadinimas (LT)<input name="name" maxlength="150" required></label>
<label>Angliškai (nebūtina)<input name="name_en" maxlength="150"></label>
<button class="btn">Išsaugoti</button>
</form>
</details>
<?php if($target):
[$title,$context,$inactive,$state]=$items[$target];
$mix=$key==='modifier_option_allergens' && isset($mixes[$id]);
$choices=$mix?($sauces[$mixes[$id]]??[]):array_column($allergens,'name','id');
[$left,$right]=$relations[$key];
$checked=dbStatement($mix?'SELECT sauce_id FROM sauce_components WHERE mix_id=?':"SELECT $right FROM $key WHERE $left=?",[$id])->fetchAll(PDO::FETCH_COLUMN);
?>
<div class="allergy-work">
<section class="allergy-panel" id="finder">
<label for="allergy-kind">Ką redaguoti?</label>
<select id="allergy-kind">
<?php foreach($labels as $value=>$label):?><option value="<?=$value?>" <?=$section===$value?'selected':''?>><?=$label?></option><?php endforeach;?>
</select>
<input type="search" id="allergy-query" aria-label="Paieška" placeholder="Ieškoti pagal pavadinimą">
<label class="allergy-hidden"><input type="checkbox" id="allergy-hidden" <?=$inactive?'checked':''?>> Rodyti ir paslėptus</label>
<div class="allergy-list">
<?php foreach($items as $value=>[$itemName,$subtitle,$hidden,$status]):?>
<a href="?target=<?=$value?>#editor" data-type="<?=explode('-',$value)[0]?>" data-inactive="<?=(int)$hidden?>" <?=$value===$target?'aria-current="true"':''?>>
<strong><?=escape($itemName)?></strong>
<small><?=escape(($hidden?'Paslėptas · ':'').$subtitle)?></small>
<?php if($status):?><small class="allergy-state <?=$status?>"><?=escape(ALLERGEN_STATES[$status])?></small><?php endif;?>
</a>
<?php endforeach;?>
<p hidden>Nieko nerasta.</p>
</div>
</section>
<section class="allergy-panel" id="editor">
<?php if(!$state && $origin && isset($items['product_allergens-'.$origin])):?>
<p><a href="?target=product_allergens-<?=$origin?>#editor">← <?=escape($items['product_allergens-'.$origin][0])?></a></p>
<?php endif;?>
<small><?=escape($context)?></small>
<h2><?=escape($title)?></h2>
<?php if($state):?><p class="allergy-state <?=$state?>"><?=escape(ALLERGEN_STATES[$state])?></p><?php endif;?>
<?php if($section==='modifier_option_allergens'):?><p>Šis pakeitimas galios visiems patiekalams, kuriuose naudojamas šis pasirinkimas.</p><?php endif;?>
<form method="post" class="admin-form" id="allergy-form">
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" id="target" value="<?=escape($target)?>">
<input type="hidden" name="kind" value="<?=$key?>">
<input type="hidden" name="left_id" value="<?=$id?>">
<fieldset class="allergen-checks"><legend><?=$mix?'Kurie padažai sudaro mišinį?':($state?'Pagrindiniai patiekalo alergenai':'Alergenai')?></legend>
<?php foreach($choices as $choice=>$label):?>
<label><input name="assignments[]" type="checkbox" value="<?=(int)$choice?>" <?=in_array($choice,$checked)?'checked':''?>><span><?=escape($label)?></span></label>
<?php endforeach;?>
</fieldset>
<?php if($mix):?><small>Mišinys paveldi pažymėtų padažų alergenus.</small><?php endif;?>
<button class="btn" name="action" value="save_allergens">Išsaugoti</button>
</form>
<?php if($state):
$snapshot=allergenSnapshot($id);
$details=productAllergenDetails($id);
$raw=rawConfiguration($id);
$related=[];
foreach($raw['variants'] as $v)$related['variant_allergens-'.$v['id']]=[$v['name'],$details['variants'][$v['id']]??[]];
foreach($raw['groups'] as $g)foreach($g['options'] as $o)$related['modifier_option_allergens-'.$o['id']]=[$o['name'],$details['options'][$o['id']]??[]];
if($related):
 $extras=array_unique(array_merge(...array_column($related,1)));
 if($extras):?><p>Pasirinkimuose papildomai yra šių alergenų · <strong><?=escape(implode(', ',$extras))?></strong></p><?php endif;?>
<details class="allergy-related"><summary>Dydžiai, padažai ir priedai (<?=count($related)?>)</summary>
<?php foreach($related as $value=>[$itemName,$names]):?>
<a href="?target=<?=$value?>&amp;from=<?=$id?>#editor"><?=escape($itemName)?> <small><?=escape(implode(', ',$names)?:'Redaguoti')?> ›</small></a>
<?php endforeach;?></details>
<?php endif;?>
<form method="post" class="allergy-review">
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="kind" value="<?=$key?>">
<input type="hidden" name="left_id" value="<?=$id?>">
<input type="hidden" name="action" value="review">
<input type="hidden" name="snapshot" value="<?=$snapshot['hash']?>">
<?php if($state==='pending'):?>
<p>Patvirtinkite tik patikrinę sudėtį, įskaitant visus variantus ir priedus.</p>
<button class="btn btn-secondary" name="state" value="<?=$snapshot['state']?>"><?=$snapshot['state']==='none'?'Patvirtinti, kad deklaruotinų alergenų nėra':'Patvirtinti alergenus'?></button>
<?php else:?><button class="btn btn-secondary" name="state" value="pending">Atšaukti patvirtinimą</button><?php endif;?>
</form>
<?php endif;?>
<a class="allergy-back" href="#finder">← Rinktis kitą įrašą</a>
</section>
</div>
<?php endif;?>
<script defer src="<?=escape(siteUrl('js/allergens.js'))?>"></script>
</main>
<?php require dirname(__DIR__).'/includes/footer.php';?>

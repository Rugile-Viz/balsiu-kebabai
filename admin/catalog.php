<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';requireRole();
$models=[
 'product_variants'=>['Variantai',['product_id'=>'Produktas','name'=>'Pavadinimas (LT)','name_en'=>'Pavadinimas (EN)','price'=>'Kaina','sort_order'=>'Eilė','is_active'=>'Aktyvus','availability'=>'Prieinamumas']],
 'modifier_groups'=>['Pasirinkimų grupės',['name'=>'Pavadinimas (LT)','name_en'=>'Pavadinimas (EN)','selection_type'=>'Pasirinkimo tipas','min_selected'=>'Mažiausiai pasirinkimų','max_selected'=>'Daugiausiai pasirinkimų','is_active'=>'Aktyvi','sort_order'=>'Eilė']],
 'modifier_options'=>['Pasirinkimai',['group_id'=>'Grupė','name'=>'Pavadinimas (LT)','name_en'=>'Pavadinimas (EN)','price_delta'=>'Papildoma kaina','is_active'=>'Aktyvus','availability'=>'Prieinamumas','sort_order'=>'Eilė']],
 'allergens'=>['Alergenai',['name'=>'Patvirtintas alergeno pavadinimas (LT)','name_en'=>'Pavadinimas (EN)']],
];
$kind=is_string($_GET['kind']??null)?$_GET['kind']:'product_variants';
if(!isset($models[$kind])){http_response_code(404);exit;}
if($kind==='allergens' && $_SERVER['REQUEST_METHOD']==='GET')adminRedirect('relations.php');
[$pageTitle,$fields]=$models[$kind];$error='';$id=0;$row=[];
try{$id=isset($_GET['id'])?cartInteger($_GET['id']):0;}catch(InvalidArgumentException $e){http_response_code(404);exit;}
if($id){$row=dbStatement('SELECT * FROM '.$kind.' WHERE id=?',[$id])->fetch();if(!$row){http_response_code(404);exit;}}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  adminCheckToken();$data=[];
  foreach($fields as $key=>$label){
   $value=adminText($_POST,$key,150,$key!=='name_en');
   if($key==='name_en' && $value===''){$data[$key]=null;continue;}
   if(in_array($key,['product_id','group_id'],true)){cartInteger($value);}
   if(in_array($key,['sort_order','min_selected','max_selected'],true)){cartInteger($value,0,1000);}
   if($key==='is_active'){cartInteger($value,0,1);}
   if(in_array($key,['price','price_delta'],true) && !preg_match('/^(0|[1-9][0-9]{0,5})(\.[0-9]{1,2})?$/D',$value)){throw new InvalidArgumentException('Netinkama kaina.');}
   if($key==='selection_type' && !in_array($value,['SINGLE','MULTIPLE'],true)){throw new InvalidArgumentException('Netinkamas pasirinkimo tipas.');}
   if($key==='availability' && !in_array($value,['AVAILABLE','SOLD_OUT'],true)){throw new InvalidArgumentException('Netinkamas prieinamumas.');}
   $data[$key]=$value;
  }
  if($kind==='modifier_groups' && ((int)$data['min_selected']>(int)$data['max_selected'] || ($data['selection_type']==='SINGLE' && (int)$data['max_selected']!==1))){throw new InvalidArgumentException('Patikrinkite grupės minimumą ir maksimumą.');}
  if($id){$set=implode(',',array_map(fn($key)=>$key.'=?',array_keys($fields)));dbStatement('UPDATE '.$kind.' SET '.$set.' WHERE id=?',[...array_values($data),$id]);}
  else{dbStatement('INSERT INTO '.$kind.' ('.implode(',',array_keys($fields)).') VALUES ('.implode(',',array_fill(0,count($fields),'?')).')',array_values($data));}
  if(!$id || array_diff_assoc(array_intersect_key($data,array_flip(['name','name_en','group_id','product_id','is_active'])), $row)){
      markAllergensForReview();
  }
  adminRedirect('catalog.php?kind='.$kind,'Išsaugota.');
 }catch(InvalidArgumentException $e){$error=$e->getMessage();$row=$_POST;}catch(PDOException $e){error_log((string)$e);$error='Patikrinkite susijusių įrašų ID ir pavadinimų unikalumą.';}
}
require dirname(__DIR__).'/includes/header.php';
?><main id="main-content" class="container"><h1><?php echo escape($pageTitle);?></h1><p>LT pavadinimas privalomas, EN vertimas neprivalomas. Redaguokite įrašą iš sąrašo arba sukurkite naują.</p><nav class="admin-tabs" aria-label="Katalogo dalys"><?php foreach($models as $key=>$model):?><a href="<?=$key==='allergens'?'relations.php':'?kind='.escape($key)?>"><?php echo escape($model[0]);?></a><?php endforeach;?></nav>
<?php if($error):?><p role="alert"><?php echo escape($error);?></p><?php endif;?><h2><?php echo $id?'Redaguoti įrašą':'Naujas įrašas'; ?></h2><form method="post" class="admin-form"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>">
<?php foreach($fields as $key=>$label):
 $value=$row[$key]??($key==='is_active'?'1':(in_array($key,['sort_order','min_selected','price_delta'],true)?'0':($key==='max_selected'?'1':($key==='product_id' && is_string($_GET['product_id']??null)?$_GET['product_id']:''))));
 $choices=[];
 if(in_array($key,['product_id','group_id'],true)){$table=$key==='product_id'?'products':'modifier_groups';foreach(dbStatement('SELECT id,name FROM '.$table.' ORDER BY name,id')->fetchAll() as $choice){$choices[$choice['id']]=$choice['name'].' (#'.$choice['id'].')';}}
 if($key==='selection_type'){$choices=['SINGLE'=>'Vienas pasirinkimas','MULTIPLE'=>'Keli pasirinkimai'];}
 if($key==='is_active'){$choices=['1'=>'Aktyvus','0'=>'Paslėptas'];}
 if($key==='availability'){$choices=['AVAILABLE'=>'Yra','SOLD_OUT'=>'Išparduota'];}
 ?><label for="<?php echo $key;?>"><?php echo escape($label);?></label>
 <?php if($choices): ?><select id="<?php echo $key; ?>" name="<?php echo $key; ?>"><?php foreach($choices as $choiceValue=>$choiceLabel): ?><option value="<?php echo escape($choiceValue); ?>" <?php echo (string)$value===(string)$choiceValue?'selected':''; ?>><?php echo escape($choiceLabel); ?></option><?php endforeach; ?></select>
 <?php else: ?><input id="<?php echo $key;?>" name="<?php echo $key;?>" <?php if(in_array($key,['price','price_delta','sort_order','min_selected','max_selected'],true)): ?>type="number" min="0" step="<?php echo in_array($key,['price','price_delta'],true)?'0.01':'1'; ?>"<?php endif; ?> maxlength="150" value="<?php echo escape($value);?>" <?php echo $key==='name_en'?'':'required'; ?>><?php endif; ?><?php endforeach;?><small>Grupės ir priedai gali būti naudojami keliuose produktuose: jų pakeitimai galioja visiems susietiems produktams. EN laukas nebūtinas: trūkstant vertimo rodomas LT tekstas. Variantų kainos pakeičia bazinę kainą; priedų kainos pridedamos.</small><button class="btn">Išsaugoti</button></form>
<p><a href="?kind=<?php echo escape($kind);?>">Naujas įrašas</a></p>
<?php
$items=dbStatement('SELECT * FROM '.$kind.' ORDER BY '.($kind==='allergens'?'name':'sort_order,id'))->fetchAll();
$owners=[];
if($kind==='product_variants'){$owners=array_column(dbStatement('SELECT id,name FROM products')->fetchAll(),'name','id');}
if($kind==='modifier_options'){$owners=array_column(dbStatement('SELECT id,name FROM modifier_groups')->fetchAll(),'name','id');}
$filterProduct=null;if($kind==='product_variants' && isset($_GET['product_id'])){try{$filterProduct=cartInteger($_GET['product_id']);}catch(InvalidArgumentException $e){}}
?><h2 class="admin-section">Esami įrašai</h2><div class="admin-toolbar"><div><label for="catalog-search">Ieškoti pagal pavadinimą arba susietą produktą</label><input id="catalog-search" type="search" data-admin-search></div><p class="admin-count" data-admin-count aria-live="polite"></p></div><ul class="admin-catalog-list"><?php foreach($items as $item):if($filterProduct && (int)$item['product_id']!==$filterProduct){continue;} ?><li data-admin-row>#<?php echo (int)$item['id'];?> · <?php echo escape($item['name']);?><?php if($owners): ?> — <?php echo escape($owners[$item[$kind==='product_variants'?'product_id':'group_id']]??''); ?><?php endif; ?> <?php if(isset($item['price']) || isset($item['price_delta'])): ?><span class="admin-badge"><?php echo escape(number_format((float)($item['price']??$item['price_delta']),2,',',' ').' €'); ?></span><?php endif; ?><?php if(isset($item['availability'])): ?><span class="admin-badge"><?php echo $item['availability']==='AVAILABLE'?'Yra':'Išparduota'; ?></span><?php endif; ?><?php if(!empty($item['name_en'])): ?><small>(<?php echo escape($item['name_en']); ?>)</small><?php endif; ?> <a href="?kind=<?php echo escape($kind);?>&amp;id=<?php echo (int)$item['id'];?>">Redaguoti</a></li><?php endforeach;?></ul></main><?php require dirname(__DIR__).'/includes/footer.php';?>

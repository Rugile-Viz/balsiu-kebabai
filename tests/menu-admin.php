<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
function adminMenuAssert(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
$marker='menu-ui-'.bin2hex(random_bytes(6));$password=bin2hex(random_bytes(16));$ids=[];
$c=curl_init();curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15]);
$request=function(string $path,?array $post=null)use($c):string{curl_setopt_array($c,[CURLOPT_URL=>TEST_BASE_URL.$path,CURLOPT_POST=>$post!==null]);if($post!==null){curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($post));}$html=curl_exec($c);adminMenuAssert(is_string($html) && curl_getinfo($c,CURLINFO_HTTP_CODE)===200,'HTTP '.$path);adminMenuAssert(!preg_match('/Warning:|Fatal error|Parse error/',$html),'No runtime errors');return $html;};
try{
 dbStatement("INSERT INTO staff_users(username,password_hash,role) VALUES (?,?,'ADMIN')",[$marker,password_hash($password,PASSWORD_DEFAULT)]);$ids['staff_users']=(int)getDb()->lastInsertId();
 $html=$request('admin/login.php');preg_match('/name="admin_token" value="([a-f0-9]+)"/',$html,$m);$token=$m[1];
 $html=$request('admin/login.php',['username'=>$marker,'password'=>$password,'admin_token'=>$token]);preg_match('/name="admin_token" value="([a-f0-9]+)"/',$html,$m);$token=$m[1];
 $request('admin/categories.php',['admin_token'=>$token,'name'=>$marker,'name_en'=>'Test category','sort_order'=>'99']);$ids['categories']=(int)dbStatement('SELECT id FROM categories WHERE name=?',[$marker])->fetchColumn();
 $form=['admin_token'=>$token,'name'=>$marker,'name_en'=>'English product','description'=>'Lietuviškas aprašymas','description_en'=>'English description','price'=>'3.25','category_id'=>$ids['categories'],'image'=>'bulvytes+mesa.png','is_active'=>'1','availability'=>'SOLD_OUT','sort_order'=>'4'];
 $photoForm=$form;
 unset($photoForm['image']);
 $photoForm['name']=$marker.' photo';
 foreach(['product-placeholder.svg','icon-192.png'] as $file){
    $photoForm['photo']=new CURLFile(dirname(__DIR__).'/images/'.$file,'image/png','photo.png');
    curl_setopt_array($c,[CURLOPT_URL=>TEST_BASE_URL.'admin/product-add.php',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$photoForm]);
    $html=curl_exec($c);
    $photo=dbStatement('SELECT id,image FROM products WHERE name=?',[$photoForm['name']])->fetch();
    if($file==='product-placeholder.svg'){
        adminMenuAssert(!$photo && str_contains($html,'role="alert"'),'Reject an invalid image');
    }else{
        adminMenuAssert($photo && preg_match('/^product-[a-f0-9]{32}\.png$/D',$photo['image']),'Upload validated photo');
        adminMenuAssert(str_contains($request('menu.php'),$photo['image']),'Correct image in public menu');
        $request('admin/product-edit.php?id='.$photo['id'],array_diff_key($photoForm,['photo'=>1]));
        adminMenuAssert(dbStatement('SELECT image FROM products WHERE id=?',[$photo['id']])->fetchColumn()===$photo['image'],'Preserve photo when editing');
        echo "PASS: product photo upload, preview URL, edit and file validation\n";
    }
 }
 $request('admin/product-add.php',$form);$ids['products']=(int)dbStatement('SELECT id FROM products WHERE name=?',[$marker])->fetchColumn();
 $p=dbStatement('SELECT * FROM products WHERE id=?',[$ids['products']])->fetch();adminMenuAssert($p && $p['name_en']==='English product' && $p['description_en']==='English description' && $p['image']==='bulvytes+mesa.png' && $p['availability']==='SOLD_OUT','LT/EN description/name, plus-sign image, stock and ordering save');
 $soldPreview=$request('menu.php?preview='.$ids['products']);adminMenuAssert(str_contains($soldPreview,'availability-badge') && !str_contains($soldPreview,'modal-add'),'Sold-out product preview prevents adding');
 $form['name_en']='Changed English';$form['availability']='AVAILABLE';$request('admin/product-edit.php?id='.$ids['products'],$form);
 $request('admin/catalog.php?kind=product_variants',['admin_token'=>$token,'product_id'=>$ids['products'],'name'=>'Test variant '.$marker,'name_en'=>'Large test','price'=>'4.20','sort_order'=>'1','is_active'=>'1','availability'=>'AVAILABLE']);$ids['product_variants']=(int)dbStatement('SELECT id FROM product_variants WHERE product_id=?',[$ids['products']])->fetchColumn();
 $request('admin/catalog.php?kind=modifier_groups',['admin_token'=>$token,'name'=>$marker,'name_en'=>'Choose test','selection_type'=>'SINGLE','min_selected'=>'1','max_selected'=>'1','sort_order'=>'1','is_active'=>'1']);$ids['modifier_groups']=(int)dbStatement('SELECT id FROM modifier_groups WHERE name=?',[$marker])->fetchColumn();
 $request('admin/catalog.php?kind=modifier_options',['admin_token'=>$token,'group_id'=>$ids['modifier_groups'],'name'=>$marker,'name_en'=>'Test extra','price_delta'=>'0.80','sort_order'=>'1','is_active'=>'1','availability'=>'AVAILABLE']);$ids['modifier_options']=(int)dbStatement('SELECT id FROM modifier_options WHERE group_id=?',[$ids['modifier_groups']])->fetchColumn();
 $request('admin/relations.php',['admin_token'=>$token,'action'=>'name','name'=>$marker,'name_en'=>'Test allergen']);
 $ids['allergens']=(int)dbStatement('SELECT id FROM allergens WHERE name=?',[$marker])->fetchColumn();
 adminMenuAssert($ids['allergens']>0,'Create allergen inline');
 $request('admin/relations.php',['admin_token'=>$token,'action'=>'name','edit'=>$ids['allergens'],'name'=>$marker.' LT','name_en'=>'Test allergen']);
 adminMenuAssert(dbStatement('SELECT name FROM allergens WHERE id=?',[$ids['allergens']])->fetchColumn()===$marker.' LT','Rename allergen inline');
 foreach(['product_modifier_groups'=>[$ids['products'],$ids['modifier_groups']],'product_allergens'=>[$ids['products'],$ids['allergens']],'variant_allergens'=>[$ids['product_variants'],$ids['allergens']],'modifier_option_allergens'=>[$ids['modifier_options'],$ids['allergens']]] as $kind=>[$left,$right]){$request('admin/relations.php',['admin_token'=>$token,'kind'=>$kind,'left_id'=>$left,'right_id'=>$right,'action'=>'add']);}
 $html=$request('menu.php?preview='.$ids['products'].'&lang=en');adminMenuAssert(str_contains($html,'Changed English') && str_contains($html,'Large test') && str_contains($html,'Test extra') && str_contains($html,'Test allergen'),'Customer EN preview includes translated variant/modifier/allergen');
 $milk=(int)dbStatement("SELECT id FROM allergens WHERE name='Pienas'")->fetchColumn();
 foreach(['product_allergens'=>'products','variant_allergens'=>'product_variants','modifier_option_allergens'=>'modifier_options'] as $kind=>$owner){
    $post=['admin_token'=>$token,'kind'=>$kind,'left_id'=>$ids[$owner],'action'=>'save_allergens'];
    $page=$request('admin/relations.php',$post+['assignments'=>[$ids['allergens'],$milk]]);
    adminMenuAssert(substr_count($page,' checked')>=2,'Checklist reload '.$kind);
    $page=$request('admin/relations.php',$post+['assignments'=>[$ids['allergens']]]);
    adminMenuAssert(substr_count($page,' checked')===1,'Checklist removal '.$kind);
 }
 $sauces=dbStatement("SELECT o.name,o.id FROM modifier_options o JOIN modifier_groups g ON g.id=o.group_id WHERE g.name='Pasirinkite padažą'")->fetchAll(PDO::FETCH_KEY_PAIR);
 $mix=$sauces["Mix'as"];
 $before=dbStatement('SELECT sauce_id FROM sauce_components WHERE mix_id=?',[$mix])->fetchAll(PDO::FETCH_COLUMN);
 $mixPost=['admin_token'=>$token,'kind'=>'modifier_option_allergens','left_id'=>$mix,'action'=>'save_allergens'];
 $wrap=(int)dbStatement("SELECT id FROM products WHERE menu_key='current-wrap'")->fetchColumn();
 try{
    dbStatement('INSERT INTO modifier_option_allergens(option_id,allergen_id) VALUES(?,?)',[$sauces['Česnakinis'],$ids['allergens']]);
    $request('admin/relations.php',$mixPost+['assignments'=>[$sauces['Garstyčių'],$sauces['Česnakinis']]]);
    $inherited=itemAllergens($wrap,null,[$mix]);
    adminMenuAssert(in_array('Garstyčios',$inherited,true) && in_array($marker.' LT',$inherited,true),'Mix inherits both components');
    $request('admin/relations.php',$mixPost+['assignments'=>[$sauces['Česnakinis']]]);
    adminMenuAssert(!in_array('Garstyčios',itemAllergens($wrap,null,[$mix]),true),'Mix only includes its recipe');
 }finally{$request('admin/relations.php',$mixPost+['assignments'=>$before]);}
 $config=productConfiguration($ids['products']);$_SESSION['language']='en';$item=configuredItem($ids['products'],$ids['product_variants'],[$ids['modifier_options']]);adminMenuAssert($item['price']==='5.00' && localized($item)==='Changed English','Admin configuration drives server pricing and shared ID');
 $html=$request('menu.php?preview='.$ids['products'].'&lang=lt');adminMenuAssert(str_contains($html,'Lietuviškas aprašymas'),'LT preview');
 $request('admin/catalog.php?kind=modifier_options&id='.$ids['modifier_options'],['admin_token'=>$token,'group_id'=>$ids['modifier_groups'],'name'=>$marker,'name_en'=>'Edited extra','price_delta'=>'0.90','sort_order'=>'2','is_active'=>'1','availability'=>'SOLD_OUT']);
 adminMenuAssert(dbStatement('SELECT name_en FROM modifier_options WHERE id=?',[$ids['modifier_options']])->fetchColumn()==='Edited extra','Modifier EN editing');
 $soldPreview=$request('menu.php?preview='.$ids['products']);adminMenuAssert(str_contains($soldPreview,'info-unavailable') && !str_contains($soldPreview,'modal-add'),'Unavailable modifier shown as information');
 $request('admin/catalog.php?kind=product_variants&id='.$ids['product_variants'],['admin_token'=>$token,'product_id'=>$ids['products'],'name'=>'Test variant '.$marker,'name_en'=>'Large test','price'=>'4.20','sort_order'=>'1','is_active'=>'1','availability'=>'SOLD_OUT']);
 $soldPreview=$request('menu.php?preview='.$ids['products']);adminMenuAssert(str_contains($soldPreview,'info-unavailable') && !str_contains($soldPreview,'modal-add'),'Unavailable variant shown as information');
 $rejected=false;try{configuredItem($ids['products'],$ids['product_variants'],[$ids['modifier_options']]);}catch(InvalidArgumentException $e){$rejected=true;}adminMenuAssert($rejected,'Admin option sold out enforced');
 $request('admin/relations.php',['admin_token'=>$token,'kind'=>'product_modifier_groups','left_id'=>$ids['products'],'right_id'=>$ids['modifier_groups'],'action'=>'remove']);adminMenuAssert(!productConfiguration($ids['products'])['groups'],'Unassign group');
 echo "PASS: admin LT/EN names/descriptions, categories, image names with +, sorting, availability, variants, modifiers, all four relations, preview and authoritative configured prices\n";
}finally{
 if(!empty($photo['id'])){
    dbStatement('DELETE FROM products WHERE id=?',[$photo['id']]);
    if(preg_match('/^product-[a-f0-9]{32}\.png$/D',$photo['image']))unlink(dirname(__DIR__).'/images/'.$photo['image']);
 }
 if(isset($ids['allergens'])){foreach(['product_allergens','variant_allergens','modifier_option_allergens'] as $table){dbStatement('DELETE FROM '.$table.' WHERE allergen_id=?',[$ids['allergens']]);}}
 if(isset($ids['products'])){dbStatement('DELETE FROM product_modifier_groups WHERE product_id=?',[$ids['products']]);}
 foreach(['modifier_options','modifier_groups','product_variants','products','categories','allergens','staff_users'] as $table){if(isset($ids[$table])){dbStatement('DELETE FROM '.$table.' WHERE id=?',[$ids[$table]]);}}
 curl_close($c);
}

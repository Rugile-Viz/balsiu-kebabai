<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
date_default_timezone_set('Europe/Vilnius');
function menuAssert(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
function currentProduct(string $key):array{return dbStatement('SELECT * FROM products WHERE menu_key=?',['current-'.$key])->fetch();}
function configuredTest(array $p,int $size=0,int $meat=0,bool $stix=false,int $sauce=0):array{
 $config=productConfiguration((int)$p['id']);$options=[];
 foreach($config['groups'] as $g){
  if(str_contains($g['name'],'mėsą')){$options[]=$g['options'][$meat]['id'];}
  elseif($g['name']==='Stix' && $stix){$options[]=$g['options'][0]['id'];}
  elseif((int)$g['min_selected']>0){$options[]=$g['options'][$sauce]['id'];}
 }
 return configuredItem((int)$p['id'],$config['variants']?(int)$config['variants'][$size]['id']:null,$options);
}
$wrap=currentProduct('wrap');$fries=currentProduct('fries');
menuAssert(count(getMenuItems())>=27,'Current catalog exists');
foreach([[0,0,false,5.20],[1,0,false,5.80],[0,1,false,5.60],[1,1,false,6.20],[0,2,false,5.60],[1,2,false,6.20],[0,0,true,5.80],[1,0,true,6.40],[0,1,true,6.20],[1,1,true,6.80],[0,2,true,6.20],[1,2,true,6.80]] as [$size,$meat,$stix,$price]){
 menuAssert(abs((float)configuredTest($wrap,$size,$meat,$stix)['price']-$price)<0.001,'Wrap price matrix');
}
foreach([[0,0,2.30],[1,0,3.80],[0,1,3.10],[1,1,4.60]] as [$size,$sauce,$price]){menuAssert(abs((float)configuredTest($fries,$size,0,false,$sauce)['price']-$price)<0.001,'Fries sauce/size price');}
foreach(['plate'=>[6.30,6.80,6.80],'soup'=>[2.70,3.00,3.00],'fries-meat'=>[5.10,5.60,5.60]] as $key=>$prices){foreach($prices as $i=>$price){menuAssert(abs((float)configuredTest(currentProduct($key),0,$i)['price']-$price)<0.001,'Meat price '.$key);}}
foreach(['wrap-cheese'=>[4.80,5.40],'wrap-pops'=>[6.20,6.80],'wrap-falafel'=>[5.40,6.00],'wrap-sticks'=>[5.40,6.00],'chebureki'=>[4.20,5.70],'dumplings'=>[4.20,5.70],'gyoza'=>[4.20,5.70]] as $key=>$prices){foreach($prices as $size=>$price){menuAssert(abs((float)configuredTest(currentProduct($key),$size)['price']-$price)<0.001,'Size price '.$key);}}
$drink=currentProduct('hot-drink');$drinkConfig=productConfiguration($drink['id']);
$tea=currentProduct('tea');
menuAssert($tea['image']===$drink['image'] && !productConfiguration($tea['id'])['groups'],'Tea shares photo without cream');
menuAssert(configuredItem($tea['id'],null,[])['price']==='1.00','Tea price');
$rejected=false;
try{configuredItem($tea['id'],null,[$drinkConfig['groups'][1]['options'][0]['id']]);}catch(InvalidArgumentException $e){$rejected=true;}
menuAssert($rejected,'Tea rejects cream');
foreach([1.20,1.20] as $index=>$expected){foreach([false,true] as $cream){$choices=[$drinkConfig['groups'][0]['options'][$index]['id']];if($cream){$choices[]=$drinkConfig['groups'][1]['options'][0]['id'];}$item=configuredItem($drink['id'],null,$choices);menuAssert(abs((float)$item['price']-($expected+($cream?0.30:0)))<0.001,'Hot drink type/cream price');}}
$first=configuredTest($wrap);$second=configuredTest($wrap,0,1);$third=configuredTest($wrap,0,0,false,1);
$cart=[];foreach([$first,$second,$third,$first] as $item){$cart=addProductToCart($cart,$item['id'],1,$item['variant_id'],$item['selected_options']);}
menuAssert(count($cart)===3 && getCartCount($cart)===4,'Identical configs merge; meat and sauce configs stay separate');
$editPost=['cart_token'=>cartToken(),'action'=>'configure','line_id'=>$first['line_id'],'variant_id'=>$second['variant_id'],'options'=>$second['selected_options'],'quantity'=>'2','product_id'=>$fries['id'],'price'=>'0.01'];
$edited=handleCartAction($cart,$editPost);
menuAssert(count($edited)===2 && $edited[$second['line_id']]['quantity']===3 && $edited[$second['line_id']]['id']===$wrap['id'],'Editing replaces original and merges matching destination; posted product/price ignored');
$editedSame=handleCartAction($cart,array_replace($editPost,['variant_id'=>$first['variant_id'],'options'=>$first['selected_options'],'quantity'=>'1']));
menuAssert($editedSame[$first['line_id']]['quantity']===1 && count($editedSame)===3,'Editing unchanged configuration replaces quantity without double counting');
foreach([['cart_token'=>'bad'],['quantity'=>'100'],['options'=>[]]] as $invalid){$failed=false;try{handleCartAction($cart,array_replace($editPost,$invalid));}catch(InvalidArgumentException $e){$failed=true;}menuAssert($failed && count($cart)===3,'Invalid edit rejected without changing original cart');}
$_SESSION['language']='lt';$lt=checkoutSignature($cart);$_SESSION['language']='en';
menuAssert(checkoutSignature(refreshCart($cart))===$lt,'Language cannot change canonical configuration or price/signature');
menuAssert(localized(['name'=>'Lietuviškai','name_en'=>null])==='Lietuviškai','Missing EN fallback');
menuAssert(localized($wrap)==='Classic','Product translation');
menuAssert(publicMessage('Pasirinkite galimą atsiėmimo intervalą darbo metu.')==='Choose an available pickup interval during opening hours.','Validation translation');
$pdo=getDb();$pdo->beginTransaction();
try{
 foreach([['products',$wrap['id']],['product_variants',$first['variant_id']],['modifier_options',$first['selected_options'][0]]] as [$table,$id]){
  dbStatement('UPDATE '.$table." SET availability='SOLD_OUT' WHERE id=?",[$id]);
  $rejected=false;try{configuredTest($wrap);}catch(InvalidArgumentException $e){$rejected=true;}
  menuAssert($rejected,'Sold out '.$table.' must be rejected server-side');
  dbStatement('UPDATE '.$table." SET availability='AVAILABLE' WHERE id=?",[$id]);
 }
 $rejected=false;try{configuredItem($wrap['id'],$first['variant_id'],[]);}catch(InvalidArgumentException $e){$rejected=true;}
 menuAssert($rejected,'Missing required meat/sauce rejected');
 $rejected=false;try{configuredItem($wrap['id'],$first['variant_id'],[...$first['selected_options'],$first['selected_options'][0]]);}catch(InvalidArgumentException $e){$rejected=true;}
 menuAssert($rejected,'Duplicate modifier rejected');
}finally{$pdo->rollBack();}
$client=curl_init();curl_setopt_array($client,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15]);
$get=function(string $path,?array $post=null)use($client):string{
 curl_setopt_array($client,[CURLOPT_URL=>TEST_BASE_URL.$path,CURLOPT_POST=>$post!==null]);if($post!==null){curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($post));}
 $html=curl_exec($client);menuAssert(is_string($html) && curl_getinfo($client,CURLINFO_HTTP_CODE)===200,'HTTP '.$path);menuAssert(!preg_match('/Fatal error|Warning:|Parse error/',$html),'No PHP errors');return $html;
};
$oldOnlineEnabled=setting('online_enabled');
dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='online_enabled'");
try{
 $html=$get('menu.php');menuAssert(str_contains($html,'<html lang="lt">') && str_contains($html,'Kebabai lavaše'),'LT default');
 $html=$get('menu.php?lang=en');menuAssert(str_contains($html,'<html lang="en">') && str_contains($html,'Kebab Wraps'),'EN menu');
 preg_match('/name="cart_token" value="([a-f0-9]+)"/',$html,$m);$token=$m[1];
 $get('menu.php',['cart_token'=>$token,'product_id'=>$wrap['id'],'variant_id'=>$first['variant_id'],'options'=>$first['selected_options'],'quantity'=>'2','price'=>'0.01']);
 $html=$get('cart.php');menuAssert(str_contains($html,'Classic') && str_contains($html,'10.40'),'EN cart, server pricing and quantity');
 dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='online_enabled'");
 menuAssert(str_contains($get('cart.php'),'Online ordering is currently unavailable.'),'Existing cart hidden when off');
 dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='online_enabled'");
 menuAssert(str_contains($get('cart.php'),'10.40'),'Existing cart retained across deactivation');
 $html=$get('checkout.php');menuAssert(str_contains($html,'<html lang="en">') && str_contains($html,'Pickup time'),'Language persists across pages');
 $html=$get('checkout.php',['checkout_token'=>'bad']);menuAssert(str_contains($html,'This form has expired.'),'EN CSRF error');
 $html=$get('cart.php?lang=lt');menuAssert(str_contains($html,'Klasikinis') && str_contains($html,'10,40'),'LT cart and same price');
 $get('cart.php',['action'=>'clear','cart_token'=>'bad']);$html=$get('cart.php');menuAssert(str_contains($html,'10,40'),'Bad CSRF cannot mutate cart');
 $html=$get('cart.php',['action'=>'clear','cart_token'=>$token]);menuAssert(str_contains($html,'Jūsų krepšelis tuščias.'),'Clear cart');
}finally{
 curl_close($client);
 dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$oldOnlineEnabled,'online_enabled']);
}
echo "PASS: wrap/fries/plate/soup/loaded price matrices, distinct configurations, canonical signatures, sold-out validation, required/duplicate options, LT/EN fallback/persistence, HTTP quantity/pricing and CSRF\n";

<?php
require __DIR__.'/bootstrap.php';
function configCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
$id=(int)dbStatement('SELECT id FROM products WHERE menu_key=?',['current-wrap'])->fetchColumn();
$configuration=productConfiguration($id);$variants=$configuration['variants'];$option=(int)$configuration['groups'][0]['options'][0]['id'];$required=[];foreach($configuration['groups'] as $g){if((int)$g['min_selected']>0){$required[]=(int)$g['options'][0]['id'];}}
$products=getMenuItems(false);$productIds=array_column($products,'id');$state=stockState();$batched=productConfigurations($productIds,$state);$batchedAllergens=productAllergenDetailsForProducts($productIds);
foreach($products as $product){
 $productId=(int)$product['id'];
 configCheck($batched[$productId]===productConfiguration($productId,$state),'Batched configuration matches individual configuration');
 configCheck($batchedAllergens[$productId]===productAllergenDetails($productId),'Batched allergen details match individual details');
}
$cart=addProductToCart([],$id,1,(int)$variants[0]['id'],$required);
$cart=addProductToCart($cart,$id,1,(int)$variants[1]['id'],$required);
configCheck(count($cart)===2,'Different sizes must not merge');
configCheck(abs(getCartTotal($cart)-11.00)<0.001,'Menu price + extra');
$cart=addProductToCart($cart,$id,1,(int)$variants[0]['id'],$required);
configCheck(count($cart)===2 && getCartCount($cart)===3,'Same configuration merges');
foreach([[null,[]],[(int)$variants[0]['id'],[...$required,2147483647]],[(int)$variants[0]['id'],[$option,$option]]] as [$variant,$options]) {
    try { configuredItem($id,$variant,$options);throw new RuntimeException('Invalid configuration accepted'); }catch(InvalidArgumentException $expected){}
}
$pdo=getDb();$pdo->beginTransaction();
try {
 dbStatement("UPDATE modifier_options SET availability='SOLD_OUT' WHERE id=?",[$option]);
 try {configuredItem($id,(int)$variants[0]['id'],$required);throw new RuntimeException('Sold out accepted');}catch(InvalidArgumentException $expected){}
}finally{$pdo->rollBack();}
echo "PASS: distinct configurations, merging, server price, invalid/missing options, sold out\n";

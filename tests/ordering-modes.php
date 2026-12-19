<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
function checkMode(bool $ok,string $label): void {
    if(!$ok){throw new RuntimeException($label);}
}
function modePage(string $path,bool $post=false): string {
    $context=stream_context_create(['http'=>['method'=>$post?'POST':'GET','ignore_errors'=>true]]);
    $html=file_get_contents(TEST_BASE_URL.$path,false,$context);
    checkMode(str_contains($http_response_header[0],$post?'403':'200'),$path);
    return explode('</main>',$html,2)[0];
}
$product=dbStatement("SELECT * FROM products WHERE menu_key='current-wrap'")->fetch();
$config=productConfiguration($product['id']);
$variant=$config['variants'][0];
$allergen=null;
try{
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='online_enabled'");
    foreach(['menu.php','cart.php','checkout.php'] as $path){
        modePage($path,true);
        checkMode(str_contains(modePage($path.'?lang=en'),'Online ordering is currently unavailable.') === ($path !== 'menu.php'),'EN mode notice');
    }
    $html=modePage('menu.php');
    checkMode(str_contains($html,'<source type="image/webp"') && str_contains($html,'srcset=') && str_contains($html,'name="description"'),'Menu WebP sources and SEO description');
    $home=modePage('index.php');
    checkMode(str_contains($home,'fetchpriority="high"') && str_contains($home,'name="description"'),'Home hero priority and SEO description');
    dbStatement('INSERT INTO allergens(name,name_en) VALUES(?,?)',['Testas '.bin2hex(random_bytes(6)),'Test allergen']);
    $allergen=(int)getDb()->lastInsertId();
    dbStatement('INSERT INTO product_allergens(product_id,allergen_id) VALUES(?,?)',[$product['id'],$allergen]);
    dbStatement("UPDATE product_variants SET availability='SOLD_OUT' WHERE id=?",[$variant['id']]);
    $label=startingPriceLabel($product,productConfiguration($product['id']));
    checkMode($label==='nuo 5,80 €','Unavailable starting price');
    $html=modePage('menu.php');
    foreach(['data-dialog="product-'.$product['id'].'"','<dialog id="product-'.$product['id'].'"'] as $marker){
        $part=explode($marker,$html,2)[1];
        $end=str_starts_with($marker,'<')?'</dialog>':'</button>';
        checkMode(str_contains(explode($end,$part)[0],$label),'Card and detail price');
    }
    if(in_array('--browser',$argv,true)){
        passthru('node tests/menu-only.mjs',$code);
        checkMode($code===0,'Browser');
    }
    dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='online_enabled'");
    dbStatement("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
    $html=modePage('menu.php?lang=en');
    checkMode(str_contains($html,'data-ordering-enabled="1"') && str_contains($html,'modal-add'),'Ordering mode retains add-to-cart form');
    if(in_array('--browser',$argv,true)){
        passthru('node tests/menu-ordering.mjs',$code);
        checkMode($code===0,'Ordering browser');
    }
    dbStatement("UPDATE settings SET setting_value='manual' WHERE setting_key='paused_until'");
    $html=modePage('menu.php?lang=en');
    checkMode(!str_contains($html,'modal-add') && str_contains($html,'temporarily paused') && str_contains($html,'Test allergen'),'Pause');
    foreach(['menu.php','cart.php','checkout.php'] as $path){modePage($path,true);}
    dbStatement("UPDATE settings SET setting_value='' WHERE setting_key='paused_until'");
    dbStatement('UPDATE opening_hours SET is_closed=1');
    $html=modePage('menu.php?lang=en');
    checkMode(!str_contains($html,'modal-add') && str_contains($html,'We are closed') && str_contains($html,'Test allergen'),'Closed');
    modePage('checkout.php',true);
    echo "PASS modes, unavailable cheapest variant, allergens and rejected posts\n";
}finally{
    dbStatement('UPDATE product_variants SET availability=? WHERE id=?',[$variant['availability'],$variant['id']]);
    if($allergen){
        dbStatement('DELETE FROM product_allergens WHERE allergen_id=?',[$allergen]);
        dbStatement('DELETE FROM allergens WHERE id=?',[$allergen]);
    }
}


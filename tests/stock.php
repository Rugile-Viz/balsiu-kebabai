<?php
require __DIR__.'/bootstrap.php';
function stockCheck($ok,$label){
    if(!$ok)throw new RuntimeException($label);
    echo "PASS $label\n";
}
function markStock($name,$status='OUT'){
    dbStatement('UPDATE stock_resources SET status=? WHERE name=?',[$status,$name]);
}
function activeStockMenu(){
    return array_column(getMenuItems(),null,'menu_key');
}
function rejectedStock($call){
    try{$call();}catch(InvalidArgumentException $e){return true;}
    return false;
}
getDb()->beginTransaction();
try{
    dbStatement("UPDATE stock_resources SET status='AVAILABLE'");
    $base=activeStockMenu();
    $wrap=$base['current-wrap'];
    $id=$wrap['id'];
    $size=$wrap['configuration']['variants'][0]['id'];
    $required=[];
    foreach($wrap['configuration']['groups'] as $g){
        if($g['min_selected']){
            $options=array_column($g['options'],'id','name');
            $required[]=$options['Kiaulienos kebabo mėsa']??$options['Česnakinis'];
        }
    }
    configuredItem($id,$size,$required);
    $cabbage=dbStatement("SELECT id FROM stock_resources WHERE name='Kopūstai'")->fetchColumn();
    $preview=stockPreview($cabbage,stockState());
    stockCheck(count($preview['notice'])===5 && !$preview['hidden'],'Cabbage preview warns on five wraps');
    foreach(['Kopūstai','Agurkai','Pomidorai','Marinuoti agurkai'] as $veg)markStock($veg);
    $menu=activeStockMenu();
    stockCheck(count($menu)===count($base),'Salad shortage does not hide dishes');
    foreach($menu as $key=>$p){
        if(!str_starts_with($key,'current-wrap'))continue;
        stockCheck(count($p['configuration']['missing'])===4 && str_contains($p['description'],'kopūst') && str_contains($p['description_en'],'cabbage'),$key.' salad');
    }
    configuredItem($id,$size,$required,1,true);
    $pickle=dbStatement("SELECT o.id FROM modifier_options o JOIN product_modifier_groups pg ON pg.group_id=o.group_id WHERE pg.product_id=? AND o.name='Marinuoti agurkai'",[$id])->fetchColumn();
    stockCheck($pickle && rejectedStock(fn()=>configuredItem($id,$size,[...$required,$pickle],1,true)),'Missing pickles cannot be ordered separately');
    dbStatement("UPDATE stock_resources SET status='AVAILABLE'");
    $pork='Kiaulienos kebabo mėsa';
    markStock($pork);
    $now=activeStockMenu();
    $config=$now['current-wrap']['configuration'];
    $names=array_column(array_merge(...array_column($config['groups'],'options')),'name');
    stockCheck(!in_array($pork,$names) && in_array('Vištienos kebabo mėsa',$names) && in_array('Jautienos kebabo mėsa',$names),'Only pork removed');
    stockCheck(startingPrice($wrap,$config)>startingPrice($wrap,$wrap['configuration']),'Price recalculated');
    stockCheck(rejectedStock(fn()=>configuredItem($id,$size,$required,1,true)),'Stale pork rejected');
    markStock('Vištienos kebabo mėsa');
    markStock('Jautienos kebabo mėsa');
    stockCheck(!isset(activeStockMenu()['current-wrap']),'Required options exhausted');
    dbStatement("UPDATE stock_resources SET status='AVAILABLE'");
    markStock('Česnakinis padažas');
    $now=activeStockMenu();
    stockCheck(count($now)===count($base) && rejectedStock(fn()=>configuredItem($id,$size,$required,1,true)),'Sauce removed without hiding dishes');
    markStock('Česnakinis padažas','AVAILABLE');
    markStock('Bulvytės');
    $now=activeStockMenu();
    $missing=array_diff_key($base,$now);
    stockCheck(count($missing)===13 && isset($now['current-wrap']) && !isset($now['current-plate']),'Fries and plate meals hidden');
    markStock('Falafeliai');
    markStock('Falafeliai','LOW');
    $now=activeStockMenu();
    stockCheck(isset($now['current-wrap-falafel']) && !isset($now['current-plate-falafel']),'Other shortages still apply');
    markStock('Bulvytės','AVAILABLE');
    markStock('Falafeliai');
    dbStatement("UPDATE products SET is_active=0 WHERE menu_key='current-wrap-falafel'");
    markStock('Falafeliai','AVAILABLE');
    stockCheck(!isset(activeStockMenu()['current-wrap-falafel']),'Manual hiding preserved');
    dbStatement("INSERT INTO stock_product_variants SELECT id,? FROM stock_resources WHERE name='Stix traškučiai'",[$size]);
    markStock('Stix traškučiai');
    stockCheck(count(productConfiguration($id)['variants'])===1 && rejectedStock(fn()=>configuredItem($id,$size,$required,1,true)),'Only assigned variant disabled');
    markStock('Lavašas');
    stockCheck(rejectedStock(fn()=>configuredItem($id,$wrap['configuration']['variants'][1]['id'],$required,1,true)),'Blocked product rejected');
}finally{getDb()->rollBack();}

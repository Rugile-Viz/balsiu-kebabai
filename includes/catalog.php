<?php
require_once __DIR__.'/stock.php';
/** A null price means no purchasable configuration exists. */
function startingPrice(array $product,array $config): ?float {
    if (!empty($config['blocked']) || !$product['is_active'] || $product['availability']!=='AVAILABLE') { return null; }
    $available=static fn(array $item):bool => $item['availability']==='AVAILABLE';
    $price=(float)$product['price'];
    if ($config['variants']) {
        $variants=array_filter($config['variants'],$available);
        if (!$variants) { return null; }
        $price=(float)min(array_column($variants,'price'));
    }
    foreach ($config['groups'] as $group) {
        $min=(int)$group['min_selected'];
        $prices=array_column(array_filter($group['options'],$available),'price_delta');
        if (count($prices)<$min || $min>(int)$group['max_selected']) { return null; }
        sort($prices,SORT_NUMERIC);
        $price+=array_sum(array_slice($prices,0,$min));
    }
    return round($price,2);
}
function startingPriceLabel(array $product,array $configuration): ?string {
    $price=startingPrice($product,$configuration);
    if ($price===null) { return null; }
    // Show exact size prices, excluding optional extras.
    $available=static fn(array $row):bool => $row['availability']==='AVAILABLE';
    $sizes=array_column(array_filter($configuration['variants'],$available),'price');
    $prices=[$price];
    if($sizes){
        $minimum=min($sizes);
        $prices=array_map(static fn($size)=>$price+($size-$minimum),$sizes);
    }
    foreach($configuration['groups'] as $group){
        if((int)$group['min_selected']!==1 || $group['selection_type']!=='SINGLE'){continue;}
        $deltas=array_column(array_filter($group['options'],$available),'price_delta');
        if(count(array_unique($deltas))<2){continue;}
        if($group['name']==='Pasirinkite mėsą'){return t('menu.from',['price'=>money($price)]);}
        if(!$sizes){
            $minimum=min($deltas);
            $prices=array_map(static fn($delta)=>$price+($delta-$minimum),$deltas);
        }
    }
    sort($prices,SORT_NUMERIC);
    return implode(' / ',array_unique(array_map('money',$prices)));
}

function productPhotoFilename(array $product,array $options=[]): ?string {
    if(($product['menu_key']??'')==='current-wrap'){
        $meatImages=['Kiaulienos kebabo mėsa'=>'kiauliena_kebabas_lavase.png','Vištienos kebabo mėsa'=>'vistiena_kebabas_lavase.png','Jautienos kebabo mėsa'=>'jautiena_kebabas_lavase.png'];
        foreach($options as $option){if(isset($meatImages[$option['name']??''])){return $meatImages[$option['name']];}}
    }
    return $product['image']??null;
}
function productConfiguration(int $productId,?array $state=null):array {
    return productConfigurations([$productId],$state)[$productId]??['variants'=>[],'groups'=>[],'missing'=>[],'blocked'=>false];
}
function productConfigurations(array $productIds,?array $state=null):array {
    $raw=rawConfigurations($productIds);$state=$state??stockState();$configurations=[];
    foreach($raw as $productId=>$configuration)$configurations[$productId]=stockConfiguration((int)$productId,$configuration,$state);
    return $configurations;
}
function menuOptionLabel(array $option, string $menuKey):array {
    if($menuKey==='current-hot-dog' && $option['name']==='Pomidorų'){
        $option['name']='Kečupas';
        $option['name_en']='Ketchup';
    }
    return $option;
}
function rawConfiguration(int $productId):array {
    return rawConfigurations([$productId])[$productId]??['variants'=>[],'groups'=>[]];
}
function rawConfigurations(array $productIds):array {
    $ids=array_values(array_unique(array_filter(array_map('intval',$productIds),static fn($id)=>$id>0)));
    $configurations=[];foreach($ids as $id)$configurations[$id]=['variants'=>[],'groups'=>[]];
    if(!$ids)return $configurations;
    $placeholders=implode(',',array_fill(0,count($ids),'?'));
    foreach(dbStatement("SELECT * FROM product_variants WHERE product_id IN ($placeholders) AND is_active=1 ORDER BY product_id,sort_order,id",$ids)->fetchAll() as $variant){
        $configurations[(int)$variant['product_id']]['variants'][]=$variant;
    }
    $groupIndexes=[];
    $groups=dbStatement("SELECT p.product_id,g.* FROM modifier_groups g JOIN product_modifier_groups p ON p.group_id=g.id WHERE p.product_id IN ($placeholders) AND g.is_active=1 ORDER BY p.product_id,g.sort_order,g.id",$ids)->fetchAll();
    foreach($groups as $group){
        $productId=(int)$group['product_id'];unset($group['product_id']);$group['options']=[];
        $groupIndexes[$productId][(int)$group['id']]=count($configurations[$productId]['groups']);
        $configurations[$productId]['groups'][]=$group;
    }
    foreach(dbStatement("SELECT p.product_id,o.* FROM product_modifier_groups p JOIN modifier_groups g ON g.id=p.group_id JOIN modifier_options o ON o.group_id=g.id WHERE p.product_id IN ($placeholders) AND g.is_active=1 AND o.is_active=1 ORDER BY p.product_id,g.sort_order,g.id,o.sort_order,o.id",$ids)->fetchAll() as $option){
        $productId=(int)$option['product_id'];unset($option['product_id']);
        $groupIndex=$groupIndexes[$productId][(int)$option['group_id']]??null;
        if($groupIndex!==null)$configurations[$productId]['groups'][$groupIndex]['options'][]=$option;
    }
    return $configurations;
}
function itemAllergens(int $productId,?int $variantId,array $options):array {
    $details=productAllergenDetails($productId);
    $names=array_merge($details['base'],$details['variants'][$variantId]??[]);
    foreach($options as $id){$names=array_merge($names,$details['options'][$id]??[]);}
    return array_values(array_unique($names));
}
const ALLERGEN_STATES=[
    'pending'=>'Nepatikrinta',
    'assigned'=>'Patikrinta – alergenai priskirti',
    'none'=>'Patikrinta – deklaruotinų alergenų nėra',
];

// Include all active choices, even temporarily unavailable ones. Prices and stock
// do not change a recipe. Recompute the digest before trusting a prior review.
function allergenSnapshot(int $id):array {
    $product=dbStatement('SELECT id,name,name_en,description,description_en FROM products WHERE id=?',[$id])->fetch();
    if(!$product)throw new InvalidArgumentException('Produktas nerastas.');
    $base=dbStatement('SELECT a.id,a.name,a.name_en FROM product_allergens pa JOIN allergens a ON a.id=pa.allergen_id WHERE pa.product_id=? ORDER BY a.id',[$id])->fetchAll();
    $variants=dbStatement('SELECT v.id,v.name,v.name_en,a.id aid,a.name allergen,a.name_en allergen_en
        FROM product_variants v LEFT JOIN variant_allergens va ON va.variant_id=v.id LEFT JOIN allergens a ON a.id=va.allergen_id
        WHERE v.product_id=? AND v.is_active=1 ORDER BY v.id,a.id',[$id])->fetchAll();
    $options=dbStatement('SELECT g.id gid,g.name group_name,g.name_en group_en,o.id,o.name,o.name_en,
        c.sauce_id,s.name sauce,s.name_en sauce_en,a.id aid,a.name allergen,a.name_en allergen_en
        FROM product_modifier_groups pg JOIN modifier_groups g ON g.id=pg.group_id
        LEFT JOIN modifier_options o ON o.group_id=g.id AND o.is_active=1
        LEFT JOIN sauce_components c ON c.mix_id=o.id LEFT JOIN modifier_options s ON s.id=c.sauce_id
        LEFT JOIN modifier_option_allergens oa ON oa.option_id IN (o.id,c.sauce_id)
        LEFT JOIN allergens a ON a.id=oa.allergen_id
        WHERE pg.product_id=? AND g.is_active=1 ORDER BY g.id,o.id,c.sauce_id,a.id',[$id])->fetchAll();
    $assigned=$base || array_filter(array_column($variants,'aid')) || array_filter(array_column($options,'aid'));
    return ['hash'=>hash('sha256',serialize([$product,$base,$variants,$options])),'state'=>$assigned?'assigned':'none'];
}

function allergenState(array $product):string {
    if(empty($product['allergen_review_hash']))return 'pending';
    $snapshot=allergenSnapshot((int)$product['id']);
    return hash_equals($snapshot['hash'],$product['allergen_review_hash'])?$snapshot['state']:'pending';
}

function markAllergensForReview():void {
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='allergens_confirmed'");
}

function productAllergenDetails(int $productId):array {
    return productAllergenDetailsForProducts([$productId])[$productId]??['base'=>[],'variants'=>[],'options'=>[]];
}
function productAllergenDetailsForProducts(array $productIds):array {
    $ids=array_values(array_unique(array_filter(array_map('intval',$productIds),static fn($id)=>$id>0)));
    $details=[];foreach($ids as $id)$details[$id]=['base'=>[],'variants'=>[],'options'=>[]];
    if(!$ids)return $details;
    $placeholders=implode(',',array_fill(0,count($ids),'?'));
    $name=language()==='en'?"COALESCE(NULLIF(a.name_en,''),a.name)":'a.name';
    foreach(dbStatement('SELECT p.product_id,'.$name.' allergen_name FROM allergens a JOIN product_allergens p ON p.allergen_id=a.id WHERE p.product_id IN ('.$placeholders.') ORDER BY p.product_id,a.name',$ids)->fetchAll() as $row){
        $details[(int)$row['product_id']]['base'][]=$row['allergen_name'];
    }
    $variantRows=dbStatement('SELECT v.product_id,v.id allergen_owner_id,'.$name.' allergen_name FROM allergens a JOIN variant_allergens va ON va.allergen_id=a.id JOIN product_variants v ON v.id=va.variant_id WHERE v.product_id IN ('.$placeholders.') AND v.is_active=1 ORDER BY v.product_id,v.sort_order,v.id,a.name',$ids)->fetchAll();
    foreach($variantRows as $row){
        $productId=(int)$row['product_id'];
        if(!in_array($row['allergen_name'],$details[$productId]['base'],true))$details[$productId]['variants'][(int)$row['allergen_owner_id']][]=$row['allergen_name'];
    }
    $optionRows=dbStatement('SELECT pmg.product_id,mo.id allergen_owner_id,'.$name.' allergen_name FROM allergens a JOIN (
        SELECT option_id,allergen_id FROM modifier_option_allergens
        UNION
        SELECT c.mix_id,r.allergen_id FROM sauce_components c
        JOIN modifier_option_allergens r ON r.option_id=c.sauce_id
    ) oa ON oa.allergen_id=a.id JOIN modifier_options mo ON mo.id=oa.option_id JOIN modifier_groups mg ON mg.id=mo.group_id JOIN product_modifier_groups pmg ON pmg.group_id=mg.id WHERE pmg.product_id IN ('.$placeholders.') AND mo.is_active=1 AND mg.is_active=1 ORDER BY pmg.product_id,mg.sort_order,mo.sort_order,mo.id,a.name',$ids)->fetchAll();
    foreach($optionRows as $row){
        $productId=(int)$row['product_id'];
        if(!in_array($row['allergen_name'],$details[$productId]['base'],true))$details[$productId]['options'][(int)$row['allergen_owner_id']][]=$row['allergen_name'];
    }
    foreach($details as &$product){
        $product['base']=array_values(array_unique($product['base']));
        foreach(['variants','options'] as $kind){
            foreach($product[$kind] as &$allergens)$allergens=array_values(array_unique($allergens));
            unset($allergens);
        }
    }
    unset($product);
    return $details;
}
/** Fully re-price and validate a normalized configuration. Never accept posted prices. */
function configuredItem(int $productId,?int $variantId,array $selected,int $quantity=1,bool $lock=false,mixed $note=''):array {
    if(!is_string($note) || !mb_check_encoding($note,'UTF-8') || mb_strlen($note,'UTF-8')>250){
        throw new InvalidArgumentException(t('error.generic'));
    }
    $note=trim($note);
    $quantity=cartInteger($quantity,1,99);
    $suffix=$lock?' FOR UPDATE':'';
    $product=dbStatement('SELECT * FROM products WHERE id=? AND is_active=1'.$suffix,[$productId])->fetch();
    if(!$product || $product['availability']!=='AVAILABLE') { throw new InvalidArgumentException('Produktas neparduodamas arba išparduotas.'); }
    $state=stockState($lock);
    $config=productConfiguration($productId,$state);
    if($config['blocked'])throw new InvalidArgumentException(t('menu.product_unavailable'));
    $variantName='';$variantNameEn='';$base=$product['price'];
    if($config['variants']) {
        $variant=dbStatement('SELECT * FROM product_variants WHERE id=? AND product_id=? AND is_active=1'.$suffix,[$variantId,$productId])->fetch();
        if(!$variant || stockMissing($state,'product_variants',$variant['id']) || $variant['availability']!=='AVAILABLE') { throw new InvalidArgumentException('Pasirinkite galimą produkto dydį.'); }
        $base=$variant['price'];$variantName=$variant['name'];$variantNameEn=$variant['name_en']??'';
    } elseif($variantId!==null) { throw new InvalidArgumentException('Šiam produktui toks variantas netinka.'); }
    if(count($selected)>50) { throw new InvalidArgumentException('Per daug pasirinkimų.'); }
    $ids=[];foreach($selected as $value){$ids[]=cartInteger($value);} sort($ids,SORT_NUMERIC);
    if(count($ids)!==count(array_unique($ids))) { throw new InvalidArgumentException('Pasirinkimai kartojasi.'); }
    $servingIds=[];$defaultServing=null;$withoutSauce=false;
    foreach($config['groups'] as $group){
        if($group['name']==='Padažo pateikimas'){
            foreach($group['options'] as $choice){
                $servingIds[]=(int)$choice['id'];
                if($choice['name']==='Ant patiekalo' && $choice['availability']==='AVAILABLE')$defaultServing=(int)$choice['id'];
            }
        }elseif(in_array($group['name'],['Pasirinkite padažą','Padažas'],true)){
            foreach($group['options'] as $choice){
                if($choice['name']==='Be padažo' && in_array((int)$choice['id'],$ids,true))$withoutSauce=true;
            }
        }
    }
    if($withoutSauce)$ids=array_values(array_diff($ids,$servingIds));
    elseif($defaultServing && !array_intersect($ids,$servingIds))$ids[]=$defaultServing;
    sort($ids,SORT_NUMERIC);
    $options=[];$allowed=[];$cents=(int)round((float)$base*100);
    foreach($config['groups'] as $group) {
        $count=0;
        foreach($group['options'] as $option) {
            $oid=(int)$option['id'];$allowed[]=$oid;
            if(!in_array($oid,$ids,true)){continue;}
            if($lock) {$option=dbStatement('SELECT * FROM modifier_options WHERE id=? FOR UPDATE',[$oid])->fetch();}
            if(!$option['is_active'] || $option['availability']!=='AVAILABLE') { throw new InvalidArgumentException('Pasirinktas priedas išparduotas.'); }
            $count++;$cents+=(int)round((float)$option['price_delta']*100);
            $option=menuOptionLabel($option,$product['menu_key']??'');
            $options[]=['id'=>$oid,'group_name'=>$group['name'],'group_name_en'=>$group['name_en']??'','name'=>$option['name'],'name_en'=>$option['name_en']??'','price_delta'=>$option['price_delta']];
        }
        if($count<(int)$group['min_selected'] || $count>(int)$group['max_selected'] || ($group['selection_type']==='SINGLE' && $count>1)) { throw new InvalidArgumentException('Patikrinkite grupės „'.$group['name'].'“ pasirinkimų skaičių.'); }
    }
    if(array_diff($ids,$allowed)) { throw new InvalidArgumentException('Pasirinkimas šiam produktui nepriklauso.'); }
    $key=($variantId===null && !$ids) ? (string)$productId : hash('sha256',json_encode([$productId,$variantId,$ids]));
    if($note!=='')$key=hash('sha256',$key."\0".$note);
    return ['id'=>$productId,'line_id'=>$key,'item_note'=>$note,'variant_id'=>$variantId,'variant_name'=>$variantName,'selected_options'=>$ids,'options'=>$options,
        'name'=>$product['name'],'name_en'=>$product['name_en']??'','variant_name_en'=>$variantNameEn,'base_price'=>$base,'price'=>number_format($cents/100,2,'.',''),'quantity'=>$quantity];
}

<?php
return function(PDO $pdo):void {
    $pdo->beginTransaction();
    try {
        $sauces=['Česnakinis','Pikantiškas','Aštrus','Pomidorų','Saldžiarūgštis čili','Garstyčių','Mix’as (skirtingi padažai)'];
        $extras=['Kiauliena 50 g'=>1.20,'Vištiena 50 g'=>1.40,'Kepsnys 1 vnt.'=>1.20,'Sūris'=>0.80,'Pieniška dešrelė 1 vnt.'=>0.60,'Jalapenai'=>0.50,'Marinuoti agurkai'=>0.40,'Padažas'=>0.50];
        $pdo->exec("INSERT INTO modifier_groups(name,selection_type,min_selected,max_selected) VALUES ('Padažas pasirinktinai','SINGLE',0,1)");
        $sauceId=(int)$pdo->lastInsertId();
        $pdo->exec("INSERT INTO modifier_groups(name,selection_type,min_selected,max_selected) VALUES ('Papildomai','MULTIPLE',0,8)");
        $extraId=(int)$pdo->lastInsertId();
        $q=$pdo->prepare('INSERT INTO modifier_options(group_id,name,price_delta) VALUES (?,?,?)');
        foreach($sauces as $name) { $q->execute([$sauceId,$name,0]); }
        foreach($extras as $name=>$price) { $q->execute([$extraId,$name,$price]); }
        $menu=require dirname(__DIR__).'/menu-data.php';
        $sort=10;
        foreach($menu as $category=>$products) {
            $q=$pdo->prepare('SELECT id FROM categories WHERE name=? ORDER BY id LIMIT 1');$q->execute([$category]);$categoryId=$q->fetchColumn();
            if (!$categoryId) { $q=$pdo->prepare('INSERT INTO categories(name,sort_order) VALUES (?,?)');$q->execute([$category,$sort]);$categoryId=$pdo->lastInsertId(); }
            foreach($products as $index=>$row) {
                [$name,$description,$price]=$row;
                if($category==='Patiekalai lėkštėje') { $description=trim($description.' Su bulvytėmis (200 g) ir daržovėmis (180 g).'); }
                $key='supplied-'.$sort.'-'.$index;
                $q=$pdo->prepare('INSERT INTO products(category_id,name,description,price,is_active,menu_key) VALUES (?,?,?,?,1,?)');$q->execute([$categoryId,$name,$description,$price,$key]);
                $id=(int)$pdo->lastInsertId();
                if(isset($row[3])) { $q=$pdo->prepare('INSERT INTO product_variants(product_id,name,price,sort_order) VALUES (?,?,?,?)');$q->execute([$id,'Mažas',$price,1]);$q->execute([$id,'Didelis',$row[3],2]); }
                if($category!=='Gėrimai') {
                    $q=$pdo->prepare('INSERT INTO product_modifier_groups(product_id,group_id) VALUES (?,?)');$q->execute([$id,$extraId]);
                    if($category==='Kebabai lavaše' || $category==='Patiekalai lėkštėje' || str_contains(mb_strtolower($name.' '.$description),'su padažu') || str_contains($description,'ir padažu')) { $q->execute([$id,$sauceId]); }
                }
            }
            $sort++;
        }
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction()){$pdo->rollBack();} throw $e; }
};

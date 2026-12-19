<?php
return static function(PDO $pdo):void {
    $pdo->beginTransaction();
    try {
        $drink=$pdo->query("SELECT * FROM products WHERE menu_key='current-hot-drink' FOR UPDATE")->fetch(PDO::FETCH_ASSOC);
        if(!$drink || $pdo->query("SELECT id FROM products WHERE menu_key='current-tea'")->fetchColumn()){
            $pdo->commit();
            return;
        }
        $query=$pdo->prepare("SELECT o.* FROM modifier_options o JOIN product_modifier_groups pm ON pm.group_id=o.group_id
            WHERE pm.product_id=? AND o.name IN ('Arbata','Kava','Kava 3 in 1') FOR UPDATE");
        $query->execute([$drink['id']]);
        $options=array_column($query->fetchAll(PDO::FETCH_ASSOC),null,'name');
        if(count($options)!==3 || count(array_unique(array_column($options,'group_id')))!==1){
            throw new RuntimeException('Unexpected hot drink configuration');
        }
        $tea=$options['Arbata'];
        $pdo->prepare("INSERT INTO products(category_id,menu_key,name,name_en,description,description_en,price,image,is_active,availability,sort_order)
            VALUES (?,'current-tea','Arbata','Tea','','',?,?,?,?,?)")
            ->execute([$drink['category_id'],$drink['price']+$tea['price_delta'],$drink['image'],
                $drink['is_active'] && $tea['is_active']?1:0,$tea['availability'],$drink['sort_order']+1]);
        $teaId=$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO product_allergens(product_id,allergen_id) SELECT ?,allergen_id FROM modifier_option_allergens WHERE option_id=?')->execute([$teaId,$tea['id']]);
        $pdo->prepare('UPDATE modifier_options SET is_active=0 WHERE id=?')->execute([$tea['id']]);
        $base=min($options['Kava']['price_delta'],$options['Kava 3 in 1']['price_delta']);
        $pdo->prepare("UPDATE products SET name='Kava',name_en='Coffee',description='',description_en='',price=price+? WHERE id=?")->execute([$base,$drink['id']]);
        $pdo->prepare("UPDATE modifier_groups SET name='Kavos rūšis',name_en='Coffee type' WHERE id=?")->execute([$tea['group_id']]);
        $pdo->prepare('UPDATE modifier_options SET price_delta=price_delta-? WHERE id IN (?,?)')->execute([$base,$options['Kava']['id'],$options['Kava 3 in 1']['id']]);
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
};

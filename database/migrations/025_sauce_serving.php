<?php
return static function(PDO $pdo):void {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO modifier_groups(name,name_en,selection_type,min_selected,max_selected,sort_order)
            SELECT 'Padažo pateikimas','Sauce serving','SINGLE',0,1,21 FROM DUAL
            WHERE NOT EXISTS (SELECT 1 FROM modifier_groups WHERE name='Padažo pateikimas')");
        $insert=$pdo->prepare("INSERT INTO modifier_options(group_id,name,name_en,price_delta,sort_order)
            SELECT g.id,?,?,0,? FROM modifier_groups g WHERE g.name='Padažo pateikimas'
            AND NOT EXISTS (SELECT 1 FROM modifier_options o WHERE o.group_id=g.id AND o.name=?)");
        $insert->execute(['Ant patiekalo','On the dish',1,'Ant patiekalo']);
        $insert->execute(['Atskirame indelyje','In a separate cup',2,'Atskirame indelyje']);
        $pdo->exec("INSERT INTO product_modifier_groups(product_id,group_id)
            SELECT p.id,g.id FROM products p JOIN categories c ON c.id=p.category_id
            JOIN modifier_groups g ON g.name='Padažo pateikimas'
            WHERE c.name='Patiekalai lėkštėje' AND p.is_active=1
            AND NOT EXISTS (SELECT 1 FROM product_modifier_groups m WHERE m.product_id=p.id AND m.group_id=g.id)");
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
};

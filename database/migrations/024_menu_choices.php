<?php
return static function(PDO $pdo):void {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO product_modifier_groups(product_id,group_id)
          SELECT p.id,g.id FROM products p JOIN modifier_groups g ON g.name='Pasirinkite padažą'
          WHERE p.menu_key IN ('current-hot-dog','current-cheese-sticks','current-fries-cone')
          AND NOT EXISTS (SELECT 1 FROM product_modifier_groups m WHERE m.product_id=p.id AND m.group_id=g.id)");
        $pdo->exec("INSERT INTO modifier_groups(name,name_en,selection_type,min_selected,max_selected,sort_order)
          SELECT 'Cukrus gėrimui','Sugar for drinks','MULTIPLE',0,1,31 FROM DUAL
          WHERE NOT EXISTS (SELECT 1 FROM modifier_groups WHERE name='Cukrus gėrimui')");
        $pdo->exec("INSERT INTO modifier_options(group_id,name,name_en,price_delta)
          SELECT g.id,'Cukrus','Sugar',0 FROM modifier_groups g WHERE g.name='Cukrus gėrimui'
          AND NOT EXISTS (SELECT 1 FROM modifier_options o WHERE o.group_id=g.id AND o.name='Cukrus')");
        $pdo->exec("INSERT INTO product_modifier_groups(product_id,group_id)
          SELECT p.id,g.id FROM products p JOIN modifier_groups g ON g.name='Cukrus gėrimui'
          WHERE p.menu_key IN ('current-hot-drink','current-tea')
          AND NOT EXISTS (SELECT 1 FROM product_modifier_groups m WHERE m.product_id=p.id AND m.group_id=g.id)");
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
};

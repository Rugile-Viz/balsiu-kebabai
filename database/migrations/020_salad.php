<?php
return static function(PDO $pdo):void {
    $pdo->exec("ALTER TABLE stock_resources
        ADD COLUMN IF NOT EXISTS notice_only TINYINT(1) NOT NULL DEFAULT 0,
        ADD COLUMN IF NOT EXISTS name_en VARCHAR(120) NULL");
    $pdo->beginTransaction();
    try{
        $update=$pdo->prepare("UPDATE stock_resources SET notice_only=1,name_en=? WHERE name=?");
        $link=$pdo->prepare("INSERT IGNORE INTO stock_products(resource_id,target_id)
            SELECT r.id,p.id FROM stock_resources r CROSS JOIN products p WHERE r.name=?
            AND p.menu_key IN ('current-wrap','current-wrap-cheese','current-wrap-pops','current-wrap-falafel','current-wrap-sticks')");
        foreach(['Kopūstai'=>'Cabbage','Pomidorai'=>'Tomatoes','Agurkai'=>'Cucumber','Marinuoti agurkai'=>'Pickled cucumber'] as $lt=>$en){
            $update->execute([$en,$lt]);
            $link->execute([$lt]);
        }
        $pdo->exec("UPDATE products SET
            description=REPLACE(description,'daržovėmis','tarkuotais kopūstais, pomidorais, agurkais, marinuotais agurkėliais'),
            description_en=REPLACE(description_en,'vegetables','shredded cabbage, tomatoes, cucumber, pickled cucumber')
            WHERE menu_key IN ('current-wrap-cheese','current-wrap-pops','current-wrap-falafel','current-wrap-sticks')");
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
};

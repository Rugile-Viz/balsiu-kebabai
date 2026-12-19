<?php
return static function(PDO $pdo):void {
    // A recipe stores ingredients, never a copy of their allergen assignments.
    $pdo->exec('CREATE TABLE IF NOT EXISTS sauce_components (
        mix_id INT NOT NULL, sauce_id INT NOT NULL,
        PRIMARY KEY(mix_id,sauce_id),
        FOREIGN KEY(mix_id) REFERENCES modifier_options(id) ON DELETE CASCADE,
        FOREIGN KEY(sauce_id) REFERENCES modifier_options(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB');
    $pdo->beginTransaction();
    try {
        $add=$pdo->prepare('INSERT INTO allergens(name,name_en) SELECT ?,? WHERE NOT EXISTS (SELECT 1 FROM allergens WHERE name=?)');
        foreach(['Glitimas'=>'Gluten','Kiaušiniai'=>'Eggs','Pienas'=>'Milk','Soja'=>'Soy',
                 'Garstyčios'=>'Mustard','Sezamas'=>'Sesame','Salierai'=>'Celery'] as $lt=>$en){
            $add->execute([$lt,$en,$lt]);
        }
        $product=$pdo->prepare("INSERT IGNORE INTO product_allergens(product_id,allergen_id)
            SELECT p.id,a.id FROM products p JOIN allergens a ON a.name='Pienas'
            WHERE p.is_active=1 AND p.menu_key=? AND p.name=?");
        foreach(['current-wrap-cheese'=>'Vegetariškas su sūriu',
                 'current-wrap-sticks'=>'Su gruzdintomis sūrio lazdelėmis',
                 'current-plate-schnitzel'=>'Vištienos kepsnys su kumpiu ir sūriu',
                 'current-cheese-sticks'=>'Gruzdintos sūrio lazdelės'] as $key=>$name){
            $product->execute([$key,$name]);
        }
        $option=$pdo->prepare("INSERT IGNORE INTO modifier_option_allergens(option_id,allergen_id)
            SELECT DISTINCT o.id,a.id FROM modifier_options o
            JOIN modifier_groups g ON g.id=o.group_id
            JOIN product_modifier_groups pm ON pm.group_id=g.id
            JOIN products p ON p.id=pm.product_id
            JOIN allergens a ON a.name=?
            WHERE p.menu_key LIKE 'current-%' AND p.is_active=1 AND g.is_active=1 AND o.is_active=1
              AND g.name=? AND o.name=?");
        $option->execute(['Pienas','Papildomai','Sūris']);
        $option->execute(['Pienas','Priedas gėrimui','Grietinėlė']);
        foreach(['Pasirinkite padažą','Padažas'] as $group){
            $option->execute(['Garstyčios',$group,'Garstyčių']);
        }
        $pdo->commit();
    } catch(Throwable $e){
        $pdo->rollBack();
        throw $e;
    }
};

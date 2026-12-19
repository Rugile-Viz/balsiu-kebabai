<?php
return static function(PDO $pdo):void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_resources (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL UNIQUE,
        category VARCHAR(100) NOT NULL,
        status ENUM('AVAILABLE','LOW','OUT') NOT NULL DEFAULT 'AVAILABLE',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach(['products','product_variants','modifier_options'] as $table){
        $pdo->exec("CREATE TABLE IF NOT EXISTS stock_$table (
            resource_id INT NOT NULL, target_id INT NOT NULL,
            PRIMARY KEY(resource_id,target_id),
            FOREIGN KEY(resource_id) REFERENCES stock_resources(id) ON DELETE CASCADE,
            FOREIGN KEY(target_id) REFERENCES $table(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }
    // Only explicit components of the current menu. Sizes inherit product links.
    $proteins='Mėsa ir baltymai';
    $extras='Daržovės ir priedai';
    $other='Pusgaminiai ir pagrindai';
    $drink='Gėrimai ir priedai';
    $wraps=['wrap','wrap-cheese','wrap-falafel','wrap-pops','wrap-sticks'];
    $plates=['plate','plate-fillet','plate-pops','plate-wings','plate-schnitzel','plate-sausages','plate-falafel'];
    $rows=[
        ['Lavašas',$other,$wraps],
        ['Bulvytės','Garnyrai',[...$plates,'fries','fries-cone','fries-meat','fries-pops','fries-wings','fries-falafel']],
        ['Falafeliai',$proteins,['wrap-falafel','plate-falafel','fries-falafel']],
        ['Vištienos rutuliukai (popsai)',$proteins,['wrap-pops','plate-pops','fries-pops']],
        ['Vištienos sparneliai',$proteins,['plate-wings','fries-wings']],
        ['Vištienos filė kepsneliai',$proteins,['plate-fillet']],
        ['Kepsnys su kumpiu ir sūriu',$other,['plate-schnitzel']],
        ['Pieniškos dešrelės',$proteins,['plate-sausages'],['Pieniška dešrelė 1 vnt.']],
        ['Sūris',$extras,['wrap-cheese'],['Sūris']],
        ['Sūrio lazdelės',$other,['wrap-sticks','cheese-sticks']],
        ['Stix traškučiai',$extras,[],['Stix (traškučiai)']],
        ['Jalapenai',$extras,[],['Jalapenai']],
        ['Marinuoti agurkai',$extras,['wrap'],['Marinuoti agurkai']],
        ['Kopūstai',$extras,['wrap']],
        ['Pomidorai',$extras,['wrap']],
        ['Agurkai',$extras,['wrap']],
        ['Greitai paruošiami makaronai',$other,['soup']],
        ['Mini čeburekiukai',$other,['chebureki']],
        ['Koldūnai su kiauliena',$other,['dumplings']],
        ['Vištienos koldūnai',$other,['gyoza']],
        ['Daržovių suktinukai',$other,['spring-rolls']],
        ['Dešrainių bandelės',$other,['hot-dog']],
        ['Arbata',$drink,['tea']],
        ['Kava',$drink,[],['Kava']],
        ['Kava 3 in 1',$drink,[],['Kava 3 in 1']],
        ['Grietinėlė',$drink,[],['Grietinėlė']],
    ];
    foreach(['Kiaulienos','Vištienos','Jautienos'] as $type){
        $name="$type kebabo mėsa";
        $rows[]=[$name,$proteins,[],[$name,"$name 50 g"]];
    }
    foreach(['Aštrus','Česnakinis','Garstyčių','Pikantiškas','Pomidorų','Saldžiarūgštis čili'] as $name){
        $rows[]=["$name padažas",'Padažai',[],[$name]];
    }
    $pdo->beginTransaction();
    try{
        $add=$pdo->prepare('INSERT INTO stock_resources(name,category) VALUES (?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
        $product=$pdo->prepare('INSERT IGNORE INTO stock_products SELECT ?,id FROM products WHERE menu_key=?');
        $option=$pdo->prepare("INSERT IGNORE INTO stock_modifier_options
            SELECT DISTINCT ?,o.id FROM modifier_options o JOIN product_modifier_groups pg ON pg.group_id=o.group_id
            JOIN products p ON p.id=pg.product_id WHERE p.menu_key LIKE 'current-%' AND o.name=?");
        foreach($rows as $row){
            [$name,$category,$keys]=$row;
            $add->execute([$name,$category]);
            $id=$pdo->lastInsertId();
            foreach($keys as $key)$product->execute([$id,'current-'.$key]);
            foreach($row[3]??[] as $label)$option->execute([$id,$label]);
        }
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
};

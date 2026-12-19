<?php
return function(PDO $pdo):void {
    $add=function(string $table,string $column,string $definition)use($pdo):void{
        $q=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$q->execute([$table,$column]);
        if(!(int)$q->fetchColumn()){$pdo->exec('ALTER TABLE '.$table.' ADD COLUMN '.$column.' '.$definition);}
    };
    foreach(['products','categories','product_variants','modifier_groups','modifier_options','allergens'] as $table){$add($table,'name_en','VARCHAR(150) NULL');}
    $add('products','description_en','TEXT NULL');
    foreach(['products','modifier_groups','modifier_options'] as $table){$add($table,'sort_order','INT NOT NULL DEFAULT 0');}
};

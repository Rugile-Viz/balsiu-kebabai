<?php
return function(PDO $pdo):void {
    foreach(['variant_name'=>"VARCHAR(150) NOT NULL DEFAULT ''",'base_unit_price'=>'DECIMAL(10,2) NULL','unit_price'=>'DECIMAL(10,2) NULL','line_total'=>'DECIMAL(10,2) NULL'] as $name=>$type) {
        $q=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$q->execute(['order_items',$name]);
        if(!(int)$q->fetchColumn()){$pdo->exec('ALTER TABLE order_items ADD COLUMN '.$name.' '.$type);}
    }
    $pdo->exec('UPDATE order_items SET base_unit_price=price,unit_price=price,line_total=price*quantity WHERE unit_price IS NULL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS order_item_options(id INT AUTO_INCREMENT PRIMARY KEY,order_item_id INT NOT NULL,group_name VARCHAR(100) NOT NULL,option_name VARCHAR(150) NOT NULL,quantity INT NOT NULL DEFAULT 1,unit_price_delta DECIMAL(10,2) NOT NULL,FOREIGN KEY(order_item_id) REFERENCES order_items(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
};

<?php
return function(PDO $pdo):void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_variants (
        id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, name VARCHAR(150) NOT NULL,
        price DECIMAL(10,2) NOT NULL, is_active TINYINT NOT NULL DEFAULT 1,
        availability ENUM('AVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE', sort_order INT NOT NULL DEFAULT 0,
        FOREIGN KEY(product_id) REFERENCES products(id), UNIQUE(product_id,name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS modifier_groups (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, selection_type ENUM('SINGLE','MULTIPLE') NOT NULL DEFAULT 'SINGLE',
        min_selected INT NOT NULL DEFAULT 0,max_selected INT NOT NULL DEFAULT 1,is_active TINYINT NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS modifier_options (
        id INT AUTO_INCREMENT PRIMARY KEY,group_id INT NOT NULL,name VARCHAR(150) NOT NULL,price_delta DECIMAL(10,2) NOT NULL DEFAULT 0,
        is_active TINYINT NOT NULL DEFAULT 1,availability ENUM('AVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE',
        FOREIGN KEY(group_id) REFERENCES modifier_groups(id), UNIQUE(group_id,name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS product_modifier_groups (
        product_id INT NOT NULL,group_id INT NOT NULL,PRIMARY KEY(product_id,group_id),
        FOREIGN KEY(product_id) REFERENCES products(id),FOREIGN KEY(group_id) REFERENCES modifier_groups(id)
    ) ENGINE=InnoDB;");
    foreach(['menu_key'=>'VARCHAR(100) NULL','availability'=>"ENUM('AVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE'"] as $column=>$definition) {
        $q=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
        $q->execute(['products',$column]);
        if (!(int)$q->fetchColumn()) { $pdo->exec('ALTER TABLE products ADD COLUMN '.$column.' '.$definition); }
    }
};

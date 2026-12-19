<?php
return function(PDO $pdo):void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS allergens(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    foreach(['product_allergens'=>['product','products'],'variant_allergens'=>['variant','product_variants'],'modifier_option_allergens'=>['option','modifier_options']] as $table=>[$key,$parent]) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS '.$table.' ('.$key.'_id INT NOT NULL,allergen_id INT NOT NULL, PRIMARY KEY('.$key.'_id,allergen_id), FOREIGN KEY('.$key.'_id) REFERENCES '.$parent.'(id), FOREIGN KEY(allergen_id) REFERENCES allergens(id)) ENGINE=InnoDB');
    }
};

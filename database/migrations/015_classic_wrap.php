<?php
return static function(PDO $pdo):void {
    $pdo->exec("UPDATE products SET name='Klasikinis',
        name_en=CASE WHEN name_en='Kebab Wrap' THEN 'Classic' ELSE name_en END
        WHERE menu_key='current-wrap' AND name='Kebabas lavaše'");
};

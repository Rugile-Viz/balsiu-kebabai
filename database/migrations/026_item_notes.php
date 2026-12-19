<?php
return static function(PDO $pdo):void {
    $pdo->exec('ALTER TABLE order_items ADD COLUMN IF NOT EXISTS item_note VARCHAR(250) NULL');
};

<?php
return static function(PDO $pdo):void {
    $pdo->exec('UPDATE orders SET public_number=CAST(id AS CHAR)');
};

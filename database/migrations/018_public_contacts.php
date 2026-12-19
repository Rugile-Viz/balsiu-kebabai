<?php
return static function(PDO $pdo):void {
    // Preserve custom settings and replace only the original placeholders.
    $update=$pdo->prepare("UPDATE settings SET setting_value=? WHERE setting_key=? AND setting_value=?");
    $update->execute(['Balsių kebabai','business_name','Balsių kebabinė']);
    $update->execute(['Balsių g. 12, Vilnius, 08400 Vilniaus m. sav.','business_address','']);
    $update->execute(['(0-637) 22914','business_phone','']);
};

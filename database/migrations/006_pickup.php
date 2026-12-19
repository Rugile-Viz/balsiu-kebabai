<?php
return function(PDO $pdo):void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS opening_hours (weekday TINYINT PRIMARY KEY, opens TIME NULL, closes TIME NULL, is_closed TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB;
    CREATE TABLE IF NOT EXISTS opening_exceptions (day DATE PRIMARY KEY, opens TIME NULL, closes TIME NULL, is_closed TINYINT NOT NULL DEFAULT 1, note VARCHAR(255) NOT NULL DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS pickup_slots (id INT AUTO_INCREMENT PRIMARY KEY, starts_at DATETIME NOT NULL UNIQUE, reserved INT NOT NULL DEFAULT 0) ENGINE=InnoDB");
    $q=$pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES (?,?)');
    foreach(['online_enabled'=>'0','paused_until'=>'','minimum_prep'=>'20','default_prep'=>'20','slot_interval'=>'15','slot_capacity'=>'5','cutoff'=>'30','hours_confirmed'=>'0','menu_confirmed'=>'0','allergens_confirmed'=>'0','retention_days'=>'90','business_name'=>'Balsių kebabinė','business_legal_name'=>'','business_code'=>'','business_address'=>'','business_phone'=>'','business_email'=>'','business_vmvt'=>'','business_internet_trade'=>''] as $key=>$value) { $q->execute([$key,$value]); }
    for($i=1;$i<=7;$i++) { $pdo->exec('INSERT IGNORE INTO opening_hours(weekday) VALUES ('.$i.')'); }
};

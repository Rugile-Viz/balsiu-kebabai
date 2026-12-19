<?php
return function (PDO $pdo): void {
    $columns = [
        'public_number'=>'VARCHAR(30) NULL', 'payment_status'=>"ENUM('UNPAID','PAID') NOT NULL DEFAULT 'UNPAID'",
        'customer_note'=>"VARCHAR(1000) NOT NULL DEFAULT ''", 'pickup_type'=>"VARCHAR(20) NOT NULL DEFAULT 'SCHEDULED'",
        'requested_pickup_at'=>'DATETIME NULL','accepted_at'=>'DATETIME NULL','estimated_prep_minutes'=>'INT NULL',
        'estimated_ready_at'=>'DATETIME NULL','ready_at'=>'DATETIME NULL','completed_at'=>'DATETIME NULL',
        'tracking_token_hash'=>'CHAR(64) NULL','idempotency_key'=>'CHAR(64) NULL','version'=>'INT NOT NULL DEFAULT 1',
        'updated_at'=>'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP','anonymized_at'=>'DATETIME NULL',
    ];
    foreach($columns as $name=>$definition) {
        $q=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
        $q->execute(['orders',$name]);
        if (!(int)$q->fetchColumn()) { $pdo->exec('ALTER TABLE orders ADD COLUMN `'.$name.'` '.$definition); }
    }
    $pdo->exec("UPDATE orders SET public_number=CONCAT('BK-',id), requested_pickup_at=pickup_time WHERE public_number IS NULL");
    $mapping=['Gautas'=>'PENDING','Priimtas'=>'ACCEPTED','Ruošiamas'=>'PREPARING','Paruoštas'=>'READY','Atsiimtas'=>'COMPLETED','Atšauktas'=>'CANCELLED'];
    $q=$pdo->prepare('UPDATE orders SET status=? WHERE status=?');
    foreach($mapping as $from=>$to) { $q->execute([$to,$from]); }
    $pdo->exec("UPDATE orders SET payment_method='PAY_AT_PICKUP'");
    $pdo->exec("ALTER TABLE orders ALTER COLUMN status SET DEFAULT 'PENDING'");
    foreach(['public_number','tracking_token_hash','idempotency_key'] as $column) {
        $q=$pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');
        $q->execute(['orders','unique_'.$column]);
        if (!(int)$q->fetchColumn()) { $pdo->exec('CREATE UNIQUE INDEX unique_'.$column.' ON orders('.$column.')'); }
    }
};

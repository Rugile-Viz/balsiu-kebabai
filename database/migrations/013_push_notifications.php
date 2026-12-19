<?php
return function(PDO $pdo):void{
 $pdo->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (
 id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,endpoint_hash CHAR(64) NOT NULL,
 endpoint TEXT NOT NULL,public_key VARCHAR(100) NOT NULL,auth_token VARCHAR(50) NOT NULL,
 language VARCHAR(2) NOT NULL DEFAULT 'lt',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE(order_id,endpoint_hash),
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $pdo->exec("CREATE TABLE IF NOT EXISTS push_outbox (
 id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,order_version INT NOT NULL,
 attempts INT NOT NULL DEFAULT 0,delivered_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(order_id,order_version),FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
};

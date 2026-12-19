<?php
return function(PDO $pdo):void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL,
        from_status VARCHAR(30) NULL, to_status VARCHAR(30) NOT NULL,
        staff_user_id INT NULL, reason VARCHAR(1000) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id),
        FOREIGN KEY (staff_user_id) REFERENCES staff_users(id) ON DELETE SET NULL,
        INDEX history_order(order_id,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
};

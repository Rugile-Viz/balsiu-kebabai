<?php
return function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS staff_users (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('ADMIN','STAFF') NOT NULL DEFAULT 'STAFF',
        is_active TINYINT NOT NULL DEFAULT 1,
        session_version INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci");
    $pdo->exec("INSERT INTO staff_users (id,username,password_hash,role)
        SELECT a.id,a.username,a.password,'ADMIN' FROM admins a
        WHERE NOT EXISTS (SELECT 1 FROM staff_users s WHERE s.id=a.id OR s.username=a.username)");
};

-- Fresh installation only. For an existing database import update_menu.sql.
CREATE DATABASE IF NOT EXISTS `balsiu_kebabai` CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci;
USE `balsiu_kebabai`;
SET NAMES utf8mb4;

CREATE TABLE `categories` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `sort_order` INT DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;

CREATE TABLE `products` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `category_id` INT NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_category_id` (`category_id`),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;

CREATE TABLE `orders` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `customer_name` VARCHAR(100) NOT NULL,
    `customer_phone` VARCHAR(30) NOT NULL,
    `pickup_time` DATETIME NOT NULL,
    `payment_method` VARCHAR(50) NOT NULL,
    `status` VARCHAR(50) DEFAULT 'Gautas',
    `total_price` DECIMAL(10,2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;

CREATE TABLE `order_items` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `order_id` INT NOT NULL,
    `product_id` INT DEFAULT NULL,
    `product_name` VARCHAR(150) NOT NULL,
    `quantity` INT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `options` TEXT,
    PRIMARY KEY (`id`),
    KEY `idx_order_id` (`order_id`),
    CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
    KEY `idx_product_id` (`product_id`),
    CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;

CREATE TABLE `admins` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;

INSERT INTO `categories` (`name`, `sort_order`) VALUES
('Kebabai', 1),
('Užkandžiai', 2),
('Gėrimai', 3);

INSERT INTO `products` (`category_id`, `name`, `description`, `price`, `image`, `is_active`) VALUES
(1, 'Klasikinis kebabas', 'Įvairūs kebabo ingredientai, padažas ir traški duona.', 6.50, 'kebab.jpg', 1),
(1, 'Čili kebabas', 'Kebabas su čili padažu ir papildomu padažu.', 7.50, 'chili-kebab.jpg', 1),
(2, 'Frikadelės', 'Karštos ir traškios frikadelės su padažu.', 3.20, 'frikadeles.jpg', 1),
(2, 'Krosnių bulvės', 'Aštrios arba klasikinės keptos bulvės.', 2.90, 'bulves.jpg', 1),
(3, 'Coca-Cola', 'Šaltas gaivusis gėrimas.', 2.00, 'cola.jpg', 1),
(3, 'Vanduo', 'Mineralinio vandens buteliukas.', 1.50, 'water.jpg', 1);

-- Create an administrator with database/create-admin.php after importing.
-- See admin/README.md. No shared default password is installed.

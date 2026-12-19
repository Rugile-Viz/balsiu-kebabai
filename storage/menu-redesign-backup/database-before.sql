SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `admins` VALUES ('1','admin','$2y$10$Z8nFvHcQG1S5gK7UoIzQteV2l7uAjPRtqB6m6tN0HxWlD3F8Y23Cq');
DROP TABLE IF EXISTS `allergens`;
CREATE TABLE `allergens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `categories` VALUES ('1','Kebabai','1');
INSERT INTO `categories` VALUES ('2','Užkandžiai','2');
INSERT INTO `categories` VALUES ('3','Gėrimai','3');
INSERT INTO `categories` VALUES ('7','Kebabai lavaše','10');
INSERT INTO `categories` VALUES ('8','Patiekalai lėkštėje','11');
INSERT INTO `categories` VALUES ('9','Skrudintos bulvytės','13');
DROP TABLE IF EXISTS `modifier_groups`;
CREATE TABLE `modifier_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `selection_type` enum('SINGLE','MULTIPLE') NOT NULL DEFAULT 'SINGLE',
  `min_selected` int(11) NOT NULL DEFAULT 0,
  `max_selected` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `modifier_groups` VALUES ('1','Padažas pasirinktinai','SINGLE','0','1','1');
INSERT INTO `modifier_groups` VALUES ('2','Papildomai','MULTIPLE','0','8','1');
DROP TABLE IF EXISTS `modifier_option_allergens`;
CREATE TABLE `modifier_option_allergens` (
  `option_id` int(11) NOT NULL,
  `allergen_id` int(11) NOT NULL,
  PRIMARY KEY (`option_id`,`allergen_id`),
  KEY `allergen_id` (`allergen_id`),
  CONSTRAINT `modifier_option_allergens_ibfk_1` FOREIGN KEY (`option_id`) REFERENCES `modifier_options` (`id`),
  CONSTRAINT `modifier_option_allergens_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
DROP TABLE IF EXISTS `modifier_options`;
CREATE TABLE `modifier_options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `price_delta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  `availability` enum('AVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE',
  PRIMARY KEY (`id`),
  UNIQUE KEY `group_id` (`group_id`,`name`),
  CONSTRAINT `modifier_options_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `modifier_groups` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `modifier_options` VALUES ('1','1','Česnakinis','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('2','1','Pikantiškas','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('3','1','Aštrus','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('4','1','Pomidorų','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('5','1','Saldžiarūgštis čili','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('6','1','Garstyčių','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('7','1','Mix’as (skirtingi padažai)','0.00','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('8','2','Kiauliena 50 g','1.20','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('9','2','Vištiena 50 g','1.40','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('10','2','Kepsnys 1 vnt.','1.20','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('11','2','Sūris','0.80','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('12','2','Pieniška dešrelė 1 vnt.','0.60','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('13','2','Jalapenai','0.50','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('14','2','Marinuoti agurkai','0.40','1','AVAILABLE');
INSERT INTO `modifier_options` VALUES ('15','2','Padažas','0.50','1','AVAILABLE');
DROP TABLE IF EXISTS `opening_exceptions`;
CREATE TABLE `opening_exceptions` (
  `day` date NOT NULL,
  `opens` time DEFAULT NULL,
  `closes` time DEFAULT NULL,
  `is_closed` tinyint(4) NOT NULL DEFAULT 1,
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `opening_hours`;
CREATE TABLE `opening_hours` (
  `weekday` tinyint(4) NOT NULL,
  `opens` time DEFAULT NULL,
  `closes` time DEFAULT NULL,
  `is_closed` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`weekday`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `opening_hours` VALUES ('1',NULL,NULL,'1');
INSERT INTO `opening_hours` VALUES ('2',NULL,NULL,'1');
INSERT INTO `opening_hours` VALUES ('3',NULL,NULL,'1');
INSERT INTO `opening_hours` VALUES ('4',NULL,NULL,'1');
INSERT INTO `opening_hours` VALUES ('5',NULL,NULL,'1');
INSERT INTO `opening_hours` VALUES ('6',NULL,NULL,'1');
INSERT INTO `opening_hours` VALUES ('7',NULL,NULL,'1');
DROP TABLE IF EXISTS `order_item_options`;
CREATE TABLE `order_item_options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_item_id` int(11) NOT NULL,
  `group_name` varchar(100) NOT NULL,
  `option_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price_delta` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_item_id` (`order_item_id`),
  CONSTRAINT `order_item_options_ibfk_1` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `options` text DEFAULT NULL,
  `variant_name` varchar(150) NOT NULL DEFAULT '',
  `base_unit_price` decimal(10,2) DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `line_total` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `fk_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
DROP TABLE IF EXISTS `order_status_history`;
CREATE TABLE `order_status_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `staff_user_id` int(11) DEFAULT NULL,
  `reason` varchar(1000) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `staff_user_id` (`staff_user_id`),
  KEY `history_order` (`order_id`,`created_at`),
  CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`staff_user_id`) REFERENCES `staff_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `pickup_time` datetime NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` varchar(50) DEFAULT 'PENDING',
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `public_number` varchar(30) DEFAULT NULL,
  `payment_status` enum('UNPAID','PAID') NOT NULL DEFAULT 'UNPAID',
  `customer_note` varchar(1000) NOT NULL DEFAULT '',
  `pickup_type` varchar(20) NOT NULL DEFAULT 'SCHEDULED',
  `requested_pickup_at` datetime DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `estimated_prep_minutes` int(11) DEFAULT NULL,
  `estimated_ready_at` datetime DEFAULT NULL,
  `ready_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `tracking_token_hash` char(64) DEFAULT NULL,
  `idempotency_key` char(64) DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `anonymized_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_public_number` (`public_number`),
  UNIQUE KEY `unique_tracking_token_hash` (`tracking_token_hash`),
  UNIQUE KEY `unique_idempotency_key` (`idempotency_key`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
DROP TABLE IF EXISTS `pickup_slots`;
CREATE TABLE `pickup_slots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `starts_at` datetime NOT NULL,
  `reserved` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `starts_at` (`starts_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
DROP TABLE IF EXISTS `product_allergens`;
CREATE TABLE `product_allergens` (
  `product_id` int(11) NOT NULL,
  `allergen_id` int(11) NOT NULL,
  PRIMARY KEY (`product_id`,`allergen_id`),
  KEY `allergen_id` (`allergen_id`),
  CONSTRAINT `product_allergens_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `product_allergens_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
DROP TABLE IF EXISTS `product_modifier_groups`;
CREATE TABLE `product_modifier_groups` (
  `product_id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  PRIMARY KEY (`product_id`,`group_id`),
  KEY `group_id` (`group_id`),
  CONSTRAINT `product_modifier_groups_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `product_modifier_groups_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `modifier_groups` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `product_modifier_groups` VALUES ('10','1');
INSERT INTO `product_modifier_groups` VALUES ('10','2');
INSERT INTO `product_modifier_groups` VALUES ('11','1');
INSERT INTO `product_modifier_groups` VALUES ('11','2');
INSERT INTO `product_modifier_groups` VALUES ('12','1');
INSERT INTO `product_modifier_groups` VALUES ('12','2');
INSERT INTO `product_modifier_groups` VALUES ('13','1');
INSERT INTO `product_modifier_groups` VALUES ('13','2');
INSERT INTO `product_modifier_groups` VALUES ('14','1');
INSERT INTO `product_modifier_groups` VALUES ('14','2');
INSERT INTO `product_modifier_groups` VALUES ('15','1');
INSERT INTO `product_modifier_groups` VALUES ('15','2');
INSERT INTO `product_modifier_groups` VALUES ('16','1');
INSERT INTO `product_modifier_groups` VALUES ('16','2');
INSERT INTO `product_modifier_groups` VALUES ('17','1');
INSERT INTO `product_modifier_groups` VALUES ('17','2');
INSERT INTO `product_modifier_groups` VALUES ('18','1');
INSERT INTO `product_modifier_groups` VALUES ('18','2');
INSERT INTO `product_modifier_groups` VALUES ('19','1');
INSERT INTO `product_modifier_groups` VALUES ('19','2');
INSERT INTO `product_modifier_groups` VALUES ('20','1');
INSERT INTO `product_modifier_groups` VALUES ('20','2');
INSERT INTO `product_modifier_groups` VALUES ('21','1');
INSERT INTO `product_modifier_groups` VALUES ('21','2');
INSERT INTO `product_modifier_groups` VALUES ('22','1');
INSERT INTO `product_modifier_groups` VALUES ('22','2');
INSERT INTO `product_modifier_groups` VALUES ('23','1');
INSERT INTO `product_modifier_groups` VALUES ('23','2');
INSERT INTO `product_modifier_groups` VALUES ('24','1');
INSERT INTO `product_modifier_groups` VALUES ('24','2');
INSERT INTO `product_modifier_groups` VALUES ('25','1');
INSERT INTO `product_modifier_groups` VALUES ('25','2');
INSERT INTO `product_modifier_groups` VALUES ('26','1');
INSERT INTO `product_modifier_groups` VALUES ('26','2');
INSERT INTO `product_modifier_groups` VALUES ('27','2');
INSERT INTO `product_modifier_groups` VALUES ('28','2');
INSERT INTO `product_modifier_groups` VALUES ('29','2');
INSERT INTO `product_modifier_groups` VALUES ('30','1');
INSERT INTO `product_modifier_groups` VALUES ('30','2');
INSERT INTO `product_modifier_groups` VALUES ('31','1');
INSERT INTO `product_modifier_groups` VALUES ('31','2');
INSERT INTO `product_modifier_groups` VALUES ('32','2');
INSERT INTO `product_modifier_groups` VALUES ('33','1');
INSERT INTO `product_modifier_groups` VALUES ('33','2');
INSERT INTO `product_modifier_groups` VALUES ('34','1');
INSERT INTO `product_modifier_groups` VALUES ('34','2');
INSERT INTO `product_modifier_groups` VALUES ('35','1');
INSERT INTO `product_modifier_groups` VALUES ('35','2');
INSERT INTO `product_modifier_groups` VALUES ('36','1');
INSERT INTO `product_modifier_groups` VALUES ('36','2');
DROP TABLE IF EXISTS `product_variants`;
CREATE TABLE `product_variants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  `availability` enum('AVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_id` (`product_id`,`name`),
  CONSTRAINT `product_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `product_variants` VALUES ('1','10','Mažas','3.50','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('2','10','Didelis','4.00','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('3','11','Mažas','3.90','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('4','11','Didelis','4.40','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('5','12','Mažas','4.00','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('6','12','Didelis','4.50','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('7','13','Mažas','4.40','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('8','13','Didelis','4.90','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('9','14','Mažas','3.20','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('10','14','Didelis','3.80','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('11','15','Mažas','3.20','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('12','15','Didelis','3.80','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('13','24','Mažas','2.90','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('14','24','Didelis','4.40','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('15','25','Mažas','2.90','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('16','25','Didelis','4.40','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('17','26','Mažas','2.90','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('18','26','Didelis','4.40','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('19','31','Mažas','2.00','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('20','31','Didelis','3.30','1','AVAILABLE','2');
INSERT INTO `product_variants` VALUES ('21','32','Mažas','1.50','1','AVAILABLE','1');
INSERT INTO `product_variants` VALUES ('22','32','Didelis','2.80','1','AVAILABLE','2');
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `menu_key` varchar(100) DEFAULT NULL,
  `availability` enum('AVAILABLE','SOLD_OUT') NOT NULL DEFAULT 'AVAILABLE',
  PRIMARY KEY (`id`),
  KEY `idx_category_id` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `products` VALUES ('1','1','Klasikinis kebabas','Įvairūs kebabo ingredientai, padažas ir traški duona.','6.50','kebab.jpg','1','2026-09-28 17:56:29',NULL,'AVAILABLE');
INSERT INTO `products` VALUES ('2','1','Čili kebabas','Kebabas su čili padažu ir papildomu padažu.','7.50','chili-kebab.jpg','1','2026-09-28 17:56:29',NULL,'AVAILABLE');
INSERT INTO `products` VALUES ('3','2','Frikadelės','Karštos ir traškios frikadelės su padažu.','3.20','frikadeles.jpg','1','2026-09-28 17:56:29',NULL,'AVAILABLE');
INSERT INTO `products` VALUES ('4','2','Krosnių bulvės','Aštrios arba klasikinės keptos bulvės.','2.90','bulves.jpg','1','2026-09-28 17:56:29',NULL,'AVAILABLE');
INSERT INTO `products` VALUES ('5','3','Coca-Cola','Šaltas gaivusis gėrimas.','2.00','cola.jpg','1','2026-09-28 17:56:29',NULL,'AVAILABLE');
INSERT INTO `products` VALUES ('6','3','Vanduo','Mineralinio vandens buteliukas.','1.50','water.jpg','1','2026-09-28 17:56:29',NULL,'AVAILABLE');
INSERT INTO `products` VALUES ('10','7','Kebabas su kiauliena','','3.50',NULL,'1','2026-10-18 17:18:07','supplied-10-0','AVAILABLE');
INSERT INTO `products` VALUES ('11','7','Kebabas su vištiena','','3.90',NULL,'1','2026-10-18 17:18:07','supplied-10-1','AVAILABLE');
INSERT INTO `products` VALUES ('12','7','Kebabas su kiauliena ir stix’ais','Su traškučiais.','4.00',NULL,'1','2026-10-18 17:18:07','supplied-10-2','AVAILABLE');
INSERT INTO `products` VALUES ('13','7','Kebabas su vištiena ir stix’ais','Su traškučiais.','4.40',NULL,'1','2026-10-18 17:18:07','supplied-10-3','AVAILABLE');
INSERT INTO `products` VALUES ('14','7','Vegetariškas kebabas','Su sūriu.','3.20',NULL,'1','2026-10-18 17:18:07','supplied-10-4','AVAILABLE');
INSERT INTO `products` VALUES ('15','7','Kebabas su pieniška dešrele','','3.20',NULL,'1','2026-10-18 17:18:07','supplied-10-5','AVAILABLE');
INSERT INTO `products` VALUES ('16','8','Kebabas lėkštėje su kiauliena','Su bulvytėmis (200 g) ir daržovėmis (180 g).','4.60',NULL,'1','2026-10-18 17:18:07','supplied-11-0','AVAILABLE');
INSERT INTO `products` VALUES ('17','8','Kebabas lėkštėje su vištiena','Su bulvytėmis (200 g) ir daržovėmis (180 g).','5.00',NULL,'1','2026-10-18 17:18:07','supplied-11-1','AVAILABLE');
INSERT INTO `products` VALUES ('18','8','Vištienos vidinės filė kepsneliai','Su bulvytėmis (200 g) ir daržovėmis (180 g).','5.00',NULL,'1','2026-10-18 17:18:07','supplied-11-2','AVAILABLE');
INSERT INTO `products` VALUES ('19','8','Vištienos rutuliukai – popsai','Su bulvytėmis (200 g) ir daržovėmis (180 g).','4.60',NULL,'1','2026-10-18 17:18:07','supplied-11-3','AVAILABLE');
INSERT INTO `products` VALUES ('20','8','Vištienos sparneliai – petukai','Su bulvytėmis (200 g) ir daržovėmis (180 g).','4.60',NULL,'1','2026-10-18 17:18:07','supplied-11-4','AVAILABLE');
INSERT INTO `products` VALUES ('21','8','Vištienos kepsnys su kumpiu ir sūriu','Su bulvytėmis (200 g) ir daržovėmis (180 g).','4.20',NULL,'1','2026-10-18 17:18:07','supplied-11-5','AVAILABLE');
INSERT INTO `products` VALUES ('22','8','Vištienos kepsnys su sūriu ir džiovintais pomidorais','Su bulvytėmis (200 g) ir daržovėmis (180 g).','4.20',NULL,'1','2026-10-18 17:18:07','supplied-11-6','AVAILABLE');
INSERT INTO `products` VALUES ('23','8','Pieniškos dešrelės, 2 vnt.','Su bulvytėmis (200 g) ir daržovėmis (180 g).','4.20',NULL,'1','2026-10-18 17:18:07','supplied-11-7','AVAILABLE');
INSERT INTO `products` VALUES ('24','2','Mini čeburekiukai','Su padažu.','2.90',NULL,'1','2026-10-18 17:18:07','supplied-12-0','AVAILABLE');
INSERT INTO `products` VALUES ('25','2','Koldūnai su kiauliena','Su padažu.','2.90',NULL,'1','2026-10-18 17:18:07','supplied-12-1','AVAILABLE');
INSERT INTO `products` VALUES ('26','2','Koldūnai su vištiena','Kinietiški, su padažu.','2.90',NULL,'1','2026-10-18 17:18:07','supplied-12-2','AVAILABLE');
INSERT INTO `products` VALUES ('27','2','Dešrainis','','1.80',NULL,'1','2026-10-18 17:18:07','supplied-12-3','AVAILABLE');
INSERT INTO `products` VALUES ('28','2','Sriuba su kiauliena','Su kebabo mėsa.','2.00',NULL,'1','2026-10-18 17:18:07','supplied-12-4','AVAILABLE');
INSERT INTO `products` VALUES ('29','2','Sriuba su vištiena','Su kebabo mėsa.','2.30',NULL,'1','2026-10-18 17:18:07','supplied-12-5','AVAILABLE');
INSERT INTO `products` VALUES ('30','2','Spring Rolls','Su daržovėmis ir padažu.','3.00',NULL,'1','2026-10-18 17:18:07','supplied-12-6','AVAILABLE');
INSERT INTO `products` VALUES ('31','9','Skrudintos bulvytės su padažu','','2.00',NULL,'1','2026-10-18 17:18:07','supplied-13-0','AVAILABLE');
INSERT INTO `products` VALUES ('32','9','Skrudintos bulvytės be padažo','','1.50',NULL,'1','2026-10-18 17:18:07','supplied-13-1','AVAILABLE');
INSERT INTO `products` VALUES ('33','9','Bulvytės su kiauliena','Su kebabo mėsa ir padažu.','3.60',NULL,'1','2026-10-18 17:18:07','supplied-13-2','AVAILABLE');
INSERT INTO `products` VALUES ('34','9','Bulvytės su vištiena','Su kebabo mėsa ir padažu.','4.00',NULL,'1','2026-10-18 17:18:07','supplied-13-3','AVAILABLE');
INSERT INTO `products` VALUES ('35','9','Bulvytės su vištienos sparneliais – petukais','Su padažu.','3.60',NULL,'1','2026-10-18 17:18:07','supplied-13-4','AVAILABLE');
INSERT INTO `products` VALUES ('36','9','Bulvytės su vištienos rutuliukais – popsais','Su padažu.','3.60',NULL,'1','2026-10-18 17:18:07','supplied-13-5','AVAILABLE');
INSERT INTO `products` VALUES ('37','3','Kava','','1.00',NULL,'1','2026-10-18 17:18:07','supplied-14-0','AVAILABLE');
INSERT INTO `products` VALUES ('38','3','Kava 3 in 1','','1.00',NULL,'1','2026-10-18 17:18:07','supplied-14-1','AVAILABLE');
INSERT INTO `products` VALUES ('39','3','Arbata','','1.00',NULL,'1','2026-10-18 17:18:07','supplied-14-2','AVAILABLE');
INSERT INTO `products` VALUES ('40','3','Grietinėlė','','0.30',NULL,'1','2026-10-18 17:18:07','supplied-14-3','AVAILABLE');
DROP TABLE IF EXISTS `schema_migrations`;
CREATE TABLE `schema_migrations` (
  `version` varchar(150) NOT NULL,
  `checksum` char(64) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `schema_migrations` VALUES ('001_baseline.php','fdebd115f5d97bb3f895bf915a9a92fabffb4fa27c2c232441bab0ffbba05951','2026-10-18 17:10:00');
INSERT INTO `schema_migrations` VALUES ('002_staff.php','54dbc37d46709756bc6fc6393706f83f78055a0924b7b1c5e543db1c6d8c4e0a','2026-10-18 17:11:35');
INSERT INTO `schema_migrations` VALUES ('003_order_model.php','1bd5470a1132846a88fc849cc8517d1c324f10c378992124a543aa1aa53dae36','2026-10-18 17:13:10');
INSERT INTO `schema_migrations` VALUES ('004_history.php','79eb590341a41310873c6432bb53af5f2a28b3bae114eb8966ca0baf521b77cd','2026-10-18 17:14:33');
INSERT INTO `schema_migrations` VALUES ('006_pickup.php','fb3970a684fbe6d7d11d3f4cb054b0f0b3a2c5c3c0a3cf8be2506541ad64c96d','2026-10-18 17:16:28');
INSERT INTO `schema_migrations` VALUES ('007_catalog.php','afb55f47b6fc044e99cf1170032bb7054b3216b6f1067a1512ae6177b2d116fd','2026-10-18 17:18:07');
INSERT INTO `schema_migrations` VALUES ('008_supplied_menu.php','8d9c5cd8549fc6c1bd10cc38ad8677310f659ee3771a4bf251a38530a176f1ea','2026-10-18 17:18:07');
INSERT INTO `schema_migrations` VALUES ('009_allergens.php','1fabec617a8aca739aef3ff387fdfb13a22599d2003bdec321927e879a9825a7','2026-10-18 17:18:30');
INSERT INTO `schema_migrations` VALUES ('010_snapshots.php','bb6d9dfaf840af1430a22d0c0238126ee3534accce9f39625759dfbbf5757003','2026-10-18 17:21:22');
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `settings` VALUES ('allergens_confirmed','0');
INSERT INTO `settings` VALUES ('business_address','');
INSERT INTO `settings` VALUES ('business_code','');
INSERT INTO `settings` VALUES ('business_email','');
INSERT INTO `settings` VALUES ('business_internet_trade','');
INSERT INTO `settings` VALUES ('business_legal_name','');
INSERT INTO `settings` VALUES ('business_name','Balsių kebabinė');
INSERT INTO `settings` VALUES ('business_phone','');
INSERT INTO `settings` VALUES ('business_vmvt','');
INSERT INTO `settings` VALUES ('cutoff','30');
INSERT INTO `settings` VALUES ('default_prep','20');
INSERT INTO `settings` VALUES ('hours_confirmed','0');
INSERT INTO `settings` VALUES ('menu_confirmed','0');
INSERT INTO `settings` VALUES ('minimum_prep','20');
INSERT INTO `settings` VALUES ('online_enabled','0');
INSERT INTO `settings` VALUES ('paused_until','');
INSERT INTO `settings` VALUES ('retention_days','90');
INSERT INTO `settings` VALUES ('slot_capacity','5');
INSERT INTO `settings` VALUES ('slot_interval','15');
DROP TABLE IF EXISTS `staff_users`;
CREATE TABLE `staff_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('ADMIN','STAFF') NOT NULL DEFAULT 'STAFF',
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  `session_version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
INSERT INTO `staff_users` VALUES ('1','admin','$2y$10$Z8nFvHcQG1S5gK7UoIzQteV2l7uAjPRtqB6m6tN0HxWlD3F8Y23Cq','ADMIN','1','1','2026-10-18 17:11:35','2026-10-18 17:11:35');
DROP TABLE IF EXISTS `variant_allergens`;
CREATE TABLE `variant_allergens` (
  `variant_id` int(11) NOT NULL,
  `allergen_id` int(11) NOT NULL,
  PRIMARY KEY (`variant_id`,`allergen_id`),
  KEY `allergen_id` (`allergen_id`),
  CONSTRAINT `variant_allergens_ibfk_1` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `variant_allergens_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
SET FOREIGN_KEY_CHECKS=1;

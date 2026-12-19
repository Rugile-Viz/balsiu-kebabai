-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: balsiu_kebabai
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','$2y$10$Z8nFvHcQG1S5gK7UoIzQteV2l7uAjPRtqB6m6tN0HxWlD3F8Y23Cq');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `allergens`
--

DROP TABLE IF EXISTS `allergens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `allergens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `allergens`
--

LOCK TABLES `allergens` WRITE;
/*!40000 ALTER TABLE `allergens` DISABLE KEYS */;
/*!40000 ALTER TABLE `allergens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Kebabai',1),(2,'Užkandžiai',2),(3,'Gėrimai',3),(7,'Kebabai lavaše',10),(8,'Patiekalai lėkštėje',11),(9,'Skrudintos bulvytės',13);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modifier_groups`
--

DROP TABLE IF EXISTS `modifier_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modifier_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `selection_type` enum('SINGLE','MULTIPLE') NOT NULL DEFAULT 'SINGLE',
  `min_selected` int(11) NOT NULL DEFAULT 0,
  `max_selected` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modifier_groups`
--

LOCK TABLES `modifier_groups` WRITE;
/*!40000 ALTER TABLE `modifier_groups` DISABLE KEYS */;
INSERT INTO `modifier_groups` VALUES (1,'Padažas pasirinktinai','SINGLE',0,1,1),(2,'Papildomai','MULTIPLE',0,8,1);
/*!40000 ALTER TABLE `modifier_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modifier_option_allergens`
--

DROP TABLE IF EXISTS `modifier_option_allergens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modifier_option_allergens` (
  `option_id` int(11) NOT NULL,
  `allergen_id` int(11) NOT NULL,
  PRIMARY KEY (`option_id`,`allergen_id`),
  KEY `allergen_id` (`allergen_id`),
  CONSTRAINT `modifier_option_allergens_ibfk_1` FOREIGN KEY (`option_id`) REFERENCES `modifier_options` (`id`),
  CONSTRAINT `modifier_option_allergens_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modifier_option_allergens`
--

LOCK TABLES `modifier_option_allergens` WRITE;
/*!40000 ALTER TABLE `modifier_option_allergens` DISABLE KEYS */;
/*!40000 ALTER TABLE `modifier_option_allergens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modifier_options`
--

DROP TABLE IF EXISTS `modifier_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modifier_options`
--

LOCK TABLES `modifier_options` WRITE;
/*!40000 ALTER TABLE `modifier_options` DISABLE KEYS */;
INSERT INTO `modifier_options` VALUES (1,1,'Česnakinis',0.00,1,'AVAILABLE'),(2,1,'Pikantiškas',0.00,1,'AVAILABLE'),(3,1,'Aštrus',0.00,1,'AVAILABLE'),(4,1,'Pomidorų',0.00,1,'AVAILABLE'),(5,1,'Saldžiarūgštis čili',0.00,1,'AVAILABLE'),(6,1,'Garstyčių',0.00,1,'AVAILABLE'),(7,1,'Mix’as (skirtingi padažai)',0.00,1,'AVAILABLE'),(8,2,'Kiauliena 50 g',1.20,1,'AVAILABLE'),(9,2,'Vištiena 50 g',1.40,1,'AVAILABLE'),(10,2,'Kepsnys 1 vnt.',1.20,1,'AVAILABLE'),(11,2,'Sūris',0.80,1,'AVAILABLE'),(12,2,'Pieniška dešrelė 1 vnt.',0.60,1,'AVAILABLE'),(13,2,'Jalapenai',0.50,1,'AVAILABLE'),(14,2,'Marinuoti agurkai',0.40,1,'AVAILABLE'),(15,2,'Padažas',0.50,1,'AVAILABLE');
/*!40000 ALTER TABLE `modifier_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `opening_exceptions`
--

DROP TABLE IF EXISTS `opening_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `opening_exceptions` (
  `day` date NOT NULL,
  `opens` time DEFAULT NULL,
  `closes` time DEFAULT NULL,
  `is_closed` tinyint(4) NOT NULL DEFAULT 1,
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `opening_exceptions`
--

LOCK TABLES `opening_exceptions` WRITE;
/*!40000 ALTER TABLE `opening_exceptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `opening_exceptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `opening_hours`
--

DROP TABLE IF EXISTS `opening_hours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `opening_hours` (
  `weekday` tinyint(4) NOT NULL,
  `opens` time DEFAULT NULL,
  `closes` time DEFAULT NULL,
  `is_closed` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`weekday`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `opening_hours`
--

LOCK TABLES `opening_hours` WRITE;
/*!40000 ALTER TABLE `opening_hours` DISABLE KEYS */;
INSERT INTO `opening_hours` VALUES (1,NULL,NULL,1),(2,NULL,NULL,1),(3,NULL,NULL,1),(4,NULL,NULL,1),(5,NULL,NULL,1),(6,NULL,NULL,1),(7,NULL,NULL,1);
/*!40000 ALTER TABLE `opening_hours` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_item_options`
--

DROP TABLE IF EXISTS `order_item_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_item_options`
--

LOCK TABLES `order_item_options` WRITE;
/*!40000 ALTER TABLE `order_item_options` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_item_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_status_history`
--

DROP TABLE IF EXISTS `order_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_status_history`
--

LOCK TABLES `order_status_history` WRITE;
/*!40000 ALTER TABLE `order_status_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pickup_slots`
--

DROP TABLE IF EXISTS `pickup_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pickup_slots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `starts_at` datetime NOT NULL,
  `reserved` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `starts_at` (`starts_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pickup_slots`
--

LOCK TABLES `pickup_slots` WRITE;
/*!40000 ALTER TABLE `pickup_slots` DISABLE KEYS */;
/*!40000 ALTER TABLE `pickup_slots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_allergens`
--

DROP TABLE IF EXISTS `product_allergens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_allergens` (
  `product_id` int(11) NOT NULL,
  `allergen_id` int(11) NOT NULL,
  PRIMARY KEY (`product_id`,`allergen_id`),
  KEY `allergen_id` (`allergen_id`),
  CONSTRAINT `product_allergens_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `product_allergens_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_allergens`
--

LOCK TABLES `product_allergens` WRITE;
/*!40000 ALTER TABLE `product_allergens` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_allergens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_modifier_groups`
--

DROP TABLE IF EXISTS `product_modifier_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_modifier_groups` (
  `product_id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  PRIMARY KEY (`product_id`,`group_id`),
  KEY `group_id` (`group_id`),
  CONSTRAINT `product_modifier_groups_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `product_modifier_groups_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `modifier_groups` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_modifier_groups`
--

LOCK TABLES `product_modifier_groups` WRITE;
/*!40000 ALTER TABLE `product_modifier_groups` DISABLE KEYS */;
INSERT INTO `product_modifier_groups` VALUES (10,1),(10,2),(11,1),(11,2),(12,1),(12,2),(13,1),(13,2),(14,1),(14,2),(15,1),(15,2),(16,1),(16,2),(17,1),(17,2),(18,1),(18,2),(19,1),(19,2),(20,1),(20,2),(21,1),(21,2),(22,1),(22,2),(23,1),(23,2),(24,1),(24,2),(25,1),(25,2),(26,1),(26,2),(27,2),(28,2),(29,2),(30,1),(30,2),(31,1),(31,2),(32,2),(33,1),(33,2),(34,1),(34,2),(35,1),(35,2),(36,1),(36,2);
/*!40000 ALTER TABLE `product_modifier_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_variants`
--

DROP TABLE IF EXISTS `product_variants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_variants`
--

LOCK TABLES `product_variants` WRITE;
/*!40000 ALTER TABLE `product_variants` DISABLE KEYS */;
INSERT INTO `product_variants` VALUES (1,10,'Mažas',3.50,1,'AVAILABLE',1),(2,10,'Didelis',4.00,1,'AVAILABLE',2),(3,11,'Mažas',3.90,1,'AVAILABLE',1),(4,11,'Didelis',4.40,1,'AVAILABLE',2),(5,12,'Mažas',4.00,1,'AVAILABLE',1),(6,12,'Didelis',4.50,1,'AVAILABLE',2),(7,13,'Mažas',4.40,1,'AVAILABLE',1),(8,13,'Didelis',4.90,1,'AVAILABLE',2),(9,14,'Mažas',3.20,1,'AVAILABLE',1),(10,14,'Didelis',3.80,1,'AVAILABLE',2),(11,15,'Mažas',3.20,1,'AVAILABLE',1),(12,15,'Didelis',3.80,1,'AVAILABLE',2),(13,24,'Mažas',2.90,1,'AVAILABLE',1),(14,24,'Didelis',4.40,1,'AVAILABLE',2),(15,25,'Mažas',2.90,1,'AVAILABLE',1),(16,25,'Didelis',4.40,1,'AVAILABLE',2),(17,26,'Mažas',2.90,1,'AVAILABLE',1),(18,26,'Didelis',4.40,1,'AVAILABLE',2),(19,31,'Mažas',2.00,1,'AVAILABLE',1),(20,31,'Didelis',3.30,1,'AVAILABLE',2),(21,32,'Mažas',1.50,1,'AVAILABLE',1),(22,32,'Didelis',2.80,1,'AVAILABLE',2);
/*!40000 ALTER TABLE `product_variants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,'Klasikinis kebabas','Įvairūs kebabo ingredientai, padažas ir traški duona.',6.50,'kebab.jpg',1,'2026-09-28 14:56:29',NULL,'AVAILABLE'),(2,1,'Čili kebabas','Kebabas su čili padažu ir papildomu padažu.',7.50,'chili-kebab.jpg',1,'2026-09-28 14:56:29',NULL,'AVAILABLE'),(3,2,'Frikadelės','Karštos ir traškios frikadelės su padažu.',3.20,'frikadeles.jpg',1,'2026-09-28 14:56:29',NULL,'AVAILABLE'),(4,2,'Krosnių bulvės','Aštrios arba klasikinės keptos bulvės.',2.90,'bulves.jpg',1,'2026-09-28 14:56:29',NULL,'AVAILABLE'),(5,3,'Coca-Cola','Šaltas gaivusis gėrimas.',2.00,'cola.jpg',1,'2026-09-28 14:56:29',NULL,'AVAILABLE'),(6,3,'Vanduo','Mineralinio vandens buteliukas.',1.50,'water.jpg',1,'2026-09-28 14:56:29',NULL,'AVAILABLE'),(10,7,'Kebabas su kiauliena','',3.50,NULL,1,'2026-10-18 14:18:07','supplied-10-0','AVAILABLE'),(11,7,'Kebabas su vištiena','',3.90,NULL,1,'2026-10-18 14:18:07','supplied-10-1','AVAILABLE'),(12,7,'Kebabas su kiauliena ir stix’ais','Su traškučiais.',4.00,NULL,1,'2026-10-18 14:18:07','supplied-10-2','AVAILABLE'),(13,7,'Kebabas su vištiena ir stix’ais','Su traškučiais.',4.40,NULL,1,'2026-10-18 14:18:07','supplied-10-3','AVAILABLE'),(14,7,'Vegetariškas kebabas','Su sūriu.',3.20,NULL,1,'2026-10-18 14:18:07','supplied-10-4','AVAILABLE'),(15,7,'Kebabas su pieniška dešrele','',3.20,NULL,1,'2026-10-18 14:18:07','supplied-10-5','AVAILABLE'),(16,8,'Kebabas lėkštėje su kiauliena','Su bulvytėmis (200 g) ir daržovėmis (180 g).',4.60,NULL,1,'2026-10-18 14:18:07','supplied-11-0','AVAILABLE'),(17,8,'Kebabas lėkštėje su vištiena','Su bulvytėmis (200 g) ir daržovėmis (180 g).',5.00,NULL,1,'2026-10-18 14:18:07','supplied-11-1','AVAILABLE'),(18,8,'Vištienos vidinės filė kepsneliai','Su bulvytėmis (200 g) ir daržovėmis (180 g).',5.00,NULL,1,'2026-10-18 14:18:07','supplied-11-2','AVAILABLE'),(19,8,'Vištienos rutuliukai – popsai','Su bulvytėmis (200 g) ir daržovėmis (180 g).',4.60,NULL,1,'2026-10-18 14:18:07','supplied-11-3','AVAILABLE'),(20,8,'Vištienos sparneliai – petukai','Su bulvytėmis (200 g) ir daržovėmis (180 g).',4.60,NULL,1,'2026-10-18 14:18:07','supplied-11-4','AVAILABLE'),(21,8,'Vištienos kepsnys su kumpiu ir sūriu','Su bulvytėmis (200 g) ir daržovėmis (180 g).',4.20,NULL,1,'2026-10-18 14:18:07','supplied-11-5','AVAILABLE'),(22,8,'Vištienos kepsnys su sūriu ir džiovintais pomidorais','Su bulvytėmis (200 g) ir daržovėmis (180 g).',4.20,NULL,1,'2026-10-18 14:18:07','supplied-11-6','AVAILABLE'),(23,8,'Pieniškos dešrelės, 2 vnt.','Su bulvytėmis (200 g) ir daržovėmis (180 g).',4.20,NULL,1,'2026-10-18 14:18:07','supplied-11-7','AVAILABLE'),(24,2,'Mini čeburekiukai','Su padažu.',2.90,NULL,1,'2026-10-18 14:18:07','supplied-12-0','AVAILABLE'),(25,2,'Koldūnai su kiauliena','Su padažu.',2.90,NULL,1,'2026-10-18 14:18:07','supplied-12-1','AVAILABLE'),(26,2,'Koldūnai su vištiena','Kinietiški, su padažu.',2.90,NULL,1,'2026-10-18 14:18:07','supplied-12-2','AVAILABLE'),(27,2,'Dešrainis','',1.80,NULL,1,'2026-10-18 14:18:07','supplied-12-3','AVAILABLE'),(28,2,'Sriuba su kiauliena','Su kebabo mėsa.',2.00,NULL,1,'2026-10-18 14:18:07','supplied-12-4','AVAILABLE'),(29,2,'Sriuba su vištiena','Su kebabo mėsa.',2.30,NULL,1,'2026-10-18 14:18:07','supplied-12-5','AVAILABLE'),(30,2,'Spring Rolls','Su daržovėmis ir padažu.',3.00,NULL,1,'2026-10-18 14:18:07','supplied-12-6','AVAILABLE'),(31,9,'Skrudintos bulvytės su padažu','',2.00,NULL,1,'2026-10-18 14:18:07','supplied-13-0','AVAILABLE'),(32,9,'Skrudintos bulvytės be padažo','',1.50,NULL,1,'2026-10-18 14:18:07','supplied-13-1','AVAILABLE'),(33,9,'Bulvytės su kiauliena','Su kebabo mėsa ir padažu.',3.60,NULL,1,'2026-10-18 14:18:07','supplied-13-2','AVAILABLE'),(34,9,'Bulvytės su vištiena','Su kebabo mėsa ir padažu.',4.00,NULL,1,'2026-10-18 14:18:07','supplied-13-3','AVAILABLE'),(35,9,'Bulvytės su vištienos sparneliais – petukais','Su padažu.',3.60,NULL,1,'2026-10-18 14:18:07','supplied-13-4','AVAILABLE'),(36,9,'Bulvytės su vištienos rutuliukais – popsais','Su padažu.',3.60,NULL,1,'2026-10-18 14:18:07','supplied-13-5','AVAILABLE'),(37,3,'Kava','',1.00,NULL,1,'2026-10-18 14:18:07','supplied-14-0','AVAILABLE'),(38,3,'Kava 3 in 1','',1.00,NULL,1,'2026-10-18 14:18:07','supplied-14-1','AVAILABLE'),(39,3,'Arbata','',1.00,NULL,1,'2026-10-18 14:18:07','supplied-14-2','AVAILABLE'),(40,3,'Grietinėlė','',0.30,NULL,1,'2026-10-18 14:18:07','supplied-14-3','AVAILABLE');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schema_migrations`
--

DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schema_migrations` (
  `version` varchar(150) NOT NULL,
  `checksum` char(64) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schema_migrations`
--

LOCK TABLES `schema_migrations` WRITE;
/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
INSERT INTO `schema_migrations` VALUES ('001_baseline.php','fdebd115f5d97bb3f895bf915a9a92fabffb4fa27c2c232441bab0ffbba05951','2026-10-18 14:10:00'),('002_staff.php','54dbc37d46709756bc6fc6393706f83f78055a0924b7b1c5e543db1c6d8c4e0a','2026-10-18 14:11:35'),('003_order_model.php','1bd5470a1132846a88fc849cc8517d1c324f10c378992124a543aa1aa53dae36','2026-10-18 14:13:10'),('004_history.php','79eb590341a41310873c6432bb53af5f2a28b3bae114eb8966ca0baf521b77cd','2026-10-18 14:14:33'),('006_pickup.php','fb3970a684fbe6d7d11d3f4cb054b0f0b3a2c5c3c0a3cf8be2506541ad64c96d','2026-10-18 14:16:28'),('007_catalog.php','afb55f47b6fc044e99cf1170032bb7054b3216b6f1067a1512ae6177b2d116fd','2026-10-18 14:18:07'),('008_supplied_menu.php','8d9c5cd8549fc6c1bd10cc38ad8677310f659ee3771a4bf251a38530a176f1ea','2026-10-18 14:18:07'),('009_allergens.php','1fabec617a8aca739aef3ff387fdfb13a22599d2003bdec321927e879a9825a7','2026-10-18 14:18:30'),('010_snapshots.php','bb6d9dfaf840af1430a22d0c0238126ee3534accce9f39625759dfbbf5757003','2026-10-18 14:21:22');
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('allergens_confirmed','0'),('business_address',''),('business_code',''),('business_email',''),('business_internet_trade',''),('business_legal_name',''),('business_name','Balsių kebabinė'),('business_phone',''),('business_vmvt',''),('cutoff','30'),('default_prep','20'),('hours_confirmed','0'),('menu_confirmed','0'),('minimum_prep','20'),('online_enabled','0'),('paused_until',''),('retention_days','90'),('slot_capacity','5'),('slot_interval','15');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_users`
--

DROP TABLE IF EXISTS `staff_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_users`
--

LOCK TABLES `staff_users` WRITE;
/*!40000 ALTER TABLE `staff_users` DISABLE KEYS */;
INSERT INTO `staff_users` VALUES (1,'admin','$2y$10$Z8nFvHcQG1S5gK7UoIzQteV2l7uAjPRtqB6m6tN0HxWlD3F8Y23Cq','ADMIN',1,1,'2026-10-18 14:11:35','2026-10-18 14:11:35');
/*!40000 ALTER TABLE `staff_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `variant_allergens`
--

DROP TABLE IF EXISTS `variant_allergens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `variant_allergens` (
  `variant_id` int(11) NOT NULL,
  `allergen_id` int(11) NOT NULL,
  PRIMARY KEY (`variant_id`,`allergen_id`),
  KEY `allergen_id` (`allergen_id`),
  CONSTRAINT `variant_allergens_ibfk_1` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `variant_allergens_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `variant_allergens`
--

LOCK TABLES `variant_allergens` WRITE;
/*!40000 ALTER TABLE `variant_allergens` DISABLE KEYS */;
/*!40000 ALTER TABLE `variant_allergens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'balsiu_kebabai'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-19 20:43:49

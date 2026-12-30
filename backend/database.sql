-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: localhost    Database: clothing_store
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `parent_id` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` (`id`,`name`,`parent_id`) VALUES (1,'Áo',NULL),(2,'Quần',NULL),(3,'Váy',NULL),(4,'Giày',NULL),(5,'Phụ kiện',NULL),(6,'Áo thun',1),(7,'Áo polo',1),(8,'Áo sơ mi',1),(9,'Áo khoác',1),(10,'Áo ba lỗ',1),(11,'Áo hoodie',1),(12,'Quần jean',2),(13,'Quần âu',2),(14,'Quần short',2),(15,'Quần kaki',2),(16,'Quần nỉ',2),(17,'Váy ngắn',3),(18,'Váy dài',3),(19,'Đầm',3),(20,'Giày thể thao',4),(21,'Giày da',4),(22,'Sandal',4),(23,'Giày cao gót',4),(24,'Giày búp bê',4),(25,'Sandal cao gót',4),(26,'Giày đế xuồng',4),(27,'Boot nữ',4),(28,'Giày Crocs',4),(29,'Dép',4),(30,'Thắt lưng',5),(31,'Nón',5),(32,'Túi xách',5),(33,'Charm Crocs',5);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `order_id` bigint NOT NULL,
  `variant_id` bigint NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(12,0) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`,`variant_id`),
  KEY `variant_id` (`variant_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `order_items_chk_1` CHECK ((`quantity` > 0)),
  CONSTRAINT `order_items_chk_2` CHECK ((`unit_price` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` bigint NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'PENDING',
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `shipping_address` varchar(300) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `orders_chk_1` CHECK ((`status` in (_utf8mb4'PENDING',_utf8mb4'CONFIRMED',_utf8mb4'SHIPPING',_utf8mb4'COMPLETED',_utf8mb4'CANCELLED',_utf8mb4'DELIVERY_FAILED',_utf8mb4'RETURN_REQUESTED',_utf8mb4'RETURNED')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_variants`
--

DROP TABLE IF EXISTS `product_variants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_variants` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `product_id` bigint NOT NULL,
  `size` varchar(10) NOT NULL,
  `color` varchar(30) NOT NULL,
  `stock` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_id` (`product_id`,`size`,`color`),
  CONSTRAINT `product_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `product_variants_chk_1` CHECK ((`stock` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_variants`
--

LOCK TABLES `product_variants` WRITE;
/*!40000 ALTER TABLE `product_variants` DISABLE KEYS */;
INSERT INTO `product_variants` VALUES (1,6,'M','Trắng',20),(2,8,'M','Đen',12),(3,11,'L','Trắng',5),(4,12,'L','Đen',15),(5,14,'M','Trắng',10),(6,13,'L','Xanh nhạt',8),(7,18,'M','Xám',12),(8,17,'L','Đen',9),(9,19,'29','Xanh',7),(10,20,'30','Xanh',10),(11,21,'M','Be',14),(12,22,'L','Đen',11),(13,31,'30','Đen',8),(14,30,'31','Xám',6),(15,32,'S','Hồng',8),(16,8,'M','Trắng',6),(17,8,'S','Đen',10),(18,8,'M','Be',9),(19,9,'M','Đen',5),(20,9,'L','Be',4),(21,10,'38','Trắng',10),(22,10,'40','Trắng',8),(23,11,'40','Nâu',6),(24,11,'41','Đen',7),(25,12,'38','Be',12),(26,12,'41','Đen',10),(27,13,'FREE','Đen',25),(28,13,'FREE','Be',18),(29,14,'FREE','Đen',15),(30,14,'FREE','Nâu',12),(31,15,'FREE','Kem',20),(32,15,'FREE','Đen',16),(33,16,'S','Trắng',10),(34,16,'M','Hồng',8);
/*!40000 ALTER TABLE `product_variants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `category_id` bigint NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text,
  `gender` varchar(10) NOT NULL DEFAULT 'UNISEX',
  `price` decimal(12,0) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `products_chk_1` CHECK ((`price` >= 0)),
  CONSTRAINT `products_chk_2` CHECK ((`gender` in (_utf8mb4'MEN',_utf8mb4'WOMEN',_utf8mb4'UNISEX')))
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,6,'Áo thun basic','Vải cotton, cổ tròn, dễ phối đồ','UNISEX',150000,NULL,1,'2026-11-30 01:27:25'),(2,8,'Áo sơ mi tay dài','Vải cotton pha, phù hợp đi làm','MEN',280000,NULL,1,'2026-11-30 01:27:25'),(3,11,'Áo hoodie nỉ','Nỉ bông dày, có mũ và túi trước','UNISEX',350000,NULL,1,'2026-11-30 01:27:25'),(4,12,'Quần jean ống suông','Vải denim, lưng vừa, ống suông','UNISEX',390000,NULL,1,'2026-11-30 01:27:25'),(5,14,'Quần short kaki','Vải kaki, thoáng mát, mặc hằng ngày','MEN',220000,NULL,1,'2026-11-30 01:27:25'),(6,13,'Quần tây công sở','Vải ít nhăn, dáng đứng','MEN',360000,NULL,1,'2026-11-30 01:27:25'),(7,18,'Váy hoa nhí','Vải voan họa tiết hoa, dáng xòe','WOMEN',320000,NULL,1,'2026-11-30 01:27:25'),(8,17,'Chân váy chữ A','Lưng cao, dễ phối với áo thun và sơ mi','WOMEN',250000,NULL,1,'2026-11-30 01:27:25'),(9,19,'Đầm suông công sở','Thiết kế đơn giản, thanh lịch','WOMEN',420000,NULL,1,'2026-11-30 01:27:25'),(10,20,'Giày sneaker trắng','Đế cao su, đi êm, dễ phối đồ','UNISEX',550000,NULL,1,'2026-11-30 01:27:25'),(11,21,'Giày lười da','Da tổng hợp, kiểu xỏ chân tiện lợi','MEN',480000,NULL,1,'2026-11-30 01:27:25'),(12,22,'Dép sandal quai ngang','Nhẹ, đế chống trượt','WOMEN',190000,NULL,1,'2026-11-30 01:27:25'),(13,31,'Nón lưỡi trai','Vải kaki, có khóa chỉnh vòng đầu','UNISEX',120000,NULL,1,'2026-11-30 01:27:25'),(14,30,'Thắt lưng da','Da tổng hợp, mặt khóa kim loại','MEN',180000,NULL,1,'2026-11-30 01:27:25'),(15,32,'Túi tote vải','Vải canvas dày, đựng vừa laptop 14 inch','UNISEX',160000,NULL,1,'2026-11-30 01:27:25'),(16,8,'Áo kiểu nữ tay phồng','Vải voan nhẹ, tay phồng nữ tính','WOMEN',240000,NULL,1,'2026-11-30 01:27:25');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'CUSTOMER',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  CONSTRAINT `users_chk_1` CHECK ((`role` in (_utf8mb4'CUSTOMER',_utf8mb4'ADMIN')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16  0:35:59

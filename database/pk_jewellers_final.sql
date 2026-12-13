-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: pk_jewellers
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.6

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PK Jwellers Owner',
  `role_title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Managing Director',
  `phone` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT '+91 98765 43210',
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT 'owner@pkjwellers.com',
  `bio` text COLLATE utf8mb4_unicode_ci,
  `avatar_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `show_on_site` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','$2y$10$gK1ecqzWRnQis/zyq7f8legvsUt67pwvLl020pdtXkMHKS0DXb./G','PK Jwellers Owner','Managing Director','+91 98765 43210','owner@pkjwellers.com',NULL,'',1,'2026-12-13 08:46:56');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (5,'Bangles'),(1,'Bridal'),(4,'Earrings'),(6,'Mangalsutra'),(7,'Mens'),(2,'Necklace'),(3,'Ring');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `custom_orders`
--

DROP TABLE IF EXISTS `custom_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `custom_orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_no` varchar(40) NOT NULL,
  `customer_name` varchar(120) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `customer_address` text,
  `item_title` varchar(180) NOT NULL,
  `metal_purity` varchar(50) NOT NULL DEFAULT '22K Gold',
  `approx_weight` decimal(10,3) NOT NULL DEFAULT '0.000',
  `rate_per_gram` decimal(12,2) NOT NULL DEFAULT '0.00',
  `making_pct` decimal(6,2) NOT NULL DEFAULT '10.00',
  `stone_charge` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estimated_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `advance_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `old_gold_advance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `balance_due` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_mode` varchar(40) NOT NULL DEFAULT 'Cash',
  `delivery_date` date DEFAULT NULL,
  `design_notes` text,
  `status` varchar(40) NOT NULL DEFAULT 'In Workshop',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_no` (`order_no`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `custom_orders`
--

LOCK TABLES `custom_orders` WRITE;
/*!40000 ALTER TABLE `custom_orders` DISABLE KEYS */;
INSERT INTO `custom_orders` VALUES (1,'PK-ORD-20261213-495','Rohit Kumar','08017918011','VILL-BIJUBIGHA, P.O - BIJUBIGHA, P.S. - MESKAUR','gf','22K Gold (916)',10.000,6000.00,12.00,111.00,69330.33,654.00,42.99,68633.34,'Cash','2026-12-20','gf','In Workshop','2026-12-13 09:45:37');
/*!40000 ALTER TABLE `custom_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inquiries`
--

DROP TABLE IF EXISTS `inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inquiries` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inquiry_type` enum('Store Visit','Video Call','Custom Design','Gold Scheme') COLLATE utf8mb4_unicode_ci NOT NULL,
  `preferred_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('New','Contacted','Closed') COLLATE utf8mb4_unicode_ci DEFAULT 'New',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inquiries`
--

LOCK TABLES `inquiries` WRITE;
/*!40000 ALTER TABLE `inquiries` DISABLE KEYS */;
INSERT INTO `inquiries` VALUES (1,'Rohit Kumar','8017918011','Video Call','2027-02-01','ty','Closed','2026-12-13 08:36:55'),(5,'Nirmala Dive','8017918011','Video Call','2026-12-05','fghj','New','2026-12-13 08:59:46');
/*!40000 ALTER TABLE `inquiries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_id` int NOT NULL,
  `sku` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `item_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `huid_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purity` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `net_weight` decimal(9,3) NOT NULL,
  `rate_per_gram` decimal(10,2) NOT NULL,
  `stone_charge` decimal(10,2) NOT NULL DEFAULT '0.00',
  `making_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (2,1,'','hgf','','22K',0.001,7200.00,0.00,12.00,8.06);
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_phone` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_address` text COLLATE utf8mb4_unicode_ci,
  `customer_pan_gst` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_mode` enum('Cash','UPI','Card','Bank Transfer','Mixed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UPI',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `old_gold_deduction` decimal(12,2) NOT NULL DEFAULT '0.00',
  `taxable_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gst_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sold_by` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'PKJ-2026-0001','Rohit Kumar','08017918011','VILL-BIJUBIGHA, P.O - BIJUBIGHA, P.S. - MESKAUR','','UPI',8.06,0.00,8.06,0.24,8.30,'100% BIS 916 HUID Hallmarked Jewellery. Goods once sold can be exchanged as per showroom policy.','admin','2026-12-13 09:06:53');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `metal_rates`
--

DROP TABLE IF EXISTS `metal_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `metal_rates` (
  `id` int NOT NULL DEFAULT '1',
  `gold_24k` decimal(10,2) NOT NULL DEFAULT '7850.00',
  `gold_22k` decimal(10,2) NOT NULL DEFAULT '7200.00',
  `gold_18k` decimal(10,2) NOT NULL DEFAULT '5890.00',
  `silver_1g` decimal(10,2) NOT NULL DEFAULT '94.00',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ex_rate_mode` enum('live_22k','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'live_22k',
  `ex_custom_rate` decimal(10,2) NOT NULL DEFAULT '7100.00',
  `ex_label_1` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '22K BIS 916 Hallmarked',
  `ex_pct_1` decimal(5,2) NOT NULL DEFAULT '100.00',
  `ex_label_2` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '22K Standard / Non-HUID',
  `ex_pct_2` decimal(5,2) NOT NULL DEFAULT '91.60',
  `ex_label_3` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '18K Gold Jewellery',
  `ex_pct_3` decimal(5,2) NOT NULL DEFAULT '75.00',
  `ex_deduction_pct` decimal(5,2) NOT NULL DEFAULT '0.00',
  `ex_note` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0% deduction on 22K BIS 916 PK JWELLERS gold. Final purity verified via XRF Karatmeter.',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `metal_rates`
--

LOCK TABLES `metal_rates` WRITE;
/*!40000 ALTER TABLE `metal_rates` DISABLE KEYS */;
INSERT INTO `metal_rates` VALUES (1,7850.00,7200.00,5890.00,94.00,'2026-12-13 08:22:53','live_22k',7100.00,'22K BIS 916 Hallmarked',100.00,'22K Standard / Non-HUID',91.60,'18K Gold Jewellery',75.00,0.00,'0% deduction on 22K BIS 916 PK JWELLERS gold. Final purity verified via XRF Karatmeter.');
/*!40000 ALTER TABLE `metal_rates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sku` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metal` enum('Yellow Gold','Rose Gold','White Gold','Silver') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Yellow Gold',
  `purity` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `net_weight` decimal(8,3) NOT NULL,
  `making_charge_pct` decimal(5,2) NOT NULL DEFAULT '12.00',
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tag` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'BIS 916 Hallmarked',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'PK-NK101','Rajwada Bridal Choker Set','Bridal','Yellow Gold','22K',42.500,14.00,'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=800&q=80','BIS 916 Hallmarked','2026-12-13 08:22:54'),(2,'PK-RG204','Solitaire Royal Crown Ring','Ring','Rose Gold','18K',5.200,12.00,'https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=800&q=80','IGI Certified','2026-12-13 08:22:54'),(3,'PK-ER309','Peacock Jhumka Earrings','Earrings','Yellow Gold','22K',14.800,11.50,'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=800&q=80','Bestseller','2026-12-13 08:22:54'),(4,'PK-BG412','Kundal','Bangles','Yellow Gold','22K',28.400,13.00,'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&w=800&q=80','BIS 916 Hallmarked','2026-12-13 08:22:54');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purities`
--

DROP TABLE IF EXISTS `purities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rate_source` enum('gold_24k','gold_22k','gold_18k','silver_1g','custom_pct') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gold_22k',
  `pct_of_24k` decimal(6,2) NOT NULL DEFAULT '91.60',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purities`
--

LOCK TABLES `purities` WRITE;
/*!40000 ALTER TABLE `purities` DISABLE KEYS */;
INSERT INTO `purities` VALUES (1,'24K','gold_24k',100.00),(2,'22K','gold_22k',91.60),(3,'18K','gold_18k',75.00),(4,'14K','custom_pct',58.50),(5,'925 Silver','silver_1g',100.00);
/*!40000 ALTER TABLE `purities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shop_settings`
--

DROP TABLE IF EXISTS `shop_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shop_settings` (
  `id` int NOT NULL DEFAULT '1',
  `shop_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PK JWELLERS',
  `tagline` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BIS 916 Hallmarked Gold & Diamond Atelier',
  `owner_names` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PK Brothers (Founders & Managing Partners)',
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '+91 98765 43210',
  `whatsapp` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '919876543210',
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'concierge@pkjwellers.com',
  `timings` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Mon - Sun: 10:30 AM – 8:30 PM',
  `bis_info` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '100% BIS 916 HUID Certified',
  `gmap_embed` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `gmap_link` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'https://maps.google.com/?q=Station+Road+Jewellery+Market',
  `logo_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'logo.svg',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shop_settings`
--

LOCK TABLES `shop_settings` WRITE;
/*!40000 ALTER TABLE `shop_settings` DISABLE KEYS */;
INSERT INTO `shop_settings` VALUES (1,'PK JWELLERS','BIS 916 Hallmarked Gold & Diamond Atelier','PK Brothers (Managing Partners)','Main Jewellery Market, Station Road, Near Clock Tower','+91 98765 43210','919876543210','concierge@pkjwellers.com','Open Daily: 10:30 AM – 8:30 PM','100% BIS 916 HUID Hallmarked','https://maps.google.com/maps?q=Jewellery%20Market%20Station%20Road&t=&z=15&ie=UTF8&iwloc=&output=embed','https://maps.google.com/?q=Jewellery+Market+Station+Road','logo.svg');
/*!40000 ALTER TABLE `shop_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-13 16:00:27

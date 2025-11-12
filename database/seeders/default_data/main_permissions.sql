-- MySQL dump 10.13  Distrib 8.0.42, for Win64 (x86_64)
--
-- Host: db-a05076ae-058d-4fc3-80ce-b73fd44d801b.ap-southeast-1.public.db.laravel.cloud    Database: main
-- ------------------------------------------------------
-- Server version	8.0.39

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
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'web::access_back_office','web','2025-05-03 18:41:07','2025-05-03 18:41:07'),(2,'web::view_sales_report','web','2025-05-03 18:41:08','2025-05-03 18:41:08'),(3,'web::cancel_receipt','web','2025-05-03 18:41:08','2025-05-03 18:41:08'),(4,'web::manage_item','web','2025-05-03 18:41:08','2025-05-03 18:41:08'),(5,'web::manage_employee','web','2025-05-03 18:41:08','2025-05-03 18:41:08'),(6,'web::manage_customer','web','2025-05-03 18:41:09','2025-05-03 18:41:09'),(7,'web::edit_general_settings','web','2025-05-03 18:41:09','2025-05-03 18:41:09'),(8,'web::manage_billing','web','2025-05-03 18:41:09','2025-05-03 18:41:09'),(9,'web::manage_payment_type','web','2025-05-03 18:41:10','2025-05-03 18:41:10'),(10,'web::manage_tax','web','2025-05-03 18:41:10','2025-05-03 18:41:10'),(11,'web::manage_department_printer','web','2025-05-03 18:41:10','2025-05-03 18:41:10'),(12,'web::manage_order_option','web','2025-05-03 18:41:10','2025-05-03 18:41:10'),(13,'web::manage_pos_device','web','2025-05-03 18:41:11','2025-05-03 18:41:11'),(14,'pos::access_pos','web','2025-05-03 18:41:11','2025-05-03 18:41:11'),(15,'pos::accept_payment','web','2025-05-03 18:41:11','2025-05-03 18:41:11'),(16,'pos::manage_all_open_order','web','2025-05-03 18:41:12','2025-05-03 18:41:12'),(17,'pos::void_saved_items_in_open_order','web','2025-05-03 18:41:12','2025-05-03 18:41:12'),(18,'pos::open_cash_drawer_without_making_sale','web','2025-05-03 18:41:12','2025-05-03 18:41:12'),(19,'pos::view_all_receipt','web','2025-05-03 18:41:13','2025-05-03 18:41:13'),(20,'pos::perform_refund','web','2025-05-03 18:41:13','2025-05-03 18:41:13'),(21,'pos::view_shift_report','web','2025-05-03 18:41:13','2025-05-03 18:41:13'),(22,'pos::change_settings','web','2025-05-03 18:41:13','2025-05-03 18:41:13'),(23,'web::manage_inventory','web','2025-10-27 17:17:47','2025-10-27 17:17:47');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-11-11 19:29:42

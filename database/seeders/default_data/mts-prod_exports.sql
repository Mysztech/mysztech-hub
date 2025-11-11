-- MySQL dump 10.13  Distrib 8.0.42, for Win64 (x86_64)
--
-- Host: pos-db-prod-do-user-25792700-0.j.db.ondigitalocean.com    Database: mts-prod
-- ------------------------------------------------------
-- Server version	8.0.35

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
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '5e493854-90bb-11f0-b52c-be5db8a6594c:1-156333';

--
-- Dumping data for table `exports`
--

LOCK TABLES `exports` WRITE;
/*!40000 ALTER TABLE `exports` DISABLE KEYS */;
INSERT INTO `exports` VALUES (1,'2025-06-01 00:18:59','local','receipt-list-1-01-06-2025-00-18','App\\Filament\\Exports\\ReceiptExporter',40,40,40,1,'2025-06-01 00:18:57','2025-06-01 00:18:59'),(2,'2025-06-03 10:46:32','local','receipt-list-2-03-06-2025-10-46','App\\Filament\\Exports\\ReceiptExporter',181,181,181,1,'2025-06-03 10:46:31','2025-06-03 10:46:32'),(3,'2025-06-07 19:35:56','local','receipt-list-3-07-06-2025-19-35','App\\Filament\\Exports\\ReceiptExporter',30,30,30,1,'2025-06-07 19:35:55','2025-06-07 19:35:56'),(4,'2025-06-08 09:43:43','local','receipt-list-4-08-06-2025-09-43','App\\Filament\\Exports\\ReceiptExporter',40,40,40,1,'2025-06-08 09:43:42','2025-06-08 09:43:43'),(5,'2025-06-13 18:36:47','local','receipt-list-5-13-06-2025-18-36','App\\Filament\\Exports\\ReceiptExporter',68,68,68,1,'2025-06-13 18:36:44','2025-06-13 18:36:47'),(6,'2025-06-15 20:49:05','local','receipt-list-6-15-06-2025-20-49','App\\Filament\\Exports\\ReceiptExporter',68,68,68,1,'2025-06-15 20:49:03','2025-06-15 20:49:05'),(7,'2025-06-15 20:49:23','local','receipt-list-7-15-06-2025-20-49','App\\Filament\\Exports\\ReceiptExporter',68,68,68,1,'2025-06-15 20:49:23','2025-06-15 20:49:23'),(8,'2025-06-15 20:50:00','local','receipt-list-8-15-06-2025-20-49','App\\Filament\\Exports\\ReceiptExporter',68,68,68,1,'2025-06-15 20:49:58','2025-06-15 20:50:00'),(9,'2025-06-16 13:05:26','local','receipt-list-9-16-06-2025-13-05','App\\Filament\\Exports\\ReceiptExporter',68,68,68,1,'2025-06-16 13:05:25','2025-06-16 13:05:26'),(10,'2025-06-16 13:08:27','local','receipt-list-10-16-06-2025-13-08','App\\Filament\\Exports\\ReceiptExporter',68,68,68,1,'2025-06-16 13:08:25','2025-06-16 13:08:27'),(11,'2025-07-05 20:07:16','local','receipt-list-11-05-07-2025-20-07','App\\Filament\\Exports\\ReceiptExporter',1,1,1,1,'2025-07-05 20:07:14','2025-07-05 20:07:16'),(12,'2025-07-05 20:30:34','local','receipt-list-12-05-07-2025-20-30','App\\Filament\\Exports\\ReceiptExporter',158,158,158,1,'2025-07-05 20:30:31','2025-07-05 20:30:34'),(13,'2025-07-05 20:32:31','local','receipt-list-13-05-07-2025-20-32','App\\Filament\\Exports\\ReceiptExporter',26,26,26,1,'2025-07-05 20:32:30','2025-07-05 20:32:31'),(14,'2025-07-06 23:51:45','local','receipt-list-14-06-07-2025-23-51','App\\Filament\\Exports\\ReceiptExporter',5,5,5,1,'2025-07-06 23:51:45','2025-07-06 23:51:45'),(15,'2025-09-30 22:45:36','local','export-15-shifts','App\\Filament\\Exports\\ShiftExporter',5,5,5,22,'2025-09-30 22:45:36','2025-09-30 22:45:36'),(16,'2025-09-30 22:46:55','local','receipt-list-16-30-09-2025-22-46','App\\Filament\\Exports\\ReceiptExporter',7,7,7,22,'2025-09-30 22:46:53','2025-09-30 22:46:55'),(17,'2025-10-02 03:05:57','local','export-17-payment-types','App\\Filament\\Exports\\SalesByPaymentTypeExporter',2,2,2,19,'2025-10-02 03:05:56','2025-10-02 03:05:57'),(18,'2025-10-15 20:44:21','local','export-18-payment-types','App\\Filament\\Exports\\SalesByPaymentTypeExporter',5,5,5,22,'2025-10-15 20:44:20','2025-10-15 20:44:21'),(19,'2025-10-23 19:40:41','local','export-19-items','App\\Filament\\Exports\\SalesByItemExporter',8,8,8,22,'2025-10-23 19:40:41','2025-10-23 19:40:41'),(20,'2025-10-23 19:42:24','local','receipt-list-20-23-10-2025-19-42','App\\Filament\\Exports\\ReceiptExporter',6,6,6,22,'2025-10-23 19:42:24','2025-10-23 19:42:24'),(21,'2025-10-23 20:10:40','local','receipt-list-21-23-10-2025-20-10','App\\Filament\\Exports\\ReceiptExporter',0,0,0,1,'2025-10-23 20:10:37','2025-10-23 20:10:40'),(22,'2025-10-28 13:18:10','local','receipt-list-22-28-10-2025-13-18','App\\Filament\\Exports\\ReceiptExporter',38,38,38,22,'2025-10-28 13:18:10','2025-10-28 13:18:10'),(23,'2025-11-07 23:05:37','local','receipt-list-23-07-11-2025-23-05','App\\Filament\\Exports\\ReceiptExporter',8,8,8,50,'2025-11-07 23:05:34','2025-11-07 23:05:37');
/*!40000 ALTER TABLE `exports` ENABLE KEYS */;
UNLOCK TABLES;
SET @@SESSION.SQL_LOG_BIN = @MYSQLDUMP_TEMP_LOG_BIN;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-11-11 17:49:34

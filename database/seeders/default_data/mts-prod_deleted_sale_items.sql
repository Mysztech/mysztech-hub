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
-- Dumping data for table `deleted_sale_items`
--

LOCK TABLES `deleted_sale_items` WRITE;
/*!40000 ALTER TABLE `deleted_sale_items` DISABLE KEYS */;
INSERT INTO `deleted_sale_items` VALUES ('01k5wsvsntfpnnawj6x5r84chq','Izzat 3','1','1.0','25.97','25.97','Banana',NULL,'[]','[]','tab malik','056','Subang Permai','01js8m7d81q01x3cbwt3x5adq4','01jtbq7vgr2qf0dhk4gsswt750','2025-09-24 10:46:55','2025-09-24 10:46:55'),('01k5wxkp1s5hcc8m3pjytt003k','Izzat 3','2','1.0','10.00','10.00','Rojak Ayam',NULL,'[]','[]','MAIN POS RESTORAN ','1004','RESTORAN NASI KANDAR AR RASHID','01jzhvz2mjdr9a303mfrmqxvra','01jtbq7vgr2qf0dhk4gsswt750','2025-09-24 11:52:23','2025-09-24 11:52:23'),('01k8801wravpfhn5n491bhqvy1','warungchebunga01@gmail.com','1','1.0','10.00','10.00','Kerabu Maggi',NULL,'[]','[]','MAIN POS','006','WARUNG CHE BUNGA','01k85jwwkrc8xyt2k1r57xt22s','01k85j3t2427e5egfq63gs303x','2025-10-23 15:38:09','2025-10-23 15:38:09'),('01k8j51www3zrv5k8zfknk1bn4','Izzat','54','1.0','122.00','122.00','TV Besar',NULL,'[]','[]','MD IMIN ','IMIN','Cafe Mahiran','01k5wkg90ef5n1477gtvy0wkxt','01jtbq7vgr2qf0dhk4gsswt750','2025-10-27 14:17:56','2025-10-27 14:17:56'),('01k8jpgny3sg5rwa0v1c9vk2rt','Ali','56','1.0','4.00','4.00','Kangkung Belacan',NULL,'[]','[]','Pos G','001','Mysz Co. Restaurant','01k5zdetfhvptp7asm0txrpamm','01k5zcb4jqbaveb509fanbyr8d','2025-10-27 19:23:06','2025-10-27 19:23:07');
/*!40000 ALTER TABLE `deleted_sale_items` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:16

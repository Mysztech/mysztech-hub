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

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '5e493854-90bb-11f0-b52c-be5db8a6594c:1-156335';

--
-- Dumping data for table `world_continents_locale`
--

LOCK TABLES `world_continents_locale` WRITE;
/*!40000 ALTER TABLE `world_continents_locale` DISABLE KEYS */;
INSERT INTO `world_continents_locale` VALUES (1,1,'亚洲',NULL,'亚',NULL,'zh-cn'),(2,2,'欧洲',NULL,'欧',NULL,'zh-cn'),(3,3,'非洲',NULL,'非',NULL,'zh-cn'),(4,4,'大洋洲',NULL,'大洋',NULL,'zh-cn'),(5,5,'南极洲',NULL,'南极',NULL,'zh-cn'),(6,6,'北美洲',NULL,'北美',NULL,'zh-cn'),(7,7,'南美洲',NULL,'南美',NULL,'zh-cn'),(8,1,'Asia',NULL,'as',NULL,'en'),(9,2,'Europe',NULL,'eu',NULL,'en'),(10,3,'Africa',NULL,'af',NULL,'en'),(11,4,'Oceania',NULL,'oc',NULL,'en'),(12,5,'Antarctica',NULL,'an',NULL,'en'),(13,6,'North America',NULL,'na',NULL,'en'),(14,7,'South America',NULL,'sa',NULL,'en');
/*!40000 ALTER TABLE `world_continents_locale` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:50:04

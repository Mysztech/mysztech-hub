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
-- Dumping data for table `world_divisions`
--

LOCK TABLES `world_divisions` WRITE;
/*!40000 ALTER TABLE `world_divisions` DISABLE KEYS */;
INSERT INTO `world_divisions` VALUES (1,58,'Chungcheongbuk-do',NULL,'43',1),(2,58,'Chungcheongnam-do',NULL,'44',1),(3,58,'Daegu',NULL,'27',1),(4,58,'Gangwon-do',NULL,'42',1),(5,58,'Gyeonggi-do',NULL,'49',1),(6,58,'Gyeongsangbuk-do',NULL,'47',1),(7,58,'Gyeongsangnam-do',NULL,'48',1),(8,58,'Jeollabuk-do',NULL,'45',1),(9,58,'Jeollanam-do',NULL,'46',1),(10,87,'Johor',NULL,'jh',1),(11,87,'Kedah',NULL,'kd',1),(12,87,'Kelantan',NULL,'kn',1),(13,87,'Kuala Lumpur',NULL,'kl',1),(14,87,'Labuan',NULL,'lb',1),(15,87,'Malacca',NULL,'ml',1),(16,87,'Negeri Sembilan',NULL,'ns',1),(17,87,'Pahang',NULL,'pg',1),(18,87,'Perak',NULL,'pk',1),(19,87,'Perlis',NULL,'ps',1),(20,87,'Pulau Pinang',NULL,'ph',1),(21,87,'Sabah',NULL,'sb',1),(22,87,'Sarawak',NULL,'sr',1),(23,87,'Selangor',NULL,'sl',1),(24,87,'Terengganu',NULL,'tr',1),(25,101,'Anhui',NULL,'34',1),(26,101,'Beijing',NULL,'11',1),(27,101,'Chongqing',NULL,'50',1),(28,101,'Fujian',NULL,'35',1),(29,101,'Gansu',NULL,'62',1),(30,101,'Guangdong',NULL,'44',1),(31,101,'Guangxi',NULL,'45',1),(32,101,'Guizhou',NULL,'52',1),(33,101,'Hainan',NULL,'46',1),(34,101,'Hebei',NULL,'13',1),(35,101,'Heilongjiang',NULL,'23',1),(36,101,'Henan',NULL,'41',1),(37,101,'Hubei',NULL,'42',1),(38,101,'Hunan',NULL,'43',1),(39,101,'Inner Mongolia',NULL,'15',1),(40,101,'Jiangsu',NULL,'32',1),(41,101,'Jiangxi',NULL,'36',1),(42,101,'Jilin',NULL,'22',1),(43,101,'Liaoning',NULL,'21',1),(44,101,'Ningxia',NULL,'64',1),(45,101,'Qinghai',NULL,'63',1),(46,101,'Shaanxi',NULL,'61',1),(47,101,'Shandong',NULL,'37',1),(48,101,'Shanghai',NULL,'31',1),(49,101,'Shanxi',NULL,'14',1),(50,101,'Sichuan',NULL,'51',1),(51,101,'Taiwan',NULL,'71',1),(52,101,'Tianjin',NULL,'12',1),(53,101,'Tibet',NULL,'54',1),(54,101,'Xinjiang',NULL,'65',1),(55,101,'Yunnan',NULL,'53',1),(56,101,'Zhejiang',NULL,'33',1),(57,148,'England',NULL,'eng',1),(58,148,'Northern Ireland',NULL,'nir',1),(59,148,'Scotland',NULL,'sct',1),(60,148,'Wales',NULL,'wls',1),(61,167,'Alabama',NULL,'al',1),(62,167,'Alaska',NULL,'ak',1),(63,167,'Arizona',NULL,'az',1),(64,167,'Arkansas',NULL,'ar',1),(65,167,'California',NULL,'ca',1),(66,167,'Colorado',NULL,'co',1),(67,167,'Connecticut',NULL,'ct',1),(68,167,'Delaware',NULL,'de',1),(69,167,'District of Columbia',NULL,'dc',1),(70,167,'Florida',NULL,'fl',1),(71,167,'Georgia',NULL,'ga',1),(72,167,'Hawaii',NULL,'hi',1),(73,167,'Idaho',NULL,'id',1),(74,167,'Illinois',NULL,'il',1),(75,167,'Indiana',NULL,'in',1),(76,167,'Iowa',NULL,'ia',1),(77,167,'Kansas',NULL,'ks',1),(78,167,'Kentucky',NULL,'ky',1),(79,167,'Louisiana',NULL,'la',1),(80,167,'Maine',NULL,'me',1),(81,167,'Maryland',NULL,'md',1),(82,167,'Massachusetts',NULL,'ma',1),(83,167,'Michigan',NULL,'mi',1),(84,167,'Minnesota',NULL,'mn',1),(85,167,'Mississippi',NULL,'ms',1),(86,167,'Missouri',NULL,'mo',1),(87,167,'Montana',NULL,'mt',1),(88,167,'Nebraska',NULL,'ne',1),(89,167,'Nevada',NULL,'nv',1),(90,167,'New Hampshire',NULL,'nh',1),(91,167,'New Jersey',NULL,'nj',1),(92,167,'New Mexico',NULL,'nm',1),(93,167,'New York',NULL,'ny',1),(94,167,'North Carolina',NULL,'nc',1),(95,167,'North Dakota',NULL,'nd',1),(96,167,'Ohio',NULL,'oh',1),(97,167,'Oklahoma',NULL,'ok',1),(98,167,'Oregon',NULL,'or',1),(99,167,'Pennsylvania',NULL,'pa',1),(100,167,'Rhode Island',NULL,'ri',1),(101,167,'South Carolina',NULL,'sc',1),(102,167,'South Dakota',NULL,'sd',1),(103,167,'Tennessee',NULL,'tn',1),(104,167,'Texas',NULL,'tx',1),(105,167,'Utah',NULL,'ut',1),(106,167,'Vermont',NULL,'vt',1),(107,167,'Virginia',NULL,'va',1),(108,167,'Washington',NULL,'wa',1),(109,167,'West Virginia',NULL,'wv',1),(110,167,'Wisconsin',NULL,'wi',1),(111,167,'Wyoming',NULL,'wy',1),(112,170,'Canberra',NULL,'act',1),(113,170,'New South Wales',NULL,'nsw',1),(114,170,'Northern Territory',NULL,'nt',1),(115,170,'Queensland',NULL,'qld',1),(116,170,'South Australia',NULL,'sa',1),(117,170,'Tasmania',NULL,'tas',1),(118,170,'Victoria',NULL,'vic',1),(119,170,'Western Australia',NULL,'wa',1),(121,101,'Hongkong',NULL,'hk',0),(122,101,'Macau',NULL,'mo',0);
/*!40000 ALTER TABLE `world_divisions` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:44

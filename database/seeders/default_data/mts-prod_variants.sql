-- MySQL dump 10.13  Distrib 8.0.42, for Win64 (x86_64)
--
-- Host: pos-db-prod-do-user-25792700-0.j.db.ondigitalocean.com    Database: mts-prod
-- ------------------------------------------------------
-- Server version	8.0.35

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '5e493854-90bb-11f0-b52c-be5db8a6594c:1-136199';

--
-- Dumping data for table `variants`
--

LOCK TABLES variants WRITE;
INSERT INTO variants VALUES ('01jtbq8gnwr8c416kctr1b32ag','Size / Toppings',NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jzga5xa44a58z6w9v9f1k3yt','Pilihan','[{\"name\":\"Saiz\",\"optionValues\":[\"S\",\"M\",\"L\"]}]','2025-07-07 00:47:45','2025-07-07 00:47:45'),('01k6jtgkd4gcbh5yjtprcey6sm','Size','[{\"name\":\"Size\",\"optionValues\":[\"S\",\"M\",\"L\"]}]','2025-10-03 00:01:34','2025-10-03 00:01:34'),('01k8mds6ctgvqgqmpehdgft0wc','Size Baju','[{\"name\":\"Size\",\"optionValues\":[\"XL\",\"L\",\"M\",\"S\"]}]','2025-10-28 11:28:57','2025-10-28 11:28:57'),('01k93vkchzc0y1td4ws68dnq6z','Western Chop ','[{\"name\":\"Western\",\"optionValues\":[\"Chicken Chop\",\"Lamb Chop\"]}]','2025-11-03 11:19:03','2025-11-03 11:19:03');

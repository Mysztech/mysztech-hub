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
-- Dumping data for table `suppliers`
--

LOCK TABLES suppliers WRITE;
INSERT INTO suppliers VALUES ('01k8m8pgsb0v73hetbzabhcp6v','Cain Garner','timadi@mailinator.com','1535906-1333','Cumque consequuntur ','2025-10-28 10:00:06','2025-10-28 10:00:06',NULL,NULL,'1'),('01k8mfdr2jj4pex048ap078077','Angkasa Bekal Sdn Bhd',NULL,NULL,NULL,'2025-10-28 11:57:39','2025-10-28 11:57:39',NULL,NULL,'1'),('01k8mkkth90wa57npbz9gcjn60','Mysztech Ent',NULL,NULL,NULL,'2025-10-28 13:10:52','2025-10-28 13:10:52',NULL,NULL,'1'),('01k9417w4ahtcyjjmq5dcs3ht7','Wan Berhad',NULL,NULL,NULL,'2025-11-03 12:57:37','2025-11-03 12:57:37',NULL,NULL,'1'),('01k94vs2r0w2fvw613n6x8kpsa','Atiqa',NULL,NULL,NULL,'2025-11-03 20:41:24','2025-11-03 20:41:24',NULL,NULL,'1');

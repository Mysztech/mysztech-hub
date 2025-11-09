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
-- Dumping data for table `taxes`
--

LOCK TABLES taxes WRITE;
INSERT INTO taxes VALUES ('01jtbq8ya2dfmq7dskyc4qqvsm','Luxury Tax',10,0,'1','4','2025-05-03 18:41:55','2025-05-03 18:41:55'),('01jtbq8ybfq88hbgx8j7hhyqsx','Environmental Tax',5,0,'2','5','2025-05-03 18:41:55','2025-05-03 18:41:55'),('01k6jsym2qa2psjx7rwen6tm0z','sst (6%)',6,1,'1','3','2025-10-02 23:51:45','2025-10-02 23:51:45'),('01k6jszfa2wmzgjjrq7wxb2sfp','Service Foodpanda',30,1,'1','3','2025-10-02 23:52:13','2025-10-02 23:52:13'),('01k9bkbbeyaxyryjx73c8ekn22','Service Charge (6%)',6,0,'1','4','2025-11-06 11:28:47','2025-11-06 11:28:47'),('01k9c7bd2qr10kkpfd677xcx1k','SST (6%)',6,0,'1','3','2025-11-06 17:18:20','2025-11-06 17:18:20');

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
-- Dumping data for table `order_options`
--

LOCK TABLES `order_options` WRITE;
/*!40000 ALTER TABLE `order_options` DISABLE KEYS */;
INSERT INTO `order_options` VALUES ('01jtbq83wee4t9t1gx671xer7j','Dine in','01js8m7d81q01x3cbwt3x5adq4',1,'2025-05-03 18:41:27','2025-07-06 23:58:12'),('01jtbq83z15x5as6h2hzmcb0f2','Take away','01js8m7d81q01x3cbwt3x5adq4',2,'2025-05-03 18:41:28','2025-07-06 23:58:33'),('01jtbq8bb0bp6j1v69n46rhrxg','Pick up','01js8m7d81q01x3cbwt3x5adq4',5,'2025-05-03 18:41:35','2025-05-03 18:41:35'),('01k60gyvm2n82t0wr9xxa54mc6','Token No','01k5zdetfhvptp7asm0txrpamm',1,'2025-09-25 21:28:16','2025-10-23 19:44:50'),('01k60gz49ppvm0z2dk187mbrrk','Take away','01k5zdetfhvptp7asm0txrpamm',2,'2025-09-25 21:28:25','2025-09-25 21:28:25'),('01k60gz8mmhdeqc6xeqep6g36v','Foodpanda','01k5zdetfhvptp7asm0txrpamm',3,'2025-09-25 21:28:29','2025-09-25 21:28:29'),('01k60gzd47560c13xnphkjje5a','Delivery','01k5zdetfhvptp7asm0txrpamm',4,'2025-09-25 21:28:34','2025-09-25 21:28:34'),('01k61temb9vk3asxcym5qtgptb','Walk in','01k5wkg90ef5n1477gtvy0wkxt',1,'2025-09-27 01:33:24','2025-09-27 01:33:24'),('01k6cd8mexr33wvg0pbgn1ws5c','Walk in','01k6cd4b3gcjsmnwb67bj41hba',1,'2025-09-30 12:14:35','2025-09-30 12:14:35'),('01k6dj4xyg0ff99gn0hk7et02t','Grabfood','01k5zdetfhvptp7asm0txrpamm',5,'2025-09-30 22:59:11','2025-09-30 22:59:11'),('01k7jxdbcfek40srns5faafy92','DINE IN','01k7jwjw3fxyrej1ys0h58apyj',3,'2025-10-15 11:07:55','2025-10-15 11:07:55'),('01k7jxesgk8q3pzyv2yz77wfkz','DELIVERY','01k7jwjw3fxyrej1ys0h58apyj',4,'2025-10-15 11:08:42','2025-10-15 11:08:42'),('01k7jxf7b2206bxsgysz31dsch','TAKEAWAY','01k7jwjw3fxyrej1ys0h58apyj',5,'2025-10-15 11:08:57','2025-10-15 11:08:57'),('01k85jpvb99jmrw3fkaz25ehbn','DINE IN','01k85jcrdejnmwjkd5nmfjyw01',1,'2025-10-22 17:06:26','2025-10-22 17:06:26'),('01k85jq11pymarc7mexpaymydr','TAKEAWAY','01k85jcrdejnmwjkd5nmfjyw01',2,'2025-10-22 17:06:32','2025-10-22 17:06:32'),('01k85k6masemena87x3yf6d9q2','DINE IN','01k85jwwkrc8xyt2k1r57xt22s',1,'2025-10-22 17:15:03','2025-10-22 17:15:03'),('01k85k6sv2n7nmww73bjkkdwmm','TAKEAWAY','01k85jwwkrc8xyt2k1r57xt22s',2,'2025-10-22 17:15:09','2025-10-22 17:15:09'),('01k88e2xs9q34fgw3vb50jz6kp','Dine in','01k5zdetfhvptp7asm0txrpamm',6,'2025-10-23 19:43:22','2025-10-23 19:44:32'),('01k8m7stqhk679gywq80xrv6yq','DINE IN','01k8m7f036xytb1m6tktmqn2e8',1,'2025-10-28 09:44:26','2025-10-28 09:44:26'),('01k8m7szqzd3e910ysv7w9rx62','TAKEAWAY','01k8m7f036xytb1m6tktmqn2e8',2,'2025-10-28 09:44:31','2025-10-28 09:44:31'),('01k9crzrz28ncd2xak9g855d8x','GRAB FOOD','01k8m7f036xytb1m6tktmqn2e8',3,'2025-11-06 22:26:33','2025-11-06 22:26:51'),('01k9cs02y3qqcjvhrc2dk2xxcv','SHOPEE FOOD','01k8m7f036xytb1m6tktmqn2e8',4,'2025-11-06 22:26:43','2025-11-06 22:26:43');
/*!40000 ALTER TABLE `order_options` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:13

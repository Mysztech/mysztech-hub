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
-- Dumping data for table `table_sections`
--

LOCK TABLES `table_sections` WRITE;
/*!40000 ALTER TABLE `table_sections` DISABLE KEYS */;
INSERT INTO `table_sections` VALUES ('01jx0ejfja7ahrw0a4aasen34k','Section 1','01js8m7d81q01x3cbwt3x5adq4','2025-06-06 00:25:46','2025-07-07 11:18:47'),('01jx1jp6476rg2fttsy5d8arxf','Section 2','01js8m7d81q01x3cbwt3x5adq4','2025-06-06 10:56:57','2025-07-07 11:18:47'),('01jx9b43p9rrxzg32s72kzf75j','Section 1','01js8m7d81q01x3cbwt3x5adq4','2025-06-09 11:18:29','2025-07-07 11:18:47'),('01jxcb28fxy9ajp6xv6e3xxtzs','Section 4','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:16','2025-07-07 11:18:47'),('01jxcb2947wgk2kdccc301rv3f','Section 5','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:16','2025-07-07 11:18:47'),('01jxcb29sbvyxe1dq90zwtfj7j','Section 6','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:16','2025-07-07 11:18:47'),('01jxcb2a6wq85f1thjsgs8w098','Section 7','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:17','2025-07-07 11:18:47'),('01jxcb2aqcxv1g3s07qbmy9pm3','Section 8','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:17','2025-07-07 11:18:47'),('01jxcb2b7txr1jbwc2gb6mf5ga','Section 9','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:17','2025-07-07 11:18:47'),('01jxcb2gy5b4d9rjx3pa157jk8','Section 10','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:17','2025-07-07 11:18:47'),('01jxcb2j9q8hjmzd8xbvxn3dtv','Section 11','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:17','2025-07-07 11:18:47'),('01jxcb2r0zksmvvnnybk37wsxn','Section 12','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:18','2025-07-07 11:18:47'),('01jxcb2s91vytdg8ftmycy85sk','Section 13','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:18','2025-07-07 11:18:47'),('01jxcb2tdbpyewppt8s8jy0rf6','Section 14','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:18','2025-07-07 11:18:48'),('01jxcb2vpv91wyrqehxmd95q6r','Section 15','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:18','2025-07-07 11:18:48'),('01jxcb2wx9mh7nztmm1e4cdvc1','Section 16','01js8m7d81q01x3cbwt3x5adq4','2025-06-10 15:15:18','2025-07-07 11:18:48'),('01jyqt8vkw0m7fbdsx48h8s9bk','Section 1','01js8m7d81q01x3cbwt3x5adq4','2025-06-27 12:28:05','2025-07-07 11:18:48'),('01jyqt8wetaey126f2awgwrdvq','Section 2','01js8m7d81q01x3cbwt3x5adq4','2025-06-27 12:28:05','2025-07-07 11:18:48'),('01jyqt8x8vzy94n4ssa4m1ywwb','Section 3','01js8m7d81q01x3cbwt3x5adq4','2025-06-27 12:28:05','2025-07-07 11:18:48'),('01jyqt8xwrxj9grzhs1xx45zzv','Section 4','01js8m7d81q01x3cbwt3x5adq4','2025-06-27 12:28:05','2025-07-07 11:18:48'),('01k62gw1cgj2fsy1h55qtv0dgh','Indoor','01k5zdetfhvptp7asm0txrpamm','2025-09-26 16:05:13','2025-10-27 16:37:14'),('01k7f2k0xmh7e1t718frpcjs37','Reservation','01k5zdetfhvptp7asm0txrpamm','2025-10-13 23:22:16','2025-10-27 16:37:14'),('01k80xq22177e3g8fqmqdj2zt2','Section 1','01k7jwjw3fxyrej1ys0h58apyj','2025-10-20 21:43:35','2025-11-05 23:12:53'),('01k88hx6r9e15w6h8ppv0614x4','Outdoor','01k5zdetfhvptp7asm0txrpamm','2025-10-23 20:53:37','2025-10-27 16:37:14'),('01k8fndwsnpx1g511p5r2e0r6q','Section 1','01k5wkg90ef5n1477gtvy0wkxt','2025-10-27 07:06:23','2025-10-27 08:21:49'),('01k8n7sqt70q3c8bghysfwj6g7','Section 1','01k7f3yxs813qr1egrcngn696j','2025-10-28 19:03:46','2025-10-28 19:03:46'),('01k8yra6j179dkj3xm4h8jm46p','Section 1','01k7jwky07pdzsm5r5mn85w0x3','2025-11-01 11:45:27','2025-11-01 11:45:27'),('01k99m5r2jvkxx9f5fke2a49kb','Section 1','01k93js4vz3j095g1e76csryqf','2025-11-05 17:04:54','2025-11-05 17:07:15'),('01k9a9573x6yez50wypy19pa6p','Futsal','01k7jwjw3fxyrej1ys0h58apyj','2025-11-05 23:12:53','2025-11-05 23:12:53'),('01k9c9xd61badxq6j8ebd109vd','AREA A','01k8m7f036xytb1m6tktmqn2e8','2025-11-06 18:03:21','2025-11-07 22:05:21'),('01k9c9xq32rd5yhvfh1zmgk4v4','AREA B','01k8m7f036xytb1m6tktmqn2e8','2025-11-06 18:03:21','2025-11-07 22:05:21');
/*!40000 ALTER TABLE `table_sections` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:50

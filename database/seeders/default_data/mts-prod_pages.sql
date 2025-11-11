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
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES ('01jtbq7yr2rbk6cz1xmm9syw9p','01js8m7d81q01x3cbwt3x5adq4','MENU','2025-05-03 18:41:22','2025-07-07 00:55:44'),('01jzhvz2n2nvpe7sz5gzf1w2mn','01jzhvz2mjdr9a303mfrmqxvra','MENU','2025-07-07 15:17:50','2025-07-07 15:00:39'),('01k5wkg90zzdg1nqg4zkfzdmpb','01k5wkg90ef5n1477gtvy0wkxt','Page 1','2025-09-24 08:55:46','2025-09-24 08:55:46'),('01k5wq2xxg0az82crdqrnwtn4g','01k5wkg90ef5n1477gtvy0wkxt','Page 2','2025-09-24 09:58:23','2025-09-24 09:58:23'),('01k5wq2yhe85ys11kveqkst0my','01k5wkg90ef5n1477gtvy0wkxt','Page 3','2025-09-24 09:58:24','2025-09-24 09:58:24'),('01k5wq2z3ytkh5wpvydmdkn0ft','01k5wkg90ef5n1477gtvy0wkxt','Page 4','2025-09-24 09:58:24','2025-09-24 09:58:24'),('01k5zdetfy7c3y3dk4fcn48jem','01k5zdetfhvptp7asm0txrpamm','ITEM','2025-09-25 11:07:50','2025-09-25 21:27:52'),('01k6cd4b41ctztcaycph6y78q5','01k6cd4b3gcjsmnwb67bj41hba','Page 1','2025-09-30 12:12:14','2025-09-30 12:12:14'),('01k7f3yxsp41vhvmdcpzt1kyq0','01k7f3yxs813qr1egrcngn696j','Page 1','2025-10-13 23:45:25','2025-10-13 23:45:25'),('01k7jwjw4erwc1eyq37r23p97r','01k7jwjw3fxyrej1ys0h58apyj','MENU','2025-10-15 10:53:28','2025-10-18 19:23:47'),('01k7jwky0k3fgb2sd0svjpmvqg','01k7jwky07pdzsm5r5mn85w0x3','SERVICES','2025-10-15 10:54:02','2025-11-02 23:37:13'),('01k85jcre01dypccmkrbj0nmge','01k85jcrdejnmwjkd5nmfjyw01','Page 1','2025-10-22 17:00:56','2025-10-22 17:00:56'),('01k85jwwm5qena68mpzyxcby9t','01k85jwwkrc8xyt2k1r57xt22s','Page 1','2025-10-22 17:09:44','2025-10-22 17:09:44'),('01k889renbtbjprmvcjfsqn3zz','01k5zdetfhvptp7asm0txrpamm','HOT ITEMS','2025-10-23 18:27:45','2025-10-23 18:32:44'),('01k8m7f03tpw7km9y0z12s6mjt','01k8m7f036xytb1m6tktmqn2e8','ITEM','2025-10-28 09:38:31','2025-11-07 21:06:25'),('01k93jp1mzsnaq5akvg4pry62m','01k93jp1kmetegmrg27wxrwyh3','ITEM ','2025-11-03 08:43:13','2025-11-03 10:15:47'),('01k93js4wdmf6w1c2qgf8j1xx1','01k93js4vz3j095g1e76csryqf','ITEM','2025-11-03 08:44:55','2025-11-03 11:14:37'),('01k9fdq1aem0ywy936rfdn5e7j','01k8m7f036xytb1m6tktmqn2e8','Page 2','2025-11-07 23:07:16','2025-11-07 23:07:16'),('01k9fdqv67ggx6mke3gkgmty90','01k8m7f036xytb1m6tktmqn2e8','Page 3','2025-11-07 23:07:42','2025-11-07 23:07:42'),('01k9rtkxspxj72ekwqae8knktk','01k9rtkxs81cvx2k39hvqnegxt','Page 1','2025-11-11 14:45:55','2025-11-11 14:45:55'),('01k9rtnatd331qrx0bnmz6mhxb','01k9rtnat24ftcf0apjy3kfskm','Page 1','2025-11-11 14:46:41','2025-11-11 14:46:41'),('01k9s2vgzpx39y0292a0bwx063','01k9s2vgz620p9gsm04zx8mb4m','Page 1','2025-11-11 17:09:53','2025-11-11 17:09:53');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:47

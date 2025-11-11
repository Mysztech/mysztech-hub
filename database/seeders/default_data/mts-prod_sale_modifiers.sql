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
-- Dumping data for table `sale_modifiers`
--

LOCK TABLES `sale_modifiers` WRITE;
/*!40000 ALTER TABLE `sale_modifiers` DISABLE KEYS */;
INSERT INTO `sale_modifiers` VALUES ('01k8fvrcfmhhjnrxd53khfn3pj','01k8fvrvg7cb4mved89txrk92g','01k65s6y6wtnpwk37fnq08qt26','2025-10-26 16:56:58','2025-10-26 16:56:58'),('01k8kx06jd3wzgwg4h9r5tkd7w','01k8kx0arc468xjf0kc39djpme','01k65s6y6wtnpwk37fnq08qt26','2025-10-28 06:35:41','2025-10-28 06:35:41'),('01k8yqnnq4r4ewd0x7hr2ksxce','01k8yqnr7faaqnjw63wfakajsq','01k65s6y6wtnpwk37fnq08qt26','2025-11-01 11:34:11','2025-11-01 11:34:11'),('01k9rh2ejq6vf9p5hst77pxwk5','01k9rh4my2pb0qgndzaq4wjf9e','01k9rgeztzsfky3bzm05wmgznn','2025-11-11 11:59:05','2025-11-11 11:59:05'),('01k9rr4fthkp8v26q7xh713hk9','01k9rr5mffc90cga1vk45r67w2','01k9kqhtwb0w3pk2jbtctq8n9p','2025-11-11 14:02:32','2025-11-11 14:02:32'),('01k9rr4fthnwt763682p82s9y3','01k9rr5mffc90cga1vk45r67w2','01k9kqhtwb0w3pk2jbtctq8n9p','2025-11-11 14:02:32','2025-11-11 14:02:32'),('01k9rr4fthq2zc12bc5th2mb7d','01k9rr5mffc90cga1vk45r67w2','01k9kqhtwb0w3pk2jbtctq8n9p','2025-11-11 14:02:32','2025-11-11 14:02:32'),('01k9rrdz6eehe0gtj7ctyt24hs','01k9rre3s3tsbg61r9jez995x2','01k9cremt2t8e48kqvrrfvqqd9','2025-11-11 14:07:43','2025-11-11 14:07:43'),('01k9rswmnm3aqx7qr8yh4eb8nd','01k9rta3e4cd2f53d1s5wb6mqh','01k9hnkg8pst5v82kq6s9wbhcs','2025-11-11 14:33:12','2025-11-11 14:33:12'),('01k9rxedw5cqyqsby7pevykzqp','01k9rxepkm60dydr0tw77cntvm','01jtbq8j8zg5t71xb6e9dw7vtj','2025-11-11 15:35:21','2025-11-11 15:35:21'),('01k9s4sgkmgtfepxqk02wgb2mg','01k9s4tm921nqmsy9vav5ttqtn','01k9rgeztzsfky3bzm05wmgznn','2025-11-11 17:43:44','2025-11-11 17:43:44');
/*!40000 ALTER TABLE `sale_modifiers` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:56

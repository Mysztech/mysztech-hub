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
-- Dumping data for table `cash_managements`
--

LOCK TABLES `cash_managements` WRITE;
/*!40000 ALTER TABLE `cash_managements` DISABLE KEYS */;
INSERT INTO `cash_managements` VALUES ('01k60hb7yf0gq3rt9nta6fzn3e','01k5zcb4vy51mqapzsk54w0r3p','01k60gpab8m4qx60gtgd2k8n2x',10,'','2025-09-25 21:35:02','2025-09-25 21:35:02','2'),('01k635e9rkwssnkzphjs45hqkn','01k5zdb04vc2e7yngznf968jm4','01k62mhxkfe5ftq9nmps78waz7',10,'','2025-09-26 22:04:42','2025-09-26 22:04:42','2'),('01k635fvj74yz686kh537vn61k','01k5zdb04vc2e7yngznf968jm4','01k62mhxkfe5ftq9nmps78waz7',5,'','2025-09-26 22:05:33','2025-09-26 22:05:33','1'),('01k6dh9dyp89cbd6jz5mx3k4h7','01k5zcb4vy51mqapzsk54w0r3p','01k6dh7f22afax15ydpda731gd',15,'BELI AIS','2025-09-30 22:44:10','2025-09-30 22:44:10','2'),('01k6dh9p0pj5rv5k6a9jfm43f5','01k5zcb4vy51mqapzsk54w0r3p','01k6dh7f22afax15ydpda731gd',5,'BAKI BELI AIS','2025-09-30 22:44:18','2025-09-30 22:44:18','1'),('01k6jsc5wcp8ghcd0eedn0zz8f','01k5zcb4vy51mqapzsk54w0r3p','01k6jjbr9qejxs2jq7xkc87bs3',10,'','2025-10-02 23:41:41','2025-10-02 23:41:41','2'),('01k6jshymhrk4a1wtj7501vphj','01k5zdb04vc2e7yngznf968jm4','01k6hhh6ay5m3beatce7mg4jb3',50,'','2025-10-02 23:44:50','2025-10-02 23:44:50','2'),('01k6jspdwbhgvrr096ma6jetkq','01k5zdb04vc2e7yngznf968jm4','01k6jsm1de2wewe9afb79hd56f',5,'','2025-10-02 23:47:17','2025-10-02 23:47:17','1'),('01k6n14g8m493rmpa934ea8qf5','01k5zdb04vc2e7yngznf968jm4','01k6n12q47dygt4wxwj6gttrth',50,'BELI BUNGA','2025-10-03 20:35:47','2025-10-03 20:35:47','2'),('01k6n15ghx9jz4drdndwpd7cba','01k5zdb04vc2e7yngznf968jm4','01k6n12q47dygt4wxwj6gttrth',5,'BAKI BELI BNGA','2025-10-03 20:36:20','2025-10-03 20:36:20','1'),('01k7pzpwwa3xqqr8qbpz0xae5k','01k71k83gn0tfzsm170wnbdvhy','01k73b8g5qk406ct5mq572enz9',10,'','2025-10-17 01:05:03','2025-10-17 01:05:03','2'),('01k7pzq1afx9j4eywhevjs6scd','01k71k83gn0tfzsm170wnbdvhy','01k73b8g5qk406ct5mq572enz9',2,'','2025-10-17 01:05:07','2025-10-17 01:05:07','1'),('01k8d6w0mx3emv4f75ftkm3qgg','01k7jn5vpxp279efk315826a08','01k8d6vm4nykp67abb0hvw0202',2500,'','2025-10-25 16:13:28','2025-10-25 16:13:28','1'),('01k92kjzk5yq4ghtfqek3eg3ys','01k92kd1aqwxv6njgb6ewzwbaj','01k92kdjsfp90wtrdsn14kb2wr',50,'BUY PLASTIC FOR SHOP','2025-11-02 23:39:47','2025-11-02 23:39:47','2'),('01k92kk7f5bmn38te0tgremraq','01k92kd1aqwxv6njgb6ewzwbaj','01k92kdjsfp90wtrdsn14kb2wr',20,'BALANCE','2025-11-02 23:39:55','2025-11-02 23:39:55','1');
/*!40000 ALTER TABLE `cash_managements` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:50:13

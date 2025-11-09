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
-- Dumping data for table `variant_options`
--

LOCK TABLES variant_options WRITE;
INSERT INTO variant_options VALUES ('01jtbq8grkcdx5t3dtq6s80c04','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Large / Strawberry',10.00,9.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8gvfwjq3b9myba98kkj1','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Medium / Strawberry',9.00,8.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8gwwyajgbnjdcnv23x7b','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Small / Strawberry',8.00,7.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8gy7y3t5be3srrgpvnbp','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Large / Chocolate',10.00,9.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8gzmtr8pcskwhq5vd8m7','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Medium / Chocolate',9.00,8.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8h14f3g9hcqc2hf00vk1','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Small / Chocolate',8.00,7.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8h2gxhy41msnxh82pc2e','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Large / Vanilla',11.00,9.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8h3wc0663jjfhvjh87ga','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Medium / Vanilla',10.00,8.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jtbq8h65pbv93qysg860ypjb','01jtbq8gnwr8c416kctr1b32ag',NULL,NULL,'Small / Vanilla',9.00,7.00,NULL,'2025-05-03 18:41:41','2025-05-03 18:41:41'),('01jzga5xab4brz4w51sq8cyyqf','01jzga5xa44a58z6w9v9f1k3yt',NULL,NULL,'S',5.00,NULL,1,'2025-07-07 00:47:45','2025-07-07 00:47:45'),('01jzga5xaezbyhhqx5mvhxeg5a','01jzga5xa44a58z6w9v9f1k3yt',NULL,NULL,'M',10.00,NULL,2,'2025-07-07 00:47:45','2025-07-07 00:47:45'),('01jzga5xaf166yxgc2cgtczn5c','01jzga5xa44a58z6w9v9f1k3yt',NULL,NULL,'L',20.00,NULL,3,'2025-07-07 00:47:45','2025-07-07 00:47:45'),('01k6jtgkdcperky5sr33cs44xv','01k6jtgkd4gcbh5yjtprcey6sm',NULL,NULL,'S',20.00,NULL,1,'2025-10-03 00:01:34','2025-10-03 00:01:34'),('01k6jtgkdhhy7gfrsv8f7vx596','01k6jtgkd4gcbh5yjtprcey6sm',NULL,NULL,'M',40.00,NULL,2,'2025-10-03 00:01:34','2025-10-03 00:01:34'),('01k6jtgkdm546e3b97cpb3j8va','01k6jtgkd4gcbh5yjtprcey6sm',NULL,NULL,'L',60.00,NULL,3,'2025-10-03 00:01:34','2025-10-03 00:01:34'),('01k8mds6d3738zzvfrhk867h54','01k8mds6ctgvqgqmpehdgft0wc',NULL,NULL,'XL',NULL,NULL,1,'2025-10-28 11:28:57','2025-10-28 11:28:57'),('01k8mds6d6a5x73sqmv8h38mvn','01k8mds6ctgvqgqmpehdgft0wc',NULL,NULL,'L',NULL,NULL,2,'2025-10-28 11:28:57','2025-10-28 11:28:57'),('01k8mds6d982t68d28scw2rzgk','01k8mds6ctgvqgqmpehdgft0wc',NULL,NULL,'M',NULL,NULL,3,'2025-10-28 11:28:57','2025-10-28 11:28:57'),('01k8mds6dcpj1gaq8w96d330gk','01k8mds6ctgvqgqmpehdgft0wc',NULL,NULL,'S',NULL,NULL,4,'2025-10-28 11:28:57','2025-10-28 11:28:57'),('01k93vkcj7023x521scaw996bv','01k93vkchzc0y1td4ws68dnq6z',NULL,NULL,'Chicken Chop',NULL,NULL,1,'2025-11-03 11:19:03','2025-11-03 11:19:03'),('01k93vkcjafxqfq3xyxc61p3hy','01k93vkchzc0y1td4ws68dnq6z',NULL,NULL,'Lamb Chop',NULL,NULL,2,'2025-11-03 11:19:03','2025-11-03 11:19:03');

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
-- Dumping data for table `department_printers`
--

LOCK TABLES `department_printers` WRITE;
/*!40000 ALTER TABLE `department_printers` DISABLE KEYS */;
INSERT INTO `department_printers` VALUES ('01jtjnhfwf1c5gc0sg7gegvjkv','KITCHEN',NULL,'01jtbq7vgr2qf0dhk4gsswt750','2025-05-06 11:26:19','2025-11-01 12:42:53'),('01jtt3622ygbyfdgt5804by5tx','MINUMAN',NULL,'01jtbq7vgr2qf0dhk4gsswt750','2025-05-09 08:39:25','2025-11-01 12:42:53'),('01jyazptqcbd871mvmc9p0x4c5','WESTERN','[\"01jtbq8aqp2xkkjw33wcjpvyca\"]','01jtbq7vgr2qf0dhk4gsswt750','2025-06-22 12:52:51','2025-06-22 12:52:51'),('01k6c7wdx47rcwzbj6djyxa2hq','Barang Komputer','[\"01k5wpgpfr1bt51w78j5kxg56z\"]','01jtbq7vgr2qf0dhk4gsswt750','2025-09-30 10:40:32','2025-09-30 10:40:32'),('01k6jw3mcjy7a06de3jrer4ybm','Docket A','[\"01k5zdajkb3yea3eekmz03b5rg\",\"01k5zdb4mqa6dkxs0yxq4e965m\",\"01k5zdbfvw6qbd5pk12a32jpz8\",\"01k5zdc2kw2a8qrnx09a6wxynd\",\"01k5zdd0kgkgbtahe8xtzkty36\",\"01k5zde35jyjt18vw596x7secf\",\"01k5zdeksdv8pn8k0gath46gsa\",\"01k5zdf34wmvavqqn5pvjadve5\",\"01k5zdftvharg7bdg281cs7m5t\",\"01k5zdhkgz2z6abb52nv1ftnfn\",\"01k5zdgc3rkt43w0bp4ck2zbm6\",\"01k6jts7rfe5zyb0cawrkwr31b\"]','01k5zcb4jqbaveb509fanbyr8d','2025-10-03 00:29:26','2025-10-03 00:29:26'),('01k6jw4qxm09m4xqqmpqw4s3b4','Docket B','[\"01k5zdjg7qtmyw948zvkqnrq93\"]','01k5zcb4jqbaveb509fanbyr8d','2025-10-03 00:30:03','2025-10-03 00:30:03'),('01k9c6pr7ej7snp01gy36k87hp','BEVERAGES','[\"01k8m8930781je55egjhn9adec\",\"01k8m89erak57sz1myd2qg05f7\",\"01k8mhbn48ypyy1jek47qjckyj\"]','01k8m6b6txegebyyye10wtajhd','2025-11-06 17:07:03','2025-11-07 21:27:18'),('01k9c6pzbmrpwt5xggahzsgqjf','KITCHEN','[\"01k8m8a85fsdjsyr81tbqpyt25\",\"01k8m8ap4w45gn0k3rydpq743n\",\"01k8m8b7by9km1dem51n4cew10\",\"01k8m8dmab5kp6hqzv4mwbgn89\",\"01k8m8ecyvdjza5gp136f6swsp\",\"01k8m8espqan6ahj5m1dh9zh8m\",\"01k8m8fwethc2c62nrcn6xnvvs\",\"01k8m8gyczjc2ch0mchend278v\",\"01k8m8hkt84sp7x3fp23j0q706\",\"01k8m8jasdmp2b3eeknkjkgf43\",\"01k8m8kk1t99nrnk7dq3khvpea\",\"01k8m8n5a9n7dwqkh7wv50sajp\",\"01k9qakpq260neeparqf506wdn\"]','01k8m6b6txegebyyye10wtajhd','2025-11-06 17:07:10','2025-11-11 15:17:59'),('01k9dyxe1zyqvq8pjern1gdc4t','Only For Office','[\"01k9dyy1evy0q1dgccvdmtgzzy\"]','01k8m6b6txegebyyye10wtajhd','2025-11-07 09:29:22','2025-11-07 10:12:26');
/*!40000 ALTER TABLE `department_printers` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:50:14

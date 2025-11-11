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
-- Dumping data for table `outlets`
--

LOCK TABLES `outlets` WRITE;
/*!40000 ALTER TABLE `outlets` DISABLE KEYS */;
INSERT INTO `outlets` VALUES ('01js8m7d81q01x3cbwt3x5adq4','Subang Permai','525 Johns Station Apt. 466\nSouth Verniceton, AZ 92110-4762','26670','+1.586.680.3456','Depan AITO Firework','01jtbq7vgr2qf0dhk4gsswt750',0,2,87,12,3321,'2025-05-04 02:41:22','2025-09-24 18:46:25'),('01jzhvz2mjdr9a303mfrmqxvra','RESTORAN NASI KANDAR AR RASHID','23, Jln Puteri 3A/1, Bandar Bukit Mahkota, Kajang, Selangor','43000','0178564789',NULL,'01jtbq7vgr2qf0dhk4gsswt750',1,12,87,23,3409,'2025-07-07 23:17:50','2025-09-25 07:45:54'),('01k5wkg90ef5n1477gtvy0wkxt','Cafe Mahiranss','NO. 120-2\nJalan Setia Gemilang BJ/U13 BJ','401704','0132654896','123123wd','01jtbq7vgr2qf0dhk4gsswt750',1,204,87,11,3312,'2025-10-02 16:55:46','2025-11-11 17:28:39'),('01k5zdetfhvptp7asm0txrpamm','Mysz Co. Restaurant','21-1, Enigma Square, Jalan Puteri 3/3A, Bdr Puteri Bangi','43000','0193740685',NULL,'01k5zcb4jqbaveb509fanbyr8d',1,68,87,23,3409,'2025-09-25 11:07:50','2025-11-01 11:34:14'),('01k6cd4b3gcjsmnwb67bj41hba','Sri Tanjong Bookstore Branch','29, Jalan Tengku Ampuan Zabedah F9/F','46000','01135482673',NULL,'01jtbq7vgr2qf0dhk4gsswt750',1,2,87,23,3407,'2025-10-01 04:12:14','2025-10-01 04:18:25'),('01k7f3yxs813qr1egrcngn696j','Aya Tomyam','PRA3504, Palmyra Residence','43000','0109269473',NULL,'01k5zcb4jqbaveb509fanbyr8d',1,3,87,23,3409,'2025-10-13 23:45:25','2025-10-28 19:01:32'),('01k7jwjw3fxyrej1ys0h58apyj','MI2U CAFÉ','No. 1, Jalan Imbi','55100','0179658724',NULL,'01k7jn5vb96dybj8a14gwfyake',1,40,87,13,3330,'2025-10-15 10:53:28','2025-11-08 21:04:33'),('01k7jwky07pdzsm5r5mn85w0x3','MI2U BARBER','No. 1, Jalan Imbi','55100','0179658724',NULL,'01k7jn5vb96dybj8a14gwfyake',1,4,87,13,3330,'2025-10-15 10:54:02','2025-11-02 23:39:09'),('01k85jcrdejnmwjkd5nmfjyw01','WARUNG CHE BUNGA','No 6 Medan Selera Kampung Melayu \nSungai Buloh \n47000 Selangor','47000','0123482274',NULL,'01k85hnpk57qq94ybwazv0h0ca',1,3,87,23,3404,'2025-10-22 17:00:56','2025-10-23 17:04:05'),('01k85jwwkrc8xyt2k1r57xt22s','WARUNG CHE BUNGA','No 6 Medan Selera Kampung Melayu \nSungai Buloh \n47000 Selangor','47000','0123482274',NULL,'01k85j3t2427e5egfq63gs303x',1,2,87,23,3404,'2025-10-22 17:09:44','2025-10-23 15:38:01'),('01k8m7f036xytb1m6tktmqn2e8','AL SHAFA CORNER','8-1, Jalan Tasik Prima 5/1, \nPrima Biz Hub, \nTaman Tasik Prima Puchong, \n47150 Puchong','47150','0132543991',NULL,'01k8m6b6txegebyyye10wtajhd',1,9,87,23,3404,'2025-10-28 09:38:31','2025-11-11 17:44:21'),('01k93jp1kmetegmrg27wxrwyh3','MI2U BUTIK','1, Jln Imbi, Bukit Bintang, \n55100 Kuala Lumpur, \nWilayah Persekutuan Kuala Lumpur','55100','0125689457',NULL,'01k7jn5vb96dybj8a14gwfyake',1,2,87,13,3330,'2025-11-03 08:43:13','2025-11-03 13:03:58'),('01k93js4vz3j095g1e76csryqf','MI2U MART','1, Jln Imbi, Bukit Bintang, \n55100 Kuala Lumpur, \nWilayah Persekutuan Kuala Lumpur\n','55100','0135687952',NULL,'01k7jn5vb96dybj8a14gwfyake',1,22,87,13,3330,'2025-11-03 08:44:55','2025-11-10 14:59:53'),('01k9rtkxs81cvx2k39hvqnegxt','Levi Whitaker','Iure odio laborum N','1','1334488953','Dignissimos eiusmod ','01jtbq7vgr2qf0dhk4gsswt750',1,1,87,12,3323,'2025-11-11 14:45:55','2025-11-11 14:45:55'),('01k9rtnat24ftcf0apjy3kfskm','Damian Moss','Sit odio nostrum sed','91','18147829','Nobis dicta culpa e','01jtbq7vgr2qf0dhk4gsswt750',1,1,87,12,3321,'2025-11-11 14:46:41','2025-11-11 14:46:41'),('01k9s2vgz620p9gsm04zx8mb4m','Gannon Barlow','Ea provident ut min','11','19041062896','Obcaecati enim animi','01jtbq7vgr2qf0dhk4gsswt750',1,1,87,11,3312,'2025-11-11 17:09:53','2025-11-11 17:09:53');
/*!40000 ALTER TABLE `outlets` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:57

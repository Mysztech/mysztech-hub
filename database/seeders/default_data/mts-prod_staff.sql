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
-- Dumping data for table `staff`
--

LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES ('01jtbq7w9vgsm6nenn04cw14gs','123456',1,'01jtbq7vgr2qf0dhk4gsswt750','01k9s3vm475dp9v1araf8z26ne','2025-05-11 02:41:20','2025-11-11 17:27:25','01jtbq7vtq47cqd863jk5eyvek'),('01jv1c927t3ja605g0acj593ef','333333',5,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-05-16 12:33:02','2025-10-08 12:40:38','01jwkq3nhmkr9qjhn1137mv9pr'),('01jx1gr1sk9gmddw0f7fts7phj','654321',10,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-06-07 10:22:31','2025-09-25 08:53:16','01jwkq3nhmkr9qjhn1137mv9pr'),('01jx1k11ce0nj7wmrq6cdr1w0e','111111',11,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-06-07 11:02:22','2025-11-06 11:07:54','01jwkq3nhmkr9qjhn1137mv9pr'),('01jy0fmzt0gj8dn65kn8px7t68','222222',12,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-06-19 10:59:49','2025-09-25 23:16:07','01jwkq3nhmkr9qjhn1137mv9pr'),('01jygrmmcdpd6x91xg5dff1qeq','000000',13,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-06-25 18:44:46','2025-09-25 20:38:06','01jwkq3nhmkr9qjhn1137mv9pr'),('01jygtsxbn5gh7x2t1p761c0b6','060606',15,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-06-25 19:22:36','2025-07-05 12:23:04','01jwkq3nhmkr9qjhn1137mv9pr'),('01jz9w6qbb37gzssa8msrnrt07','001100',16,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-07-14 04:48:05','2025-11-06 21:27:34','01jwkq3nhmkr9qjhn1137mv9pr'),('01jzb5aq2x6esrydcbw4pr7s70','250795',17,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-07-06 00:46:47','2025-07-06 00:48:07','01jzb5c8nfmy81dgjjtxnh5neb'),('01jzm4tk600yysd8h241g1c893','020022',18,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-07-09 12:31:09','2025-10-08 12:40:19','01jwkq3nhmkr9qjhn1137mv9pr'),('01k5wkf8vnw8yn0tvr6836zhd7','101010',19,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-10-09 08:55:13','2025-10-11 10:42:45','01jwkq3nhmkr9qjhn1137mv9pr'),('01k5zcb4vy51mqapzsk54w0r3p','111111',22,'01k5zcb4jqbaveb509fanbyr8d','01k7y6eqvvddzz77gm3fy07v40','2025-09-25 18:48:21','2025-10-22 11:46:42','01k5zcb4vq5mybse9dahv8mg5z'),('01k5zdb04vc2e7yngznf968jm4','555555',23,'01k5zcb4jqbaveb509fanbyr8d',NULL,'2025-09-25 11:05:45','2025-10-13 22:46:01','01k5zd5tws3xf4tmdf9tkng3gp'),('01k60r6984kgx5v58anz9tpmt8','959595',24,'01k5zcb4jqbaveb509fanbyr8d','01k8j0a6r8peptpvm24nn25wax','2025-09-25 23:34:39','2025-10-27 13:04:01','01k5zd6srkpg019t47q3btj556'),('01k639zbcmp30e4h25cm2tjs6k','202020',25,'01k5zcb4jqbaveb509fanbyr8d',NULL,'2025-09-26 23:23:55','2025-10-26 18:13:11','01k5zd4b5m0mqvksfmydtx98m1'),('01k69xp836ke2b921aznxyc3a2','000111',26,'01k5zcb4jqbaveb509fanbyr8d','01k8w4ay677p5cb9rmqygakg11','2025-10-05 13:03:55','2025-10-31 11:19:56','01k5zcb4vq5mybse9dahv8mg5z'),('01k6cd81yffpapn5n0xfr4sr6f','787878',27,'01jtbq7vgr2qf0dhk4gsswt750',NULL,'2025-10-01 12:14:16','2025-10-08 12:41:10','01jwkq3nhmkr9qjhn1137mv9pr'),('01k71jq5d6yff6keh939kqwtxt','111000',29,'01k5zcb4jqbaveb509fanbyr8d','01k8w4ay677p5cb9rmqygakg11','2025-10-15 09:33:57','2025-10-31 11:17:48','01k5zd6srkpg019t47q3btj556'),('01k71k83gn0tfzsm170wnbdvhy','777777',30,'01k5zcb4jqbaveb509fanbyr8d',NULL,'2025-10-08 17:43:12','2025-11-06 09:01:01','01k5zd4b5m0mqvksfmydtx98m1'),('01k73xqjzbpney21q6e1cgdm7y','999999',31,'01k5zcb4jqbaveb509fanbyr8d','01k8t7c5h8rnj0vq850k4nbpdc','2025-10-09 15:24:54','2025-10-30 17:32:25','01k5zd4b5m0mqvksfmydtx98m1'),('01k775cjdq5395y2e5651nfc43','050505',32,'01k5zcb4jqbaveb509fanbyr8d','01k775dapt2ktwyk03zzc0hqkv','2025-10-10 21:36:25','2025-10-11 21:19:42','01k5zd6srkpg019t47q3btj556'),('01k7f0c990f3ac84te9cmdqc49','707070',33,'01k5zcb4jqbaveb509fanbyr8d',NULL,'2025-10-13 22:42:48','2025-10-13 22:42:48','01k5zd4b5m0mqvksfmydtx98m1'),('01k7jn5vpxp279efk315826a08','100001',34,'01k7jn5vb96dybj8a14gwfyake','01k9e4d25vey9dkpee42124e5q','2025-10-15 08:44:01','2025-11-08 21:22:47','01k7jn5vme2dxwhv9qrv9fh77x'),('01k80xd93612tezz7rt8fg1pmc','737373',35,'01k7jn5vb96dybj8a14gwfyake',NULL,'2025-10-20 21:37:15','2025-10-21 15:56:35','01k80x2rycfe938x9kjc5yztzq'),('01k85hnpvy630wfjx1vqj48yxv','100001',36,'01k85hnpk57qq94ybwazv0h0ca','01k884v0b8pvzp38q4860f17rr','2025-10-22 16:48:20','2025-10-23 17:01:46','01k85hnpvs6fz8j7jmv7qghz65'),('01k85j3ta411mrctfpz0r5cy3q','100001',37,'01k85j3t2427e5egfq63gs303x','01k87z84dtqbajb4s4zexyhcj0','2025-10-22 16:56:03','2025-10-23 16:07:52','01k85j3ta29a08ndw1fqvac1bw'),('01k8jc0xwjhpv4jd43qabcm3c2','393939',48,'01k5zcb4jqbaveb509fanbyr8d','01k8jc3cmra7qyyjczvwad4ykz','2025-10-27 16:19:44','2025-10-27 19:13:57','01k5zd4b5m0mqvksfmydtx98m1'),('01k8m6b73bm1zh2g7xn1gt06eh','141414',50,'01k8m6b6txegebyyye10wtajhd',NULL,'2025-10-28 09:18:59','2025-11-11 14:53:34','01k8m6b734wdsfdgc8wbsnjq30'),('01k8n78pgfy7vhryn2k4rqrx6z','171717',51,'01k5zcb4jqbaveb509fanbyr8d','01k8n79eett3b837bpqrkk0rjv','2025-10-28 18:54:19','2025-10-28 19:02:07','01k5zd4b5m0mqvksfmydtx98m1'),('01k92kd1aqwxv6njgb6ewzwbaj','696969',52,'01k7jn5vb96dybj8a14gwfyake','01k9f5tjpwf47wmg24vvvbyy9s','2025-11-02 23:36:32','2025-11-07 20:49:23','01k80x2rycfe938x9kjc5yztzq'),('01k93vqsvmtkztw4z52xk9dkt5','474747',54,'01k7jn5vb96dybj8a14gwfyake','01k9p8sywymqd5mgv9pgsfwh5j','2025-11-03 11:21:28','2025-11-10 15:14:48','01k80x2rycfe938x9kjc5yztzq'),('01k99gzb4re945edse1pg9m952','638888',55,'01k7jn5vb96dybj8a14gwfyake','01k99hf4vfwgragvztftxqvva4','2025-11-05 16:08:47','2025-11-05 17:47:26','01k7jn5vme2dxwhv9qrv9fh77x'),('01k9c7yn2k6yep8pqjtvn234rz','232323',56,'01k8m6b6txegebyyye10wtajhd','01k9rr3yrjszk8f0895mphy627','2025-11-06 17:28:51','2025-11-11 14:02:15','01k9c7ga64psvbz56p44kn4kq7'),('01k9cm60waga539qtvznxwb1wa','909090',59,'01k8m6b6txegebyyye10wtajhd',NULL,'2025-11-06 21:02:35','2025-11-10 16:47:31','01k8m6b734wdsfdgc8wbsnjq30'),('01k9cpe4apjhr6rnx81hq960em','808080',60,'01k8m6b6txegebyyye10wtajhd',NULL,'2025-11-06 21:41:58','2025-11-06 21:41:58','01k9c7h45f4qq838gr46fktykm'),('01k9dzcfe3r5emqaqn4c75h81f','121212',61,'01k8m6b6txegebyyye10wtajhd',NULL,'2025-11-07 09:37:35','2025-11-07 21:34:43','01k9c7h45f4qq838gr46fktykm'),('01k9fd6h2s2rxmpj0xz7eqjsc6','252525',62,'01k8m6b6txegebyyye10wtajhd',NULL,'2025-11-07 22:58:15','2025-11-07 23:00:46','01k9fd36bx636gj871t1jtq8vj'),('01k9rshms723v7g5gsxtpxxq5r','989898',63,'01k8m6b6txegebyyye10wtajhd','01k9s4pmxx9venxgqhwrdd5rhv','2025-11-11 14:27:12','2025-11-11 17:42:10','01k9c7h45f4qq838gr46fktykm'),('01k9rsmkh3ctsnz3x1akfhzpcx','898989',64,'01k8m6b6txegebyyye10wtajhd','01k9rt7gyn7bfbnnkmvgtvykz2','2025-11-11 14:28:49','2025-11-11 14:41:50','01k9c7h45f4qq838gr46fktykm'),('01k9rvtjwgmny6eqnrmfb2yex2','363636',66,'01k8m6b6txegebyyye10wtajhd',NULL,'2025-11-11 15:07:02','2025-11-11 15:07:02','01k9rt02mm4mnjg9r57yz4gndy');
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:10

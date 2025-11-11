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
-- Dumping data for table `pos_devices`
--

LOCK TABLES `pos_devices` WRITE;
/*!40000 ALTER TABLE `pos_devices` DISABLE KEYS */;
INSERT INTO `pos_devices` VALUES ('01JTBQ8NJK4GYX6XRVGZ3MFGTG','01js8m7d81q01x3cbwt3x5adq4','POS Device for Subang Permai','001',1,1,'2025-05-04 10:41:46','2025-06-23 20:42:07'),('01jx0dn4bdfz7b5m5fq9e556h2','01js8m7d81q01x3cbwt3x5adq4','Subang Mysztech','003',1,1,'2025-06-06 00:09:15','2025-07-01 19:12:57'),('01jx1k1r5b0dznzfwnsv1aby1x','01js8m7d81q01x3cbwt3x5adq4','Waiter David','004',1,1,'2025-06-06 11:02:46','2025-06-23 20:42:03'),('01jx9fskjfyexptyhbpkc33zzr','01js8m7d81q01x3cbwt3x5adq4','IMIN MD','011',1,1,'2025-06-09 12:39:49','2025-07-07 15:14:55'),('01jxmeb6fkva3dvcsq585t8zb7','01js8m7d81q01x3cbwt3x5adq4','Waiter Pos','1001',1,1,'2025-06-13 18:46:07','2025-06-24 17:44:42'),('01jy0fksdqb407spbajd6gmtbv','01js8m7d81q01x3cbwt3x5adq4','PC IJAT','123',2,1,'2025-06-20 02:59:10','2025-10-29 00:00:46'),('01jye1bnnqaphcwgcnkjwpsm9d','01js8m7d81q01x3cbwt3x5adq4','Emulator Mac','015',8,1,'2025-06-23 17:19:26','2025-07-08 13:35:51'),('01jygrnmk7n4gvtt0d691gw1rc','01js8m7d81q01x3cbwt3x5adq4','tab malik','056',28,1,'2025-06-24 18:45:19','2025-11-05 16:44:27'),('01jzhwarfkcmq6tbxh1v8f63t9','01jzhvz2mjdr9a303mfrmqxvra','MAIN POS RESTORAN ','1004',1,1,'2025-07-07 15:24:13','2025-09-24 11:51:31'),('01jzhwb8jv4zn1438y19bxhx03','01jzhvz2mjdr9a303mfrmqxvra','1005 MTS ADMIN','1006',4,0,'2025-07-07 15:24:29','2025-09-25 15:36:42'),('01k5wkk8v9te6289306jf2kgvq','01k5wkg90ef5n1477gtvy0wkxt','MD Emulator 10 inchi ','EMU',8,0,'2025-09-24 08:57:24','2025-11-06 11:07:55'),('01k5wkktkb3nhgs11vkyn6p00w','01k5wkg90ef5n1477gtvy0wkxt','MD IMIN ','IMIN',17,0,'2025-09-26 08:57:42','2025-11-06 20:59:12'),('01k5x5xjtmckgr1f0qpwj5nvec','01jzhvz2mjdr9a303mfrmqxvra','Swan 2 Showroo.','019',5,0,'2025-09-24 14:17:36','2025-10-27 12:02:24'),('01k5zdnc347c6d5eap0cvgqcz1','01k5zdetfhvptp7asm0txrpamm','Main Pos','0001',63,1,'2025-09-25 11:11:25','2025-10-22 11:46:42'),('01k5zdp2ykh68fdvha5mdr5ar0','01k5zdetfhvptp7asm0txrpamm','Pos A','0002',2,1,'2025-09-25 11:11:48','2025-10-04 10:53:48'),('01k5zdppjn3mvksmsyrpx23bzw','01k5zdetfhvptp7asm0txrpamm','Pos B','0003',15,1,'2025-09-25 11:12:08','2025-11-05 15:26:06'),('01k5zdqbkxe0zcb36semtq5r6t','01k5zdetfhvptp7asm0txrpamm','Waiter','0004',6,0,'2025-09-25 11:12:30','2025-11-05 10:37:30'),('01k6213jsvkcv9rp0kyn9h3tec','01k5wkg90ef5n1477gtvy0wkxt','Pixel Fold','PXLL',60,1,'2025-10-19 03:29:42','2025-10-26 21:05:41'),('01k639w4d14c8ym7m2mhg8qxw3','01k5zdetfhvptp7asm0txrpamm','Pos C','0005',17,1,'2025-09-26 23:22:10','2025-10-11 21:19:42'),('01k69xsdfa0myyq2qaymvzn8q2','01k5zdetfhvptp7asm0txrpamm','IMIN MD','0006',5,1,'2025-10-01 13:05:39','2025-10-09 15:42:03'),('01k6b0t78xqbhz6nbpw9dn1rry','01k5zdetfhvptp7asm0txrpamm','S23 Ultra Pos','0007',1,1,'2025-09-29 23:17:45','2025-10-17 11:27:42'),('01k6cd6j7ckjfw8dce3gkrsgj1','01k6cd4b3gcjsmnwb67bj41hba','POS 1 - Sri Tanjung Bookstore','STB',2,1,'2025-09-30 12:13:27','2025-09-30 12:59:39'),('01k6djy0twse08r3xpe0877ba6','01k5zdetfhvptp7asm0txrpamm','Pos Wan','201',16,1,'2025-09-30 23:12:53','2025-10-09 14:12:52'),('01k70v7w9pbbrx572mqvh7jkft','01k5zdetfhvptp7asm0txrpamm','Pos G','001',18,1,'2025-10-08 10:43:39','2025-10-30 17:31:55'),('01k70yk03rkzatzjgcbxx5em0a','01k5zdetfhvptp7asm0txrpamm','Pixel Fold ','PXL',3,1,'2025-10-19 19:42:09','2025-10-30 11:20:20'),('01k7624t9pnww87s78s05783km','01k5wkg90ef5n1477gtvy0wkxt','Pixel Tablet','PXLTAB',19,1,'2025-11-01 19:20:31','2025-11-11 17:28:38'),('01k7jwqf5fpv47p39m12b0j3rm','01k7jwjw3fxyrej1ys0h58apyj','MAIN POS CAFÉ','001',1,1,'2025-10-15 10:55:58','2025-10-25 16:16:25'),('01k7jwqwp47zn9p13s6rza7fqt','01k7jwjw3fxyrej1ys0h58apyj','1001-MTS ADMIN','002',12,1,'2025-10-15 10:56:12','2025-11-08 21:22:47'),('01k7jwrfw3qd9k7g5rgjzwd6jt','01k7jwky07pdzsm5r5mn85w0x3','MAIN POS BARBER','003',2,0,'2025-10-15 10:56:32','2025-11-02 23:40:55'),('01k7jwrvb2kny7szpvctbx7ndp','01k7jwky07pdzsm5r5mn85w0x3','1002-MTS ADMIN','004',3,1,'2025-10-15 10:56:43','2025-11-01 14:57:17'),('01k85jhz5s5q0hf9sjcq8cc8m1','01k85jcrdejnmwjkd5nmfjyw01','MAIN POS','004',3,1,'2025-10-22 17:03:46','2025-10-23 17:04:04'),('01k85jj9vtkcf1ad3vaz85p81y','01k85jcrdejnmwjkd5nmfjyw01','1003-MTS ADMIN','005',1,0,'2025-10-22 17:03:57','2025-10-22 17:03:57'),('01k85k309hc8knf98068ac5tfm','01k85jwwkrc8xyt2k1r57xt22s','MAIN POS','006',1,1,'2025-10-22 17:13:05','2025-10-23 16:07:52'),('01k85k3m63chjbtg9y6vytxyay','01k85jwwkrc8xyt2k1r57xt22s','1004-MTS ADMIN','007',1,0,'2025-10-22 17:13:25','2025-10-22 17:13:25'),('01k8hxexr5fd8xjs94pydhnh10','01k7f3yxs813qr1egrcngn696j','Tomyam Pos','005',3,1,'2025-10-27 12:05:14','2025-10-28 19:02:07'),('01k8jc001dpsrdpb1w4v0zzpr6','01k5zdetfhvptp7asm0txrpamm','Swan 8GB','006',1,1,'2025-10-27 16:19:14','2025-10-27 19:13:57'),('01k8m7kbrb404qyy33ptz8xbs7','01k8m7f036xytb1m6tktmqn2e8','MAIN POS','008',27,1,'2025-10-28 09:40:54','2025-11-11 14:04:16'),('01k8m7kns3wdbhb3b3ya4vhmcd','01k8m7f036xytb1m6tktmqn2e8','1005-MTS ADMIN','009',1,0,'2025-10-28 09:41:04','2025-11-09 21:40:42'),('01k8qjbwymsgpjptzgdvv8svh9','01k5zdetfhvptp7asm0txrpamm','Pixel Tab Emulator Mac','PXLTAB',2,0,'2025-10-29 16:46:47','2025-11-06 09:01:01'),('01k8w3b1t8ggp9w3cefqp5wfdt','01k5zdetfhvptp7asm0txrpamm','Pixel Tab Lenovo','PXLTABLNV',2,1,'2025-10-31 11:00:23','2025-10-31 11:25:52'),('01k93kb4zrbxhbb2mpjfqccsgr','01k93jp1kmetegmrg27wxrwyh3','MAIN POS BUTIK','005',1,0,'2025-11-03 08:54:44','2025-11-03 11:17:12'),('01k93kd463ckftrzptp7v9zey0','01k93jp1kmetegmrg27wxrwyh3','1006-MTS ADMIN','006',2,0,'2025-11-03 08:55:49','2025-11-05 14:31:39'),('01k93kdnwewh0xth9r1gysm683','01k93js4vz3j095g1e76csryqf','MAIN POS MART','007',1,0,'2025-11-03 08:56:07','2025-11-03 11:25:55'),('01k93kdw68kyygyrcv04d13eh4','01k93js4vz3j095g1e76csryqf','1007-MTS ADMIN','008',145,1,'2025-11-03 08:56:14','2025-11-10 15:14:49'),('01k99hbmcxg4xqnzw36jj2p5jx','01k7jwjw3fxyrej1ys0h58apyj','Nevin Demo Pos','500',2,1,'2025-11-05 16:15:30','2025-11-05 17:47:26'),('01k99y9b6tsq70xq7qs3dqfdme','01k7jwjw3fxyrej1ys0h58apyj','MI2U Waiter','600',11,1,'2025-11-05 20:01:26','2025-11-07 20:49:06'),('01k9c79kaf6cwfg37hp5v2yv9d','01k8m7f036xytb1m6tktmqn2e8','WAITER POS','010',1,1,'2025-11-06 17:17:21','2025-11-11 17:41:37'),('01k9c79ywrzxmxszcptsbpxv5c','01k8m7f036xytb1m6tktmqn2e8','ORDER STATION','011',1,1,'2025-11-06 17:17:32','2025-11-11 14:41:50'),('01k9cm8znkdf8atamp9h7d8qcy','01k8m7f036xytb1m6tktmqn2e8','TEST IMIN','TEST1',15,0,'2025-11-06 21:04:12','2025-11-10 16:47:31'),('01k9cnxb54f0bh7y6cwn0p8jbq','01k8m7f036xytb1m6tktmqn2e8','TEST EMULATOR','TEST2',1,0,'2025-11-06 21:32:48','2025-11-07 21:34:44'),('01k9dzb27jwdq01ybmenpe5592','01k8m7f036xytb1m6tktmqn2e8','TEST TABLET SAMSUNG','TEST3',1,0,'2025-11-07 09:36:49','2025-11-07 20:09:53'),('01k9rtsjdyy6m7afh6jtmcvt2z','01js8m7d81q01x3cbwt3x5adq4','Kajian2','12323',1,0,'2025-11-11 14:49:00','2025-11-11 14:49:00');
/*!40000 ALTER TABLE `pos_devices` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:53

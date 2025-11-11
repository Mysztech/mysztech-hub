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
-- Dumping data for table `outlet_payment_type`
--

LOCK TABLES `outlet_payment_type` WRITE;
/*!40000 ALTER TABLE `outlet_payment_type` DISABLE KEYS */;
INSERT INTO `outlet_payment_type` VALUES ('01js8m7d81q01x3cbwt3x5adq4','01jtbq841srm25562p3nh8ebh3','2025-05-03 18:41:28','2025-05-03 18:41:28'),('01js8m7d81q01x3cbwt3x5adq4','01jtbq8439t62ak0we1znyezpv','2025-05-03 18:41:28','2025-05-03 18:41:28'),('01js8m7d81q01x3cbwt3x5adq4','01jtgdcfpzch1dh9ttvyrmkye6','2025-05-05 14:25:21','2025-05-05 14:25:21'),('01jzhvz2mjdr9a303mfrmqxvra','01jzhvz2mxknvhnhdcsn42jp6k','2025-07-07 15:17:50','2025-07-07 15:17:50'),('01jzhvz2mjdr9a303mfrmqxvra','01jzhw3ed5qses8efkz79tfa0b','2025-07-07 15:20:13','2025-07-07 15:20:13'),('01jzhvz2mjdr9a303mfrmqxvra','01jzhw44bthgazzj18t0j225ch','2025-07-07 15:20:35','2025-07-07 15:20:35'),('01jzhvz2mjdr9a303mfrmqxvra','01jzhw4n970dd5xtnc5f05fwxs','2025-07-07 15:20:53','2025-07-07 15:20:53'),('01k5wkg90ef5n1477gtvy0wkxt','01k5wkg90s4a2mz0rxv2nqdvzn','2025-09-24 08:55:46','2025-09-24 08:55:46'),('01k5zdetfhvptp7asm0txrpamm','01k5zdetftnd3pe60yb645j7sn','2025-09-25 11:07:50','2025-09-25 11:07:50'),('01k5wkg90ef5n1477gtvy0wkxt','01jzhw3ed5qses8efkz79tfa0b','2025-09-25 16:49:52','2025-09-25 16:49:52'),('01k5zdetfhvptp7asm0txrpamm','01k60h83ek504wg2x8msbfsz07','2025-09-25 21:33:19','2025-09-25 21:33:19'),('01k5zdetfhvptp7asm0txrpamm','01k60h9cqvrb6gfbwkmev291mz','2025-09-25 21:34:01','2025-09-25 21:34:01'),('01k5zdetfhvptp7asm0txrpamm','01k65szvjers19zsqnn69kmkad','2025-09-27 22:42:18','2025-09-27 22:42:18'),('01k6cd4b3gcjsmnwb67bj41hba','01k6cd4b3wa39p26fc9qrkt72q','2025-09-30 12:12:14','2025-09-30 12:12:14'),('01k5zdetfhvptp7asm0txrpamm','01k6dhhyeqxqgv87em4etwq2hw','2025-09-30 22:48:49','2025-09-30 22:48:49'),('01k7f3yxs813qr1egrcngn696j','01k7f3yxsjg1ckdfkq5n1xhjam','2025-10-13 23:45:25','2025-10-13 23:45:25'),('01k7jwjw3fxyrej1ys0h58apyj','01k7jwjw4a2z6zfnmndvv68jd6','2025-10-15 10:53:28','2025-10-15 10:53:28'),('01k7jwky07pdzsm5r5mn85w0x3','01k7jwky0gd7k668q40j59ajpz','2025-10-15 10:54:02','2025-10-15 10:54:02'),('01k7jwky07pdzsm5r5mn85w0x3','01k7jwmsgjxjzw7531vma8fen1','2025-10-15 10:54:30','2025-10-15 10:54:30'),('01k7jwjw3fxyrej1ys0h58apyj','01k7jwmsgjxjzw7531vma8fen1','2025-10-15 10:54:30','2025-10-15 10:54:30'),('01k7jwky07pdzsm5r5mn85w0x3','01k7jwn9pymgyczy55wwbm434k','2025-10-15 10:54:47','2025-10-15 10:54:47'),('01k7jwjw3fxyrej1ys0h58apyj','01k7jwn9pymgyczy55wwbm434k','2025-10-15 10:54:47','2025-10-15 10:54:47'),('01k7jwky07pdzsm5r5mn85w0x3','01k7jwnty8sh5hd4wx6ymd2ymr','2025-10-15 10:55:05','2025-10-15 10:55:05'),('01k7jwjw3fxyrej1ys0h58apyj','01k7jwnty8sh5hd4wx6ymd2ymr','2025-10-15 10:55:05','2025-10-15 10:55:05'),('01k85jcrdejnmwjkd5nmfjyw01','01k85jcrdthfb4b5vx1jcfr0zh','2025-10-22 17:00:56','2025-10-22 17:00:56'),('01k85jcrdejnmwjkd5nmfjyw01','01k85jjwfa2d9ecn7wrwgw7pbd','2025-10-22 17:04:16','2025-10-22 17:04:16'),('01k85jcrdejnmwjkd5nmfjyw01','01k85jkkjwgppn9w3sj4s0ayee','2025-10-22 17:04:40','2025-10-22 17:04:40'),('01k85jcrdejnmwjkd5nmfjyw01','01k85jmrf2xv12nfm8by1gbrmw','2025-10-22 17:05:18','2025-10-22 17:05:18'),('01k85jwwkrc8xyt2k1r57xt22s','01k85jwwm1zahkb5rwhrppz3pa','2025-10-22 17:09:44','2025-10-22 17:09:44'),('01k85jwwkrc8xyt2k1r57xt22s','01k85k4g6s7nyp1sdn8k29bftf','2025-10-22 17:13:54','2025-10-22 17:13:54'),('01k85jwwkrc8xyt2k1r57xt22s','01k85k4yxjga7jbbzzpd6zamz5','2025-10-22 17:14:09','2025-10-22 17:14:09'),('01k85jwwkrc8xyt2k1r57xt22s','01k85k5cah1hb0w5hxj9nre093','2025-10-22 17:14:22','2025-10-22 17:14:22'),('01k8m7f036xytb1m6tktmqn2e8','01k8m7f03j7tsxvmz2s9113cby','2025-10-28 09:38:31','2025-10-28 09:38:31'),('01k93jp1kmetegmrg27wxrwyh3','01k93jp1mqksyhwt5rg3ndprrz','2025-11-03 08:43:13','2025-11-03 08:43:13'),('01k93js4vz3j095g1e76csryqf','01k93js4wacgrrp67s6ezbb2cz','2025-11-03 08:44:55','2025-11-03 08:44:55'),('01k93js4vz3j095g1e76csryqf','01k7jwmsgjxjzw7531vma8fen1','2025-11-08 21:31:07','2025-11-08 21:31:07'),('01k93jp1kmetegmrg27wxrwyh3','01k7jwmsgjxjzw7531vma8fen1','2025-11-08 21:31:07','2025-11-08 21:31:07'),('01k93jp1kmetegmrg27wxrwyh3','01k7jwn9pymgyczy55wwbm434k','2025-11-08 21:31:15','2025-11-08 21:31:15'),('01k93js4vz3j095g1e76csryqf','01k7jwn9pymgyczy55wwbm434k','2025-11-08 21:31:15','2025-11-08 21:31:15'),('01k93jp1kmetegmrg27wxrwyh3','01k7jwnty8sh5hd4wx6ymd2ymr','2025-11-08 21:31:24','2025-11-08 21:31:24'),('01k93js4vz3j095g1e76csryqf','01k7jwnty8sh5hd4wx6ymd2ymr','2025-11-08 21:31:24','2025-11-08 21:31:24'),('01k8m7f036xytb1m6tktmqn2e8','01k9nprhgqaqetn76e4zf6prx5','2025-11-10 09:40:49','2025-11-10 09:40:49'),('01k8m7f036xytb1m6tktmqn2e8','01k9npsr3jx9hgvj4qdqcxztgg','2025-11-10 09:41:28','2025-11-10 09:41:28'),('01k5wkg90ef5n1477gtvy0wkxt','01k9npwcx2yscn2thp1cjrx768','2025-11-10 09:42:55','2025-11-10 09:42:55'),('01jzhvz2mjdr9a303mfrmqxvra','01k9npwcx2yscn2thp1cjrx768','2025-11-10 09:42:55','2025-11-10 09:42:55'),('01k6cd4b3gcjsmnwb67bj41hba','01k9npwcx2yscn2thp1cjrx768','2025-11-10 09:42:55','2025-11-10 09:42:55'),('01js8m7d81q01x3cbwt3x5adq4','01k9npwcx2yscn2thp1cjrx768','2025-11-10 09:42:55','2025-11-10 09:42:55'),('01k5wkg90ef5n1477gtvy0wkxt','01k9nx90ye09bhkrp6gkc5refg','2025-11-10 11:34:40','2025-11-10 11:34:40'),('01jzhvz2mjdr9a303mfrmqxvra','01k9nx90ye09bhkrp6gkc5refg','2025-11-10 11:34:40','2025-11-10 11:34:40'),('01k6cd4b3gcjsmnwb67bj41hba','01k9nx90ye09bhkrp6gkc5refg','2025-11-10 11:34:40','2025-11-10 11:34:40'),('01js8m7d81q01x3cbwt3x5adq4','01k9nx90ye09bhkrp6gkc5refg','2025-11-10 11:34:40','2025-11-10 11:34:40'),('01k5wkg90ef5n1477gtvy0wkxt','01k9nxcbm5h2qsq12j48a2ckfs','2025-11-10 11:36:30','2025-11-10 11:36:30'),('01jzhvz2mjdr9a303mfrmqxvra','01k9nxcbm5h2qsq12j48a2ckfs','2025-11-10 11:36:30','2025-11-10 11:36:30'),('01k6cd4b3gcjsmnwb67bj41hba','01k9nxcbm5h2qsq12j48a2ckfs','2025-11-10 11:36:30','2025-11-10 11:36:30'),('01js8m7d81q01x3cbwt3x5adq4','01k9nxcbm5h2qsq12j48a2ckfs','2025-11-10 11:36:30','2025-11-10 11:36:30'),('01k9rtkxs81cvx2k39hvqnegxt','01k9rtkxskjpzz2100w69v1x34','2025-11-11 14:45:55','2025-11-11 14:45:55'),('01k9rtnat24ftcf0apjy3kfskm','01k9rtnat9z0rzy95nprv6nj5c','2025-11-11 14:46:41','2025-11-11 14:46:41'),('01k9s2vgz620p9gsm04zx8mb4m','01k9s2vgzhmeh87kkcsadm1mbc','2025-11-11 17:09:53','2025-11-11 17:09:53');
/*!40000 ALTER TABLE `outlet_payment_type` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:50:06

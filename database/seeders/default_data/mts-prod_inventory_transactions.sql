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
-- Dumping data for table `inventory_transactions`
--

LOCK TABLES `inventory_transactions` WRITE;
/*!40000 ALTER TABLE `inventory_transactions` DISABLE KEYS */;
INSERT INTO `inventory_transactions` VALUES ('01k99fxd1s0fbpkjgzq659grnp','01k99fqmsfsmd4yre1x50qf9r9','adjustment','Stock Count',0.000,99.0000,99.000,99.000,1800.0000,178200.0000,NULL,'01jtbq7w9vgsm6nenn04cw14gs','2025-11-05 15:50:15',NULL,'2025-11-05 15:50:15','2025-11-05 15:50:15','01jtbq7vgr2qf0dhk4gsswt750','01k5wkg90ef5n1477gtvy0wkxt','Laptop HP 16\"'),('01k99g03b9znmay8tdc2es781r','01k99fqmsfsmd4yre1x50qf9r9','in','Receiving Item',99.000,100.0000,1.000,1.000,1500.0000,150000.0000,NULL,'01jtbq7w9vgsm6nenn04cw14gs','2025-11-05 15:51:43','Cukupkan 100','2025-11-05 15:51:43','2025-11-05 15:51:43','01jtbq7vgr2qf0dhk4gsswt750','01k5wkg90ef5n1477gtvy0wkxt','Laptop HP 16\"'),('01k99mznzpav53hscj0px6dphh','01k99g2evqvbp1qwp31xkwb528','in','Receiving Item',0.000,0.0000,0.000,50.000,NULL,0.0000,NULL,'01jtbq7w9vgsm6nenn04cw14gs','2025-11-05 17:18:52',NULL,'2025-11-05 17:18:52','2025-11-05 17:18:52','01jtbq7vgr2qf0dhk4gsswt750','01k5wkg90ef5n1477gtvy0wkxt','Camilla Jarvis L'),('01k99n26nppja095qm0xq6x9jy','01k99g2evqvbp1qwp31xkwb528','in','Receiving Item',0.000,50.0000,50.000,50.000,NULL,0.0000,NULL,'01jtbq7w9vgsm6nenn04cw14gs','2025-11-05 17:20:15',NULL,'2025-11-05 17:20:15','2025-11-05 17:20:15','01jtbq7vgr2qf0dhk4gsswt750','01k5wkg90ef5n1477gtvy0wkxt','Camilla Jarvis L'),('01k99zc0cpdxdnpe1cas42zzwr','01k99g5ksj32jwax61qqcj258q','in','Receiving Item',0.000,100.0000,100.000,100.000,1.5000,150.0000,'01k9417w4ahtcyjjmq5dcs3ht7','01k7jn5vpxp279efk315826a08','2025-11-05 20:20:22',NULL,'2025-11-05 20:20:22','2025-11-05 20:20:22','01k7jn5vb96dybj8a14gwfyake','01k93js4vz3j095g1e76csryqf','[Fresh] Ikan Tongkol Besar (1kg)'),('01k9bphexcn68dq8jfhfd4spgb','01k99g5ksj32jwax61qqcj258q','in','Receiving Item',100.000,150.0000,50.000,50.000,2.0000,300.0000,'01k9417w4ahtcyjjmq5dcs3ht7','01k7jn5vpxp279efk315826a08','2025-11-06 12:24:32',NULL,'2025-11-06 12:24:32','2025-11-06 12:24:32','01k7jn5vb96dybj8a14gwfyake','01k93js4vz3j095g1e76csryqf','[Fresh] Ikan Tongkol Besar (1kg)'),('01k9bpkbhm3x84j0ejg0ey5655','01k9bpj0yk1q8h6bz168h75eaw','in','Receiving Item',0.000,200.0000,200.000,200.000,2.0000,400.0000,'01k9417w4ahtcyjjmq5dcs3ht7','01k7jn5vpxp279efk315826a08','2025-11-06 12:25:35',NULL,'2025-11-06 12:25:35','2025-11-06 12:25:35','01k7jn5vb96dybj8a14gwfyake','01k7jwjw3fxyrej1ys0h58apyj','Lamian Noodles');
/*!40000 ALTER TABLE `inventory_transactions` ENABLE KEYS */;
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

-- Dump completed on 2025-11-11 17:49:42

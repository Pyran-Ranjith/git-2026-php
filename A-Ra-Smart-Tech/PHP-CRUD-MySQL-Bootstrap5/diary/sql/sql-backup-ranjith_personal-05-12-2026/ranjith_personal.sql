-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: ranjith_personal
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `diary`
--

DROP TABLE IF EXISTS `diary`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `diary` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `status` varchar(20) NOT NULL,
  `category` varchar(20) NOT NULL,
  `event` varchar(500) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diary`
--

LOCK TABLES `diary` WRITE;
/*!40000 ALTER TABLE `diary` DISABLE KEYS */;
INSERT INTO `diary` VALUES (1,'2026-10-14','pending','login','PC switched on | Last 02-12-2026'),(2,'2026-12-24','pending','helth','Wakugadu Clinic | Blood test on 24-12-2026 - fasting after 22.00'),(3,'2026-12-29','pending','helth','Wakugadu Clinic on 29-12-2026'),(5,'2026-11-09','info','donation','Garvin 50,000/= recieved on 09-Aug-2026 Expected once 3 monts'),(6,'2026-09-25','pending','donation','Ranga Last recieved Rs 15,000 for AUGUEST on 08-10-2026 PENDING SEPTEMBER 15,000'),(7,'2026-09-30','completed','donation','Daya Mali Last recieved Rs 40,000 for Aug, Sep, Oct and Nov on 30-09-2026'),(8,'2026-09-10','completed','donation','Chandrika Last recieved Rs 18,000 for SEP on17-09-2026'),(9,'2026-11-12','completed','bill_monthly','CC 9,814.62 Due: 12-11-26 Payed on 12-11  PW: 0118 7185'),(11,'2026-11-22','completed','bill_monthly','Water 535.72Due: 22-11 Payed on 19-11-2026'),(12,'2026-11-01','completed','bill_monthly','Electricity 531.28Due: 10-11 Payed on 19-11-26'),(13,'2026-11-28','completed','bill_monthly','Upahara 634.73 Due: 28-11-26 Payed on 19-11-2026'),(14,'2026-11-22','completed','bill_monthly','SLT 5,327.11 Due: 22-09 Payed on 19-11-2026'),(15,'2026-09-12','info','donation','Nishantha 10,000/= recieved on 12-Aug-2026, 10,000/= recieved on 02-11-2026'),(16,'2026-10-24','info','lending','Mani  given '),(17,'2026-09-21','info','tv','Daly: 19.30 ITN Deviyangema pihitay'),(18,'2026-09-20','info','guarantee','Task1'),(19,'2026-09-20','info','taskrepeated','Vehicle insurance'),(21,'2026-10-30','pending','genaral','CRICKET Honkong sixes begins on 30-oct-2026'),(22,'2026-10-10','info','genaral','TV WeekDays  21.00 Derana Hathweni manamali'),(23,'2026-10-14','pending','login','Paypal last lodedin: 14/10/2026 userid: mahindaimas@gmail.com/Aa$xxxxxx'),(24,'2026-10-26','info','genaral','WARRANTY Tv-Nikay Baught: 08-sep-2025 3yrs exirer 0n 08-sep-2028 Frst repair on 26-10-2026  2nd repair on 02-11-2026 Jobno: REPJ755696,  Jobno: REPJ754815'),(25,'2026-10-30','pending','genaral','PEOTV Expior: 30-11-26 Ch-45 Sony Sport Ten-2 '),(26,'2026-11-19','info','genaral','INSTALLMENT cc Tv 1,741.62, 4n 1,538.12, TOTAL 3,280'),(27,'2026-11-21','info','genaral','USER Watsapp  Man Kjal 17 Tamil  girl Alvl student from Mannar Watsapp +94 77 902 8977'),(28,'2026-11-21','info','genaral','USER Fb mahindaimas@gmail.com/Aa#xxxxxx'),(29,'2026-11-21','info','genaral','USER Fb crypimas@gmail.com/Aa#xxxxxx'),(30,'0000-00-00','info','genaral','TV WeekEnds  19.30 Rupawahini Piriniwan Kandu Pamula'),(31,'0000-00-00','info','genaral','TV WeekDays  19.00 Siyatha Yakada Pavula'),(32,'2026-11-24','info','genaral','Peotv Chanel  220 Event Tv Xtra'),(33,'2026-11-24','info','genaral','Peotv Chanel  38 Sony Live Free'),(34,'2026-11-24','info','genaral','Peotv Chanel -44 Ten Cricket Free'),(35,'2026-11-24','info','genaral','TV WeekDays 20.30 Rupawahini Sellakarayo'),(36,'2026-11-25','info','genaral','TV WeekDays  19.30 Siyatha Eyath lassanay'),(37,'0000-00-00','info','genaral','TV WeekDays  20.00 Siyatha Doovili'),(38,'2026-11-26','info','genaral','TV WeekDays  19.30 Siyatha Eyath Lassanay'),(39,'2026-11-26','info','genaral','TV WeekDays 19.30 Rupawahini Dharani'),(40,'2026-11-28','info','genaral','TV WeekDays  21.00 ITN Katu Matha Pipi Mal'),(41,'2026-12-02','info','genaral','TV WeekEnds  20.30 Rupawahini Ghanu pirimi mal palthuru'),(42,'2026-12-02','info','genaral','TV WeekEnds  20.00 Itn Sari');
/*!40000 ALTER TABLE `diary` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$fwNzHJOXkmZd3lKKX.ujHubvvE71WKrHtG8TRQNfJyREp0hj9q5nW','2026-09-24 03:34:55'),(7,'admin1','$2y$10$SDJiZKP2DGoBnDpmFVNsYuV4x3GSsrt8C0GMhSlpR9rjYA5Xnb3dS','2026-09-30 09:59:10'),(8,'admin2','$2y$10$0X5eBcTiVQ6dDOug8ipZ5.94Fv9eYm7U9DKsSgznZ84F27VAgOSHO','2026-10-21 06:06:40'),(9,'admin3','$2y$10$H4Xuu5XjESOTlwupq5zo5O7bpSH.nk7pMNZQSDXEoY/dj6BlQ3Blm','2026-10-25 05:44:15');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-05  8:06:47

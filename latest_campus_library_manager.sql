-- MySQL dump 10.13  Distrib 8.0.43, for Win64 (x86_64)
--
-- Host: localhost    Database: campus_library_manager
-- ------------------------------------------------------
-- Server version	5.5.5-10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `books` (
  `book_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `isbn` varchar(20) NOT NULL,
  `title` varchar(160) NOT NULL,
  `author` varchar(120) NOT NULL,
  `shelf_location` varchar(30) NOT NULL,
  `copies_total` int(11) NOT NULL CHECK (`copies_total` >= 0),
  `copies_available` int(11) NOT NULL CHECK (`copies_available` >= 0),
  `is_archived` tinyint(1) NOT NULL DEFAULT 0 CHECK (`is_archived` in (0,1)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `publisher` varchar(120) DEFAULT NULL,
  `published_year` int(11) DEFAULT NULL,
  PRIMARY KEY (`book_id`),
  UNIQUE KEY `isbn` (`isbn`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `books`
--

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
INSERT INTO `books` VALUES (1,1,'9780132350884','Clean Code','Robert C. Martin','A1-01',5,5,0,'2026-05-06 19:14:30','2026-05-06 19:38:23',NULL,NULL),(2,1,'9781491950296','Designing Data-Intensive Applications','Martin Kleppmann','A1-02',3,3,0,'2026-05-06 19:14:30','2026-05-06 19:14:30',NULL,NULL),(3,2,'9780066620992','Good to Great','Jim Collins','B2-03',4,4,0,'2026-05-06 19:14:30','2026-05-06 19:50:58',NULL,NULL),(4,3,'9781412961271','Research Design','John W. Creswell','C3-05',2,2,0,'2026-05-06 19:14:30','2026-05-06 19:14:30',NULL,NULL),(5,4,'9780321982384','The Craft of Research','Wayne C. Booth','C3-07',3,3,0,'2026-05-06 19:14:30','2026-05-06 19:51:07',NULL,NULL),(6,1,'9780201633610','Design Patterns','Erich Gamma','A1-04',2,2,0,'2026-05-06 19:14:30','2026-05-06 19:27:59',NULL,NULL),(7,2,'9780307887894','The Lean Startup','Eric Ries','B2-01',4,4,1,'2026-05-06 19:14:30','2026-05-06 19:17:06',NULL,NULL),(8,1,'9788885127659','MySQL Demo Book Updated','Codex Builder','M1-02',3,3,1,'2026-05-06 19:15:00','2026-05-06 19:15:00',NULL,NULL),(9,2,'12384652338495','wndka','phil cristian Vivas','c2-01',1,1,1,'2026-05-06 19:16:35','2026-05-06 19:17:02',NULL,NULL);
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Programming','Software development and computer science books'),(2,'Business','Accounting, entrepreneurship, and management titles'),(3,'Research','Academic writing, thesis, and methodology references'),(4,'General Education','Core subjects and general reference books');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loans`
--

DROP TABLE IF EXISTS `loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `loans` (
  `loan_id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `borrowed_at` datetime DEFAULT NULL,
  `due_at` date DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`loan_id`),
  KEY `book_id` (`book_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON UPDATE CASCADE,
  CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loans`
--

LOCK TABLES `loans` WRITE;
/*!40000 ALTER TABLE `loans` DISABLE KEYS */;
INSERT INTO `loans` VALUES (1,1,1,'2026-05-06 19:14:30','2026-05-13','2026-05-06 19:38:23','returned','2026-05-06 19:26:37',NULL),(2,3,2,'2026-05-06 19:14:30','2026-05-16','2026-05-06 19:37:16','returned','2026-05-06 19:26:37',NULL),(3,5,3,'2026-05-06 19:14:30','2026-05-18','2026-05-06 19:38:27','returned','2026-05-06 19:26:37',NULL),(4,6,1,'2026-05-06 19:27:59','2026-05-13','2026-05-06 19:27:59','returned','2026-05-06 19:27:24','Borrower requested from dashboard'),(5,3,1,'2026-05-06 19:38:32','2026-05-13','2026-05-06 19:48:37','returned','2026-05-06 19:37:47','Borrower requested from dashboard'),(6,5,1,'2026-05-06 19:51:06','2026-05-13','2026-05-06 19:51:07','returned','2026-05-06 19:51:03','Borrower requested from dashboard'),(7,5,1,NULL,NULL,NULL,'pending','2026-05-06 19:59:45','Borrower requested from dashboard');
/*!40000 ALTER TABLE `loans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `member_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_no` varchar(30) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `program` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `student_no` (`student_no`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,'STU-2026-001','Mika Santos','BS Information Systems','mika.santos@example.edu',NULL,'active'),(2,'STU-2026-002','Noah Reyes','BS Computer Science','noah.reyes@example.edu','09170000002','active'),(3,'STU-2026-003','Iris Tan','BS Business Administration','iris.tan@example.edu',NULL,'active');
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `member_id` int(11) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'borrower',
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$skk95tvtbQOhcan9/NtL6uQ1babGJXsUUrBLzNGUiFNZpf1rGEqI6','Library Administrator','2026-05-06 19:14:30',NULL,'admin'),(2,'borrower','$2y$10$CXRg5yOlOGvb/FceDIBeUOgJT8w5rupB/cyuhwreImufuZCErFIGa','Mika Santos','2026-05-06 19:26:38',1,'borrower'),(5,'noah','$2y$10$U.FhU3n3cS7R5JLNjbim8uxzy.7Lnj5DdbIST0trq3gtuZfgONzIW','Noah Reyes','2026-05-06 20:04:03',2,'borrower');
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

-- Dump completed on 2026-05-06 20:12:32

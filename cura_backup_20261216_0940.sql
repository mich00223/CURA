-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: cura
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
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `body` text NOT NULL,
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_announcement_public` (`is_published`,`published_at`),
  KEY `fk_announcement_staff` (`updated_by`),
  CONSTRAINT `fk_announcement_staff` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
INSERT INTO `announcements` VALUES (1,'Welcome to your community health portal','You can now review clinic hours, learn about available services, and request an appointment through CURA. Create a resident account to see your personal appointments and visit updates.','2026-11-30 21:09:44',1,NULL,'2026-11-30 21:09:44','2026-11-30 21:09:44'),(2,'A few things to bring to your visit','If you have one, bring your health card or a valid ID. For a child???s visit, bring the child???s health or vaccination card too. If you take regular medicine, bring its name or packaging so our health workers can help.','2026-11-30 21:09:44',1,NULL,'2026-11-30 21:09:44','2026-11-30 21:09:44'),(3,'Please check clinic hours before visiting','Our weekly schedule is listed on this page. Hours may change on public holidays or when the clinic team is away, so please call ahead if you are unsure.','2026-11-30 21:09:44',1,NULL,'2026-11-30 21:09:44','2026-11-30 21:09:44');
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointment_history`
--

DROP TABLE IF EXISTS `appointment_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointment_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` int(10) unsigned NOT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_hist_appt` (`appointment_id`),
  CONSTRAINT `fk_hist_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment_history`
--

LOCK TABLES `appointment_history` WRITE;
/*!40000 ALTER TABLE `appointment_history` DISABLE KEYS */;
INSERT INTO `appointment_history` VALUES (1,1,NULL,'confirmed','Appointment created (staff)',NULL,'2026-11-30 01:21:15'),(2,1,'confirmed','cancelled','Smoke test cancellation',NULL,'2026-11-30 01:21:15'),(3,2,NULL,'confirmed','Appointment created (staff)',NULL,'2026-11-30 01:21:31'),(4,2,'confirmed','cancelled','Smoke test cancellation',NULL,'2026-11-30 01:21:31'),(13,7,NULL,'pending','Appointment created (online)',1,'2026-11-30 02:15:45');
/*!40000 ALTER TABLE `appointment_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `appt_code` varchar(20) DEFAULT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `appt_date` date NOT NULL,
  `appt_time` time NOT NULL,
  `active_slot_key` tinyint(3) unsigned DEFAULT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','confirmed','checked_in','waiting','in_assessment','for_doctor','in_consultation','completed','cancelled','rescheduled','no_show') NOT NULL DEFAULT 'pending',
  `source` enum('online','walkin','staff','followup') NOT NULL DEFAULT 'online',
  `assigned_user_id` int(10) unsigned DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `resched_requested` tinyint(1) NOT NULL DEFAULT 0,
  `resched_note` varchar(255) DEFAULT NULL,
  `rescheduled_from` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `appt_code` (`appt_code`),
  UNIQUE KEY `uq_patient_active_slot` (`patient_id`,`appt_date`,`appt_time`,`active_slot_key`),
  KEY `idx_appt_slot` (`service_id`,`appt_date`,`appt_time`),
  KEY `idx_appt_date_status` (`appt_date`,`status`),
  KEY `idx_appt_patient` (`patient_id`),
  KEY `fk_appt_staff` (`assigned_user_id`),
  CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `fk_appt_service` FOREIGN KEY (`service_id`) REFERENCES `health_services` (`id`),
  CONSTRAINT `fk_appt_staff` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,'APT-000001',2,1,'2026-12-01','08:00:00',NULL,'Smoke test booking','cancelled','staff',NULL,'Smoke test cleanup',0,NULL,NULL,NULL,'2026-11-30 01:21:15','2026-11-30 01:21:15'),(2,'APT-000002',3,1,'2026-12-01','08:00:00',NULL,'Smoke test booking','cancelled','staff',NULL,'Smoke test cleanup',0,NULL,NULL,NULL,'2026-11-30 01:21:31','2026-11-30 01:21:31'),(7,'APT-000007',1,7,'2026-11-30','08:20:00',1,'','pending','online',NULL,NULL,0,NULL,NULL,1,'2026-11-30 02:15:45','2026-11-30 02:15:45');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `entity` varchar(40) DEFAULT NULL,
  `entity_id` int(10) unsigned DEFAULT NULL,
  `details` varchar(1000) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_time` (`created_at`),
  KEY `idx_audit_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'register','user',1,'Resident registration started (consent recorded)','::1','2026-11-26 22:19:24'),(2,1,'mobile_verified','user',1,'New patient profile','::1','2026-11-26 22:19:33'),(3,1,'login','user',1,'Login success','::1','2026-11-26 22:19:53'),(4,1,'resident_view_records','patient',1,'','::1','2026-11-26 22:20:08'),(5,1,'login_failed','user',1,'Failed login for \"+639615474560\"','127.0.0.1','2026-11-27 23:27:48'),(6,1,'login','user',1,'Login success','127.0.0.1','2026-11-27 23:28:01'),(7,1,'resident_view_records','patient',1,'','127.0.0.1','2026-11-27 23:31:05'),(8,1,'logout','user',1,'','127.0.0.1','2026-11-27 23:31:20'),(9,1,'login','user',1,'Login success','127.0.0.1','2026-11-27 23:32:24'),(10,1,'logout','user',1,'','127.0.0.1','2026-11-27 23:45:05'),(11,6,'register','user',6,'Resident registration and consent recorded','::1','2026-11-30 01:46:30'),(12,6,'mobile_verified','user',6,'New patient profile','::1','2026-11-30 01:46:47'),(13,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:02'),(14,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:05'),(15,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:11'),(16,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:13'),(17,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:13'),(18,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:20'),(19,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:22'),(20,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:25'),(21,NULL,'login_failed','user',NULL,'Failed login for \"KNN\"','::1','2026-11-30 01:47:26'),(22,7,'register','user',7,'Resident registration and consent recorded','','2026-11-30 02:06:17'),(23,8,'register','user',8,'Resident registration and consent recorded','','2026-11-30 02:06:17'),(24,9,'register','user',9,'Resident registration and consent recorded','','2026-11-30 02:06:18'),(25,10,'register','user',10,'Resident registration and consent recorded','','2026-11-30 02:06:18'),(26,11,'register','user',11,'Resident registration and consent recorded','','2026-11-30 02:06:18'),(27,12,'register','user',12,'Resident registration and consent recorded','','2026-11-30 02:06:19'),(28,13,'register','user',13,'Resident registration and consent recorded','','2026-11-30 02:06:19'),(29,14,'register','user',14,'Resident registration and consent recorded','','2026-11-30 02:06:19'),(30,16,'register','user',16,'Resident registration and consent recorded','','2026-11-30 02:07:26'),(31,17,'register','user',17,'Resident registration and consent recorded','','2026-11-30 02:07:26'),(32,18,'register','user',18,'Resident registration and consent recorded','','2026-11-30 02:07:26'),(33,19,'register','user',19,'Resident registration and consent recorded','','2026-11-30 02:07:27'),(34,20,'register','user',20,'Resident registration and consent recorded','','2026-11-30 02:07:27'),(35,21,'register','user',21,'Resident registration and consent recorded','','2026-11-30 02:07:27'),(36,22,'register','user',22,'Resident registration and consent recorded','','2026-11-30 02:07:27'),(37,23,'register','user',23,'Resident registration and consent recorded','','2026-11-30 02:07:27'),(38,NULL,'login_failed','user',NULL,'Login identifier not found','::1','2026-11-30 02:14:31'),(39,NULL,'login_failed','user',NULL,'Login identifier not found','::1','2026-11-30 02:14:38'),(40,1,'login','user',1,'Login success','::1','2026-11-30 02:15:09'),(41,1,'appointment_created','appointment',7,'APT-000007 Nov 30, 2026 at 8:20 AM','::1','2026-11-30 02:15:46'),(42,26,'register','user',26,'Resident registration and consent recorded','','2026-11-30 21:03:22'),(43,27,'register','user',27,'Resident registration and consent recorded','','2026-11-30 21:03:22'),(44,28,'register','user',28,'Resident registration and consent recorded','','2026-11-30 21:03:23'),(45,29,'register','user',29,'Resident registration and consent recorded','','2026-11-30 21:03:23'),(46,30,'register','user',30,'Resident registration and consent recorded','','2026-11-30 21:03:23'),(47,31,'register','user',31,'Resident registration and consent recorded','','2026-11-30 21:03:23'),(48,32,'register','user',32,'Resident registration and consent recorded','','2026-11-30 21:03:23'),(49,33,'register','user',33,'Resident registration and consent recorded','','2026-11-30 21:03:23'),(50,35,'register','user',35,'Resident registration and consent recorded','','2026-11-30 21:10:00'),(51,36,'register','user',36,'Resident registration and consent recorded','','2026-11-30 21:10:00'),(52,37,'register','user',37,'Resident registration and consent recorded','','2026-11-30 21:10:00'),(53,38,'register','user',38,'Resident registration and consent recorded','','2026-11-30 21:10:00'),(54,39,'register','user',39,'Resident registration and consent recorded','','2026-11-30 21:10:01'),(55,40,'register','user',40,'Resident registration and consent recorded','','2026-11-30 21:10:01'),(56,41,'register','user',41,'Resident registration and consent recorded','','2026-11-30 21:10:01'),(57,42,'register','user',42,'Resident registration and consent recorded','','2026-11-30 21:10:01'),(58,44,'register','user',44,'Resident registration and consent recorded','','2026-11-30 21:15:38'),(59,45,'register','user',45,'Resident registration and consent recorded','','2026-11-30 21:15:39'),(60,46,'register','user',46,'Resident registration and consent recorded','','2026-11-30 21:15:39'),(61,47,'register','user',47,'Resident registration and consent recorded','','2026-11-30 21:15:39'),(62,48,'register','user',48,'Resident registration and consent recorded','','2026-11-30 21:15:39'),(63,49,'register','user',49,'Resident registration and consent recorded','','2026-11-30 21:15:39'),(64,50,'register','user',50,'Resident registration and consent recorded','','2026-11-30 21:15:40'),(65,51,'register','user',51,'Resident registration and consent recorded','','2026-11-30 21:15:40');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `barangays`
--

DROP TABLE IF EXISTS `barangays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barangays` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `psgc_code` varchar(20) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `city` varchar(120) NOT NULL DEFAULT 'Zamboanga City',
  `health_center_id` int(10) unsigned DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_barangay_city` (`name`,`city`),
  KEY `idx_barangay_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=11719 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barangays`
--

LOCK TABLES `barangays` WRITE;
/*!40000 ALTER TABLE `barangays` DISABLE KEYS */;
INSERT INTO `barangays` VALUES (1,NULL,'Ayala','Zamboanga City',NULL,1),(2,NULL,'Baliwasan','Zamboanga City',NULL,1),(3,NULL,'Baluno','Zamboanga City',NULL,1),(4,NULL,'Boalan','Zamboanga City',NULL,1),(5,NULL,'Bolong','Zamboanga City',NULL,1),(6,NULL,'Buenavista','Zamboanga City',NULL,1),(7,NULL,'Bunguiao','Zamboanga City',NULL,1),(8,NULL,'Busay','Zamboanga City',NULL,1),(9,NULL,'Cabaluay','Zamboanga City',NULL,1),(10,NULL,'Cacao','Zamboanga City',NULL,1),(11,NULL,'Calabasa','Zamboanga City',NULL,1),(12,NULL,'Calarian','Zamboanga City',NULL,1),(13,NULL,'Camino Nuevo','Zamboanga City',NULL,1),(14,NULL,'Campo Islam','Zamboanga City',NULL,1),(15,NULL,'Canelar','Zamboanga City',NULL,1),(16,NULL,'Capisan','Zamboanga City',NULL,1),(17,NULL,'Cawit','Zamboanga City',NULL,1),(18,NULL,'Culianan','Zamboanga City',NULL,1),(19,NULL,'Curuan','Zamboanga City',NULL,1),(20,NULL,'Dita','Zamboanga City',NULL,1),(21,NULL,'Divisoria','Zamboanga City',NULL,1),(22,NULL,'Dulian (Upper Bunguiao)','Zamboanga City',NULL,1),(23,NULL,'Dulian (Upper Pasonanca)','Zamboanga City',NULL,1),(24,NULL,'Guisao','Zamboanga City',NULL,1),(25,NULL,'Guiwan','Zamboanga City',NULL,1),(26,NULL,'Isla Vista','Zamboanga City',NULL,1),(27,NULL,'Kasanyangan','Zamboanga City',NULL,1),(28,NULL,'La Paz','Zamboanga City',NULL,1),(29,NULL,'Labuan','Zamboanga City',NULL,1),(30,NULL,'Lamisahan','Zamboanga City',NULL,1),(31,NULL,'Landang Gua','Zamboanga City',NULL,1),(32,NULL,'Landang Laum','Zamboanga City',NULL,1),(33,NULL,'Lanzones','Zamboanga City',NULL,1),(34,NULL,'Lapakan','Zamboanga City',NULL,1),(35,NULL,'Latuan','Zamboanga City',NULL,1),(36,NULL,'Licomo','Zamboanga City',NULL,1),(37,NULL,'Limaong','Zamboanga City',NULL,1),(38,NULL,'Lubigan','Zamboanga City',NULL,1),(39,NULL,'Lumayang','Zamboanga City',NULL,1),(40,NULL,'Lumbangan','Zamboanga City',NULL,1),(41,NULL,'Lunzuran','Zamboanga City',NULL,1),(42,NULL,'Maasin','Zamboanga City',NULL,1),(43,NULL,'Malagutay','Zamboanga City',NULL,1),(44,NULL,'Mampang','Zamboanga City',NULL,1),(45,NULL,'Manalipa','Zamboanga City',NULL,1),(46,NULL,'Mangusu','Zamboanga City',NULL,1),(47,NULL,'Manicahan','Zamboanga City',NULL,1),(48,NULL,'Mariki','Zamboanga City',NULL,1),(49,NULL,'Mercedes','Zamboanga City',NULL,1),(50,NULL,'Muti','Zamboanga City',NULL,1),(51,NULL,'Pamucutan','Zamboanga City',NULL,1),(52,NULL,'Pangapuyan','Zamboanga City',NULL,1),(53,NULL,'Panubigan','Zamboanga City',NULL,1),(54,NULL,'Pasilmogan','Zamboanga City',NULL,1),(55,NULL,'Pasobolong','Zamboanga City',NULL,1),(56,NULL,'Pasonanca','Zamboanga City',NULL,1),(57,NULL,'Patalon','Zamboanga City',NULL,1),(58,NULL,'Putik','Zamboanga City',NULL,1),(59,NULL,'Quiniput','Zamboanga City',NULL,1),(60,NULL,'Recodo','Zamboanga City',NULL,1),(61,NULL,'Rio Hondo','Zamboanga City',NULL,1),(62,NULL,'San Jose Cawa-Cawa','Zamboanga City',NULL,1),(63,NULL,'San Jose Gusu','Zamboanga City',NULL,1),(64,NULL,'San Roque','Zamboanga City',NULL,1),(65,NULL,'Sangali','Zamboanga City',NULL,1),(66,NULL,'Santa Barbara','Zamboanga City',NULL,1),(67,NULL,'Santa Catalina','Zamboanga City',NULL,1),(68,NULL,'Santa Maria','Zamboanga City',NULL,1),(69,NULL,'Santo Niño','Zamboanga City',NULL,1),(70,NULL,'Sibulao','Zamboanga City',NULL,1),(71,NULL,'Sinubong','Zamboanga City',NULL,1),(72,NULL,'Sinunuc','Zamboanga City',NULL,1),(73,NULL,'Tagasilay','Zamboanga City',NULL,1),(74,NULL,'Taguiti','Zamboanga City',NULL,1),(75,NULL,'Talabaan','Zamboanga City',NULL,1),(76,NULL,'Talisayan','Zamboanga City',NULL,1),(77,NULL,'Taluksangay','Zamboanga City',NULL,1),(78,NULL,'Tetuan','Zamboanga City',NULL,1),(79,NULL,'Tigbalabag','Zamboanga City',NULL,1),(80,NULL,'Tigtabon','Zamboanga City',NULL,1),(81,NULL,'Tolosa','Zamboanga City',NULL,1),(82,NULL,'Tugbungan','Zamboanga City',NULL,1),(83,NULL,'Tulungatung','Zamboanga City',NULL,1),(84,NULL,'Tumaga','Zamboanga City',NULL,1),(85,NULL,'Tumalutab','Zamboanga City',NULL,1),(86,NULL,'Tumba-Tutukan','Zamboanga City',NULL,1),(87,NULL,'Victoria','Zamboanga City',NULL,1),(88,NULL,'Vitali','Zamboanga City',NULL,1),(89,NULL,'Zambowood','Zamboanga City',NULL,1),(90,NULL,'Zone I','Zamboanga City',NULL,1),(91,NULL,'Zone II','Zamboanga City',NULL,1),(92,NULL,'Zone III','Zamboanga City',NULL,1),(93,NULL,'Zone IV','Zamboanga City',NULL,1),(9115,NULL,'Santo Ni??o','Zamboanga City',NULL,1);
/*!40000 ALTER TABLE `barangays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `closures`
--

DROP TABLE IF EXISTS `closures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `closures` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `closure_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `reason` varchar(150) NOT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_closure_date` (`closure_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `closures`
--

LOCK TABLES `closures` WRITE;
/*!40000 ALTER TABLE `closures` DISABLE KEYS */;
/*!40000 ALTER TABLE `closures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `consultation_amendments`
--

DROP TABLE IF EXISTS `consultation_amendments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `consultation_amendments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `consultation_id` int(10) unsigned NOT NULL,
  `amended_by` int(10) unsigned NOT NULL,
  `reason` varchar(255) NOT NULL,
  `snapshot` mediumtext NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_amend_consult` (`consultation_id`),
  KEY `fk_amend_user` (`amended_by`),
  CONSTRAINT `fk_amend_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_amend_user` FOREIGN KEY (`amended_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consultation_amendments`
--

LOCK TABLES `consultation_amendments` WRITE;
/*!40000 ALTER TABLE `consultation_amendments` DISABLE KEYS */;
/*!40000 ALTER TABLE `consultation_amendments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `consultations`
--

DROP TABLE IF EXISTS `consultations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `consultations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `visit_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `chief_complaint` text DEFAULT NULL,
  `history_present_illness` text DEFAULT NULL,
  `medical_history` text DEFAULT NULL,
  `physical_exam` text DEFAULT NULL,
  `observations` text DEFAULT NULL,
  `treatment_plan` text DEFAULT NULL,
  `doctor_notes` text DEFAULT NULL,
  `followup_instructions` text DEFAULT NULL,
  `status` enum('draft','final') NOT NULL DEFAULT 'draft',
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `finalized_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `visit_id` (`visit_id`),
  KEY `idx_consult_patient` (`patient_id`,`finalized_at`),
  KEY `fk_consult_doctor` (`doctor_id`),
  CONSTRAINT `fk_consult_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_consult_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `fk_consult_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consultations`
--

LOCK TABLES `consultations` WRITE;
/*!40000 ALTER TABLE `consultations` DISABLE KEYS */;
/*!40000 ALTER TABLE `consultations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_requests`
--

DROP TABLE IF EXISTS `contact_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `message` varchar(2000) NOT NULL,
  `status` enum('new','responded') NOT NULL DEFAULT 'new',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_requests`
--

LOCK TABLES `contact_requests` WRITE;
/*!40000 ALTER TABLE `contact_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diagnoses`
--

DROP TABLE IF EXISTS `diagnoses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `diagnoses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `consultation_id` int(10) unsigned NOT NULL,
  `description` varchar(255) NOT NULL,
  `icd_code` varchar(20) DEFAULT NULL,
  `findings` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_dx_consult` (`consultation_id`),
  CONSTRAINT `fk_dx_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diagnoses`
--

LOCK TABLES `diagnoses` WRITE;
/*!40000 ALTER TABLE `diagnoses` DISABLE KEYS */;
/*!40000 ALTER TABLE `diagnoses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `family_units`
--

DROP TABLE IF EXISTS `family_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `family_units` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `household_id` int(10) unsigned NOT NULL,
  `label` varchar(80) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `family_units`
--

LOCK TABLES `family_units` WRITE;
/*!40000 ALTER TABLE `family_units` DISABLE KEYS */;
INSERT INTO `family_units` VALUES (1,1,'Main family','2026-11-30 01:46:30'),(2,2,'Main family','2026-11-30 02:06:17'),(3,2,'Second family','2026-11-30 02:06:17'),(4,3,'Family of StayingwithotherhouseholdResident','2026-11-30 02:06:18'),(5,4,'Family of BoarderResident','2026-11-30 02:06:18'),(6,5,'Family of TemporaryResident','2026-11-30 02:06:18'),(7,6,'Family of TemporarytoResident','2026-11-30 02:06:19'),(8,7,'Family of TemporarymorethanResident','2026-11-30 02:06:19'),(9,8,'Family of OtherResident','2026-11-30 02:06:19'),(10,9,'Main family','2026-11-30 02:07:26'),(11,9,'Second family','2026-11-30 02:07:26'),(12,10,'Family of StayingwithotherhouseholdResident','2026-11-30 02:07:26'),(13,11,'Family of BoarderResident','2026-11-30 02:07:27'),(14,12,'Family of TemporaryResident','2026-11-30 02:07:27'),(15,13,'Family of TemporarytoResident','2026-11-30 02:07:27'),(16,14,'Family of TemporarymorethanResident','2026-11-30 02:07:27'),(17,15,'Family of OtherResident','2026-11-30 02:07:27'),(18,16,'Main family','2026-11-30 21:03:22'),(19,16,'Second family','2026-11-30 21:03:22'),(20,17,'Family of StayingwithotherhouseholdResident','2026-11-30 21:03:23'),(21,18,'Family of BoarderResident','2026-11-30 21:03:23'),(22,19,'Family of TemporaryResident','2026-11-30 21:03:23'),(23,20,'Family of TemporarytoResident','2026-11-30 21:03:23'),(24,21,'Family of TemporarymorethanResident','2026-11-30 21:03:23'),(25,22,'Family of OtherResident','2026-11-30 21:03:23'),(26,23,'Main family','2026-11-30 21:10:00'),(27,23,'Second family','2026-11-30 21:10:00'),(28,24,'Family of StayingwithotherhouseholdResident','2026-11-30 21:10:00'),(29,25,'Family of BoarderResident','2026-11-30 21:10:00'),(30,26,'Family of TemporaryResident','2026-11-30 21:10:01'),(31,27,'Family of TemporarytoResident','2026-11-30 21:10:01'),(32,28,'Family of TemporarymorethanResident','2026-11-30 21:10:01'),(33,29,'Family of OtherResident','2026-11-30 21:10:01'),(34,30,'Main family','2026-11-30 21:15:38'),(35,30,'Second family','2026-11-30 21:15:39'),(36,31,'Family of StayingwithotherhouseholdResident','2026-11-30 21:15:39'),(37,32,'Family of BoarderResident','2026-11-30 21:15:39'),(38,33,'Family of TemporaryResident','2026-11-30 21:15:39'),(39,34,'Family of TemporarytoResident','2026-11-30 21:15:39'),(40,35,'Family of TemporarymorethanResident','2026-11-30 21:15:40'),(41,36,'Family of OtherResident','2026-11-30 21:15:40');
/*!40000 ALTER TABLE `family_units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `follow_ups`
--

DROP TABLE IF EXISTS `follow_ups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `follow_ups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `consultation_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `recommended_date` date NOT NULL,
  `instructions` text DEFAULT NULL,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fu_date` (`recommended_date`),
  KEY `fk_fu_consult` (`consultation_id`),
  CONSTRAINT `fk_fu_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `follow_ups`
--

LOCK TABLES `follow_ups` WRITE;
/*!40000 ALTER TABLE `follow_ups` DISABLE KEYS */;
/*!40000 ALTER TABLE `follow_ups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `health_services`
--

DROP TABLE IF EXISTS `health_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `health_services` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `duration_min` smallint(5) unsigned NOT NULL DEFAULT 15,
  `capacity_per_slot` smallint(5) unsigned NOT NULL DEFAULT 3,
  `requires_doctor` tinyint(1) NOT NULL DEFAULT 1,
  `assigned_user_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `fk_service_staff` (`assigned_user_id`),
  CONSTRAINT `fk_service_staff` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `health_services`
--

LOCK TABLES `health_services` WRITE;
/*!40000 ALTER TABLE `health_services` DISABLE KEYS */;
INSERT INTO `health_services` VALUES (1,'General Consultation','Check-up and consultation for common illnesses.',20,3,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(2,'Maternal and Child Health','Care for mothers and young children.',20,2,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(3,'Prenatal Checkup','Regular checkups during pregnancy.',20,2,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(4,'Postnatal Checkup','Checkups for mothers after childbirth.',20,2,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(5,'Immunization','Vaccines for infants, children and adults.',15,4,0,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(6,'Family Planning','Counselling and family planning services.',20,2,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(7,'Blood Pressure Monitoring','Blood pressure check and monitoring.',10,5,0,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(8,'Medical Certificate Request','Request for a medical certificate (requires consultation).',15,3,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(9,'Nutrition Services','Nutrition counselling and growth monitoring.',15,3,0,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(10,'Laboratory Referral','Consultation for laboratory tests and referral.',15,3,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22'),(11,'Other Barangay Health Services','Other services offered by the health center.',15,3,1,NULL,1,'2026-11-20 20:06:22','2026-11-20 20:06:22');
/*!40000 ALTER TABLE `health_services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `households`
--

DROP TABLE IF EXISTS `households`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `households` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `household_code` varchar(24) NOT NULL,
  `barangay_id` int(10) unsigned DEFAULT NULL,
  `purok_sitio` varchar(80) DEFAULT NULL,
  `address_note` varchar(255) DEFAULT NULL,
  `head_resident_id` int(10) unsigned DEFAULT NULL,
  `families_count` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `household_code` (`household_code`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `households`
--

LOCK TABLES `households` WRITE;
/*!40000 ALTER TABLE `households` DISABLE KEYS */;
INSERT INTO `households` VALUES (1,'HH-833694',5,'KK','KNN',6,2,'2026-11-30 01:46:30');
/*!40000 ALTER TABLE `households` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_transactions`
--

DROP TABLE IF EXISTS `inventory_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `medicine_id` int(10) unsigned NOT NULL,
  `batch_id` int(10) unsigned DEFAULT NULL,
  `type` enum('receive','dispense','adjust','expired_writeoff') NOT NULL,
  `quantity` int(11) NOT NULL COMMENT 'signed: + adds stock, - removes stock',
  `ref_type` varchar(30) DEFAULT NULL,
  `ref_id` int(10) unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_txn_med` (`medicine_id`,`created_at`),
  CONSTRAINT `fk_txn_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_transactions`
--

LOCK TABLES `inventory_transactions` WRITE;
/*!40000 ALTER TABLE `inventory_transactions` DISABLE KEYS */;
INSERT INTO `inventory_transactions` VALUES (1,1,1,'receive',500,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(2,2,2,'receive',300,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(3,3,3,'receive',200,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(4,4,4,'receive',20,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(5,5,5,'receive',400,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(6,6,6,'receive',400,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(7,7,7,'receive',100,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22'),(8,8,8,'receive',600,NULL,NULL,'Opening stock (sample data)',NULL,'2026-11-20 20:06:22');
/*!40000 ALTER TABLE `inventory_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medicine_batches`
--

DROP TABLE IF EXISTS `medicine_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medicine_batches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `medicine_id` int(10) unsigned NOT NULL,
  `batch_no` varchar(60) NOT NULL,
  `expiry_date` date NOT NULL,
  `qty_received` int(10) unsigned NOT NULL,
  `qty_available` int(10) unsigned NOT NULL,
  `supplier` varchar(120) DEFAULT NULL,
  `date_received` date NOT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_batch` (`medicine_id`,`batch_no`),
  KEY `idx_batch_expiry` (`expiry_date`),
  CONSTRAINT `fk_batch_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medicine_batches`
--

LOCK TABLES `medicine_batches` WRITE;
/*!40000 ALTER TABLE `medicine_batches` DISABLE KEYS */;
INSERT INTO `medicine_batches` VALUES (1,1,'PCM-A1','2028-01-20',500,500,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22'),(2,2,'AMX-A1','2027-09-20',300,300,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22'),(3,3,'CTZ-A1','2027-11-20',200,200,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22'),(4,4,'ORS-A1','2027-07-20',20,20,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22'),(5,5,'LOS-A1','2028-05-20',400,400,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22'),(6,6,'AML-A1','2028-05-20',400,400,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22'),(7,7,'SAL-OLD','2026-10-21',100,100,'Sample supplier (EXPIRED sample)','2025-10-16',NULL,'2026-11-20 20:06:22'),(8,8,'FEF-A1','2028-02-20',600,600,'Sample supplier','2026-11-20',NULL,'2026-11-20 20:06:22');
/*!40000 ALTER TABLE `medicine_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medicine_dispensations`
--

DROP TABLE IF EXISTS `medicine_dispensations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medicine_dispensations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `prescription_item_id` int(10) unsigned NOT NULL,
  `batch_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `dispensed_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_disp_item` (`prescription_item_id`),
  KEY `fk_disp_batch` (`batch_id`),
  KEY `fk_disp_user` (`dispensed_by`),
  CONSTRAINT `fk_disp_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`),
  CONSTRAINT `fk_disp_item` FOREIGN KEY (`prescription_item_id`) REFERENCES `prescription_items` (`id`),
  CONSTRAINT `fk_disp_user` FOREIGN KEY (`dispensed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medicine_dispensations`
--

LOCK TABLES `medicine_dispensations` WRITE;
/*!40000 ALTER TABLE `medicine_dispensations` DISABLE KEYS */;
/*!40000 ALTER TABLE `medicine_dispensations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medicines`
--

DROP TABLE IF EXISTS `medicines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medicines` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `generic_name` varchar(120) NOT NULL,
  `brand` varchar(120) DEFAULT NULL,
  `strength` varchar(50) NOT NULL,
  `form` varchar(40) NOT NULL,
  `unit` varchar(20) NOT NULL DEFAULT 'pc',
  `reorder_level` int(10) unsigned NOT NULL DEFAULT 20,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_medicine` (`name`,`strength`,`form`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medicines`
--

LOCK TABLES `medicines` WRITE;
/*!40000 ALTER TABLE `medicines` DISABLE KEYS */;
INSERT INTO `medicines` VALUES (1,'Paracetamol','Paracetamol',NULL,'500 mg','Tablet','tablet',100,1,'2026-11-20 20:06:22'),(2,'Amoxicillin','Amoxicillin',NULL,'500 mg','Capsule','capsule',60,1,'2026-11-20 20:06:22'),(3,'Cetirizine','Cetirizine',NULL,'10 mg','Tablet','tablet',50,1,'2026-11-20 20:06:22'),(4,'Oral Rehydration Salts','ORS',NULL,'1 sachet','Powder','sachet',30,1,'2026-11-20 20:06:22'),(5,'Losartan','Losartan potassium',NULL,'50 mg','Tablet','tablet',60,1,'2026-11-20 20:06:22'),(6,'Amlodipine','Amlodipine',NULL,'5 mg','Tablet','tablet',60,1,'2026-11-20 20:06:22'),(7,'Salbutamol','Salbutamol',NULL,'2 mg','Tablet','tablet',40,1,'2026-11-20 20:06:22'),(8,'Ferrous Sulfate + Folic Acid','Ferrous sulfate / folic acid',NULL,'Standard','Tablet','tablet',100,1,'2026-11-20 20:06:22');
/*!40000 ALTER TABLE `medicines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `link` varchar(200) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,1,'Registration successful','Welcome to CURA! Your account is ready.','dashboard.php',1,'2026-11-26 22:19:33'),(2,1,'Mobile number verified','Your mobile number 09615474560 has been verified.','profile.php',1,'2026-11-26 22:19:33'),(3,6,'Registration successful','Welcome to CURA! Your account is ready.','dashboard.php',0,'2026-11-30 01:46:47'),(4,6,'Mobile number verified','Your mobile number 09615474569 has been verified.','profile.php',0,'2026-11-30 01:46:47'),(5,1,'Appointment submitted','Blood Pressure Monitoring on Nov 30, 2026 at 8:20 AM is waiting for confirmation.','my_appointments.php',0,'2026-11-30 02:15:45');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_verifications`
--

DROP TABLE IF EXISTS `otp_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_verifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mobile` varchar(11) NOT NULL,
  `purpose` enum('register','reset') NOT NULL,
  `code_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `consumed_at` datetime DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otp_lookup` (`mobile`,`purpose`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_verifications`
--

LOCK TABLES `otp_verifications` WRITE;
/*!40000 ALTER TABLE `otp_verifications` DISABLE KEYS */;
INSERT INTO `otp_verifications` VALUES (1,'09615474560','register','8214c4cfda7feab0807c4e021ba1c927b3cb4029b24a4bd9ac5ff5aa201cf644','2026-11-26 22:24:24',1,'2026-11-26 22:19:33','::1','2026-11-26 22:19:24'),(2,'09174590878','register','1c3b1c143079f2e318abb55e4b1a1a22f86f89bbaff6166847d91e9fe793a76b','2026-11-30 01:26:15',1,'2026-11-30 01:21:15','','2026-11-30 01:21:15'),(3,'09174663201','register','7483bcf212365d98d1f5b083ed37d2d6e3650aa18a64e593a0c6dd0267f83259','2026-11-30 01:26:31',1,'2026-11-30 01:21:31','','2026-11-30 01:21:31'),(6,'09615474569','register','a92b6300225b43c4a235831bc3df10244835b6b0199ed0b332b8ff042c24cbcb','2026-11-30 01:51:30',1,'2026-11-30 01:46:47','::1','2026-11-30 01:46:30');
/*!40000 ALTER TABLE `otp_verifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_code` varchar(20) DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(80) NOT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `birth_date` date NOT NULL,
  `sex` enum('male','female') NOT NULL,
  `mobile` varchar(11) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `purok` varchar(80) DEFAULT NULL,
  `barangay` varchar(100) NOT NULL,
  `civil_status` enum('single','married','widowed','separated','live_in') DEFAULT NULL,
  `emergency_name` varchar(120) DEFAULT NULL,
  `emergency_mobile` varchar(20) DEFAULT NULL,
  `emergency_relation` varchar(60) DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL,
  `current_medications` text DEFAULT NULL,
  `consent_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `household_id` int(10) unsigned DEFAULT NULL,
  `family_unit_id` int(10) unsigned DEFAULT NULL,
  `household_role` enum('head','spouse','child','relative','non_relative','boarder','other') DEFAULT NULL,
  `living_situation` enum('owner','renter','staying_with_other_household','boarder','temporary','other') DEFAULT NULL,
  `relation_to_head` varchar(80) DEFAULT NULL,
  `stay_duration` varchar(40) DEFAULT NULL,
  `household_head_name` varchar(120) DEFAULT NULL,
  `own_family_with_you` enum('yes','no') DEFAULT NULL,
  `own_family_count` tinyint(3) unsigned DEFAULT NULL,
  `place_manager` varchar(120) DEFAULT NULL,
  `other_living` varchar(120) DEFAULT NULL,
  `qr_token` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_code` (`patient_code`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `uq_patient_qr_token` (`qr_token`),
  KEY `idx_patient_mobile` (`mobile`),
  KEY `idx_patient_name` (`last_name`,`first_name`),
  CONSTRAINT `fk_patient_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (1,'P-000001',1,'Michelle',NULL,'B, Lorete',NULL,'2026-11-05','male','09615474560',NULL,'','Purok 1','',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-26 22:19:23',NULL,'2026-11-26 22:19:23','2026-11-26 22:19:23',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(2,'P-000002',2,'Smoke',NULL,'Resident',NULL,'1995-01-15','female','09174590878',NULL,'Temporary address',NULL,'Tetuan',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-30 01:21:15',NULL,'2026-11-30 01:21:15','2026-11-30 01:21:15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(3,'P-000003',3,'Smoke',NULL,'Resident',NULL,'1995-01-15','female','09174663201',NULL,'Temporary address',NULL,'Tetuan',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-30 01:21:31',NULL,'2026-11-30 01:21:31','2026-11-30 01:21:31',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(6,'P-000006',6,'michelle',NULL,'lorete',NULL,'2026-11-26','female','09615474569','loretemichelle11@gmail.com','KNN','KK','Bolong',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-30 01:46:30',NULL,'2026-11-30 01:46:30','2026-11-30 01:46:30',1,1,'head','owner',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'27365d75586f31c0978f61913c1464cf9374380e9b33c3971b41df57d4c212da');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescription_items`
--

DROP TABLE IF EXISTS `prescription_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prescription_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` int(10) unsigned NOT NULL,
  `medicine_id` int(10) unsigned DEFAULT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `dosage` varchar(60) NOT NULL,
  `frequency` varchar(80) NOT NULL,
  `route` varchar(40) NOT NULL DEFAULT 'oral',
  `duration` varchar(60) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `instructions` varchar(255) DEFAULT NULL,
  `qty_dispensed` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_rxi_rx` (`prescription_id`),
  KEY `fk_rxi_med` (`medicine_id`),
  CONSTRAINT `fk_rxi_med` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rxi_rx` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescription_items`
--

LOCK TABLES `prescription_items` WRITE;
/*!40000 ALTER TABLE `prescription_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `prescription_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescriptions`
--

DROP TABLE IF EXISTS `prescriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prescriptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `consultation_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `doctor_id` int(10) unsigned NOT NULL,
  `status` enum('pending','partial','dispensed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rx_patient` (`patient_id`),
  KEY `fk_rx_consult` (`consultation_id`),
  KEY `fk_rx_doctor` (`doctor_id`),
  CONSTRAINT `fk_rx_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rx_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_rx_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescriptions`
--

LOCK TABLES `prescriptions` WRITE;
/*!40000 ALTER TABLE `prescriptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `prescriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rate_limits`
--

DROP TABLE IF EXISTS `rate_limits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rate_limits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bucket` varchar(120) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rate` (`bucket`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rate_limits`
--

LOCK TABLES `rate_limits` WRITE;
/*!40000 ALTER TABLE `rate_limits` DISABLE KEYS */;
INSERT INTO `rate_limits` VALUES (3,'login:::1','2026-11-26 22:19:52'),(13,'login:::1','2026-11-30 01:47:02'),(14,'login:::1','2026-11-30 01:47:05'),(15,'login:::1','2026-11-30 01:47:11'),(16,'login:::1','2026-11-30 01:47:12'),(17,'login:::1','2026-11-30 01:47:13'),(18,'login:::1','2026-11-30 01:47:20'),(19,'login:::1','2026-11-30 01:47:22'),(20,'login:::1','2026-11-30 01:47:25'),(21,'login:::1','2026-11-30 01:47:26'),(22,'login:::1','2026-11-30 02:14:31'),(23,'login:::1','2026-11-30 02:14:38'),(24,'login:::1','2026-11-30 02:15:09'),(6,'login:127.0.0.1','2026-11-27 23:27:48'),(7,'login:127.0.0.1','2026-11-27 23:28:00'),(8,'login:127.0.0.1','2026-11-27 23:32:24'),(1,'register:::1','2026-11-26 22:19:23'),(9,'register:::1','2026-11-30 01:28:08'),(10,'register:::1','2026-11-30 01:45:55'),(11,'register:::1','2026-11-30 01:46:30'),(4,'register:127.0.0.1','2026-11-27 23:27:11'),(5,'register:127.0.0.1','2026-11-27 23:27:36'),(2,'verify:::1','2026-11-26 22:19:33'),(12,'verify:::1','2026-11-30 01:46:47');
/*!40000 ALTER TABLE `rate_limits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `referrals`
--

DROP TABLE IF EXISTS `referrals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `referrals` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `consultation_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `type` enum('referral','laboratory') NOT NULL DEFAULT 'referral',
  `destination` varchar(150) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_ref_consult` (`consultation_id`),
  CONSTRAINT `fk_ref_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `referrals`
--

LOCK TABLES `referrals` WRITE;
/*!40000 ALTER TABLE `referrals` DISABLE KEYS */;
/*!40000 ALTER TABLE `referrals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `residents`
--

DROP TABLE IF EXISTS `residents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `residents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `household_id` int(10) unsigned DEFAULT NULL,
  `family_unit_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(80) NOT NULL,
  `middle_initial` varchar(1) DEFAULT NULL,
  `last_name` varchar(80) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `mobile` varchar(11) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `barangay_id` int(10) unsigned DEFAULT NULL,
  `purok_sitio` varchar(80) DEFAULT NULL,
  `street_landmark` varchar(255) DEFAULT NULL,
  `household_code` varchar(24) DEFAULT NULL,
  `living_situation` enum('owner','renter','staying_with_other_household','boarder','temporary','other') NOT NULL,
  `household_role` enum('head','spouse','child','relative','non_relative','boarder','other') DEFAULT NULL,
  `relation_to_head` varchar(80) DEFAULT NULL,
  `stay_duration` varchar(40) DEFAULT NULL,
  `families_count` tinyint(3) unsigned DEFAULT NULL,
  `family_label` varchar(80) DEFAULT NULL,
  `household_head_name` varchar(120) DEFAULT NULL,
  `own_family_with_you` enum('yes','no') DEFAULT NULL,
  `own_family_count` tinyint(3) unsigned DEFAULT NULL,
  `place_manager` varchar(120) DEFAULT NULL,
  `other_living` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_id` (`patient_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_resident_household` (`household_id`),
  KEY `idx_resident_name` (`last_name`,`first_name`),
  KEY `fk_resident_family` (`family_unit_id`),
  KEY `fk_resident_barangay` (`barangay_id`),
  CONSTRAINT `fk_resident_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_resident_family` FOREIGN KEY (`family_unit_id`) REFERENCES `family_units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_resident_household` FOREIGN KEY (`household_id`) REFERENCES `households` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_resident_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resident_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `residents`
--

LOCK TABLES `residents` WRITE;
/*!40000 ALTER TABLE `residents` DISABLE KEYS */;
INSERT INTO `residents` VALUES (1,1,1,NULL,NULL,'Michelle',NULL,'B, Lorete',NULL,'09615474560',NULL,NULL,'Purok 1','',NULL,'other',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-30 02:06:11','2026-11-30 02:06:11'),(2,2,2,NULL,NULL,'Smoke',NULL,'Resident',NULL,'09174590878',NULL,78,NULL,'Temporary address',NULL,'other',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-30 02:06:11','2026-11-30 02:06:11'),(3,3,3,NULL,NULL,'Smoke',NULL,'Resident',NULL,'09174663201',NULL,78,NULL,'Temporary address',NULL,'other',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-30 02:06:11','2026-11-30 02:06:11'),(4,6,6,1,1,'michelle',NULL,'lorete',NULL,'09615474569','loretemichelle11@gmail.com',5,'KK','KNN','HH-833694','owner','head',NULL,NULL,2,'Main family',NULL,NULL,NULL,NULL,NULL,'2026-11-30 02:06:11','2026-11-30 02:06:11');
/*!40000 ALTER TABLE `residents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'super_admin','Super Admin'),(2,'doctor','Doctor'),(3,'nurse','Nurse / Midwife'),(4,'receptionist','Barangay Health Worker / Receptionist'),(5,'resident','Resident / Patient');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schedules`
--

DROP TABLE IF EXISTS `schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schedules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `weekday` tinyint(3) unsigned NOT NULL COMMENT '0=Sunday ... 6=Saturday',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `open_time` time NOT NULL,
  `close_time` time NOT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `weekday` (`weekday`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schedules`
--

LOCK TABLES `schedules` WRITE;
/*!40000 ALTER TABLE `schedules` DISABLE KEYS */;
INSERT INTO `schedules` VALUES (1,0,0,'08:00:00','12:00:00',NULL,NULL),(2,1,1,'08:00:00','17:00:00','12:00:00','13:00:00'),(3,2,1,'08:00:00','17:00:00','12:00:00','13:00:00'),(4,3,1,'08:00:00','17:00:00','12:00:00','13:00:00'),(5,4,1,'08:00:00','17:00:00','12:00:00','13:00:00'),(6,5,1,'08:00:00','17:00:00','12:00:00','13:00:00'),(7,6,0,'08:00:00','12:00:00',NULL,NULL);
/*!40000 ALTER TABLE `schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_outbox`
--

DROP TABLE IF EXISTS `sms_outbox`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_outbox` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mobile` varchar(11) NOT NULL,
  `message` varchar(300) NOT NULL,
  `driver` varchar(20) NOT NULL,
  `status` enum('sent','failed','test') NOT NULL,
  `response` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_outbox`
--

LOCK TABLES `sms_outbox` WRITE;
/*!40000 ALTER TABLE `sms_outbox` DISABLE KEYS */;
INSERT INTO `sms_outbox` VALUES (1,'09615474560','OTP (register) - code not logged','test','test','','2026-11-26 22:19:24'),(2,'09174590878','OTP (register) - code not logged','test','test','','2026-11-30 01:21:15'),(3,'09174663201','OTP (register) - code not logged','test','test','','2026-11-30 01:21:31'),(4,'09171679683','OTP (register) - code not logged','test','test','','2026-11-30 01:22:08'),(5,'09179931372','OTP (register) - code not logged','test','test','','2026-11-30 01:39:38'),(6,'09615474569','OTP (register) - code not logged','test','test','','2026-11-30 01:46:30'),(7,'09173116691','OTP (register) - code not logged','test','test','','2026-11-30 02:06:25'),(8,'09179298577','OTP (register) - code not logged','test','test','','2026-11-30 02:07:28'),(9,'09176689559','OTP (register) - code not logged','test','test','','2026-11-30 21:03:18'),(10,'09176513697','OTP (register) - code not logged','test','test','','2026-11-30 21:09:54'),(11,'09179667483','OTP (register) - code not logged','test','test','','2026-11-30 21:15:38');
/*!40000 ALTER TABLE `sms_outbox` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_profiles`
--

DROP TABLE IF EXISTS `staff_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_profiles` (
  `user_id` int(10) unsigned NOT NULL,
  `position` varchar(80) DEFAULT NULL,
  `license_no` varchar(60) DEFAULT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_profiles`
--

LOCK TABLES `staff_profiles` WRITE;
/*!40000 ALTER TABLE `staff_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES ('booking_window_days','30'),('cancel_hours_before','2'),('center_address',''),('center_barangay',''),('center_email',''),('center_name','Barangay Health Center'),('center_phone',''),('emergency_note','Emergency? Do not wait for an appointment. Go to the nearest hospital or call 911 right away.'),('max_active_appointments','3'),('same_day_cutoff_min','30'),('session_timeout_min','30');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` tinyint(3) unsigned NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `mobile` varchar(11) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `mobile_verified_at` datetime DEFAULT NULL,
  `failed_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `mobile` (`mobile`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,5,'Michelle',NULL,'B, Lorete',NULL,'09615474560',NULL,'$2y$10$2dx4gLDpkyMUQ7yFMrqVRuAuFpyKozrgnTMIVei31mKwqA3Ht0iOm',1,'2026-11-26 22:19:33',0,NULL,'2026-11-30 02:15:09',0,NULL,'2026-11-26 22:19:23','2026-11-30 02:15:09'),(2,5,'Smoke',NULL,'Resident',NULL,'09174590878','smoke.cd2b0ec3@example.test','$2y$10$3mjf92gKmR9OcdactZ.nIesphGKDGvCG4LWVVZXWX9EA0Eq3KWvSG',0,NULL,0,NULL,NULL,0,NULL,'2026-11-30 01:21:15','2026-11-30 01:21:15'),(3,5,'Smoke',NULL,'Resident',NULL,'09174663201','smoke.9daa436d@example.test','$2y$10$MXAZSq5BdzbHO7J7i0ocwu3Nzbeml9lpte3uPjHR6Sxos/uFpQoru',0,NULL,0,NULL,NULL,0,NULL,'2026-11-30 01:21:31','2026-11-30 01:21:31'),(6,5,'michelle',NULL,'lorete',NULL,'09615474569','loretemichelle11@gmail.com','$2y$10$a.KlHmmxmn6QplgZw71Ouen1lp6IkWmO5b5YtrICCNO3GlneCPObq',1,'2026-11-30 01:46:47',0,NULL,NULL,0,NULL,'2026-11-30 01:46:30','2026-11-30 01:46:47');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `visits`
--

DROP TABLE IF EXISTS `visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int(10) unsigned NOT NULL,
  `appointment_id` int(10) unsigned NOT NULL,
  `visit_date` date NOT NULL,
  `queue_no` smallint(5) unsigned NOT NULL,
  `priority` enum('normal','urgent') NOT NULL DEFAULT 'normal',
  `arrived_at` datetime NOT NULL,
  `nurse_id` int(10) unsigned DEFAULT NULL,
  `doctor_id` int(10) unsigned DEFAULT NULL,
  `triage_note` varchar(255) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_id` (`appointment_id`),
  UNIQUE KEY `uq_queue_day` (`visit_date`,`queue_no`),
  KEY `idx_visit_patient` (`patient_id`),
  CONSTRAINT `fk_visit_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `fk_visit_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `visits`
--

LOCK TABLES `visits` WRITE;
/*!40000 ALTER TABLE `visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `visits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vital_signs`
--

DROP TABLE IF EXISTS `vital_signs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vital_signs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `visit_id` int(10) unsigned NOT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `bp_systolic` smallint(5) unsigned DEFAULT NULL,
  `bp_diastolic` smallint(5) unsigned DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `weight_kg` decimal(5,1) DEFAULT NULL,
  `height_cm` decimal(5,1) DEFAULT NULL,
  `bmi` decimal(4,1) DEFAULT NULL,
  `pulse` smallint(5) unsigned DEFAULT NULL,
  `resp_rate` smallint(5) unsigned DEFAULT NULL,
  `spo2` smallint(5) unsigned DEFAULT NULL,
  `chief_complaint` text DEFAULT NULL,
  `nursing_notes` text DEFAULT NULL,
  `flags` varchar(255) DEFAULT NULL,
  `recorded_by` int(10) unsigned NOT NULL,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_vs_patient` (`patient_id`,`recorded_at`),
  KEY `fk_vs_visit` (`visit_id`),
  KEY `fk_vs_user` (`recorded_by`),
  CONSTRAINT `fk_vs_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_vs_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vital_signs`
--

LOCK TABLES `vital_signs` WRITE;
/*!40000 ALTER TABLE `vital_signs` DISABLE KEYS */;
/*!40000 ALTER TABLE `vital_signs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'cura'
--

--
-- Dumping routines for database 'cura'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16  9:40:24

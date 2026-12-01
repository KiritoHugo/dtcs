-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: newdb
-- ------------------------------------------------------
-- Server version	9.7.1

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

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '274a51f4-8197-11f1-be74-74d4dd1e14da:1-41146';

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `loggable_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `loggable_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `severity` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INFO',
  `result` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logged_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_loggable_type_loggable_id_index` (`loggable_type`,`loggable_id`),
  KEY `idx_activity_user_created` (`user_id`,`created_at`),
  KEY `idx_activity_module_severity` (`module`,`severity`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=689 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-10-17 20:41:31','2026-10-17 20:41:31','2026-10-17 20:41:31'),(2,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-17 20:43:08','2026-10-17 20:43:08','2026-10-17 20:43:08'),(3,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-17 20:48:09','2026-10-17 20:48:09','2026-10-17 20:48:09'),(4,9,'Super Admin Created','Security','Super Administrator account [superadmin@dtcs.com] (ID: 9) was provisioned via CLI console command.',NULL,NULL,'127.0.0.1 (CLI)','CRITICAL','SUCCESS','2026-10-17 20:49:19','2026-10-17 20:49:19','2026-10-17 20:49:19'),(5,9,'Login','Authentication','User [superadmin@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-17 20:49:26','2026-10-17 20:49:26','2026-10-17 20:49:26'),(6,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-17 20:49:43','2026-10-17 20:49:43','2026-10-17 20:49:43'),(7,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-17 20:55:53','2026-10-17 20:55:53','2026-10-17 20:55:53'),(8,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-17 20:55:57','2026-10-17 20:55:57','2026-10-17 20:55:57'),(9,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-17 21:00:17','2026-10-17 21:00:17','2026-10-17 21:00:17'),(10,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 18:57:27','2026-10-18 18:57:27','2026-10-18 18:57:27'),(11,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 19:00:33','2026-10-18 19:00:33','2026-10-18 19:00:33'),(12,1,'Session Unlocked','Authentication','Session unlocked with correct password for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 19:05:58','2026-10-18 19:05:58','2026-10-18 19:05:58'),(13,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 19:10:07','2026-10-18 19:10:07','2026-10-18 19:10:07'),(14,1,'Session Unlocked','Authentication','Session unlocked with correct password for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 19:12:24','2026-10-18 19:12:24','2026-10-18 19:12:24'),(15,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 19:16:07','2026-10-18 19:16:07','2026-10-18 19:16:07'),(16,1,'Session Unlocked','Authentication','Session unlocked with correct password for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:04:46','2026-10-18 20:04:46','2026-10-18 20:04:46'),(17,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:05:01','2026-10-18 20:05:01','2026-10-18 20:05:01'),(18,9,'Session Replaced','Authentication','Account superadmin@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 20:05:47','2026-10-18 20:05:47','2026-10-18 20:05:47'),(19,9,'Login','Authentication','User [superadmin@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:05:47','2026-10-18 20:05:47','2026-10-18 20:05:47'),(20,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:06:59','2026-10-18 20:06:59','2026-10-18 20:06:59'),(21,9,'Database Backup Failed','Backup & Maintenance','Database backup failed for run #1. Error: mysqldump failed: \'mysqldump\' is not recognized as an internal or external command,\r\noperable program or batch file.',NULL,NULL,NULL,'CRITICAL','FAILED','2026-10-18 20:07:28','2026-10-18 20:07:28','2026-10-18 20:07:28'),(22,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:08:06','2026-10-18 20:08:06','2026-10-18 20:08:06'),(23,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:08:17','2026-10-18 20:08:17','2026-10-18 20:08:17'),(24,9,'Audit Vault Exported','Audit Vault','Super Administrator exported audit trail records to CSV.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 20:08:20','2026-10-18 20:08:20','2026-10-18 20:08:20'),(25,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:08:29','2026-10-18 20:08:29','2026-10-18 20:08:29'),(26,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 20:15:07','2026-10-18 20:15:07','2026-10-18 20:15:07'),(27,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:47:48','2026-10-18 20:47:48','2026-10-18 20:47:48'),(28,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 20:54:07','2026-10-18 20:54:07','2026-10-18 20:54:07'),(29,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 20:55:20','2026-10-18 20:55:20','2026-10-18 20:55:20'),(30,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-10-18 20:59:07','2026-10-18 20:59:07','2026-10-18 20:59:07'),(31,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-10-18 21:22:19','2026-10-18 21:22:19','2026-10-18 21:22:19'),(32,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-01 21:00:57','2026-11-01 21:00:57','2026-11-01 21:00:57'),(33,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-01 21:06:20','2026-11-01 21:06:20','2026-11-01 21:06:20'),(34,9,'Session Replaced','Authentication','Account superadmin@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-01 21:06:51','2026-11-01 21:06:51','2026-11-01 21:06:51'),(35,9,'Login','Authentication','User [superadmin@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-01 21:06:51','2026-11-01 21:06:51','2026-11-01 21:06:51'),(36,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-01 21:13:59','2026-11-01 21:13:59','2026-11-01 21:13:59'),(37,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-01 21:17:48','2026-11-01 21:17:48','2026-11-01 21:17:48'),(38,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-01 21:22:59','2026-11-01 21:22:59','2026-11-01 21:22:59'),(39,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-01 21:49:11','2026-11-01 21:49:11','2026-11-01 21:49:11'),(40,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-01 21:52:59','2026-11-01 21:52:59','2026-11-01 21:52:59'),(41,9,'Session Unlocked','Authentication','Session unlocked with correct password for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-01 22:51:56','2026-11-01 22:51:56','2026-11-01 22:51:56'),(42,9,'Session Replaced','Authentication','Account superadmin@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 16:44:02','2026-11-02 16:44:02','2026-11-02 16:44:02'),(43,9,'Login','Authentication','User [superadmin@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 16:44:02','2026-11-02 16:44:02','2026-11-02 16:44:02'),(44,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 16:45:18','2026-11-02 16:45:18','2026-11-02 16:45:18'),(45,9,'Session Locked','Authentication','User session locked due to inactivity for account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 16:49:27','2026-11-02 16:49:27','2026-11-02 16:49:27'),(46,9,'Logout','Authentication','User [superadmin@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 19:59:57','2026-11-02 19:59:57','2026-11-02 19:59:57'),(47,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 20:00:03','2026-11-02 20:00:03','2026-11-02 20:00:03'),(48,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 20:03:40','2026-11-02 20:03:40','2026-11-02 20:03:40'),(49,1,'Session Unlocked','Authentication','Session unlocked with correct password for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 20:36:39','2026-11-02 20:36:39','2026-11-02 20:36:39'),(50,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 20:43:40','2026-11-02 20:43:40','2026-11-02 20:43:40'),(51,1,'Session Unlocked','Authentication','Session unlocked with correct password for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 21:18:29','2026-11-02 21:18:29','2026-11-02 21:18:29'),(52,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 21:54:24','2026-11-02 21:54:24','2026-11-02 21:54:24'),(53,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 21:54:29','2026-11-02 21:54:29','2026-11-02 21:54:29'),(54,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 21:58:39','2026-11-02 21:58:39','2026-11-02 21:58:39'),(55,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 22:12:04','2026-11-02 22:12:04','2026-11-02 22:12:04'),(56,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 22:15:39','2026-11-02 22:15:39','2026-11-02 22:15:39'),(57,2,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-02 22:18:19','2026-11-02 22:18:19','2026-11-02 22:18:19'),(58,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 22:18:23','2026-11-02 22:18:23','2026-11-02 22:18:23'),(59,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 22:21:39','2026-11-02 22:21:39','2026-11-02 22:21:39'),(60,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 22:28:41','2026-11-02 22:28:41','2026-11-02 22:28:41'),(61,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 22:32:39','2026-11-02 22:32:39','2026-11-02 22:32:39'),(62,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-02 22:56:41','2026-11-02 22:56:41','2026-11-02 22:56:41'),(63,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #PAT-2026-0001 (Juan Santos Dela Cruz). Provider: EvidenceMD API Provider','App\\Models\\Patient',1,'127.0.0.1','INFO','SUCCESS','2026-11-02 22:57:40','2026-11-02 22:57:40','2026-11-02 22:57:40'),(64,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-02 23:06:39','2026-11-02 23:06:39','2026-11-02 23:06:39'),(65,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-03 04:57:38','2026-11-03 04:57:38','2026-11-03 04:57:38'),(66,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-03 04:57:38','2026-11-03 04:57:38','2026-11-03 04:57:38'),(67,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-03 05:01:40','2026-11-03 05:01:40','2026-11-03 05:01:40'),(68,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:32:24','2026-11-05 21:32:24','2026-11-05 21:32:24'),(69,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:33:24','2026-11-05 21:33:24','2026-11-05 21:33:24'),(70,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-05 21:33:34','2026-11-05 21:33:34','2026-11-05 21:33:34'),(71,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:33:34','2026-11-05 21:33:34','2026-11-05 21:33:34'),(72,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:37:36','2026-11-05 21:37:36','2026-11-05 21:37:36'),(73,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:37:49','2026-11-05 21:37:49','2026-11-05 21:37:49'),(74,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:38:00','2026-11-05 21:38:00','2026-11-05 21:38:00'),(75,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:38:07','2026-11-05 21:38:07','2026-11-05 21:38:07'),(76,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:38:57','2026-11-05 21:38:57','2026-11-05 21:38:57'),(77,8,'Login','Authentication','User [orcoord@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 21:39:01','2026-11-05 21:39:01','2026-11-05 21:39:01'),(78,8,'Session Locked','Authentication','User session locked due to inactivity for account [orcoord@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-05 21:42:44','2026-11-05 21:42:44','2026-11-05 21:42:44'),(79,8,'Session Unlocked','Authentication','Session unlocked with correct password for account [orcoord@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 22:02:46','2026-11-05 22:02:46','2026-11-05 22:02:46'),(80,8,'Session Locked','Authentication','User session locked due to inactivity for account [orcoord@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-05 22:11:43','2026-11-05 22:11:43','2026-11-05 22:11:43'),(81,8,'Session Unlocked','Authentication','Session unlocked with correct password for account [orcoord@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 22:31:25','2026-11-05 22:31:25','2026-11-05 22:31:25'),(82,8,'Session Locked','Authentication','User session locked due to inactivity for account [orcoord@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-05 22:40:43','2026-11-05 22:40:43','2026-11-05 22:40:43'),(83,8,'Session Unlocked','Authentication','Session unlocked with correct password for account [orcoord@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 23:44:18','2026-11-05 23:44:18','2026-11-05 23:44:18'),(84,8,'Logout','Authentication','User [orcoord@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 23:45:53','2026-11-05 23:45:53','2026-11-05 23:45:53'),(85,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 23:45:58','2026-11-05 23:45:58','2026-11-05 23:45:58'),(86,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 23:46:28','2026-11-05 23:46:28','2026-11-05 23:46:28'),(87,7,'Login','Authentication','User [dietitian@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-05 23:46:33','2026-11-05 23:46:33','2026-11-05 23:46:33'),(88,7,'Session Locked','Authentication','User session locked due to inactivity for account [dietitian@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-05 23:50:44','2026-11-05 23:50:44','2026-11-05 23:50:44'),(89,7,'Session Unlocked','Authentication','Session unlocked with correct password for account [dietitian@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 00:07:44','2026-11-06 00:07:44','2026-11-06 00:07:44'),(90,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 00:08:43','2026-11-06 00:08:43','2026-11-06 00:08:43'),(91,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 00:15:08','2026-11-06 00:15:08','2026-11-06 00:15:08'),(92,7,'Session Locked','Authentication','User session locked due to inactivity for account [dietitian@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 00:15:44','2026-11-06 00:15:44','2026-11-06 00:15:44'),(93,7,'Session Unlocked','Authentication','Session unlocked with correct password for account [dietitian@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 00:32:09','2026-11-06 00:32:09','2026-11-06 00:32:09'),(94,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 00:32:16','2026-11-06 00:32:16','2026-11-06 00:32:16'),(95,7,'Session Locked','Authentication','User session locked due to inactivity for account [dietitian@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 00:35:44','2026-11-06 00:35:44','2026-11-06 00:35:44'),(96,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 00:38:44','2026-11-06 00:38:44','2026-11-06 00:38:44'),(97,7,'Session Unlocked','Authentication','Session unlocked with correct password for account [dietitian@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 00:46:17','2026-11-06 00:46:17','2026-11-06 00:46:17'),(98,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-06 00:46:17','2026-11-06 00:46:17','2026-11-06 00:46:17'),(99,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 00:52:03','2026-11-06 00:52:03','2026-11-06 00:52:03'),(100,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 00:55:40','2026-11-06 00:55:40','2026-11-06 00:55:40'),(101,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 01:10:29','2026-11-06 01:10:29','2026-11-06 01:10:29'),(102,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 01:18:44','2026-11-06 01:18:44','2026-11-06 01:18:44'),(103,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-06 01:23:59','2026-11-06 01:23:59','2026-11-06 01:23:59'),(104,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-06 01:29:36','2026-11-06 01:29:36','2026-11-06 01:29:36'),(105,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 17:56:23','2026-11-07 17:56:23','2026-11-07 17:56:23'),(106,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 17:57:25','2026-11-07 17:57:25','2026-11-07 17:57:25'),(107,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 17:57:38','2026-11-07 17:57:38','2026-11-07 17:57:38'),(108,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 17:57:38','2026-11-07 17:57:38','2026-11-07 17:57:38'),(109,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 18:05:27','2026-11-07 18:05:27','2026-11-07 18:05:27'),(110,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 18:17:57','2026-11-07 18:17:57','2026-11-07 18:17:57'),(111,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 18:22:42','2026-11-07 18:22:42','2026-11-07 18:22:42'),(112,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 18:36:03','2026-11-07 18:36:03','2026-11-07 18:36:03'),(113,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 18:43:27','2026-11-07 18:43:27','2026-11-07 18:43:27'),(114,2,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-07 18:53:17','2026-11-07 18:53:17','2026-11-07 18:53:17'),(115,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 18:53:21','2026-11-07 18:53:21','2026-11-07 18:53:21'),(116,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 18:59:31','2026-11-07 18:59:31','2026-11-07 18:59:31'),(117,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 18:59:49','2026-11-07 18:59:49','2026-11-07 18:59:49'),(118,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 19:00:21','2026-11-07 19:00:21','2026-11-07 19:00:21'),(119,7,'Session Replaced','Authentication','Account dietitian@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 19:00:27','2026-11-07 19:00:27','2026-11-07 19:00:27'),(120,7,'Login','Authentication','User [dietitian@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 19:00:27','2026-11-07 19:00:27','2026-11-07 19:00:27'),(121,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:00:27','2026-11-07 19:00:27','2026-11-07 19:00:27'),(122,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:00:38','2026-11-07 19:00:38','2026-11-07 19:00:38'),(123,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:00:41','2026-11-07 19:00:41','2026-11-07 19:00:41'),(124,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:10','2026-11-07 19:02:10','2026-11-07 19:02:10'),(125,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:12','2026-11-07 19:02:12','2026-11-07 19:02:12'),(126,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:12','2026-11-07 19:02:12','2026-11-07 19:02:12'),(127,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:13','2026-11-07 19:02:13','2026-11-07 19:02:13'),(128,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:13','2026-11-07 19:02:13','2026-11-07 19:02:13'),(129,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:13','2026-11-07 19:02:13','2026-11-07 19:02:13'),(130,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:13','2026-11-07 19:02:13','2026-11-07 19:02:13'),(131,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:16','2026-11-07 19:02:16','2026-11-07 19:02:16'),(132,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:02:17','2026-11-07 19:02:17','2026-11-07 19:02:17'),(133,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:13:10','2026-11-07 19:13:10','2026-11-07 19:13:10'),(134,7,'Unauthorized Access Attempt','Security','User [dietitian@dtcs.com] (ID: 7) attempted unauthorized access to route [diet/dashboard] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-07 19:13:13','2026-11-07 19:13:13','2026-11-07 19:13:13'),(135,7,'Logout','Authentication','User [dietitian@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 19:13:40','2026-11-07 19:13:40','2026-11-07 19:13:40'),(136,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 19:13:53','2026-11-07 19:13:53','2026-11-07 19:13:53'),(137,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 19:23:26','2026-11-07 19:23:26','2026-11-07 19:23:26'),(138,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 19:28:22','2026-11-07 19:28:22','2026-11-07 19:28:22'),(139,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 19:44:26','2026-11-07 19:44:26','2026-11-07 19:44:26'),(140,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 20:07:42','2026-11-07 20:07:42','2026-11-07 20:07:42'),(141,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 20:08:26','2026-11-07 20:08:26','2026-11-07 20:08:26'),(142,6,'Failed Login','Authentication','Failed login attempt (#1) for user account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-07 20:08:50','2026-11-07 20:08:50','2026-11-07 20:08:50'),(143,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 20:08:54','2026-11-07 20:08:54','2026-11-07 20:08:54'),(144,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 20:10:03','2026-11-07 20:10:03','2026-11-07 20:10:03'),(145,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 20:10:11','2026-11-07 20:10:11','2026-11-07 20:10:11'),(146,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 20:14:26','2026-11-07 20:14:26','2026-11-07 20:14:26'),(147,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 20:30:19','2026-11-07 20:30:19','2026-11-07 20:30:19'),(148,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 20:39:26','2026-11-07 20:39:26','2026-11-07 20:39:26'),(149,2,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-07 21:29:47','2026-11-07 21:29:47','2026-11-07 21:29:47'),(150,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 21:29:51','2026-11-07 21:29:51','2026-11-07 21:29:51'),(151,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 21:32:44','2026-11-07 21:32:44','2026-11-07 21:32:44'),(152,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 21:33:21','2026-11-07 21:33:21','2026-11-07 21:33:21'),(153,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 21:42:26','2026-11-07 21:42:26','2026-11-07 21:42:26'),(154,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 22:25:04','2026-11-07 22:25:04','2026-11-07 22:25:04'),(155,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 22:25:10','2026-11-07 22:25:10','2026-11-07 22:25:10'),(156,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 22:25:19','2026-11-07 22:25:19','2026-11-07 22:25:19'),(157,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 22:30:27','2026-11-07 22:30:27','2026-11-07 22:30:27'),(158,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 23:27:18','2026-11-07 23:27:18','2026-11-07 23:27:18'),(159,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 23:27:22','2026-11-07 23:27:22','2026-11-07 23:27:22'),(160,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 23:27:40','2026-11-07 23:27:40','2026-11-07 23:27:40'),(161,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-07 23:31:49','2026-11-07 23:31:49','2026-11-07 23:31:49'),(162,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-07 23:38:10','2026-11-07 23:38:10','2026-11-07 23:38:10'),(163,6,'Session Replaced','Authentication','Account pharmacist@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-08 21:40:23','2026-11-08 21:40:23','2026-11-08 21:40:23'),(164,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:40:23','2026-11-08 21:40:23','2026-11-08 21:40:23'),(165,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:41:16','2026-11-08 21:41:16','2026-11-08 21:41:16'),(166,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:41:23','2026-11-08 21:41:23','2026-11-08 21:41:23'),(167,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #PAT-2026-0001 (Juan Santos Dela Cruz). Provider: EvidenceMD API Provider','App\\Models\\Patient',1,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:43:24','2026-11-08 21:43:24','2026-11-08 21:43:24'),(168,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #PAT-2026-0001 (Juan Santos Dela Cruz). Provider: EvidenceMD API Provider','App\\Models\\Patient',1,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:43:29','2026-11-08 21:43:29','2026-11-08 21:43:29'),(169,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #PAT-2026-0001 (Juan Santos Dela Cruz). Provider: EvidenceMD API Provider','App\\Models\\Patient',1,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:43:30','2026-11-08 21:43:30','2026-11-08 21:43:30'),(170,2,'Executed MediSense AI Task: CLINICAL_SERVICE_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'CLINICAL_SERVICE_ASSISTANCE\' for Patient #PAT-2026-0001 (Juan Santos Dela Cruz). Provider: EvidenceMD API Provider','App\\Models\\Patient',1,'127.0.0.1','INFO','SUCCESS','2026-11-08 21:43:32','2026-11-08 21:43:32','2026-11-08 21:43:32'),(171,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-08 21:48:18','2026-11-08 21:48:18','2026-11-08 21:48:18'),(172,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:33:33','2026-11-08 22:33:33','2026-11-08 22:33:33'),(173,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:33:42','2026-11-08 22:33:42','2026-11-08 22:33:42'),(174,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:33:53','2026-11-08 22:33:53','2026-11-08 22:33:53'),(175,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:34:05','2026-11-08 22:34:05','2026-11-08 22:34:05'),(176,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:34:13','2026-11-08 22:34:13','2026-11-08 22:34:13'),(177,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:35:32','2026-11-08 22:35:32','2026-11-08 22:35:32'),(178,9,'Failed Login','Authentication','Failed login attempt (#1) for user account [superadmin@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-08 22:35:40','2026-11-08 22:35:40','2026-11-08 22:35:40'),(179,9,'Login','Authentication','User [superadmin@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:35:49','2026-11-08 22:35:49','2026-11-08 22:35:49'),(180,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:36:18','2026-11-08 22:36:18','2026-11-08 22:36:18'),(181,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:37:10','2026-11-08 22:37:10','2026-11-08 22:37:10'),(182,9,'Logout','Authentication','User [superadmin@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:37:52','2026-11-08 22:37:52','2026-11-08 22:37:52'),(183,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:38:02','2026-11-08 22:38:02','2026-11-08 22:38:02'),(184,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:40:06','2026-11-08 22:40:06','2026-11-08 22:40:06'),(185,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:40:25','2026-11-08 22:40:25','2026-11-08 22:40:25'),(186,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:40:34','2026-11-08 22:40:34','2026-11-08 22:40:34'),(187,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-08 22:44:18','2026-11-08 22:44:18','2026-11-08 22:44:18'),(188,6,'Failed Login','Authentication','Failed login attempt (#1) for user account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-08 22:44:45','2026-11-08 22:44:45','2026-11-08 22:44:45'),(189,6,'Session Replaced','Authentication','Account pharmacist@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-08 22:44:51','2026-11-08 22:44:51','2026-11-08 22:44:51'),(190,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 22:44:51','2026-11-08 22:44:51','2026-11-08 22:44:51'),(191,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-08 22:51:18','2026-11-08 22:51:18','2026-11-08 22:51:18'),(192,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-08 23:04:23','2026-11-08 23:04:23','2026-11-08 23:04:23'),(193,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-08 23:27:12','2026-11-08 23:27:12','2026-11-08 23:27:12'),(194,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-09 01:24:17','2026-11-09 01:24:17','2026-11-09 01:24:17'),(195,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-09 01:28:16','2026-11-09 01:28:16','2026-11-09 01:28:16'),(196,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-09 02:01:51','2026-11-09 02:01:51','2026-11-09 02:01:51'),(197,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-09 02:12:18','2026-11-09 02:12:18','2026-11-09 02:12:18'),(198,6,'Session Replaced','Authentication','Account pharmacist@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 19:46:35','2026-11-10 19:46:35','2026-11-10 19:46:35'),(199,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 19:46:35','2026-11-10 19:46:35','2026-11-10 19:46:35'),(200,6,'Session Replaced','Authentication','Account pharmacist@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 19:48:55','2026-11-10 19:48:55','2026-11-10 19:48:55'),(201,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 19:48:55','2026-11-10 19:48:55','2026-11-10 19:48:55'),(202,6,'Session Replaced','Authentication','Account pharmacist@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 19:49:21','2026-11-10 19:49:21','2026-11-10 19:49:21'),(203,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 19:49:21','2026-11-10 19:49:21','2026-11-10 19:49:21'),(204,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 19:53:54','2026-11-10 19:53:54','2026-11-10 19:53:54'),(205,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 19:53:57','2026-11-10 19:53:57','2026-11-10 19:53:57'),(206,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 19:58:42','2026-11-10 19:58:42','2026-11-10 19:58:42'),(207,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:01:38','2026-11-10 20:01:38','2026-11-10 20:01:38'),(208,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 20:05:35','2026-11-10 20:05:35','2026-11-10 20:05:35'),(209,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:05:42','2026-11-10 20:05:42','2026-11-10 20:05:42'),(210,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:20:33','2026-11-10 20:20:33','2026-11-10 20:20:33'),(211,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:20:40','2026-11-10 20:20:40','2026-11-10 20:20:40'),(212,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:21:59','2026-11-10 20:21:59','2026-11-10 20:21:59'),(213,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:22:05','2026-11-10 20:22:05','2026-11-10 20:22:05'),(214,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 20:33:42','2026-11-10 20:33:42','2026-11-10 20:33:42'),(215,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:34:25','2026-11-10 20:34:25','2026-11-10 20:34:25'),(216,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 20:43:28','2026-11-10 20:43:28','2026-11-10 20:43:28'),(217,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 20:43:30','2026-11-10 20:43:30','2026-11-10 20:43:30'),(218,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 21:03:43','2026-11-10 21:03:43','2026-11-10 21:03:43'),(219,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:09:52','2026-11-10 21:09:52','2026-11-10 21:09:52'),(220,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:10:00','2026-11-10 21:10:00','2026-11-10 21:10:00'),(221,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:10:10','2026-11-10 21:10:10','2026-11-10 21:10:10'),(222,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 21:20:43','2026-11-10 21:20:43','2026-11-10 21:20:43'),(223,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:25:47','2026-11-10 21:25:47','2026-11-10 21:25:47'),(224,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 21:30:43','2026-11-10 21:30:43','2026-11-10 21:30:43'),(225,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:32:46','2026-11-10 21:32:46','2026-11-10 21:32:46'),(226,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:32:54','2026-11-10 21:32:54','2026-11-10 21:32:54'),(227,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 21:36:54','2026-11-10 21:36:54','2026-11-10 21:36:54'),(228,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:36:55','2026-11-10 21:36:55','2026-11-10 21:36:55'),(229,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:37:02','2026-11-10 21:37:02','2026-11-10 21:37:02'),(230,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 21:42:43','2026-11-10 21:42:43','2026-11-10 21:42:43'),(231,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharmacist@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 21:54:32','2026-11-10 21:54:32','2026-11-10 21:54:32'),(232,6,'Logout','Authentication','User [pharmacist@dtcs.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:02:28','2026-11-10 22:02:28','2026-11-10 22:02:28'),(233,2,'Failed Login','Authentication','Failed login attempt (#1) for user account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-10 22:08:31','2026-11-10 22:08:31','2026-11-10 22:08:31'),(234,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:15:55','2026-11-10 22:15:55','2026-11-10 22:15:55'),(235,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:17:48','2026-11-10 22:17:48','2026-11-10 22:17:48'),(236,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:17:48','2026-11-10 22:17:48','2026-11-10 22:17:48'),(237,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:17:59','2026-11-10 22:17:59','2026-11-10 22:17:59'),(238,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:18:10','2026-11-10 22:18:10','2026-11-10 22:18:10'),(239,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:18:24','2026-11-10 22:18:24','2026-11-10 22:18:24'),(240,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-10 22:18:24','2026-11-10 22:18:24','2026-11-10 22:18:24'),(241,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-10 22:25:43','2026-11-10 22:25:43','2026-11-10 22:25:43'),(242,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:01:47','2026-11-11 19:01:47','2026-11-11 19:01:47'),(243,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:02:00','2026-11-11 19:02:00','2026-11-11 19:02:00'),(244,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:02:00','2026-11-11 19:02:00','2026-11-11 19:02:00'),(245,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:02:45','2026-11-11 19:02:45','2026-11-11 19:02:45'),(246,1,'Session Replaced','Authentication','Account kirito.zoldyck75@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 19:06:38','2026-11-11 19:06:38','2026-11-11 19:06:38'),(247,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:06:38','2026-11-11 19:06:38','2026-11-11 19:06:38'),(248,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:07:24','2026-11-11 19:07:24','2026-11-11 19:07:24'),(249,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:07:35','2026-11-11 19:07:35','2026-11-11 19:07:35'),(250,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:07:46','2026-11-11 19:07:46','2026-11-11 19:07:46'),(251,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:08:12','2026-11-11 19:08:12','2026-11-11 19:08:12'),(252,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:08:22','2026-11-11 19:08:22','2026-11-11 19:08:22'),(253,6,'Login','Authentication','User [pharmacist@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:08:26','2026-11-11 19:08:26','2026-11-11 19:08:26'),(254,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:11:42','2026-11-11 19:11:42','2026-11-11 19:11:42'),(255,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:11:51','2026-11-11 19:11:51','2026-11-11 19:11:51'),(256,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:11:51','2026-11-11 19:11:51','2026-11-11 19:11:51'),(257,1,'User Updated','User Management','User account [shekardraw@gmail.com] (Pedro Garcia) was updated by admin.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:12:39','2026-11-11 19:12:39','2026-11-11 19:12:39'),(258,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:12:46','2026-11-11 19:12:46','2026-11-11 19:12:46'),(259,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:12:56','2026-11-11 19:12:56','2026-11-11 19:12:56'),(260,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:13:10','2026-11-11 19:13:10','2026-11-11 19:13:10'),(261,6,'Session Replaced','Authentication','Account shekardraw@gmail.com completed OTP and replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 19:13:14','2026-11-11 19:13:14','2026-11-11 19:13:14'),(262,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:13:14','2026-11-11 19:13:14','2026-11-11 19:13:14'),(263,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 19:38:50','2026-11-11 19:38:50','2026-11-11 19:38:50'),(264,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:38:53','2026-11-11 19:38:53','2026-11-11 19:38:53'),(265,6,'Logout','Authentication','User [shekardraw@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:38:57','2026-11-11 19:38:57','2026-11-11 19:38:57'),(266,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:39:10','2026-11-11 19:39:10','2026-11-11 19:39:10'),(267,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:39:22','2026-11-11 19:39:22','2026-11-11 19:39:22'),(268,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:39:22','2026-11-11 19:39:22','2026-11-11 19:39:22'),(269,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 19:44:34','2026-11-11 19:44:34','2026-11-11 19:44:34'),(270,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:46:35','2026-11-11 19:46:35','2026-11-11 19:46:35'),(271,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:46:50','2026-11-11 19:46:50','2026-11-11 19:46:50'),(272,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 19:46:50','2026-11-11 19:46:50','2026-11-11 19:46:50'),(273,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 19:50:34','2026-11-11 19:50:34','2026-11-11 19:50:34'),(274,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:30:12','2026-11-11 20:30:12','2026-11-11 20:30:12'),(275,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:40:50','2026-11-11 20:40:50','2026-11-11 20:40:50'),(276,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:41:09','2026-11-11 20:41:09','2026-11-11 20:41:09'),(277,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:42:40','2026-11-11 20:42:40','2026-11-11 20:42:40'),(278,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:43:02','2026-11-11 20:43:02','2026-11-11 20:43:02'),(279,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:43:02','2026-11-11 20:43:02','2026-11-11 20:43:02'),(280,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:45:09','2026-11-11 20:45:09','2026-11-11 20:45:09'),(281,9,'OTP Generated','Authentication','Login verification code generated and sent to account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:45:22','2026-11-11 20:45:22','2026-11-11 20:45:22'),(282,9,'OTP Verified','Authentication','OTP successfully verified for account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:45:35','2026-11-11 20:45:35','2026-11-11 20:45:35'),(283,9,'Login','Authentication','User [ljhon2x@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:45:35','2026-11-11 20:45:35','2026-11-11 20:45:35'),(284,9,'Logout','Authentication','User [ljhon2x@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:45:46','2026-11-11 20:45:46','2026-11-11 20:45:46'),(285,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:46:00','2026-11-11 20:46:00','2026-11-11 20:46:00'),(286,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:46:14','2026-11-11 20:46:14','2026-11-11 20:46:14'),(287,6,'Session Replaced','Authentication','Account shekardraw@gmail.com completed OTP and replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 20:46:20','2026-11-11 20:46:20','2026-11-11 20:46:20'),(288,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:46:20','2026-11-11 20:46:20','2026-11-11 20:46:20'),(289,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 20:50:53','2026-11-11 20:50:53','2026-11-11 20:50:53'),(290,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:59:19','2026-11-11 20:59:19','2026-11-11 20:59:19'),(291,6,'Logout','Authentication','User [shekardraw@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 20:59:37','2026-11-11 20:59:37','2026-11-11 20:59:37'),(292,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 21:13:10','2026-11-11 21:13:10','2026-11-11 21:13:10'),(293,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 21:13:28','2026-11-11 21:13:28','2026-11-11 21:13:28'),(294,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 21:13:28','2026-11-11 21:13:28','2026-11-11 21:13:28'),(295,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 21:13:50','2026-11-11 21:13:50','2026-11-11 21:13:50'),(296,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 22:37:23','2026-11-11 22:37:23','2026-11-11 22:37:23'),(297,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 22:37:38','2026-11-11 22:37:38','2026-11-11 22:37:38'),(298,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 22:37:38','2026-11-11 22:37:38','2026-11-11 22:37:38'),(299,6,'Logout','Authentication','User [shekardraw@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 22:38:34','2026-11-11 22:38:34','2026-11-11 22:38:34'),(300,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:03:32','2026-11-11 23:03:32','2026-11-11 23:03:32'),(301,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:04:10','2026-11-11 23:04:10','2026-11-11 23:04:10'),(302,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:04:10','2026-11-11 23:04:10','2026-11-11 23:04:10'),(303,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:04:58','2026-11-11 23:04:58','2026-11-11 23:04:58'),(304,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:06:04','2026-11-11 23:06:04','2026-11-11 23:06:04'),(305,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:06:15','2026-11-11 23:06:15','2026-11-11 23:06:15'),(306,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:06:15','2026-11-11 23:06:15','2026-11-11 23:06:15'),(307,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:06:23','2026-11-11 23:06:23','2026-11-11 23:06:23'),(308,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:07:05','2026-11-11 23:07:05','2026-11-11 23:07:05'),(309,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:07:26','2026-11-11 23:07:26','2026-11-11 23:07:26'),(310,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:07:26','2026-11-11 23:07:26','2026-11-11 23:07:26'),(311,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:08:37','2026-11-11 23:08:37','2026-11-11 23:08:37'),(312,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:08:54','2026-11-11 23:08:54','2026-11-11 23:08:54'),(313,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:09:03','2026-11-11 23:09:03','2026-11-11 23:09:03'),(314,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:09:03','2026-11-11 23:09:03','2026-11-11 23:09:03'),(315,6,'Logout','Authentication','User [shekardraw@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:09:18','2026-11-11 23:09:18','2026-11-11 23:09:18'),(316,9,'OTP Generated','Authentication','Login verification code generated and sent to account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:09:56','2026-11-11 23:09:56','2026-11-11 23:09:56'),(317,9,'OTP Verified','Authentication','OTP successfully verified for account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:10:30','2026-11-11 23:10:30','2026-11-11 23:10:30'),(318,9,'Login','Authentication','User [ljhon2x@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:10:30','2026-11-11 23:10:30','2026-11-11 23:10:30'),(319,9,'Logout','Authentication','User [ljhon2x@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:10:42','2026-11-11 23:10:42','2026-11-11 23:10:42'),(320,6,'Failed Login','Authentication','Failed login attempt (#1) for user account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-11 23:11:27','2026-11-11 23:11:27','2026-11-11 23:11:27'),(321,1,'Password Reset Requested','Authentication','Password reset link requested for email [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:12:01','2026-11-11 23:12:01','2026-11-11 23:12:01'),(322,1,'Password Reset Completed','Authentication','Password reset successfully completed for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:12:37','2026-11-11 23:12:37','2026-11-11 23:12:37'),(323,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:12:54','2026-11-11 23:12:54','2026-11-11 23:12:54'),(324,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:13:13','2026-11-11 23:13:13','2026-11-11 23:13:13'),(325,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:13:13','2026-11-11 23:13:13','2026-11-11 23:13:13'),(326,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:15:26','2026-11-11 23:15:26','2026-11-11 23:15:26'),(327,9,'OTP Generated','Authentication','Login verification code generated and sent to account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:15:55','2026-11-11 23:15:55','2026-11-11 23:15:55'),(328,9,'OTP Verified','Authentication','OTP successfully verified for account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:16:08','2026-11-11 23:16:08','2026-11-11 23:16:08'),(329,9,'Login','Authentication','User [ljhon2x@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:16:08','2026-11-11 23:16:08','2026-11-11 23:16:08'),(330,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:19:08','2026-11-11 23:19:08','2026-11-11 23:19:08'),(331,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:19:15','2026-11-11 23:19:15','2026-11-11 23:19:15'),(332,1,'OTP Failed','Authentication','Failed OTP attempt (#1) for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-11 23:19:30','2026-11-11 23:19:30','2026-11-11 23:19:30'),(333,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:19:44','2026-11-11 23:19:44','2026-11-11 23:19:44'),(334,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:19:44','2026-11-11 23:19:44','2026-11-11 23:19:44'),(335,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:21:10','2026-11-11 23:21:10','2026-11-11 23:21:10'),(336,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:21:25','2026-11-11 23:21:25','2026-11-11 23:21:25'),(337,1,'Session Replaced','Authentication','Account kirito.zoldyck75@gmail.com completed OTP and replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 23:21:30','2026-11-11 23:21:30','2026-11-11 23:21:30'),(338,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:21:30','2026-11-11 23:21:30','2026-11-11 23:21:30'),(339,9,'Audit Vault Accessed','Audit Vault','Super Administrator accessed protected audit trail review vault.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:22:59','2026-11-11 23:22:59','2026-11-11 23:22:59'),(340,9,'Logout','Authentication','User [ljhon2x@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:26:54','2026-11-11 23:26:54','2026-11-11 23:26:54'),(341,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:27:10','2026-11-11 23:27:10','2026-11-11 23:27:10'),(342,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:27:22','2026-11-11 23:27:22','2026-11-11 23:27:22'),(343,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:27:22','2026-11-11 23:27:22','2026-11-11 23:27:22'),(344,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 23:28:15','2026-11-11 23:28:15','2026-11-11 23:28:15'),(345,1,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-11 23:28:32','2026-11-11 23:28:32','2026-11-11 23:28:32'),(346,1,'Session Unlocked','Authentication','Session unlocked with correct password for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-11 23:28:37','2026-11-11 23:28:37','2026-11-11 23:28:37'),(347,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-11 23:32:53','2026-11-11 23:32:53','2026-11-11 23:32:53'),(348,2,'Lab Request Created','Laboratory','Lab request [LR-2026-0011] created for patient.','App\\Models\\LabRequest',11,'127.0.0.1','INFO',NULL,'2026-11-11 23:34:35','2026-11-11 23:34:35','2026-11-11 23:34:35'),(349,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-12 17:49:40','2026-11-12 17:49:40','2026-11-12 17:49:40'),(350,1,'Failed Login','Authentication','Failed login attempt (#2) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-12 17:49:45','2026-11-12 17:49:45','2026-11-12 17:49:45'),(351,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 17:50:32','2026-11-12 17:50:32','2026-11-12 17:50:32'),(352,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 17:51:00','2026-11-12 17:51:00','2026-11-12 17:51:00'),(353,1,'Session Replaced','Authentication','Account kirito.zoldyck75@gmail.com completed OTP and replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 17:51:02','2026-11-12 17:51:02','2026-11-12 17:51:02'),(354,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 17:51:02','2026-11-12 17:51:02','2026-11-12 17:51:02'),(355,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 17:51:13','2026-11-12 17:51:13','2026-11-12 17:51:13'),(356,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:06:22','2026-11-12 18:06:22','2026-11-12 18:06:22'),(357,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:06:35','2026-11-12 18:06:35','2026-11-12 18:06:35'),(358,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:06:35','2026-11-12 18:06:35','2026-11-12 18:06:35'),(359,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:06:39','2026-11-12 18:06:39','2026-11-12 18:06:39'),(360,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:19:34','2026-11-12 18:19:34','2026-11-12 18:19:34'),(361,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:19:54','2026-11-12 18:19:54','2026-11-12 18:19:54'),(362,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:19:54','2026-11-12 18:19:54','2026-11-12 18:19:54'),(363,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:20:04','2026-11-12 18:20:04','2026-11-12 18:20:04'),(364,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-12 18:20:55','2026-11-12 18:20:55','2026-11-12 18:20:55'),(365,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:21:06','2026-11-12 18:21:06','2026-11-12 18:21:06'),(366,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:21:19','2026-11-12 18:21:19','2026-11-12 18:21:19'),(367,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:21:19','2026-11-12 18:21:19','2026-11-12 18:21:19'),(368,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:21:29','2026-11-12 18:21:29','2026-11-12 18:21:29'),(369,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:24:44','2026-11-12 18:24:44','2026-11-12 18:24:44'),(370,1,'OTP Verified','Authentication','OTP successfully verified for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:24:59','2026-11-12 18:24:59','2026-11-12 18:24:59'),(371,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:24:59','2026-11-12 18:24:59','2026-11-12 18:24:59'),(372,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 18:25:11','2026-11-12 18:25:11','2026-11-12 18:25:11'),(373,4,'OTP Generated','Authentication','Login verification code generated and sent to account [l7489624@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:22:42','2026-11-12 19:22:42','2026-11-12 19:22:42'),(374,4,'OTP Verified','Authentication','OTP successfully verified for account [l7489624@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:22:54','2026-11-12 19:22:54','2026-11-12 19:22:54'),(375,4,'Login','Authentication','User [l7489624@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:22:54','2026-11-12 19:22:54','2026-11-12 19:22:54'),(376,4,'Logout','Authentication','User [l7489624@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:26:14','2026-11-12 19:26:14','2026-11-12 19:26:14'),(377,5,'OTP Generated','Authentication','Login verification code generated and sent to account [l9756381@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:26:32','2026-11-12 19:26:32','2026-11-12 19:26:32'),(378,4,'OTP Generated','Authentication','Login verification code generated and sent to account [l7489624@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:27:14','2026-11-12 19:27:14','2026-11-12 19:27:14'),(379,5,'OTP Verified','Authentication','OTP successfully verified for account [l9756381@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:27:32','2026-11-12 19:27:32','2026-11-12 19:27:32'),(380,5,'Login','Authentication','User [l9756381@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:27:32','2026-11-12 19:27:32','2026-11-12 19:27:32'),(381,4,'OTP Verified','Authentication','OTP successfully verified for account [l7489624@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:27:47','2026-11-12 19:27:47','2026-11-12 19:27:47'),(382,4,'Login','Authentication','User [l7489624@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:27:47','2026-11-12 19:27:47','2026-11-12 19:27:47'),(383,2,'OTP Generated','Authentication','Login verification code generated and sent to account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:30:48','2026-11-12 19:30:48','2026-11-12 19:30:48'),(384,2,'OTP Verified','Authentication','OTP successfully verified for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:31:30','2026-11-12 19:31:30','2026-11-12 19:31:30'),(385,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com completed OTP and replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 19:31:32','2026-11-12 19:31:32','2026-11-12 19:31:32'),(386,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 19:31:32','2026-11-12 19:31:32','2026-11-12 19:31:32'),(387,2,'Radiology Request Created','Radiology','Radiology request [RR-2026-0008] was created.','App\\Models\\RadiologyRequest',8,'127.0.0.1','INFO',NULL,'2026-11-12 19:32:00','2026-11-12 19:32:00','2026-11-12 19:32:00'),(388,5,'Session Locked','Authentication','User session locked due to inactivity for account [l9756381@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 19:36:50','2026-11-12 19:36:50','2026-11-12 19:36:50'),(389,2,'Radiology Request Created','Radiology','Radiology request [RR-2026-0009] was created.','App\\Models\\RadiologyRequest',9,'127.0.0.1','INFO',NULL,'2026-11-12 19:37:07','2026-11-12 19:37:07','2026-11-12 19:37:07'),(390,2,'Radiology Request Created','Radiology','Radiology request [RR-2026-0010] was created.','App\\Models\\RadiologyRequest',10,'127.0.0.1','INFO',NULL,'2026-11-12 19:39:41','2026-11-12 19:39:41','2026-11-12 19:39:41'),(391,4,'Radiology Report Prepared','Radiology','Draft diagnostic radiology report prepared for request [RR-2026-0010] by Jose Reyes.','App\\Models\\RadiologyReport',5,'127.0.0.1','INFO',NULL,'2026-11-12 19:43:17','2026-11-12 19:43:17','2026-11-12 19:43:17'),(392,4,'Session Locked','Authentication','User session locked due to inactivity for account [l7489624@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 19:49:50','2026-11-12 19:49:50','2026-11-12 19:49:50'),(393,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 19:49:50','2026-11-12 19:49:50','2026-11-12 19:49:50'),(394,4,'Session Unlocked','Authentication','Session unlocked with correct password for account [l7489624@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:02:57','2026-11-12 20:02:57','2026-11-12 20:02:57'),(395,4,'Radiology Report Updated','Radiology','Radiology report #5 was updated.','App\\Models\\RadiologyReport',5,'127.0.0.1','INFO',NULL,'2026-11-12 20:04:08','2026-11-12 20:04:08','2026-11-12 20:04:08'),(396,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:04:20','2026-11-12 20:04:20','2026-11-12 20:04:20'),(397,2,'Radiology Request Created','Radiology','Radiology request [RR-2026-0011] was created.','App\\Models\\RadiologyRequest',11,'127.0.0.1','INFO',NULL,'2026-11-12 20:04:42','2026-11-12 20:04:42','2026-11-12 20:04:42'),(398,4,'Radiology Report Prepared','Radiology','Draft diagnostic radiology report prepared for request [RR-2026-0011] by Jose Reyes.','App\\Models\\RadiologyReport',6,'127.0.0.1','INFO',NULL,'2026-11-12 20:06:35','2026-11-12 20:06:35','2026-11-12 20:06:35'),(399,5,'Session Unlocked','Authentication','Session unlocked with correct password for account [l9756381@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:08:33','2026-11-12 20:08:33','2026-11-12 20:08:33'),(400,5,'Radiology Report Approved','Radiology','Radiology report #6 approved and finalized by Radiologist.','App\\Models\\RadiologyReport',6,'127.0.0.1','INFO',NULL,'2026-11-12 20:09:26','2026-11-12 20:09:26','2026-11-12 20:09:26'),(401,5,'Radiology Report Released','Radiology','Radiology report #6 officially released to referring doctor.','App\\Models\\RadiologyReport',6,'127.0.0.1','INFO',NULL,'2026-11-12 20:09:29','2026-11-12 20:09:29','2026-11-12 20:09:29'),(402,4,'Logout','Authentication','User [l7489624@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:10:27','2026-11-12 20:10:27','2026-11-12 20:10:27'),(403,7,'OTP Generated','Authentication','Login verification code generated and sent to account [l50588668@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:11:29','2026-11-12 20:11:29','2026-11-12 20:11:29'),(404,7,'OTP Verified','Authentication','OTP successfully verified for account [l50588668@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:11:44','2026-11-12 20:11:44','2026-11-12 20:11:44'),(405,7,'Login','Authentication','User [l50588668@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:11:44','2026-11-12 20:11:44','2026-11-12 20:11:44'),(406,7,'Unauthorized Access Attempt','Security','User [l50588668@gmail.com] (ID: 7) attempted unauthorized access to route [diet/requests] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-12 20:12:04','2026-11-12 20:12:04','2026-11-12 20:12:04'),(407,7,'Unauthorized Access Attempt','Security','User [l50588668@gmail.com] (ID: 7) attempted unauthorized access to route [diet/requests] requiring roles: super_admin, admin, doctor',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-12 20:12:07','2026-11-12 20:12:07','2026-11-12 20:12:07'),(408,5,'Session Locked','Authentication','User session locked due to inactivity for account [l9756381@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 20:12:50','2026-11-12 20:12:50','2026-11-12 20:12:50'),(409,2,'Diet Request Created','Diet & Nutrition','Diet request [DR-2026-0006] (Diabetic) was submitted.','App\\Models\\DietRequest',6,'127.0.0.1','INFO',NULL,'2026-11-12 20:17:25','2026-11-12 20:17:25','2026-11-12 20:17:25'),(410,7,'Session Locked','Authentication','User session locked due to inactivity for account [l50588668@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 20:17:51','2026-11-12 20:17:51','2026-11-12 20:17:51'),(411,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 20:20:51','2026-11-12 20:20:51','2026-11-12 20:20:51'),(412,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:23:22','2026-11-12 20:23:22','2026-11-12 20:23:22'),(413,2,'Diet Plan Created','Diet & Nutrition','Diet plan [DP-00004] was created for request [DIET-2026-0001].','App\\Models\\DietPlan',4,'127.0.0.1','INFO',NULL,'2026-11-12 20:27:59','2026-11-12 20:27:59','2026-11-12 20:27:59'),(414,2,'Nutrition Assessment Recorded','Diet & Nutrition','Nutrition assessment recorded on diet plan [DP-00004].','App\\Models\\DietPlan',4,'127.0.0.1','INFO',NULL,'2026-11-12 20:27:59','2026-11-12 20:27:59','2026-11-12 20:27:59'),(415,2,'Diet Plan Completed','Diet & Nutrition','Diet plan [DP-00004] was marked as completed.','App\\Models\\DietPlan',4,'127.0.0.1','INFO',NULL,'2026-11-12 20:28:11','2026-11-12 20:28:11','2026-11-12 20:28:11'),(416,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 20:34:50','2026-11-12 20:34:50','2026-11-12 20:34:50'),(417,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:20','2026-11-12 20:42:20','2026-11-12 20:42:20'),(418,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:22','2026-11-12 20:42:22','2026-11-12 20:42:22'),(419,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:35','2026-11-12 20:42:35','2026-11-12 20:42:35'),(420,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:38','2026-11-12 20:42:38','2026-11-12 20:42:38'),(421,2,'Executed MediSense AI Task: CLINICAL_SERVICE_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'CLINICAL_SERVICE_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:39','2026-11-12 20:42:39','2026-11-12 20:42:39'),(422,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:39','2026-11-12 20:42:39','2026-11-12 20:42:39'),(423,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:40','2026-11-12 20:42:40','2026-11-12 20:42:40'),(424,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:40','2026-11-12 20:42:40','2026-11-12 20:42:40'),(425,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:41','2026-11-12 20:42:41','2026-11-12 20:42:41'),(426,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:42','2026-11-12 20:42:42','2026-11-12 20:42:42'),(427,2,'Executed MediSense AI Task: CLINICAL_SERVICE_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'CLINICAL_SERVICE_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:42','2026-11-12 20:42:42','2026-11-12 20:42:42'),(428,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:43','2026-11-12 20:42:43','2026-11-12 20:42:43'),(429,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:44','2026-11-12 20:42:44','2026-11-12 20:42:44'),(430,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:44','2026-11-12 20:42:44','2026-11-12 20:42:44'),(431,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:45','2026-11-12 20:42:45','2026-11-12 20:42:45'),(432,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:45','2026-11-12 20:42:45','2026-11-12 20:42:45'),(433,2,'Executed MediSense AI Task: CLINICAL_SERVICE_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'CLINICAL_SERVICE_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:42:46','2026-11-12 20:42:46','2026-11-12 20:42:46'),(434,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:45:25','2026-11-12 20:45:25','2026-11-12 20:45:25'),(435,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:45:40','2026-11-12 20:45:40','2026-11-12 20:45:40'),(436,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:45:48','2026-11-12 20:45:48','2026-11-12 20:45:48'),(437,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 20:45:54','2026-11-12 20:45:54','2026-11-12 20:45:54'),(438,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 20:50:50','2026-11-12 20:50:50','2026-11-12 20:50:50'),(439,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:38:54','2026-11-12 21:38:54','2026-11-12 21:38:54'),(440,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:39:01','2026-11-12 21:39:01','2026-11-12 21:39:01'),(441,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #P-6ae97d9e394aa (A B). Provider: MediSense AI Engine','App\\Models\\Patient',31,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:39:25','2026-11-12 21:39:25','2026-11-12 21:39:25'),(442,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #PAT-2026-0005 (Bayani Agbayani Garcia). Provider: MediSense AI Engine','App\\Models\\Patient',5,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:55:08','2026-11-12 21:55:08','2026-11-12 21:55:08'),(443,2,'Executed MediSense AI Task: DIAGNOSTIC_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'DIAGNOSTIC_ASSISTANCE\' for Patient #PAT-2026-0005 (Bayani Agbayani Garcia). Provider: MediSense AI Engine','App\\Models\\Patient',5,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:55:29','2026-11-12 21:55:29','2026-11-12 21:55:29'),(444,2,'Executed MediSense AI Task: TREATMENT_RECOMMENDATION','MediSense AI','Doctor executed clinical decision-support task \'TREATMENT_RECOMMENDATION\' for Patient #PAT-2026-0005 (Bayani Agbayani Garcia). Provider: MediSense AI Engine','App\\Models\\Patient',5,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:55:52','2026-11-12 21:55:52','2026-11-12 21:55:52'),(445,2,'Executed MediSense AI Task: CLINICAL_SERVICE_ASSISTANCE','MediSense AI','Doctor executed clinical decision-support task \'CLINICAL_SERVICE_ASSISTANCE\' for Patient #PAT-2026-0005 (Bayani Agbayani Garcia). Provider: MediSense AI Engine','App\\Models\\Patient',5,'127.0.0.1','INFO','SUCCESS','2026-11-12 21:56:13','2026-11-12 21:56:13','2026-11-12 21:56:13'),(446,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 21:59:50','2026-11-12 21:59:50','2026-11-12 21:59:50'),(447,7,'Logout','Authentication','User [l50588668@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:02:36','2026-11-12 22:02:36','2026-11-12 22:02:36'),(448,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:02:49','2026-11-12 22:02:49','2026-11-12 22:02:49'),(449,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:03:26','2026-11-12 22:03:26','2026-11-12 22:03:26'),(450,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:03:26','2026-11-12 22:03:26','2026-11-12 22:03:26'),(451,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261113-0001] (walk_in) completed for ₱17.14 via Cash.','App\\Models\\PharmacyPosTransaction',1,'127.0.0.1','INFO',NULL,'2026-11-12 22:04:37','2026-11-12 22:04:37','2026-11-12 22:04:37'),(452,2,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-12 22:38:57','2026-11-12 22:38:57','2026-11-12 22:38:57'),(453,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:39:04','2026-11-12 22:39:04','2026-11-12 22:39:04'),(454,2,'Prescription Created','Pharmacy','Prescription [RX-2026-0008] was created.','App\\Models\\Prescription',8,'127.0.0.1','INFO',NULL,'2026-11-12 22:41:21','2026-11-12 22:41:21','2026-11-12 22:41:21'),(455,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 22:44:28','2026-11-12 22:44:28','2026-11-12 22:44:28'),(456,6,'Prescription Verified','Pharmacy','Prescription [RX-2026-0008] was verified by pharmacist.','App\\Models\\Prescription',8,'127.0.0.1','INFO',NULL,'2026-11-12 22:45:35','2026-11-12 22:45:35','2026-11-12 22:45:35'),(457,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261113-0002] (walk_in) completed for ₱137.14 via Cash.','App\\Models\\PharmacyPosTransaction',2,'127.0.0.1','INFO',NULL,'2026-11-12 22:47:53','2026-11-12 22:47:53','2026-11-12 22:47:53'),(458,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261113-0003] (walk_in) completed for ₱162.14 via Cash.','App\\Models\\PharmacyPosTransaction',3,'127.0.0.1','INFO',NULL,'2026-11-12 22:51:57','2026-11-12 22:51:57','2026-11-12 22:51:57'),(459,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 22:55:50','2026-11-12 22:55:50','2026-11-12 22:55:50'),(460,9,'Failed Login','Authentication','Failed login attempt (#1) for user account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-12 22:56:23','2026-11-12 22:56:23','2026-11-12 22:56:23'),(461,9,'OTP Generated','Authentication','Login verification code generated and sent to account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:56:37','2026-11-12 22:56:37','2026-11-12 22:56:37'),(462,9,'OTP Verified','Authentication','OTP successfully verified for account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:57:09','2026-11-12 22:57:09','2026-11-12 22:57:09'),(463,9,'Login','Authentication','User [ljhon2x@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 22:57:09','2026-11-12 22:57:09','2026-11-12 22:57:09'),(464,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 23:00:14','2026-11-12 23:00:14','2026-11-12 23:00:14'),(465,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 23:04:50','2026-11-12 23:04:50','2026-11-12 23:04:50'),(466,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 23:05:15','2026-11-12 23:05:15','2026-11-12 23:05:15'),(467,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 23:08:50','2026-11-12 23:08:50','2026-11-12 23:08:50'),(468,9,'Session Locked','Authentication','User session locked due to inactivity for account [ljhon2x@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 23:08:50','2026-11-12 23:08:50','2026-11-12 23:08:50'),(469,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 23:09:46','2026-11-12 23:09:46','2026-11-12 23:09:46'),(470,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 23:14:50','2026-11-12 23:14:50','2026-11-12 23:14:50'),(471,6,'OTP Generated','Authentication','Login verification code generated and sent to account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 23:22:42','2026-11-12 23:22:42','2026-11-12 23:22:42'),(472,6,'OTP Verified','Authentication','OTP successfully verified for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 23:23:02','2026-11-12 23:23:02','2026-11-12 23:23:02'),(473,6,'Session Replaced','Authentication','Account shekardraw@gmail.com completed OTP and replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 23:23:06','2026-11-12 23:23:06','2026-11-12 23:23:06'),(474,6,'Login','Authentication','User [shekardraw@gmail.com] logged in successfully (OTP verified).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-12 23:23:06','2026-11-12 23:23:06','2026-11-12 23:23:06'),(475,6,'Session Locked','Authentication','User session locked due to inactivity for account [shekardraw@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-12 23:27:50','2026-11-12 23:27:50','2026-11-12 23:27:50'),(476,1,'OTP Generated','Authentication','Login verification code generated and sent to account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-14 21:49:27','2026-11-14 21:49:27','2026-11-14 21:49:27'),(477,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-14 21:50:29','2026-11-14 21:50:29','2026-11-14 21:50:29'),(478,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-14 21:50:36','2026-11-14 21:50:36','2026-11-14 21:50:36'),(479,1,'User Updated','User Management','User account [pharma@gmail.com] (Pedro Garcia) was updated by admin.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-14 21:53:14','2026-11-14 21:53:14','2026-11-14 21:53:14'),(480,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-14 21:53:32','2026-11-14 21:53:32','2026-11-14 21:53:32'),(481,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-14 21:53:41','2026-11-14 21:53:41','2026-11-14 21:53:41'),(482,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-14 21:53:41','2026-11-14 21:53:41','2026-11-14 21:53:41'),(483,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-14 22:30:47','2026-11-14 22:30:47','2026-11-14 22:30:47'),(484,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-14 23:34:03','2026-11-14 23:34:03','2026-11-14 23:34:03'),(485,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-14 23:45:47','2026-11-14 23:45:47','2026-11-14 23:45:47'),(486,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-15 00:03:24','2026-11-15 00:03:24','2026-11-15 00:03:24'),(487,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-15 00:06:47','2026-11-15 00:06:47','2026-11-15 00:06:47'),(488,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-15 00:34:26','2026-11-15 00:34:26','2026-11-15 00:34:26'),(489,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-15 00:47:47','2026-11-15 00:47:47','2026-11-15 00:47:47'),(490,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-15 01:02:09','2026-11-15 01:02:09','2026-11-15 01:02:09'),(491,6,'Prescription Verified','Pharmacy','Prescription [RX-2026-0001] was verified by pharmacist.','App\\Models\\Prescription',1,'127.0.0.1','INFO',NULL,'2026-11-15 01:07:04','2026-11-15 01:07:04','2026-11-15 01:07:04'),(492,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 17:43:11','2026-11-17 17:43:11','2026-11-17 17:43:11'),(493,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 17:43:11','2026-11-17 17:43:11','2026-11-17 17:43:11'),(494,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 17:49:24','2026-11-17 17:49:24','2026-11-17 17:49:24'),(495,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 17:50:05','2026-11-17 17:50:05','2026-11-17 17:50:05'),(496,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 17:53:24','2026-11-17 17:53:24','2026-11-17 17:53:24'),(497,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 19:02:35','2026-11-17 19:02:35','2026-11-17 19:02:35'),(498,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 19:20:24','2026-11-17 19:20:24','2026-11-17 19:20:24'),(499,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 19:48:48','2026-11-17 19:48:48','2026-11-17 19:48:48'),(500,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 19:59:24','2026-11-17 19:59:24','2026-11-17 19:59:24'),(501,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:06:10','2026-11-17 20:06:10','2026-11-17 20:06:10'),(502,6,'Logout','Authentication','User [pharma@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:12:38','2026-11-17 20:12:38','2026-11-17 20:12:38'),(503,5,'Session Replaced','Authentication','Account l9756381@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 20:12:45','2026-11-17 20:12:45','2026-11-17 20:12:45'),(504,5,'Login','Authentication','User [l9756381@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:12:45','2026-11-17 20:12:45','2026-11-17 20:12:45'),(505,5,'Logout','Authentication','User [l9756381@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:13:02','2026-11-17 20:13:02','2026-11-17 20:13:02'),(506,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 20:13:09','2026-11-17 20:13:09','2026-11-17 20:13:09'),(507,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:13:09','2026-11-17 20:13:09','2026-11-17 20:13:09'),(508,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:13:26','2026-11-17 20:13:26','2026-11-17 20:13:26'),(509,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:13:34','2026-11-17 20:13:34','2026-11-17 20:13:34'),(510,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 20:28:24','2026-11-17 20:28:24','2026-11-17 20:28:24'),(511,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:29:06','2026-11-17 20:29:06','2026-11-17 20:29:06'),(512,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 20:52:24','2026-11-17 20:52:24','2026-11-17 20:52:24'),(513,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 20:52:30','2026-11-17 20:52:30','2026-11-17 20:52:30'),(514,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 21:06:24','2026-11-17 21:06:24','2026-11-17 21:06:24'),(515,6,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-17 21:06:29','2026-11-17 21:06:29','2026-11-17 21:06:29'),(516,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-17 21:06:32','2026-11-17 21:06:32','2026-11-17 21:06:32'),(517,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-17 21:25:24','2026-11-17 21:25:24','2026-11-17 21:25:24'),(518,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-18 06:22:31','2026-11-18 06:22:31','2026-11-18 06:22:31'),(519,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-18 06:22:31','2026-11-18 06:22:31','2026-11-18 06:22:31'),(520,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-18 06:29:36','2026-11-18 06:29:36','2026-11-18 06:29:36'),(521,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 12:06:04','2026-11-21 12:06:04','2026-11-21 12:06:04'),(522,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 12:06:04','2026-11-21 12:06:04','2026-11-21 12:06:04'),(523,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 12:10:46','2026-11-21 12:10:46','2026-11-21 12:10:46'),(524,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 12:18:37','2026-11-21 12:18:37','2026-11-21 12:18:37'),(525,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 12:25:46','2026-11-21 12:25:46','2026-11-21 12:25:46'),(526,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 12:26:17','2026-11-21 12:26:17','2026-11-21 12:26:17'),(527,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 12:47:46','2026-11-21 12:47:46','2026-11-21 12:47:46'),(528,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 13:08:19','2026-11-21 13:08:19','2026-11-21 13:08:19'),(529,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 13:37:46','2026-11-21 13:37:46','2026-11-21 13:37:46'),(530,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 13:51:04','2026-11-21 13:51:04','2026-11-21 13:51:04'),(531,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 13:59:46','2026-11-21 13:59:46','2026-11-21 13:59:46'),(532,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 15:25:09','2026-11-21 15:25:09','2026-11-21 15:25:09'),(533,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 15:26:12','2026-11-21 15:26:12','2026-11-21 15:26:12'),(534,2,'Prescription Submitted to Pharmacy','Pharmacy','Prescription [RX-2026-0009] was submitted directly to Pharmacy (Pending).','App\\Models\\Prescription',9,'127.0.0.1','INFO',NULL,'2026-11-21 15:27:23','2026-11-21 15:27:23','2026-11-21 15:27:23'),(535,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 15:29:46','2026-11-21 15:29:46','2026-11-21 15:29:46'),(536,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 15:29:53','2026-11-21 15:29:53','2026-11-21 15:29:53'),(537,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 15:30:46','2026-11-21 15:30:46','2026-11-21 15:30:46'),(538,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 15:39:46','2026-11-21 15:39:46','2026-11-21 15:39:46'),(539,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 15:43:47','2026-11-21 15:43:47','2026-11-21 15:43:47'),(540,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261121-0004] (Outpatient / walk_in) recorded for ₱12.00 via Cash.','App\\Models\\PharmacyPosTransaction',4,'127.0.0.1','INFO',NULL,'2026-11-21 15:43:58','2026-11-21 15:43:58','2026-11-21 15:43:58'),(541,6,'Medication Dispensed via POS','Pharmacy','Dispensed [Amoxicillin] (Qty: 14, Lot: AMOX-2026-042) via POS [POS-20261121-0005] for Prescription [RX-2026-0009].','App\\Models\\DispensingRecord',5,'127.0.0.1','INFO',NULL,'2026-11-21 15:44:19','2026-11-21 15:44:19','2026-11-21 15:44:19'),(542,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261121-0005] (Outpatient / prescription) recorded for ₱252.00 via Cash. Linked to Rx [RX-2026-0009].','App\\Models\\PharmacyPosTransaction',5,'127.0.0.1','INFO',NULL,'2026-11-21 15:44:19','2026-11-21 15:44:19','2026-11-21 15:44:19'),(543,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 15:54:23','2026-11-21 15:54:23','2026-11-21 15:54:23'),(544,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 15:57:46','2026-11-21 15:57:46','2026-11-21 15:57:46'),(545,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 15:58:46','2026-11-21 15:58:46','2026-11-21 15:58:46'),(546,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 15:59:26','2026-11-21 15:59:26','2026-11-21 15:59:26'),(547,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 16:00:49','2026-11-21 16:00:49','2026-11-21 16:00:49'),(548,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 16:04:46','2026-11-21 16:04:46','2026-11-21 16:04:46'),(549,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 16:09:46','2026-11-21 16:09:46','2026-11-21 16:09:46'),(550,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 16:16:21','2026-11-21 16:16:21','2026-11-21 16:16:21'),(551,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 16:29:25','2026-11-21 16:29:25','2026-11-21 16:29:25'),(552,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 16:29:31','2026-11-21 16:29:31','2026-11-21 16:29:31'),(553,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 16:43:28','2026-11-21 16:43:28','2026-11-21 16:43:28'),(554,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 16:43:32','2026-11-21 16:43:32','2026-11-21 16:43:32'),(555,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 17:04:42','2026-11-21 17:04:42','2026-11-21 17:04:42'),(556,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 17:05:14','2026-11-21 17:05:14','2026-11-21 17:05:14'),(557,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 17:10:49','2026-11-21 17:10:49','2026-11-21 17:10:49'),(558,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 17:17:53','2026-11-21 17:17:53','2026-11-21 17:17:53'),(559,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 17:24:46','2026-11-21 17:24:46','2026-11-21 17:24:46'),(560,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 17:26:35','2026-11-21 17:26:35','2026-11-21 17:26:35'),(561,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 17:33:46','2026-11-21 17:33:46','2026-11-21 17:33:46'),(562,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 17:36:05','2026-11-21 17:36:05','2026-11-21 17:36:05'),(563,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261122-0006] (Outpatient / walk_in) recorded for ₱26.50 via Cash.','App\\Models\\PharmacyPosTransaction',6,'127.0.0.1','INFO',NULL,'2026-11-21 17:38:27','2026-11-21 17:38:27','2026-11-21 17:38:27'),(564,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261122-0007] (Outpatient / walk_in) recorded for ₱85.50 via Cash.','App\\Models\\PharmacyPosTransaction',7,'127.0.0.1','INFO',NULL,'2026-11-21 17:38:37','2026-11-21 17:38:37','2026-11-21 17:38:37'),(565,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 17:47:46','2026-11-21 17:47:46','2026-11-21 17:47:46'),(566,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 17:48:13','2026-11-21 17:48:13','2026-11-21 17:48:13'),(567,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 17:55:46','2026-11-21 17:55:46','2026-11-21 17:55:46'),(568,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 17:56:38','2026-11-21 17:56:38','2026-11-21 17:56:38'),(569,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261122-0008] (Outpatient / walk_in) recorded for ₱65.00 via Cash.','App\\Models\\PharmacyPosTransaction',8,'127.0.0.1','INFO',NULL,'2026-11-21 17:56:58','2026-11-21 17:56:58','2026-11-21 17:56:58'),(570,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 18:06:43','2026-11-21 18:06:43','2026-11-21 18:06:43'),(571,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261122-0009] (Outpatient / walk_in) recorded for ₱14.50 via Cash.','App\\Models\\PharmacyPosTransaction',9,'127.0.0.1','INFO',NULL,'2026-11-21 18:10:21','2026-11-21 18:10:21','2026-11-21 18:10:21'),(572,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261122-0010] (Outpatient / walk_in) recorded for ₱8.50 via Cash.','App\\Models\\PharmacyPosTransaction',10,'127.0.0.1','INFO',NULL,'2026-11-21 18:10:28','2026-11-21 18:10:28','2026-11-21 18:10:28'),(573,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 18:26:46','2026-11-21 18:26:46','2026-11-21 18:26:46'),(574,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 18:27:22','2026-11-21 18:27:22','2026-11-21 18:27:22'),(575,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 18:34:24','2026-11-21 18:34:24','2026-11-21 18:34:24'),(576,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 18:34:27','2026-11-21 18:34:27','2026-11-21 18:34:27'),(577,6,'POS Inpatient Charge Recorded','Pharmacy','POS Transaction [POS-20261122-0011] (Inpatient / walk_in) recorded for ₱30.50 via Hospital Billing.','App\\Models\\PharmacyPosTransaction',11,'127.0.0.1','INFO',NULL,'2026-11-21 18:35:35','2026-11-21 18:35:35','2026-11-21 18:35:35'),(578,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 18:45:46','2026-11-21 18:45:46','2026-11-21 18:45:46'),(579,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 18:53:24','2026-11-21 18:53:24','2026-11-21 18:53:24'),(580,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 19:05:46','2026-11-21 19:05:46','2026-11-21 19:05:46'),(581,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 19:07:21','2026-11-21 19:07:21','2026-11-21 19:07:21'),(582,6,'Inpatient Medication Charge Recorded','Pharmacy','Inpatient Medication Charge [INP-20261122-0012] recorded for Juan Santos Dela Cruz (ADM-2026-0001) — Net: ₱18.00, Charge Status: Unpaid, Payment Status: Unpaid.','App\\Models\\PharmacyPosTransaction',12,'127.0.0.1','INFO',NULL,'2026-11-21 19:42:30','2026-11-21 19:42:30','2026-11-21 19:42:30'),(583,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 19:59:46','2026-11-21 19:59:46','2026-11-21 19:59:46'),(584,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 20:03:12','2026-11-21 20:03:12','2026-11-21 20:03:12'),(585,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 20:03:18','2026-11-21 20:03:18','2026-11-21 20:03:18'),(586,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 20:06:46','2026-11-21 20:06:46','2026-11-21 20:06:46'),(587,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 23:15:34','2026-11-21 23:15:34','2026-11-21 23:15:34'),(588,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 23:20:46','2026-11-21 23:20:46','2026-11-21 23:20:46'),(589,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 23:22:26','2026-11-21 23:22:26','2026-11-21 23:22:26'),(590,6,'Product Registered in Catalog','Pharmacy - Product Catalog','Registered product [LOSAAR] Losartan 50mg Tablet [LOSAAR] (Status: Draft). Initial stock = 0.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 23:46:30','2026-11-21 23:46:30','2026-11-21 23:46:30'),(591,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-21 23:50:46','2026-11-21 23:50:46','2026-11-21 23:50:46'),(592,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-21 23:57:29','2026-11-21 23:57:29','2026-11-21 23:57:29'),(593,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-22 00:01:46','2026-11-22 00:01:46','2026-11-22 00:01:46'),(594,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-22 00:23:01','2026-11-22 00:23:01','2026-11-22 00:23:01'),(595,6,'Product Price Adjusted (Price Increase)','Pharmacy','Adjusted selling price for [LOSAAR] Losartan 50mg Tablet [LOSAAR] from ₱0.00 to ₱4.00 (Price Increase). Reason: new','App\\Models\\PharmacyPriceHistory',15,'127.0.0.1','INFO',NULL,'2026-11-22 00:28:30','2026-11-22 00:28:30','2026-11-22 00:28:30'),(596,6,'Discount Approval Updated','Pharmacy','Discount approval status for transaction [POS-20261113-0001] updated to [Approved].','App\\Models\\PharmacyPosTransaction',1,'127.0.0.1','INFO',NULL,'2026-11-22 01:14:21','2026-11-22 01:14:21','2026-11-22 01:14:21'),(597,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-22 01:32:48','2026-11-22 01:32:48','2026-11-22 01:32:48'),(598,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-22 01:36:23','2026-11-22 01:36:23','2026-11-22 01:36:23'),(599,6,'Pharmacy Medicine Category Created','Pharmacy - Product Catalog','Added new medicine category [Antibiotics].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-22 01:53:04','2026-11-22 01:53:04','2026-11-22 01:53:04'),(600,6,'Product Registered in Catalog','Pharmacy - Product Catalog','Registered product [MED-019] Cefuroxime 500mg Tablet [MED-019] (Status: Active, Price: ₱35.00). Initial stock = 0.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-22 01:53:51','2026-11-22 01:53:51','2026-11-22 01:53:51'),(601,6,'Product Registered in Catalog','Pharmacy - Product Catalog','Registered product [MED-020] Cefixime 500mg Tablet (Status: Active, Price: ₱3,513.00). Initial stock = 0.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-22 01:55:39','2026-11-22 01:55:39','2026-11-22 01:55:39'),(602,6,'POS Inpatient Charge Recorded','Pharmacy','POS Transaction [POS-20261122-0013] (Inpatient / walk_in) recorded for ₱12.00 via Hospital Billing.','App\\Models\\PharmacyPosTransaction',13,'127.0.0.1','INFO',NULL,'2026-11-22 02:01:36','2026-11-22 02:01:36','2026-11-22 02:01:36'),(603,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-22 02:05:46','2026-11-22 02:05:46','2026-11-22 02:05:46'),(604,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-22 02:07:58','2026-11-22 02:07:58','2026-11-22 02:07:58'),(605,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-22 02:11:46','2026-11-22 02:11:46','2026-11-22 02:11:46'),(606,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 16:00:53','2026-11-23 16:00:53','2026-11-23 16:00:53'),(607,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 16:00:53','2026-11-23 16:00:53','2026-11-23 16:00:53'),(608,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 16:30:21','2026-11-23 16:30:21','2026-11-23 16:30:21'),(609,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 19:20:37','2026-11-23 19:20:37','2026-11-23 19:20:37'),(610,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 19:27:10','2026-11-23 19:27:10','2026-11-23 19:27:10'),(611,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 19:27:24','2026-11-23 19:27:24','2026-11-23 19:27:24'),(612,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 19:38:24','2026-11-23 19:38:24','2026-11-23 19:38:24'),(613,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 20:40:58','2026-11-23 20:40:58','2026-11-23 20:40:58'),(614,6,'POS Sale Completed','Pharmacy','POS Transaction [POS-20261124-0014] (Outpatient / walk_in) recorded for ₱12.00 via Cash.','App\\Models\\PharmacyPosTransaction',14,'127.0.0.1','INFO',NULL,'2026-11-23 20:55:50','2026-11-23 20:55:50','2026-11-23 20:55:50'),(615,6,'POS Inpatient Charge Recorded','Pharmacy','POS Transaction [POS-20261124-0015] (Inpatient / walk_in) recorded for ₱77.00 via Hospital Billing.','App\\Models\\PharmacyPosTransaction',15,'127.0.0.1','INFO',NULL,'2026-11-23 20:56:14','2026-11-23 20:56:14','2026-11-23 20:56:14'),(616,6,'POS Inpatient Charge Recorded','Pharmacy','POS Transaction [POS-20261124-0016] (Inpatient / walk_in) recorded for ₱130.00 via Hospital Billing.','App\\Models\\PharmacyPosTransaction',16,'127.0.0.1','INFO',NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11','2026-11-23 20:59:11'),(617,6,'Product Price Adjusted (Price Increase)','Pharmacy','Adjusted selling price for [LOSAAR] Losartan 50mg Tablet [LOSAAR] from ₱4.00 to ₱5.00 (Price Increase). Reason: asd','App\\Models\\PharmacyPriceHistory',16,'127.0.0.1','INFO',NULL,'2026-11-23 21:13:42','2026-11-23 21:13:42','2026-11-23 21:13:42'),(618,6,'Pharmacy Subsystem Order Created (Draft)','Pharmacy','Created Pharmacy Order Request [POR-20261124-0001] to [Central Supply & Inventory Subsystem] with 3 item(s).','App\\Models\\PharmacyOrderRequest',1,'127.0.0.1','INFO',NULL,'2026-11-23 21:31:46','2026-11-23 21:31:46','2026-11-23 21:31:46'),(619,6,'Pharmacy Subsystem Order Created (Submitted)','Pharmacy','Created Pharmacy Order Request [POR-20261124-0002] to [Central Supply & Inventory Subsystem] with 3 item(s).','App\\Models\\PharmacyOrderRequest',2,'127.0.0.1','INFO',NULL,'2026-11-23 21:33:04','2026-11-23 21:33:04','2026-11-23 21:33:04'),(620,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 21:36:24','2026-11-23 21:36:24','2026-11-23 21:36:24'),(621,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 21:37:36','2026-11-23 21:37:36','2026-11-23 21:37:36'),(622,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 21:41:24','2026-11-23 21:41:24','2026-11-23 21:41:24'),(623,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 21:42:51','2026-11-23 21:42:51','2026-11-23 21:42:51'),(624,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 22:11:24','2026-11-23 22:11:24','2026-11-23 22:11:24'),(625,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 22:11:47','2026-11-23 22:11:47','2026-11-23 22:11:47'),(626,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 22:26:55','2026-11-23 22:26:55','2026-11-23 22:26:55'),(627,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 22:26:58','2026-11-23 22:26:58','2026-11-23 22:26:58'),(628,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 22:52:09','2026-11-23 22:52:09','2026-11-23 22:52:09'),(629,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 23:13:24','2026-11-23 23:13:24','2026-11-23 23:13:24'),(630,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 23:14:11','2026-11-23 23:14:11','2026-11-23 23:14:11'),(631,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 23:30:56','2026-11-23 23:30:56','2026-11-23 23:30:56'),(632,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 23:30:56','2026-11-23 23:30:56','2026-11-23 23:30:56'),(633,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 23:35:24','2026-11-23 23:35:24','2026-11-23 23:35:24'),(634,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-23 23:40:24','2026-11-23 23:40:24','2026-11-23 23:40:24'),(635,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 23:49:20','2026-11-23 23:49:20','2026-11-23 23:49:20'),(636,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-23 23:58:23','2026-11-23 23:58:23','2026-11-23 23:58:23'),(637,2,'Unauthorized Access Attempt','Security','User [heike.hugo101@gmail.com] (ID: 2) attempted unauthorized access to route [pharmacy/inventory/items] requiring roles: super_admin, admin, pharmacist',NULL,NULL,'127.0.0.1','WARNING','BLOCKED','2026-11-23 23:58:43','2026-11-23 23:58:43','2026-11-23 23:58:43'),(638,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-24 00:02:24','2026-11-24 00:02:24','2026-11-24 00:02:24'),(639,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-24 00:08:06','2026-11-24 00:08:06','2026-11-24 00:08:06'),(640,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:19:36','2026-11-28 16:19:36','2026-11-28 16:19:36'),(641,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:19:36','2026-11-28 16:19:36','2026-11-28 16:19:36'),(642,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:25:28','2026-11-28 16:25:28','2026-11-28 16:25:28'),(643,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:26:02','2026-11-28 16:26:02','2026-11-28 16:26:02'),(644,2,'Session Replaced','Authentication','Account heike.hugo101@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:30:14','2026-11-28 16:30:14','2026-11-28 16:30:14'),(645,2,'Login','Authentication','User [heike.hugo101@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:30:14','2026-11-28 16:30:14','2026-11-28 16:30:14'),(646,2,'Executed MediSense AI Task: SYMPTOM_ASSESSMENT','MediSense AI','Doctor executed clinical decision-support task \'SYMPTOM_ASSESSMENT\' for Patient #PAT-2026-0026 (Dingdong Dantes Dela Rosa). Provider: MediSense AI Engine','App\\Models\\Patient',26,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:31:00','2026-11-28 16:31:00','2026-11-28 16:31:00'),(647,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:36:28','2026-11-28 16:36:28','2026-11-28 16:36:28'),(648,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:39:12','2026-11-28 16:39:12','2026-11-28 16:39:12'),(649,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:42:28','2026-11-28 16:42:28','2026-11-28 16:42:28'),(650,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:43:28','2026-11-28 16:43:28','2026-11-28 16:43:28'),(651,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:51:24','2026-11-28 16:51:24','2026-11-28 16:51:24'),(652,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:51:29','2026-11-28 16:51:29','2026-11-28 16:51:29'),(653,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:54:14','2026-11-28 16:54:14','2026-11-28 16:54:14'),(654,2,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-28 16:54:18','2026-11-28 16:54:18','2026-11-28 16:54:18'),(655,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 16:54:24','2026-11-28 16:54:24','2026-11-28 16:54:24'),(656,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 16:57:28','2026-11-28 16:57:28','2026-11-28 16:57:28'),(657,2,'Session Locked','Authentication','User session locked due to inactivity for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 17:13:28','2026-11-28 17:13:28','2026-11-28 17:13:28'),(658,2,'Session Unlocked','Authentication','Session unlocked with correct password for account [heike.hugo101@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 17:21:50','2026-11-28 17:21:50','2026-11-28 17:21:50'),(659,2,'Logout','Authentication','User [heike.hugo101@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 17:56:15','2026-11-28 17:56:15','2026-11-28 17:56:15'),(660,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-28 17:56:29','2026-11-28 17:56:29','2026-11-28 17:56:29'),(661,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 17:57:52','2026-11-28 17:57:52','2026-11-28 17:57:52'),(662,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 18:08:37','2026-11-28 18:08:37','2026-11-28 18:08:37'),(663,3,'Login','Authentication','User [medtech@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 18:08:43','2026-11-28 18:08:43','2026-11-28 18:08:43'),(664,6,'Session Unlock Failed','Authentication','Failed session unlock attempt (1/3) for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-28 18:18:45','2026-11-28 18:18:45','2026-11-28 18:18:45'),(665,6,'Session Unlocked','Authentication','Session unlocked with correct password for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-28 18:18:49','2026-11-28 18:18:49','2026-11-28 18:18:49'),(666,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 18:22:28','2026-11-28 18:22:28','2026-11-28 18:22:28'),(667,3,'Session Locked','Authentication','User session locked due to inactivity for account [medtech@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-28 18:22:29','2026-11-28 18:22:29','2026-11-28 18:22:29'),(668,3,'Session Unlocked','Authentication','Session unlocked with correct password for account [medtech@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-29 01:09:21','2026-11-29 01:09:21','2026-11-29 01:09:21'),(669,3,'Session Locked','Authentication','User session locked due to inactivity for account [medtech@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-29 01:12:29','2026-11-29 01:12:29','2026-11-29 01:12:29'),(670,3,'Session Unlocked','Authentication','Session unlocked with correct password for account [medtech@dtcs.com].',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-29 02:03:20','2026-11-29 02:03:20','2026-11-29 02:03:20'),(671,3,'Session Locked','Authentication','User session locked due to inactivity for account [medtech@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-29 02:08:46','2026-11-29 02:08:46','2026-11-29 02:08:46'),(672,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-29 03:23:49','2026-11-29 03:23:49','2026-11-29 03:23:49'),(673,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-29 03:23:49','2026-11-29 03:23:49','2026-11-29 03:23:49'),(674,6,'Session Locked','Authentication','User session locked due to inactivity for account [pharma@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-29 03:27:29','2026-11-29 03:27:29','2026-11-29 03:27:29'),(675,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-30 00:04:45','2026-11-30 00:04:45','2026-11-30 00:04:45'),(676,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-30 00:04:52','2026-11-30 00:04:52','2026-11-30 00:04:52'),(677,6,'Session Replaced','Authentication','Account pharma@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-30 00:05:46','2026-11-30 00:05:46','2026-11-30 00:05:46'),(678,6,'Login','Authentication','User [pharma@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-30 00:05:46','2026-11-30 00:05:46','2026-11-30 00:05:46'),(679,6,'Logout','Authentication','User [pharma@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-30 00:08:04','2026-11-30 00:08:04','2026-11-30 00:08:04'),(680,1,'Session Locked','Authentication','User session locked due to inactivity for account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-30 00:08:21','2026-11-30 00:08:21','2026-11-30 00:08:21'),(681,3,'Session Replaced','Authentication','Account medtech@dtcs.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-30 00:09:15','2026-11-30 00:09:15','2026-11-30 00:09:15'),(682,3,'Login','Authentication','User [medtech@dtcs.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-30 00:09:15','2026-11-30 00:09:15','2026-11-30 00:09:15'),(683,3,'Session Locked','Authentication','User session locked due to inactivity for account [medtech@dtcs.com].',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-30 00:40:12','2026-11-30 00:40:12','2026-11-30 00:40:12'),(684,1,'Failed Login','Authentication','Failed login attempt (#1) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-30 16:14:40','2026-11-30 16:14:40','2026-11-30 16:14:40'),(685,1,'Failed Login','Authentication','Failed login attempt (#2) for user account [kirito.zoldyck75@gmail.com].',NULL,NULL,'127.0.0.1','WARNING','FAILED','2026-11-30 16:14:46','2026-11-30 16:14:46','2026-11-30 16:14:46'),(686,1,'Session Replaced','Authentication','Account kirito.zoldyck75@gmail.com replaced a previous active session.',NULL,NULL,'127.0.0.1','WARNING','SUCCESS','2026-11-30 16:15:42','2026-11-30 16:15:42','2026-11-30 16:15:42'),(687,1,'Login','Authentication','User [kirito.zoldyck75@gmail.com] logged in successfully (OTP disabled for local testing).',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-30 16:15:42','2026-11-30 16:15:42','2026-11-30 16:15:42'),(688,1,'Logout','Authentication','User [kirito.zoldyck75@gmail.com] logged out.',NULL,NULL,'127.0.0.1','INFO','SUCCESS','2026-11-30 16:17:04','2026-11-30 16:17:04','2026-11-30 16:17:04');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `department` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `duration_minutes` int unsigned NOT NULL DEFAULT '30',
  `type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'In-Person Consultation',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Requested','Confirmed','CheckedIn','In Consultation','Completed','Cancelled','No Show') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Requested',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_no` (`appointment_no`),
  KEY `idx_appointments_patient` (`patient_id`),
  KEY `idx_appointments_doctor` (`doctor_id`),
  KEY `idx_appointments_schedule` (`scheduled_at`,`status`),
  CONSTRAINT `fk_appointments_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_appointments_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `backup_runs`
--

DROP TABLE IF EXISTS `backup_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `trigger_type` enum('manual','scheduled','cli') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `status` enum('queued','running','success','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Relative to the private local disk. Not web-accessible.',
  `file_size` bigint unsigned DEFAULT NULL,
  `checksum_sha256` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `error_summary` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pruned_at` timestamp NULL DEFAULT NULL,
  `triggered_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `backup_runs_status_index` (`status`,`created_at`),
  KEY `backup_runs_triggered_by_foreign` (`triggered_by`),
  CONSTRAINT `backup_runs_triggered_by_foreign` FOREIGN KEY (`triggered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `backup_runs`
--

LOCK TABLES `backup_runs` WRITE;
/*!40000 ALTER TABLE `backup_runs` DISABLE KEYS */;
INSERT INTO `backup_runs` VALUES (1,'manual','failed',NULL,NULL,NULL,'2026-10-18 20:07:27','2026-10-18 20:07:28','mysqldump failed: \'mysqldump\' is not recognized as an internal or external command,\r\noperable program or batch file.',NULL,9,'2026-10-18 20:07:27','2026-10-18 20:07:28');
/*!40000 ALTER TABLE `backup_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalog_change_histories`
--

DROP TABLE IF EXISTS `catalog_change_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalog_change_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'lab_test | service',
  `entity_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `action` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'created | updated | activated | deactivated | retired',
  `before_snapshot` longtext COLLATE utf8mb4_unicode_ci,
  `after_snapshot` longtext COLLATE utf8mb4_unicode_ci,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `catalog_change_histories_entity_index` (`entity_type`,`entity_id`,`version`),
  KEY `catalog_change_histories_changed_by_foreign` (`changed_by`),
  CONSTRAINT `catalog_change_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalog_change_histories`
--

LOCK TABLES `catalog_change_histories` WRITE;
/*!40000 ALTER TABLE `catalog_change_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalog_change_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalog_item_states`
--

DROP TABLE IF EXISTS `catalog_item_states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalog_item_states` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'lab_test',
  `entity_id` bigint unsigned NOT NULL,
  `status` enum('active','inactive','retired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `description` text COLLATE utf8mb4_unicode_ci,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `retired_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_item_states_entity_unique` (`entity_type`,`entity_id`),
  KEY `catalog_item_states_updated_by_foreign` (`updated_by`),
  CONSTRAINT `catalog_item_states_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalog_item_states`
--

LOCK TABLES `catalog_item_states` WRITE;
/*!40000 ALTER TABLE `catalog_item_states` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalog_item_states` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catalog_services`
--

DROP TABLE IF EXISTS `catalog_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catalog_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` enum('LIS','RIS','PMS','SORS','DNMS') COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `base_price` decimal(12,2) DEFAULT NULL,
  `status` enum('draft','active','inactive','retired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_services_code_unique` (`code`),
  KEY `catalog_services_module_status_index` (`module`,`status`),
  KEY `catalog_services_created_by_foreign` (`created_by`),
  KEY `catalog_services_updated_by_foreign` (`updated_by`),
  CONSTRAINT `catalog_services_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `catalog_services_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catalog_services`
--

LOCK TABLES `catalog_services` WRITE;
/*!40000 ALTER TABLE `catalog_services` DISABLE KEYS */;
/*!40000 ALTER TABLE `catalog_services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinical_code_systems`
--

DROP TABLE IF EXISTS `clinical_code_systems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinical_code_systems` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `system_key` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ICD-11 | CPT | LOINC',
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` enum('diagnosis','procedure','observation') COLLATE utf8mb4_unicode_ci NOT NULL,
  `license_status` enum('unverified','verified') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unverified',
  `license_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `license_notes` text COLLATE utf8mb4_unicode_ci,
  `jurisdiction` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `license_verified_by` bigint unsigned DEFAULT NULL,
  `license_verified_at` timestamp NULL DEFAULT NULL,
  `active_version_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinical_code_systems_key_unique` (`system_key`),
  KEY `clinical_code_systems_verified_by_foreign` (`license_verified_by`),
  CONSTRAINT `clinical_code_systems_verified_by_foreign` FOREIGN KEY (`license_verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinical_code_systems`
--

LOCK TABLES `clinical_code_systems` WRITE;
/*!40000 ALTER TABLE `clinical_code_systems` DISABLE KEYS */;
INSERT INTO `clinical_code_systems` VALUES (1,'ICD-11','ICD-11 (WHO) — diagnosis classification','diagnosis','unverified',NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:41:01','2026-10-18 04:41:01'),(2,'CPT','CPT (AMA) — procedure codes','procedure','unverified',NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:41:01','2026-10-18 04:41:01'),(3,'LOINC','LOINC (Regenstrief) — laboratory observations','observation','unverified',NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:41:01','2026-10-18 04:41:01');
/*!40000 ALTER TABLE `clinical_code_systems` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinical_code_versions`
--

DROP TABLE IF EXISTS `clinical_code_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinical_code_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `system_id` bigint unsigned NOT NULL,
  `version_label` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `effective_date` date DEFAULT NULL,
  `status` enum('staged','published','superseded','rolled_back') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staged',
  `source_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_sha256` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_rows` int unsigned NOT NULL DEFAULT '0',
  `valid_rows` int unsigned NOT NULL DEFAULT '0',
  `invalid_rows` int unsigned NOT NULL DEFAULT '0',
  `duplicate_rows` int unsigned NOT NULL DEFAULT '0',
  `validation_report` longtext COLLATE utf8mb4_unicode_ci,
  `imported_by` bigint unsigned DEFAULT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `rolled_back_at` timestamp NULL DEFAULT NULL,
  `rollback_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinical_code_versions_system_label_unique` (`system_id`,`version_label`),
  KEY `clinical_code_versions_sha_index` (`system_id`,`source_sha256`),
  KEY `clinical_code_versions_imported_by_foreign` (`imported_by`),
  KEY `clinical_code_versions_published_by_foreign` (`published_by`),
  CONSTRAINT `clinical_code_versions_imported_by_foreign` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `clinical_code_versions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `clinical_code_versions_system_id_foreign` FOREIGN KEY (`system_id`) REFERENCES `clinical_code_systems` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinical_code_versions`
--

LOCK TABLES `clinical_code_versions` WRITE;
/*!40000 ALTER TABLE `clinical_code_versions` DISABLE KEYS */;
/*!40000 ALTER TABLE `clinical_code_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinical_codes`
--

DROP TABLE IF EXISTS `clinical_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinical_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version_id` bigint unsigned NOT NULL,
  `system_id` bigint unsigned NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinical_codes_version_code_unique` (`version_id`,`code`),
  KEY `clinical_codes_system_code_index` (`system_id`,`code`),
  CONSTRAINT `clinical_codes_system_id_foreign` FOREIGN KEY (`system_id`) REFERENCES `clinical_code_systems` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `clinical_codes_version_id_foreign` FOREIGN KEY (`version_id`) REFERENCES `clinical_code_versions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinical_codes`
--

LOCK TABLES `clinical_codes` WRITE;
/*!40000 ALTER TABLE `clinical_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `clinical_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conversation_participants`
--

DROP TABLE IF EXISTS `conversation_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `conversation_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `last_read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `conversation_participants_conversation_id_user_id_unique` (`conversation_id`,`user_id`),
  KEY `conversation_participants_user_id_foreign` (`user_id`),
  CONSTRAINT `conversation_participants_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `conversation_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conversation_participants`
--

LOCK TABLES `conversation_participants` WRITE;
/*!40000 ALTER TABLE `conversation_participants` DISABLE KEYS */;
/*!40000 ALTER TABLE `conversation_participants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conversations`
--

DROP TABLE IF EXISTS `conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `conversations_created_by_foreign` (`created_by`),
  CONSTRAINT `conversations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conversations`
--

LOCK TABLES `conversations` WRITE;
/*!40000 ALTER TABLE `conversations` DISABLE KEYS */;
/*!40000 ALTER TABLE `conversations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diet_plans`
--

DROP TABLE IF EXISTS `diet_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diet_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diet_request_id` bigint unsigned NOT NULL,
  `dietitian_id` bigint unsigned NOT NULL,
  `plan_details` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `assessment_notes` text COLLATE utf8mb4_unicode_ci,
  `total_calories` int DEFAULT NULL,
  `protein_grams` decimal(8,2) DEFAULT NULL,
  `carb_grams` decimal(8,2) DEFAULT NULL,
  `fat_grams` decimal(8,2) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Active','Completed','Revised') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `completed_by` bigint unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diet_plans_diet_request_id_unique` (`diet_request_id`),
  KEY `diet_plans_dietitian_id_index` (`dietitian_id`),
  KEY `diet_plans_status_index` (`status`),
  CONSTRAINT `diet_plans_diet_request_id_foreign` FOREIGN KEY (`diet_request_id`) REFERENCES `diet_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `diet_plans_dietitian_id_foreign` FOREIGN KEY (`dietitian_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diet_plans`
--

LOCK TABLES `diet_plans` WRITE;
/*!40000 ALTER TABLE `diet_plans` DISABLE KEYS */;
INSERT INTO `diet_plans` VALUES (1,2,7,'Low fat, moderate protein meal plan divided into 3 main meals and 2 light snacks. Emphasize steamed fish, boiled vegetables, and brown rice.',NULL,1800,75.00,250.00,30.00,'2026-10-18','2026-10-25','Active','Patient tolerated first 2 days well. No nausea postprandial.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,NULL,NULL),(2,3,7,'Hydration focused soft diet with oral rehydration solution, lugaw with chicken breast, and fruit juices.',NULL,2000,70.00,300.00,25.00,'2026-10-13','2026-10-18','Completed','Platelet normalized. Patient discharged.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,NULL,NULL),(3,5,7,'Revised from 3 meals to 6 small dry carbohydrate-rich meals daily to minimize nausea in hyperemesis gravidarum.',NULL,1600,60.00,240.00,20.00,'2026-10-18','2026-11-01','Revised','Revised diet plan approved by clinical nutritionist.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,NULL,NULL),(4,1,2,'j hesdf wyehfu iysewufi oaweiyrtf wAEIRF hih','cvbzxd',2000,NULL,NULL,NULL,'2026-11-13','2026-12-01','Completed','sdf','2026-11-12 20:27:59','2026-11-12 20:28:11',2,2,'2026-11-12 20:28:11');
/*!40000 ALTER TABLE `diet_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diet_requests`
--

DROP TABLE IF EXISTS `diet_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diet_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `diet_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `allergies` text COLLATE utf8mb4_unicode_ci,
  `food_restrictions` text COLLATE utf8mb4_unicode_ci,
  `clinical_notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Active','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diet_requests_request_no_unique` (`request_no`),
  KEY `diet_requests_patient_id_foreign` (`patient_id`),
  KEY `diet_requests_doctor_id_foreign` (`doctor_id`),
  KEY `diet_requests_status_index` (`status`),
  KEY `idx_diet_req_doctor_status` (`doctor_id`,`status`),
  CONSTRAINT `diet_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `diet_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diet_requests`
--

LOCK TABLES `diet_requests` WRITE;
/*!40000 ALTER TABLE `diet_requests` DISABLE KEYS */;
INSERT INTO `diet_requests` VALUES (1,'DIET-2026-0001',3,2,'High Protein, High Calorie Soft Diet','Shellfish, Penicillin','No cold drinks, no raw vegetables','Pneumonia recovery. Require warm nutrient-dense meals.','Completed','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-11-12 20:28:11'),(2,'DIET-2026-0002',10,2,'Low Fat, Low Cholesterol Diet','Shrimp','Strictly no oily/fried foods','Post-cholecystitis management prior to surgery.','Active','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'DIET-2026-0003',15,2,'Soft Bland Diet with Dengue Fluids','None','No dark colored food (to assess GIT bleeding)','Dengue inpatient diet with papaya leaf extract supplement.','Completed','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,'DIET-2026-0004',28,2,'Low Sodium Renal Diet','Peanuts','Limit sodium <2g/day','Cancelled request - Patient placed on Full Liquid Diet instead.','Cancelled','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,'DIET-2026-0005',24,2,'Small Frequent High Carbohydrate Diet','Dairy/Lactose','No greasy or highly spiced food','Hyperemesis Gravidarum diet protocol.','Active','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,'DR-2026-0006',5,2,'Diabetic','Seafood','Halal','N/A','Pending','2026-11-12 20:17:25','2026-11-12 20:17:25','2026-11-12 20:17:25');
/*!40000 ALTER TABLE `diet_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dispensing_records`
--

DROP TABLE IF EXISTS `dispensing_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dispensing_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_item_id` bigint unsigned NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned DEFAULT NULL,
  `pharmacist_id` bigint unsigned NOT NULL,
  `quantity_dispensed` int NOT NULL,
  `lot_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `dispensed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dispensing_records_prescription_item_id_foreign` (`prescription_item_id`),
  KEY `dispensing_records_pharmacist_id_index` (`pharmacist_id`),
  KEY `dispensing_records_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  CONSTRAINT `dispensing_records_pharmacist_id_foreign` FOREIGN KEY (`pharmacist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `dispensing_records_prescription_item_id_foreign` FOREIGN KEY (`prescription_item_id`) REFERENCES `prescription_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dispensing_records_pos_txn` FOREIGN KEY (`pharmacy_pos_transaction_id`) REFERENCES `pharmacy_pos_transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dispensing_records`
--

LOCK TABLES `dispensing_records` WRITE;
/*!40000 ALTER TABLE `dispensing_records` DISABLE KEYS */;
INSERT INTO `dispensing_records` VALUES (1,5,NULL,6,14,'LOT-COL-2026A','2027-12-31','Dispensed partial 14 tablets per patient request.','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,7,NULL,6,28,'LOT-OMP-2025C','2028-06-30','Dispensed full 28 capsules Omeprazole.','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,8,NULL,6,28,'LOT-AMX-2026B','2027-09-30','Dispensed full 28 capsules Amoxicillin.','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,10,NULL,6,20,'LOT-PCM-2026X','2028-03-31','Dispensed 20 tablets Paracetamol 500mg.','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,12,5,6,14,'AMOX-2026-042','2027-09-30','Dispensed via POS [POS-20261121-0005]','2026-11-21 15:44:19','2026-11-21 15:44:19','2026-11-21 15:44:19');
/*!40000 ALTER TABLE `dispensing_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `financial_rules`
--

DROP TABLE IF EXISTS `financial_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `financial_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `currency_code` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency_symbol` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tax_name` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `service_charge_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `applies_to` enum('none','selected_services') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `effective_from` date NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `financial_rules_effective_from_index` (`effective_from`),
  KEY `financial_rules_created_by_foreign` (`created_by`),
  CONSTRAINT `financial_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `financial_rules`
--

LOCK TABLES `financial_rules` WRITE;
/*!40000 ALTER TABLE `financial_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `financial_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('Unpaid','Partially Paid','Paid','Voided') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unpaid',
  `payment_method` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `idx_invoices_patient` (`patient_id`),
  KEY `idx_invoices_status` (`status`),
  KEY `fk_invoices_appointment` (`appointment_id`),
  CONSTRAINT `fk_invoices_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_invoices_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_critical_alert_notifications`
--

DROP TABLE IF EXISTS `lab_critical_alert_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_critical_alert_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_critical_alert_id` bigint unsigned NOT NULL,
  `action_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notified_recipient_id` bigint unsigned DEFAULT NULL,
  `notified_recipient_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `channel` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `read_back_confirmed` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `recorded_by` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_critical_alert_notifications_notified_recipient_id_foreign` (`notified_recipient_id`),
  KEY `lab_critical_alert_notifications_recorded_by_foreign` (`recorded_by`),
  KEY `idx_lab_crit_notif_alert` (`lab_critical_alert_id`),
  CONSTRAINT `lab_critical_alert_notifications_lab_critical_alert_id_foreign` FOREIGN KEY (`lab_critical_alert_id`) REFERENCES `lab_critical_alerts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alert_notifications_notified_recipient_id_foreign` FOREIGN KEY (`notified_recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_critical_alert_notifications_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_critical_alert_notifications`
--

LOCK TABLES `lab_critical_alert_notifications` WRITE;
/*!40000 ALTER TABLE `lab_critical_alert_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_critical_alert_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_critical_alerts`
--

DROP TABLE IF EXISTS `lab_critical_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_critical_alerts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `alert_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lab_result_id` bigint unsigned NOT NULL,
  `lab_request_id` bigint unsigned NOT NULL,
  `lab_test_id` bigint unsigned NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `result_value` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `critical_threshold` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alert_level` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verification_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `notification_status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `notified_by` bigint unsigned DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `acknowledged_by` bigint unsigned DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `detected_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_crit_alert_result_level` (`lab_result_id`,`alert_level`),
  UNIQUE KEY `lab_critical_alerts_alert_no_unique` (`alert_no`),
  KEY `lab_critical_alerts_lab_request_id_foreign` (`lab_request_id`),
  KEY `lab_critical_alerts_lab_test_id_foreign` (`lab_test_id`),
  KEY `lab_critical_alerts_patient_id_foreign` (`patient_id`),
  KEY `lab_critical_alerts_verified_by_foreign` (`verified_by`),
  KEY `lab_critical_alerts_notified_by_foreign` (`notified_by`),
  KEY `lab_critical_alerts_acknowledged_by_foreign` (`acknowledged_by`),
  KEY `idx_lab_crit_alert_status` (`notification_status`,`verification_status`),
  KEY `idx_lab_crit_alert_detected` (`detected_at`),
  CONSTRAINT `lab_critical_alerts_acknowledged_by_foreign` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_critical_alerts_lab_request_id_foreign` FOREIGN KEY (`lab_request_id`) REFERENCES `lab_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_lab_result_id_foreign` FOREIGN KEY (`lab_result_id`) REFERENCES `lab_results` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_lab_test_id_foreign` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_notified_by_foreign` FOREIGN KEY (`notified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_critical_alerts_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_critical_alerts`
--

LOCK TABLES `lab_critical_alerts` WRITE;
/*!40000 ALTER TABLE `lab_critical_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_critical_alerts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_request_items`
--

DROP TABLE IF EXISTS `lab_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_request_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_request_id` bigint unsigned NOT NULL,
  `lab_test_id` bigint unsigned NOT NULL,
  `status` enum('Pending','In Progress','Completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `price_snapshot` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_request_items_lab_request_id_foreign` (`lab_request_id`),
  KEY `lab_request_items_lab_test_id_foreign` (`lab_test_id`),
  KEY `lab_request_items_status_index` (`status`),
  CONSTRAINT `lab_request_items_lab_request_id_foreign` FOREIGN KEY (`lab_request_id`) REFERENCES `lab_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `lab_request_items_lab_test_id_foreign` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_request_items`
--

LOCK TABLES `lab_request_items` WRITE;
/*!40000 ALTER TABLE `lab_request_items` DISABLE KEYS */;
INSERT INTO `lab_request_items` VALUES (1,1,1,'Pending',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,1,5,'Pending',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,2,1,'In Progress',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,2,3,'In Progress',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,3,1,'Completed',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,3,2,'Completed',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,4,6,'Pending',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(8,5,18,'Completed',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(9,5,4,'Completed',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(10,7,8,'In Progress',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(11,8,14,'Completed',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(12,8,8,'Completed',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(13,9,4,'Pending',NULL,'2026-11-02 22:20:47','2026-11-02 22:20:47'),(14,10,4,'Pending',NULL,'2026-11-02 22:22:22','2026-11-02 22:22:22'),(15,11,20,'Pending',NULL,'2026-11-11 23:34:35','2026-11-11 23:34:35'),(16,11,16,'Pending',NULL,'2026-11-11 23:34:35','2026-11-11 23:34:35');
/*!40000 ALTER TABLE `lab_request_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_requests`
--

DROP TABLE IF EXISTS `lab_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `priority` enum('Routine','Urgent','STAT') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Routine',
  `status` enum('Pending','In Progress','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `clinical_notes` text COLLATE utf8mb4_unicode_ci,
  `specimen_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `received_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_requests_request_no_unique` (`request_no`),
  KEY `lab_requests_patient_id_foreign` (`patient_id`),
  KEY `lab_requests_doctor_id_foreign` (`doctor_id`),
  KEY `lab_requests_status_index` (`status`),
  KEY `idx_lab_req_doctor_status` (`doctor_id`,`status`),
  CONSTRAINT `lab_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `lab_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_requests`
--

LOCK TABLES `lab_requests` WRITE;
/*!40000 ALTER TABLE `lab_requests` DISABLE KEYS */;
INSERT INTO `lab_requests` VALUES (1,'LR-2026-0001',1,2,'STAT','Pending','Rule out acute appendicitis. Check WBC count and inflammatory markers.','Whole Blood','2026-10-18 04:40:25',NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,'LR-2026-0002',3,2,'Urgent','In Progress','Evaluate pneumonia severity. Sputum Gram stain and Blood Culture.','Blood & Sputum','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'LR-2026-0003',7,2,'Routine','Completed','Evaluate microcytic anemia. Iron panel and CBC.','Venous Blood','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,'LR-2026-0004',9,2,'Routine','Cancelled','Duplicate request cancelled by attending physician.','Serum','2026-10-18 04:40:25',NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,'LR-2026-0005',15,2,'STAT','Completed','Dengue NS1 Ag and serial Platelet count monitoring.','Whole Blood','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,'LR-2026-0006',24,2,'Urgent','Pending','Serum Electrolytes (Na, K, Cl) and Urine Ketones for hyperemesis.','Serum & Urine','2026-10-18 04:40:25',NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,'LR-2026-0007',26,2,'STAT','In Progress','Urine Culture & Blood Culture for severe sepsis workup.','Blood & Urine','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(8,'LR-2026-0008',28,2,'Urgent','Completed','Routine Urinalysis and Serum Creatinine for pyelonephritis.','Urine & Blood','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(9,'LR-STAT-6ae97d3f74404',1,1,'STAT','Completed',NULL,NULL,'2026-11-02 22:20:47',NULL,NULL,'2026-11-02 22:20:47','2026-11-02 22:20:47'),(10,'LR-STAT-6ae97d9e39e08',31,12,'STAT','Completed',NULL,NULL,'2026-11-02 22:22:22',NULL,NULL,'2026-11-02 22:22:22','2026-11-02 22:22:22'),(11,'LR-2026-0011',30,2,'Urgent','Pending','nh','Stool','2026-11-11 23:34:35',NULL,NULL,'2026-11-11 23:34:35','2026-11-11 23:34:35');
/*!40000 ALTER TABLE `lab_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_resources`
--

DROP TABLE IF EXISTS `lab_resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_resources` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `resource_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `available_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `reorder_level` decimal(12,2) NOT NULL DEFAULT '10.00',
  `unit` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lot_number` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiration_date` date DEFAULT NULL,
  `storage_location` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supply_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_resources_resource_code_unique` (`resource_code`),
  KEY `idx_lab_resources_cat_active` (`category`,`is_active`),
  KEY `idx_lab_resources_expiry` (`expiration_date`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_resources`
--

LOCK TABLES `lab_resources` WRITE;
/*!40000 ALTER TABLE `lab_resources` DISABLE KEYS */;
INSERT INTO `lab_resources` VALUES (1,'LAB-RGT-001','Hematology Diluent Isotonic Solution (20L)','Reagent',14.00,5.00,'Cubetainers','HEM-2026-410A','2027-07-29','Hematology Section — Shelf A1','SC-LIS-DIL20','Used on Sysmex / Mindray 5-part hematology analyzer.',1,'2026-11-29 01:40:07','2026-11-29 01:40:07'),(2,'LAB-RGT-002','Glucose Hexokinase Reagent Kit','Reagent',3.00,5.00,'Kits','CHM-2026-882B','2027-03-29','Clinical Chemistry Cold Room (2-8°C)','SC-LIS-GLUHK','Low stock warning: submit Supply Chain requisition before next shift.',1,'2026-11-29 01:40:07','2026-11-29 01:40:07'),(3,'LAB-TUB-003','EDTA K2 Vacuum Blood Collection Tubes (4mL, Lavender Top)','Collection Tube',420.00,100.00,'Tubes','VAC-2026-119L','2028-01-29','Phlebotomy & Receiving Bench — Bin 2','SC-LIS-EDTA4','Standard tube for CBC and HbA1c specimens.',1,'2026-11-29 01:40:07','2026-11-29 01:40:07'),(4,'LAB-CON-004','Urinalysis 10-Parameter Reagent Strips (100s)','Consumable',8.00,4.00,'Canisters','URN-2026-205C','2026-12-24','Clinical Microscopy — Dry Cabinet 1','SC-LIS-UR10S','Near expiry — prioritize FIFO consumption and verify desiccant seal.',1,'2026-11-29 01:40:07','2026-11-29 01:40:07'),(5,'LAB-RGT-005','Lipid Profile Enzymatic Reagent Pack','Reagent',0.00,3.00,'Packs','LIP-2026-091D','2027-04-29','Clinical Chemistry Cold Room (2-8°C)','SC-LIS-LIPID','Out of stock — coordinate with Hospital Supply Chain for replenishment.',1,'2026-11-29 01:40:07','2026-11-29 01:40:07'),(6,'LAB-CTL-006','Electrolyte ISE Calibration Standard Pack','Control / Calibrator',2.00,2.00,'Packs','ISE-2025-774X','2026-11-24','Quarantine Shelf — Chemistry Section','SC-LIS-ISECAL','Expired lot — quarantined; do not use for clinical runs.',1,'2026-11-29 01:40:07','2026-11-29 01:40:07');
/*!40000 ALTER TABLE `lab_resources` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_results`
--

DROP TABLE IF EXISTS `lab_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_results` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_request_item_id` bigint unsigned NOT NULL,
  `technologist_id` bigint unsigned DEFAULT NULL,
  `result_value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Encoded','Validated','Released') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `validated_by` bigint unsigned DEFAULT NULL,
  `released_by` bigint unsigned DEFAULT NULL,
  `validated_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_results_lab_request_item_id_foreign` (`lab_request_item_id`),
  KEY `lab_results_technologist_id_index` (`technologist_id`),
  KEY `lab_results_validated_by_index` (`validated_by`),
  KEY `lab_results_released_by_index` (`released_by`),
  CONSTRAINT `lab_results_lab_request_item_id_foreign` FOREIGN KEY (`lab_request_item_id`) REFERENCES `lab_request_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `lab_results_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `lab_results_technologist_id_foreign` FOREIGN KEY (`technologist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `lab_results_validated_by_foreign` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_results`
--

LOCK TABLES `lab_results` WRITE;
/*!40000 ALTER TABLE `lab_results` DISABLE KEYS */;
INSERT INTO `lab_results` VALUES (1,1,3,NULL,'Specimen received in lab. Awaiting automated analyzer run.','Pending',NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,3,3,'WBC 16.5 x10³/µL (High), Neutrophils 82%','Leukocytosis with left shift consistent with acute infection.','Encoded',NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,5,3,'HGB 9.2 g/dL (Low), HCT 28% (Low)','Microcytic hypochromic picture. Suggest Serum Iron / Ferritin test.','Validated',3,NULL,'2026-10-18 04:40:25',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,8,3,'POSITIVE for Dengue NS1 Antigen','Critical result communicated to attending nurse in Pediatric Ward.','Released',3,3,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,9,3,'85 x10³/µL (Thrombocytopenia)','Platelet count critically low. Monitor for hemorrhagic signs.','Released',3,3,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,11,3,'Pus cells 25-30/hpf, Bacteria Many, Protein (+1)','Abnormal urinalysis indicating active urinary tract infection.','Released',3,3,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,13,NULL,'45 x10³/µL','Critical platelet value communicated.','Released',NULL,NULL,NULL,'2026-11-02 22:20:47','2026-11-02 22:20:47','2026-11-02 22:20:47'),(8,14,NULL,'45 x10³/µL','Critical platelet value communicated.','Released',NULL,NULL,NULL,'2026-11-02 22:22:22','2026-11-02 22:22:22','2026-11-02 22:22:22');
/*!40000 ALTER TABLE `lab_results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_specimen_inspections`
--

DROP TABLE IF EXISTS `lab_specimen_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_specimen_inspections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_specimen_id` bigint unsigned NOT NULL,
  `inspected_by` bigint unsigned NOT NULL,
  `patient_identity_verified` tinyint(1) NOT NULL DEFAULT '0',
  `specimen_type_verified` tinyint(1) NOT NULL DEFAULT '0',
  `labeling_verified` tinyint(1) NOT NULL DEFAULT '0',
  `container_suitable` tinyint(1) NOT NULL DEFAULT '0',
  `quantity_sufficient` tinyint(1) NOT NULL DEFAULT '0',
  `condition_acceptable` tinyint(1) NOT NULL DEFAULT '0',
  `issues_noted` text COLLATE utf8mb4_unicode_ci,
  `decision` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `inspected_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_specimen_inspections_inspected_by_foreign` (`inspected_by`),
  KEY `idx_lab_spec_insp_spec` (`lab_specimen_id`),
  CONSTRAINT `lab_specimen_inspections_inspected_by_foreign` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_specimen_inspections_lab_specimen_id_foreign` FOREIGN KEY (`lab_specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_specimen_inspections`
--

LOCK TABLES `lab_specimen_inspections` WRITE;
/*!40000 ALTER TABLE `lab_specimen_inspections` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_specimen_inspections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_specimen_status_histories`
--

DROP TABLE IF EXISTS `lab_specimen_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_specimen_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_specimen_id` bigint unsigned NOT NULL,
  `from_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `changed_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_specimen_status_histories_changed_by_foreign` (`changed_by`),
  KEY `idx_lab_spec_hist_spec_time` (`lab_specimen_id`,`changed_at`),
  CONSTRAINT `lab_specimen_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimen_status_histories_lab_specimen_id_foreign` FOREIGN KEY (`lab_specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_specimen_status_histories`
--

LOCK TABLES `lab_specimen_status_histories` WRITE;
/*!40000 ALTER TABLE `lab_specimen_status_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_specimen_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_specimens`
--

DROP TABLE IF EXISTS `lab_specimens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_specimens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `specimen_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lab_request_id` bigint unsigned NOT NULL,
  `lab_request_item_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `specimen_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `container_type` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_source` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collected_at` timestamp NULL DEFAULT NULL,
  `collected_by_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `received_by` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Awaiting Specimen',
  `acceptance_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `accepted_by` bigint unsigned DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `processing_started_by` bigint unsigned DEFAULT NULL,
  `processing_started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `replaced_specimen_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_specimens_specimen_no_unique` (`specimen_no`),
  KEY `lab_specimens_patient_id_foreign` (`patient_id`),
  KEY `lab_specimens_received_by_foreign` (`received_by`),
  KEY `lab_specimens_accepted_by_foreign` (`accepted_by`),
  KEY `lab_specimens_rejected_by_foreign` (`rejected_by`),
  KEY `lab_specimens_processing_started_by_foreign` (`processing_started_by`),
  KEY `lab_specimens_replaced_specimen_id_foreign` (`replaced_specimen_id`),
  KEY `idx_lab_specimens_req_status` (`lab_request_id`,`status`),
  KEY `idx_lab_specimens_item_acc` (`lab_request_item_id`,`acceptance_status`),
  KEY `idx_lab_specimens_status` (`status`),
  KEY `idx_lab_specimens_acceptance` (`acceptance_status`),
  CONSTRAINT `lab_specimens_accepted_by_foreign` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_lab_request_id_foreign` FOREIGN KEY (`lab_request_id`) REFERENCES `lab_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_specimens_lab_request_item_id_foreign` FOREIGN KEY (`lab_request_item_id`) REFERENCES `lab_request_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_specimens_processing_started_by_foreign` FOREIGN KEY (`processing_started_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_replaced_specimen_id_foreign` FOREIGN KEY (`replaced_specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_specimens`
--

LOCK TABLES `lab_specimens` WRITE;
/*!40000 ALTER TABLE `lab_specimens` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_specimens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_test_categories`
--

DROP TABLE IF EXISTS `lab_test_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_test_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_test_categories_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_test_categories`
--

LOCK TABLES `lab_test_categories` WRITE;
/*!40000 ALTER TABLE `lab_test_categories` DISABLE KEYS */;
INSERT INTO `lab_test_categories` VALUES (1,'Hematology','HEM','Blood cell counts and related tests',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(2,'Clinical Chemistry','CHEM','Biochemical analysis of blood and serum',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(3,'Microbiology','MICRO','Culture and sensitivity tests',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(4,'Urinalysis','URI','Urine analysis and microscopy',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(5,'Serology / Immunology','SERO','Antibody and antigen tests',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(6,'Coagulation','COAG','Clotting and bleeding time tests',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(7,'Hormones / Endocrine','ENDO','Thyroid, hormonal panels',1,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(8,'Blood Banking','BB','Blood type, crossmatch and transfusion tests',1,'2026-10-18 04:38:24','2026-10-18 04:38:24');
/*!40000 ALTER TABLE `lab_test_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_test_reference_ranges`
--

DROP TABLE IF EXISTS `lab_test_reference_ranges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_test_reference_ranges` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_test_id` bigint unsigned NOT NULL,
  `age_group` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Adult',
  `age_min_years` smallint unsigned DEFAULT NULL,
  `age_max_years` smallint unsigned DEFAULT NULL,
  `sex` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'All',
  `population_label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `range_low` decimal(12,4) DEFAULT NULL,
  `range_high` decimal(12,4) DEFAULT NULL,
  `range_text` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `method_or_analyzer` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `effective_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_test_reference_ranges_approved_by_foreign` (`approved_by`),
  KEY `idx_lab_ref_ranges_test_active` (`lab_test_id`,`is_active`),
  CONSTRAINT `lab_test_reference_ranges_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_test_reference_ranges_lab_test_id_foreign` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_test_reference_ranges`
--

LOCK TABLES `lab_test_reference_ranges` WRITE;
/*!40000 ALTER TABLE `lab_test_reference_ranges` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_test_reference_ranges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_tests`
--

DROP TABLE IF EXISTS `lab_tests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lab_tests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_test_category_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normal_range` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `specimen_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `required_container` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expected_turnaround_minutes` int unsigned DEFAULT NULL,
  `price` decimal(8,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `availability_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Available',
  `critical_low` decimal(12,4) DEFAULT NULL,
  `critical_high` decimal(12,4) DEFAULT NULL,
  `critical_threshold_notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `critical_thresholds_approved_by` bigint unsigned DEFAULT NULL,
  `critical_thresholds_approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_tests_code_unique` (`code`),
  KEY `lab_tests_lab_test_category_id_foreign` (`lab_test_category_id`),
  KEY `lab_tests_critical_thresholds_approved_by_foreign` (`critical_thresholds_approved_by`),
  CONSTRAINT `lab_tests_critical_thresholds_approved_by_foreign` FOREIGN KEY (`critical_thresholds_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_tests_lab_test_category_id_foreign` FOREIGN KEY (`lab_test_category_id`) REFERENCES `lab_test_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_tests`
--

LOCK TABLES `lab_tests` WRITE;
/*!40000 ALTER TABLE `lab_tests` DISABLE KEYS */;
INSERT INTO `lab_tests` VALUES (1,1,'Complete Blood Count (CBC)','CBC','4.5–11.0','x10³/µL','Automated',NULL,NULL,NULL,250.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(2,1,'Hemoglobin','HGB','12.0–17.5','g/dL','Automated',NULL,NULL,NULL,150.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(3,1,'Hematocrit','HCT','36–50','%','Automated',NULL,NULL,NULL,150.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(4,1,'Platelet Count','PLT','150–400','x10³/µL','Automated',NULL,NULL,NULL,200.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(5,1,'Erythrocyte Sedimentation Rate','ESR','0–20','mm/hr','Automated',NULL,NULL,NULL,180.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(6,2,'Fasting Blood Sugar (FBS)','FBS','70–99','mg/dL','Automated',NULL,NULL,NULL,150.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(7,2,'Blood Urea Nitrogen (BUN)','BUN','7–20','mg/dL','Automated',NULL,NULL,NULL,200.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(8,2,'Serum Creatinine','CREA','0.7–1.2','mg/dL','Automated',NULL,NULL,NULL,200.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(9,2,'SGPT (ALT)','SGPT','7–56','U/L','Automated',NULL,NULL,NULL,250.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(10,2,'SGOT (AST)','SGOT','10–40','U/L','Automated',NULL,NULL,NULL,250.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(11,2,'Total Cholesterol','CHOL','<200','mg/dL','Automated',NULL,NULL,NULL,280.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(12,2,'Triglycerides','TRIG','<150','mg/dL','Automated',NULL,NULL,NULL,280.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(13,2,'Uric Acid','UA','3.5–7.2','mg/dL','Automated',NULL,NULL,NULL,200.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(14,4,'Routine Urinalysis','RUA','Refer to form','','Automated',NULL,NULL,NULL,120.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(15,4,'Urine Culture & Sensitivity','UCS','No growth','','Automated',NULL,NULL,NULL,450.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(16,5,'Hepatitis B Surface Antigen (HBsAg)','HBSAG','Non-reactive','','Automated',NULL,NULL,NULL,350.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(17,5,'Anti-HIV','HIV','Non-reactive','','Automated',NULL,NULL,NULL,450.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(18,5,'Dengue NS1 Antigen','NS1','Negative','','Automated',NULL,NULL,NULL,600.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(19,6,'Prothrombin Time (PT)','PT','11–13','seconds','Automated',NULL,NULL,NULL,300.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(20,6,'Activated Partial Thromboplastin Time','APTT','25–35','seconds','Automated',NULL,NULL,NULL,300.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(21,7,'Thyroid Stimulating Hormone (TSH)','TSH','0.4–4.0','mIU/L','Automated',NULL,NULL,NULL,550.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24'),(22,7,'Free T4 (FT4)','FT4','0.8–1.8','ng/dL','Automated',NULL,NULL,NULL,550.00,1,'Available',NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:38:24','2026-10-18 04:38:24');
/*!40000 ALTER TABLE `lab_tests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `meal_schedules`
--

DROP TABLE IF EXISTS `meal_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `meal_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diet_plan_id` bigint unsigned NOT NULL,
  `meal_type` enum('Breakfast','Mid-Morning Snack','Lunch','Afternoon Snack','Dinner','Bedtime Snack') COLLATE utf8mb4_unicode_ci NOT NULL,
  `meal_date` date NOT NULL,
  `menu` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `calories` int DEFAULT NULL,
  `is_served` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `meal_schedules_diet_plan_id_foreign` (`diet_plan_id`),
  CONSTRAINT `meal_schedules_diet_plan_id_foreign` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `meal_schedules`
--

LOCK TABLES `meal_schedules` WRITE;
/*!40000 ALTER TABLE `meal_schedules` DISABLE KEYS */;
INSERT INTO `meal_schedules` VALUES (1,1,'Breakfast','2026-10-18','Oatmeal with sliced banana, boiled egg whites, green tea',350,1,'Served at 07:30 AM. Patient consumed 100%.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,1,'Mid-Morning Snack','2026-10-18','Steamed saba banana, warm water',150,1,'Served at 10:00 AM.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,1,'Lunch','2026-10-18','Steamed Tilapia with malunggay soup, 1 cup brown rice',550,1,'Served at 12:15 PM.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,1,'Afternoon Snack','2026-10-18','Vegetable lumpia (un-fried/fresh), papaya slices',200,0,'Scheduled for 03:30 PM.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,1,'Dinner','2026-10-18','Grilled chicken breast, boiled carrots and broccoli, Sinangag-style garlic brown rice',450,0,'Scheduled for 06:30 PM.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,1,'Bedtime Snack','2026-10-18','Warm chamomile tea with skyflakes crackers',100,0,'Scheduled for 09:00 PM.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,3,'Breakfast','2026-10-18','Plain rice porridge (Lugaw) with toasted garlic',250,1,'Tolerated well without emesis.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(8,3,'Mid-Morning Snack','2026-10-18','Soda crackers with warm ginger tea (Salabat)',150,1,'Helped reduce morning sickness.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(9,3,'Lunch','2026-10-18','Boiled chicken breast tinola with chayote, white rice',400,0,'Scheduled for 12:00 PM.','2026-10-18 04:40:25','2026-10-18 04:40:25');
/*!40000 ALTER TABLE `meal_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medisense_interactions`
--

DROP TABLE IF EXISTS `medisense_interactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medisense_interactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned DEFAULT NULL,
  `task` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `result_summary` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logged_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_medisense_user` (`user_id`),
  KEY `idx_medisense_patient` (`patient_id`),
  KEY `idx_medisense_task` (`task`),
  CONSTRAINT `medisense_interactions_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medisense_interactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medisense_interactions`
--

LOCK TABLES `medisense_interactions` WRITE;
/*!40000 ALTER TABLE `medisense_interactions` DISABLE KEYS */;
INSERT INTO `medisense_interactions` VALUES (1,2,1,'SYMPTOM_ASSESSMENT','EvidenceMD API Provider','Authentication Failed (HTTP 401)','EvidenceMD authentication failed. Please verify the configured API key.','127.0.0.1','2026-11-02 22:57:40','2026-11-02 22:57:40','2026-11-02 22:57:40'),(2,2,1,'SYMPTOM_ASSESSMENT','EvidenceMD API Provider','Authentication Failed (HTTP 401)','EvidenceMD authentication failed. Please verify the configured API key.','127.0.0.1','2026-11-08 21:43:24','2026-11-08 21:43:24','2026-11-08 21:43:24'),(3,2,1,'DIAGNOSTIC_ASSISTANCE','EvidenceMD API Provider','Authentication Failed (HTTP 401)','EvidenceMD authentication failed. Please verify the configured API key.','127.0.0.1','2026-11-08 21:43:29','2026-11-08 21:43:29','2026-11-08 21:43:29'),(4,2,1,'TREATMENT_RECOMMENDATION','EvidenceMD API Provider','Authentication Failed (HTTP 401)','EvidenceMD authentication failed. Please verify the configured API key.','127.0.0.1','2026-11-08 21:43:30','2026-11-08 21:43:30','2026-11-08 21:43:30'),(5,2,1,'CLINICAL_SERVICE_ASSISTANCE','EvidenceMD API Provider','Authentication Failed (HTTP 401)','EvidenceMD authentication failed. Please verify the configured API key.','127.0.0.1','2026-11-08 21:43:32','2026-11-08 21:43:32','2026-11-08 21:43:32'),(6,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','Comprehensive physiological baseline assessment completed for A B (P-6ae97d9e394aa). Clinical parameters remain stable; routine physiological screening and systematic organ-system review are recommended.','127.0.0.1','2026-11-12 20:42:22','2026-11-12 20:42:22','2026-11-12 20:42:22'),(7,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:42:35','2026-11-12 20:42:35','2026-11-12 20:42:35'),(8,2,31,'TREATMENT_RECOMMENDATION','MediSense AI Engine','Active — Clinical Decision Support','Pharmacotherapy and therapeutic management analysis completed for A B. Active medication orders (baseline) were reviewed for therapeutic efficacy, guideline adherence, drug-drug interactions, and safety profile.','127.0.0.1','2026-11-12 20:42:38','2026-11-12 20:42:38','2026-11-12 20:42:38'),(9,2,31,'CLINICAL_SERVICE_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Multidisciplinary clinical service coordination plan formulated for A B. Integrated evaluation across Hospital Services (Nursing, Nutrition, Pharmacy, Radiology, and Surgical Services) establishes structured care pathways and milestone-driven transition planning.','127.0.0.1','2026-11-12 20:42:39','2026-11-12 20:42:39','2026-11-12 20:42:39'),(10,2,31,'TREATMENT_RECOMMENDATION','MediSense AI Engine','Active — Clinical Decision Support','Pharmacotherapy and therapeutic management analysis completed for A B. Active medication orders (baseline) were reviewed for therapeutic efficacy, guideline adherence, drug-drug interactions, and safety profile.','127.0.0.1','2026-11-12 20:42:39','2026-11-12 20:42:39','2026-11-12 20:42:39'),(11,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:42:40','2026-11-12 20:42:40','2026-11-12 20:42:40'),(12,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','Comprehensive physiological baseline assessment completed for A B (P-6ae97d9e394aa). Clinical parameters remain stable; routine physiological screening and systematic organ-system review are recommended.','127.0.0.1','2026-11-12 20:42:40','2026-11-12 20:42:40','2026-11-12 20:42:40'),(13,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:42:41','2026-11-12 20:42:41','2026-11-12 20:42:41'),(14,2,31,'TREATMENT_RECOMMENDATION','MediSense AI Engine','Active — Clinical Decision Support','Pharmacotherapy and therapeutic management analysis completed for A B. Active medication orders (baseline) were reviewed for therapeutic efficacy, guideline adherence, drug-drug interactions, and safety profile.','127.0.0.1','2026-11-12 20:42:42','2026-11-12 20:42:42','2026-11-12 20:42:42'),(15,2,31,'CLINICAL_SERVICE_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Multidisciplinary clinical service coordination plan formulated for A B. Integrated evaluation across Hospital Services (Nursing, Nutrition, Pharmacy, Radiology, and Surgical Services) establishes structured care pathways and milestone-driven transition planning.','127.0.0.1','2026-11-12 20:42:42','2026-11-12 20:42:42','2026-11-12 20:42:42'),(16,2,31,'TREATMENT_RECOMMENDATION','MediSense AI Engine','Active — Clinical Decision Support','Pharmacotherapy and therapeutic management analysis completed for A B. Active medication orders (baseline) were reviewed for therapeutic efficacy, guideline adherence, drug-drug interactions, and safety profile.','127.0.0.1','2026-11-12 20:42:43','2026-11-12 20:42:43','2026-11-12 20:42:43'),(17,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:42:44','2026-11-12 20:42:44','2026-11-12 20:42:44'),(18,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','Comprehensive physiological baseline assessment completed for A B (P-6ae97d9e394aa). Clinical parameters remain stable; routine physiological screening and systematic organ-system review are recommended.','127.0.0.1','2026-11-12 20:42:44','2026-11-12 20:42:44','2026-11-12 20:42:44'),(19,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:42:45','2026-11-12 20:42:45','2026-11-12 20:42:45'),(20,2,31,'TREATMENT_RECOMMENDATION','MediSense AI Engine','Active — Clinical Decision Support','Pharmacotherapy and therapeutic management analysis completed for A B. Active medication orders (baseline) were reviewed for therapeutic efficacy, guideline adherence, drug-drug interactions, and safety profile.','127.0.0.1','2026-11-12 20:42:45','2026-11-12 20:42:45','2026-11-12 20:42:45'),(21,2,31,'CLINICAL_SERVICE_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Multidisciplinary clinical service coordination plan formulated for A B. Integrated evaluation across Hospital Services (Nursing, Nutrition, Pharmacy, Radiology, and Surgical Services) establishes structured care pathways and milestone-driven transition planning.','127.0.0.1','2026-11-12 20:42:46','2026-11-12 20:42:46','2026-11-12 20:42:46'),(22,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','Comprehensive physiological baseline assessment completed for A B (P-6ae97d9e394aa). Clinical parameters remain stable; routine physiological screening and systematic organ-system review are recommended.','127.0.0.1','2026-11-12 20:45:25','2026-11-12 20:45:25','2026-11-12 20:45:25'),(23,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','Comprehensive physiological baseline assessment completed for A B (P-6ae97d9e394aa). Clinical parameters remain stable; routine physiological screening and systematic organ-system review are recommended.','127.0.0.1','2026-11-12 20:45:40','2026-11-12 20:45:40','2026-11-12 20:45:40'),(24,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:45:48','2026-11-12 20:45:48','2026-11-12 20:45:48'),(25,2,31,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for A B. Correlation of available laboratory biomarkers (1 test(s)), imaging records (pending), and clinical findings supports a prioritized differential diagnosis and targeted confirmatory strategy.','127.0.0.1','2026-11-12 20:45:54','2026-11-12 20:45:54','2026-11-12 20:45:54'),(26,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','MediSense clinical analysis indicates an acute cardiopulmonary presentation. The combination of chest pain, shortness of breath, occasional dizziness, and fatigue over a two-day duration—accompanied by elevated blood pressure and mild chest tenderness—warrants urgent evaluation to rule out Acute Coronary Syndrome (ACS / NSTEMI), hypertensive urgency with myocardial strain, and secondary cardiopulmonary compromise. While chest wall tenderness may indicate costochondritis or musculoskeletal involvement, it does not safely exclude myocardial ischemia in the setting of systemic symptoms and hemodynamic strain.','127.0.0.1','2026-11-12 21:39:01','2026-11-12 21:39:01','2026-11-12 21:39:01'),(27,2,31,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','MediSense clinical analysis indicates an acute cardiopulmonary presentation. The combination of chest pain, shortness of breath, occasional dizziness, and fatigue over a two-day duration—accompanied by elevated blood pressure and mild chest tenderness—warrants urgent evaluation to rule out Acute Coronary Syndrome (ACS / NSTEMI), hypertensive urgency with myocardial strain, and secondary cardiopulmonary compromise. While chest wall tenderness may indicate costochondritis or musculoskeletal involvement, it does not safely exclude myocardial ischemia in the setting of systemic symptoms and hemodynamic strain.','127.0.0.1','2026-11-12 21:39:25','2026-11-12 21:39:25','2026-11-12 21:39:25'),(28,2,5,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','MediSense clinical analysis indicates an acute cardiopulmonary presentation. The combination of chest pain, shortness of breath, occasional dizziness, and fatigue over a two-day duration—accompanied by elevated blood pressure and mild chest tenderness—warrants urgent evaluation to rule out Acute Coronary Syndrome (ACS / NSTEMI), hypertensive urgency with myocardial strain, and secondary cardiopulmonary compromise. While chest wall tenderness may indicate costochondritis or musculoskeletal involvement, it does not safely exclude myocardial ischemia in the setting of systemic symptoms and hemodynamic strain.','127.0.0.1','2026-11-12 21:55:08','2026-11-12 21:55:08','2026-11-12 21:55:08'),(29,2,5,'DIAGNOSTIC_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Integrated diagnostic analysis completed for Bayani Agbayani Garcia (PAT-2026-0005). Correlation of clinical findings—chest pain, shortness of breath, occasional dizziness, fatigue, elevated blood pressure, and mild chest tenderness—with HIMS laboratory and imaging records supports a prioritized differential diagnosis centered on Acute Coronary Syndrome rule-out, hypertensive heart disease, and pulmonary pathology vs. musculoskeletal chest wall syndrome.','127.0.0.1','2026-11-12 21:55:29','2026-11-12 21:55:29','2026-11-12 21:55:29'),(30,2,5,'TREATMENT_RECOMMENDATION','MediSense AI Engine','Active — Clinical Decision Support','Pharmacotherapy and acute therapeutic management analysis completed for Bayani Agbayani Garcia (PAT-2026-0005). Clinical presentation of chest pain, shortness of breath, dizziness, fatigue, elevated blood pressure, and mild chest tenderness requires a balanced regimen targeting coronary perfusion, gradual blood pressure reduction, and symptom control while avoiding drugs that increase cardiovascular risk.','127.0.0.1','2026-11-12 21:55:52','2026-11-12 21:55:52','2026-11-12 21:55:52'),(31,2,5,'CLINICAL_SERVICE_ASSISTANCE','MediSense AI Engine','Active — Clinical Decision Support','Multidisciplinary clinical service coordination plan formulated for Bayani Agbayani Garcia (PAT-2026-0005). Addressing acute chest pain, shortness of breath, dizziness, fatigue, and elevated blood pressure requires integrated mobilization across Cardiology, Nursing, Pharmacy, Laboratory, Radiology, and Clinical Nutrition services.','127.0.0.1','2026-11-12 21:56:13','2026-11-12 21:56:13','2026-11-12 21:56:13'),(32,2,26,'SYMPTOM_ASSESSMENT','MediSense AI Engine','Active — Clinical Decision Support','MediSense clinical analysis indicates symptoms consistent with an active acute presentation. Evaluation of documented findings (\'Severe Urosepsis - High grade fever, hypotension, altered mental status secondary to Complicated UTI.\') suggests moderate clinical acuity warranting targeted diagnostic validation and continuous vital signs surveillance.','127.0.0.1','2026-11-28 16:31:00','2026-11-28 16:31:00','2026-11-28 16:31:00');
/*!40000 ALTER TABLE `medisense_interactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_conversation_id_created_at_index` (`conversation_id`,`created_at`),
  KEY `messages_sender_id_foreign` (`sender_id`),
  CONSTRAINT `messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_11_06_000001_sors_role_workflow_additive',1),(2,'2026_09_30_000001_create_otp_verifications_table',2),(3,'2026_11_06_000002_dnms_role_workflow_additive',2),(4,'2026_11_06_000003_dnms_doctor_managed_workflow',3),(5,'2026_11_08_000001_pms_pos_and_workflow_additive',4),(6,'2026_11_09_000001_add_patient_type_to_pharmacy_pos_transactions',5),(7,'2026_11_13_000001_create_pharmacy_stock_adjustments_table',6),(8,'2026_11_15_000001_pms_sales_transactions_and_discounts_additive',7),(9,'2026_11_15_000002_create_pms_product_catalog_and_pricing_tables',8),(10,'2026_11_18_000001_pms_pos_decision_billing_pricing_orders_additive',9),(11,'2026_11_18_000002_pms_remediation_inventory_batches_movements_and_fks_additive',10),(12,'2026_11_22_000001_simplify_prescription_workflow_statuses',11),(13,'2026_11_22_000002_add_pos_transaction_id_to_dispensing_records',12),(14,'2026_11_22_000003_add_pharmacy_hold_and_clarification_to_prescriptions',13),(15,'2026_11_22_000004_add_three_status_lifecycle_and_refund_audit_to_pharmacy_pos',14),(16,'2026_11_22_000005_pharmacy_inventory_restructuring_counts_adjustments_receiving_additive',15),(17,'2026_11_22_000006_create_pharmacy_categories_table_additive',16),(18,'2026_11_29_000001_lis_unified_workflow_modules_additive',17);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'clinical',
  `target_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `priority` enum('normal','urgent','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_is_read_created_at_index` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,3,'lab_request','New Laboratory Request','New request LR-2026-0011 submitted by Dr. Dr. Juan Dela Cruz','lis','http://127.0.0.1:8000/lab/requests/11','urgent',0,NULL,'2026-11-11 23:34:35','2026-11-11 23:34:35');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `operating_rooms`
--

DROP TABLE IF EXISTS `operating_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `operating_rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Available','Occupied','Under Maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Available',
  `equipment` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `operating_rooms_name_unique` (`name`),
  KEY `operating_rooms_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operating_rooms`
--

LOCK TABLES `operating_rooms` WRITE;
/*!40000 ALTER TABLE `operating_rooms` DISABLE KEYS */;
INSERT INTO `operating_rooms` VALUES (1,'OR Room 1 - Major Surgery','Main Building 3rd Floor','Occupied','Anesthesia Station, Laparoscopic Tower, C-Arm Fluoroscopy, Surgical Lights',1,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,'OR Room 2 - Cardiovascular','Main Building 3rd Floor','Available','Heart-Lung Bypass Machine, Cardiac Monitor, Defibrillator, Intra-aortic Balloon Pump',1,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'OR Room 3 - Minor Surgery','Outpatient Surgical Pavilion','Available','Electrocautery Unit, Minor Instrument Set, Suction Apparatus',1,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,'OR Room 4 - Emergency OR','Emergency Department 1st Floor','Under Maintenance','Rapid Infuser, Emergency Anesthesia Machine, Crash Cart',1,'2026-10-18 04:40:25','2026-10-18 04:40:25');
/*!40000 ALTER TABLE `operating_rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_verifications`
--

DROP TABLE IF EXISTS `otp_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `otp_verifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `purpose` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'login' COMMENT 'Intended use of this OTP (e.g. login, password_reset)',
  `otp_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Bcrypt hash of the plaintext OTP — never store the OTP itself',
  `attempts` tinyint unsigned NOT NULL DEFAULT '0' COMMENT 'Number of failed verification attempts against this OTP',
  `last_sent_at` timestamp NULL DEFAULT NULL COMMENT 'Timestamp of last OTP generation/resend for cooldown enforcement',
  `expires_at` timestamp NOT NULL COMMENT 'Absolute expiry of this OTP — expired OTPs must never be accepted',
  `verified_at` timestamp NULL DEFAULT NULL COMMENT 'Set when OTP is successfully verified — prevents replay',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_user_purpose` (`user_id`,`purpose`),
  KEY `idx_otp_expires` (`expires_at`),
  CONSTRAINT `otp_verifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_verifications`
--

LOCK TABLES `otp_verifications` WRITE;
/*!40000 ALTER TABLE `otp_verifications` DISABLE KEYS */;
INSERT INTO `otp_verifications` VALUES (1,1,'login','$2y$12$QZuGSdKTWeb5c2xa7a6qu.NDSqhitH5MBTPRKX86wcbq79pJSoEwe',0,'2026-11-10 22:02:34','2026-11-30 16:17:04',NULL,'2026-11-10 22:02:34','2026-11-30 16:17:04'),(2,1,'login','$2y$12$Nq/W0skzAl9hYEgxY5nsl.drRkeqbTdkckEhdCPM7noPxzm4hi9KG',0,'2026-11-10 22:03:54','2026-11-30 16:17:04',NULL,'2026-11-10 22:03:54','2026-11-30 16:17:04'),(3,1,'login','$2y$12$nBw3RGZuwHbX2uZbuzBeCOdMvdgLaWV1MQ/nGcGerUSPgw3bzPejm',0,'2026-11-10 22:04:11','2026-11-30 16:17:04',NULL,'2026-11-10 22:04:11','2026-11-30 16:17:04'),(4,1,'login','$2y$12$3zFeH3vh/UHE2oMRKt7ZC.RQQbiy8xg87sXp.P3jp1gksb7gtVSXq',0,'2026-11-10 22:05:01','2026-11-30 16:17:04',NULL,'2026-11-10 22:05:01','2026-11-30 16:17:04'),(5,1,'login','$2y$12$D.HcwgJId5DNfchw2gi96uKpjJa.M59BebZt4GRABZLqR.mYa5drW',0,'2026-11-10 22:06:57','2026-11-30 16:17:04',NULL,'2026-11-10 22:06:57','2026-11-30 16:17:04'),(6,2,'login','$2y$12$UyV88dG.taashGc3RWF0FO20t5qGMSdCSCGGnv.o3zRMYhD5GjAR6',0,'2026-11-10 22:08:40','2026-11-28 17:56:15',NULL,'2026-11-10 22:08:40','2026-11-28 17:56:15'),(7,2,'login','$2y$12$S50bGcjqBbO9gPPu0fLCbuMKeM5b.H8W4K.8/G0YCb32lVLl1u9Pa',0,'2026-11-10 22:14:29','2026-11-28 17:56:15',NULL,'2026-11-10 22:14:29','2026-11-28 17:56:15'),(8,2,'login','$2y$12$ZrTQxhnqA5rdrOTM/LiMh.6qnvGQhNRIrYflEatwM6065wdTTqJY6',0,'2026-11-10 22:15:49','2026-11-10 22:18:49','2026-11-10 22:17:48','2026-11-10 22:15:49','2026-11-10 22:17:48'),(9,1,'login','$2y$12$LokWaD5XUoJH5.oEKXtTDOzlt.zbNOdJtVApS4mDCzSDu4WBG5dM6',0,'2026-11-10 22:18:04','2026-11-10 22:21:04','2026-11-10 22:18:24','2026-11-10 22:18:04','2026-11-10 22:18:24'),(10,2,'login','$2y$12$MoWNWP8rK6aZ9Hs1xrYA2.5XumJ1yI./2Bfy4imZmOUsS41xCrtj.',0,'2026-11-11 19:01:39','2026-11-11 19:04:39','2026-11-11 19:02:00','2026-11-11 19:01:39','2026-11-11 19:02:00'),(11,1,'login','$2y$12$VNLCRwHiavF9og0rWn5JO.edzQGO4QmBSts9H9S.aEVWTEZl8oAue',0,'2026-11-11 19:11:37','2026-11-11 19:14:37','2026-11-11 19:11:51','2026-11-11 19:11:37','2026-11-11 19:11:51'),(12,6,'login','$2y$12$XyEutyvZUM4I3Oo.AMcljOx7JUPG5/JjMY38B8xmh2L/PsqnBIPeC',0,'2026-11-11 19:12:51','2026-11-11 19:15:51','2026-11-11 19:13:10','2026-11-11 19:12:51','2026-11-11 19:13:10'),(13,2,'login','$2y$12$moXD4dMBx9VNF/qnCRUYquGoNlE75YPGooPc9LMghfbLGFDEQbw4O',0,'2026-11-11 19:39:04','2026-11-11 19:42:04','2026-11-11 19:39:22','2026-11-11 19:39:04','2026-11-11 19:39:22'),(14,6,'login','$2y$12$RTH74vVCrCGmtjGaCLtMIeppfb/ZacxrZdW/3hpxuxvp7Rvl8mBF.',0,'2026-11-11 19:46:27','2026-11-11 19:49:27','2026-11-11 19:46:50','2026-11-11 19:46:27','2026-11-11 19:46:50'),(15,2,'login','$2y$12$LEJtoeccgCbkswdkL21/heQyKdq9jQWcWfhh5ejt7MVxSc2lmIA.m',0,'2026-11-11 20:41:00','2026-11-28 17:56:15',NULL,'2026-11-11 20:41:00','2026-11-28 17:56:15'),(16,1,'login','$2y$12$nOQddfCbC8Topjat1imd/.BbabYv02HYoI1yKoBZtKHYr/CZmiPcO',0,'2026-11-11 20:41:22','2026-11-30 16:17:04',NULL,'2026-11-11 20:41:22','2026-11-30 16:17:04'),(17,1,'login','$2y$12$0GCYRFzwlYLxdQlhjHbcmOrALFKn6WQaihF5fh3uz.A1ZhEFuW7N.',0,'2026-11-11 20:41:42','2026-11-30 16:17:04',NULL,'2026-11-11 20:41:42','2026-11-30 16:17:04'),(18,1,'login','$2y$12$DCmMmuT9EF07gNvwI5moT.FGyADKf4bey07S4vkudEWxgC4rT39Hu',0,'2026-11-11 20:42:35','2026-11-11 20:45:35','2026-11-11 20:43:02','2026-11-11 20:42:35','2026-11-11 20:43:02'),(19,9,'login','$2y$12$t0ZFi2FoNB34ntJ/3u550eq1f7QQCSCI1HpZGgktXXYwoOn0LOVx2',0,'2026-11-11 20:45:16','2026-11-11 20:48:16','2026-11-11 20:45:35','2026-11-11 20:45:16','2026-11-11 20:45:35'),(20,6,'login','$2y$12$jQbYigcXJU65Lvc0CqI2m.qX44vcmTy1UYRNzshkJQcQui6ZOsAvG',0,'2026-11-11 20:45:54','2026-11-11 20:48:54','2026-11-11 20:46:14','2026-11-11 20:45:54','2026-11-11 20:46:14'),(21,1,'login','$2y$12$lzgBJD1YR5FYJFXKhAOPf./z6lc7ynGl9g1XmRC3pbrJUNgWZzef2',0,'2026-11-11 20:59:43','2026-11-30 16:17:04',NULL,'2026-11-11 20:59:43','2026-11-30 16:17:04'),(22,1,'login','$2y$12$idY4yeLd9B67cs8tPbCqOeMzgAPQd2p0n2CDfQD4dXYx9J3m5RH3O',0,'2026-11-11 21:00:39','2026-11-30 16:17:04',NULL,'2026-11-11 21:00:39','2026-11-30 16:17:04'),(23,1,'login','$2y$12$0zQ4346DHIUdxOoYLZygbOpHkeRSEaIy/zHk3YuQ4Lgj6vJAO6m9.',0,'2026-11-11 21:01:03','2026-11-30 16:17:04',NULL,'2026-11-11 21:01:03','2026-11-30 16:17:04'),(24,1,'login','$2y$12$LBHDCffkd/t72J9ev4Y6dO2grydNvLY259xtdfg5VaXO/pJZvR.NW',0,'2026-11-11 21:01:58','2026-11-30 16:17:04',NULL,'2026-11-11 21:01:58','2026-11-30 16:17:04'),(25,9,'login','$2y$12$AdqUCnZCKXc9BcoYDqY7WOc0YzaE6D8CX6Or9.DcjLEeqSyqHqT.e',0,'2026-11-11 21:03:31','2026-11-12 22:56:31',NULL,'2026-11-11 21:03:31','2026-11-12 22:56:31'),(26,1,'login','$2y$12$4MPpfeYZbvkF1dZzJlc0..lirMlN70f2tsoIc39j1BKf0SgQa.8gG',0,'2026-11-11 21:04:55','2026-11-30 16:17:04',NULL,'2026-11-11 21:04:55','2026-11-30 16:17:04'),(27,2,'login','$2y$12$1DG8iY0h18m5EK/p1tinAe4D5cy4uGX.nQrbPpdDGhVPG4iixmdLe',0,'2026-11-11 21:12:58','2026-11-11 21:15:58','2026-11-11 21:13:28','2026-11-11 21:12:58','2026-11-11 21:13:28'),(28,6,'login','$2y$12$Cn1BGIZyOEl9cziIK2xXSumQckKq1YBLotJhVsMHugE9BHpWbMQGm',0,'2026-11-11 22:36:21','2026-11-30 00:08:04',NULL,'2026-11-11 22:36:21','2026-11-30 00:08:04'),(29,6,'login','$2y$12$nhrr9SMhHtnrT9NyWvkab..CwYvMJpZgVzfdx7njQbpW9vIzpbFkm',0,'2026-11-11 22:37:04','2026-11-11 22:40:04','2026-11-11 22:37:37','2026-11-11 22:37:04','2026-11-11 22:37:37'),(30,1,'login','$2y$12$olzU5pub90xoU/QNB3DzgerVDpNNbAjHZn/5dWtLxUXgKmAGwrdjW',0,'2026-11-11 23:00:16','2026-11-30 16:17:04',NULL,'2026-11-11 23:00:16','2026-11-30 16:17:04'),(31,2,'login','$2y$12$QUHuarf/NnN6gfWdHZ9rKu5hZijgJwwc1AWlOtdnQa7VyjkE0Yv/.',0,'2026-11-11 23:01:22','2026-11-28 17:56:15',NULL,'2026-11-11 23:01:22','2026-11-28 17:56:15'),(32,2,'login','$2y$12$dVRbLGnN5KrNW7GIXQQebeS79BRDaaro0fbs0AjzNTGMDxfZH4Z.O',0,'2026-11-11 23:03:26','2026-11-11 23:06:26','2026-11-11 23:04:10','2026-11-11 23:03:26','2026-11-11 23:04:10'),(33,2,'login','$2y$12$x8VGKQvnq8y1xo.4zeptceWS5Yf8WsyLnCAXgjeaJ7laOY/a23fa6',0,'2026-11-11 23:05:59','2026-11-11 23:08:59','2026-11-11 23:06:15','2026-11-11 23:05:59','2026-11-11 23:06:15'),(34,1,'login','$2y$12$UEjKLyWTiDPZvx4OimT4EOdgSAl45EOTG1oy8P7ljtCpkiwZzwSRu',0,'2026-11-11 23:07:00','2026-11-11 23:10:00','2026-11-11 23:07:26','2026-11-11 23:07:00','2026-11-11 23:07:26'),(35,6,'login','$2y$12$U6Mif0yuN6f69pZGLALF7eJxstqJVJ/Q6/ZCIqDOlNfcqO77tRfA.',0,'2026-11-11 23:08:46','2026-11-11 23:11:46','2026-11-11 23:09:03','2026-11-11 23:08:46','2026-11-11 23:09:03'),(36,9,'login','$2y$12$zZmZa4iPfeCXw0XtJbjXmuYfdYcigCusDoiR2sCXitKl1VGYupZ2G',0,'2026-11-11 23:09:49','2026-11-11 23:12:49','2026-11-11 23:10:30','2026-11-11 23:09:49','2026-11-11 23:10:30'),(37,1,'login','$2y$12$KnpX/IQgfWa3YFRHwcF/ue9sCs4ylg0ZNolsJgVUjYca/oYjp9mY2',0,'2026-11-11 23:12:49','2026-11-11 23:15:49','2026-11-11 23:13:13','2026-11-11 23:12:49','2026-11-11 23:13:13'),(38,9,'login','$2y$12$au6te5BevtgWFb02iUrbyuzaKsZZ9GNjg/1ahEnii232h94P.YRrW',0,'2026-11-11 23:15:49','2026-11-11 23:18:49','2026-11-11 23:16:08','2026-11-11 23:15:49','2026-11-11 23:16:08'),(39,1,'login','$2y$12$3roIe0EvmeLsvBQEVIErIuefEmjv9bBQNzYXCqbmwGS0gbc0hP7LK',0,'2026-11-11 23:19:02','2026-11-30 16:17:04',NULL,'2026-11-11 23:19:02','2026-11-30 16:17:04'),(40,1,'login','$2y$12$E7cKEbaYXw99W7DqjtceSOtMWl1cTKIBE5jFH/uA8t5sH1u7CIgLO',1,'2026-11-11 23:19:09','2026-11-11 23:22:09','2026-11-11 23:19:44','2026-11-11 23:19:09','2026-11-11 23:19:44'),(41,1,'login','$2y$12$996S1OkWyaHhfuZQT0TTH.8GraMMHlsXdD8T4Kj3aSxwtXWwGkT/q',0,'2026-11-11 23:21:05','2026-11-11 23:24:05','2026-11-11 23:21:25','2026-11-11 23:21:05','2026-11-11 23:21:25'),(42,2,'login','$2y$12$xLZxtGYg/1JdNeLsVROGeOIpofsBegwtziqpBF61j9XI7r99RaLmq',0,'2026-11-11 23:27:05','2026-11-11 23:30:05','2026-11-11 23:27:22','2026-11-11 23:27:05','2026-11-11 23:27:22'),(43,1,'login','$2y$12$wPIDw9PJouth8AMrFcfou.HkrssJ4U8M2N6dNwjpq1kxE.xtFIfai',0,'2026-11-12 17:50:27','2026-11-12 17:53:27','2026-11-12 17:51:00','2026-11-12 17:50:27','2026-11-12 17:51:00'),(44,1,'login','$2y$12$4LwjBQxpmPjdZjiXN36ZR.lXQJ00XCb2aOM4nBOEqhFL7NomOdIme',0,'2026-11-12 18:06:17','2026-11-12 18:09:17','2026-11-12 18:06:35','2026-11-12 18:06:17','2026-11-12 18:06:35'),(45,1,'login','$2y$12$9uWJZXF6j.V2BgLWWgINOeRRXTBkY0eGrkN5ZR3x88Ftajlb3v0ji',0,'2026-11-12 18:19:29','2026-11-12 18:22:29','2026-11-12 18:19:54','2026-11-12 18:19:29','2026-11-12 18:19:54'),(46,1,'login','$2y$12$mNeqwqNKDj4p8arex8NZZuGiIfJK0/fqh1BOaQLuQD41LqJLscUMS',0,'2026-11-12 18:21:02','2026-11-12 18:24:02','2026-11-12 18:21:19','2026-11-12 18:21:02','2026-11-12 18:21:19'),(47,1,'login','$2y$12$wFBDL0Q9OmqsA4teK8XPIOA/7kPKNSNGj7TYtZGrLqwh2EWKshiCS',0,'2026-11-12 18:24:40','2026-11-12 18:27:40','2026-11-12 18:24:59','2026-11-12 18:24:40','2026-11-12 18:24:59'),(48,4,'login','$2y$12$mZKqbqC3ra3BnbVo8Y2D/.8CuWZP7tnNozGFse5Qd9YGg7bhBNUzG',0,'2026-11-12 19:22:35','2026-11-12 19:25:35','2026-11-12 19:22:54','2026-11-12 19:22:35','2026-11-12 19:22:54'),(49,5,'login','$2y$12$yE8G9JPqSSFsrkAYO8TknuFCkG8x0JLy1lL17LI6ssT24DMlOmKu6',0,'2026-11-12 19:26:27','2026-11-12 19:29:27','2026-11-12 19:27:32','2026-11-12 19:26:27','2026-11-12 19:27:32'),(50,4,'login','$2y$12$Qs3bXI1tcPQwK39IUVl/6ezo22zw39YySdrppTqE.BCCt8nXpYA9S',0,'2026-11-12 19:27:09','2026-11-12 19:30:09','2026-11-12 19:27:47','2026-11-12 19:27:09','2026-11-12 19:27:47'),(51,2,'login','$2y$12$OsIbxHlmQ.829lreBhEIpezfLhvZR25qLfHZ0zBnnPRi5Y0/d8QV6',0,'2026-11-12 19:30:42','2026-11-12 19:33:42','2026-11-12 19:31:30','2026-11-12 19:30:42','2026-11-12 19:31:30'),(52,7,'login','$2y$12$sWZ6q6qi.mUlzkpfaUia5urs08MuovAGhsigBHyUQpCwgKR65N7NS',0,'2026-11-12 20:11:24','2026-11-12 20:14:24','2026-11-12 20:11:44','2026-11-12 20:11:24','2026-11-12 20:11:44'),(53,6,'login','$2y$12$qEaW/XfM7L4C/.vZqCoREuUZXLc/1WQWUYXTO1hTj/BVJyuCUfyX.',0,'2026-11-12 22:02:41','2026-11-12 22:05:41','2026-11-12 22:03:26','2026-11-12 22:02:41','2026-11-12 22:03:26'),(54,9,'login','$2y$12$CFJzU6Y85prjo/JZ9X66SOd5O34wXjVI4Ut9eAM16O57qMU1n0FeG',0,'2026-11-12 22:56:32','2026-11-12 22:59:32','2026-11-12 22:57:09','2026-11-12 22:56:32','2026-11-12 22:57:09'),(55,6,'login','$2y$12$gINP38YezuiTfw.NqNFpluy2eRfZFfVE776/4NhODYC4GiwPs44Cm',0,'2026-11-12 23:22:36','2026-11-12 23:25:36','2026-11-12 23:23:02','2026-11-12 23:22:36','2026-11-12 23:23:02'),(56,1,'login','$2y$12$/EgxHLisvQawFrPEZQumOe3ODAIAQVseb4N9b51WYiPoTUiYAjcO6',0,'2026-11-14 21:49:19','2026-11-30 16:17:04',NULL,'2026-11-14 21:49:19','2026-11-30 16:17:04');
/*!40000 ALTER TABLE `otp_verifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient_admissions`
--

DROP TABLE IF EXISTS `patient_admissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient_admissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admission_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `attending_doctor_id` bigint unsigned DEFAULT NULL,
  `ward` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bed_number` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Admitted',
  `admitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `discharged_at` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_admissions_admission_no_unique` (`admission_no`),
  KEY `patient_admissions_patient_id_index` (`patient_id`),
  KEY `patient_admissions_attending_doctor_id_index` (`attending_doctor_id`),
  KEY `patient_admissions_status_index` (`status`),
  KEY `patient_admissions_admitted_at_index` (`admitted_at`),
  CONSTRAINT `fk_pa_attending_doctor_id` FOREIGN KEY (`attending_doctor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient_admissions`
--

LOCK TABLES `patient_admissions` WRITE;
/*!40000 ALTER TABLE `patient_admissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `patient_admissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'Optional link to portal user account',
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female','Other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `blood_type` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `patient_type` enum('Inpatient','Outpatient') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Outpatient',
  `admission_status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admission_no` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ward` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bed_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admitted_at` timestamp NULL DEFAULT NULL,
  `discharged_at` timestamp NULL DEFAULT NULL,
  `clinical_findings` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patients_patient_no_unique` (`patient_no`),
  KEY `patients_admission_no_index` (`admission_no`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (1,'PAT-2026-0001',NULL,'Juan','Dela Cruz','Santos','1985-04-12','Male','O+','123 Mabini St, Sampaloc, Manila','09171234001','juan.delacruz@gmail.com','Maria Dela Cruz','09181234001','Inpatient','Admitted','ADM-2026-0001','St. Luke Ward 3A','BED-301',NULL,NULL,'Acute Appendicitis - RLQ tenderness, fever, elevated WBC count.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(2,'PAT-2026-0002',NULL,'Maria Clara','Santos','Rizal','1990-08-25','Female','A+','45 Katipunan Ave, Loyola Heights, Quezon City','09171234002','maria.santos@yahoo.com','Jose Santos','09181234002','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Essential Hypertension - Essential routine checkup, blood pressure 140/90 mmHg.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(3,'PAT-2026-0003',NULL,'Jose','Reyes','Valdez','1978-12-30','Male','B+','78 Session Road, Baguio City','09171234003','jose.reyes@gmail.com','Ana Reyes','09181234003','Inpatient','Admitted','ADM-2026-0003','ICU Unit 1','ICU-02',NULL,NULL,'Community-Acquired Pneumonia - High grade fever, productive cough, crackles on auscultation.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(4,'PAT-2026-0004',NULL,'Corazon','Mendoza','Aquino','1965-01-25','Female','O-','12 Colon Street, Cebu City','09171234004','cora.mendoza@outlook.com','Beni Mendoza','09181234004','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Type 2 Diabetes Mellitus - Routine HbA1c monitor and glycemic control assessment.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(5,'PAT-2026-0005',NULL,'Bayani','Garcia','Agbayani','1992-06-15','Male','AB+','88 EDSA, Wack-Wack, Mandaluyong City','09171234005','bayani.garcia@gmail.com','Luz Garcia','09181234005','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Patient reports chest pain, shortness of breath, occasional dizziness, and fatigue for two days. Physical examination shows elevated blood pressure and mild chest tenderness.','2026-10-18 04:40:25','2026-11-12 21:55:00',NULL),(6,'PAT-2026-0006',NULL,'Fernando','Ramos','Poe','1958-08-20','Male','A-','56 Roxas Boulevard, Pasay City','09171234006','fernando.ramos@gmail.com','Susan Ramos','09181234006','Inpatient','Admitted','ADM-2026-0006','Cardiac Care Unit','CCU-04',NULL,NULL,'Congestive Heart Failure Stage III - Bilateral bipedal edema, dyspnea on exertion.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(7,'PAT-2026-0007',NULL,'Angelica','Flores','Panganiban','1995-11-04','Female','O+','34 Taft Avenue, Malate, Manila','09171234007','angelica.flores@gmail.com','Carlo Flores','09181234007','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Microcytic Hypochromic Anemia - Dizziness, pallor, low serum ferritin.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(8,'PAT-2026-0008',NULL,'Joshua','Gonzales','Garcia','1997-10-07','Male','A+','102 JP Laurel St, Davao City','09171234008','joshua.gonzales@gmail.com','Julia Gonzales','09181234008','Inpatient','Admitted','ADM-2026-0008','Orthopedic Ward B','BED-105',NULL,NULL,'Closed Fracture Right Femur post-motorcycle accident.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(9,'PAT-2026-0009',NULL,'Liza','Villanueva','Soberano','1998-01-04','Female','B-','19 Shaw Blvd, Pasig City','09171234009','liza.villanueva@gmail.com','Enrique Villanueva','09181234009','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Moderate Perennial Allergic Rhinitis - Nasal congestion, sneezing, watery eyes.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(10,'PAT-2026-0010',NULL,'Kathryn','Fernandez','Bernardo','1996-03-26','Female','O+','77 Commonwealth Ave, Quezon City','09171234010','kathryn.fernandez@gmail.com','Daniel Fernandez','09181234010','Inpatient','Admitted','ADM-2026-0010','Surgical Ward A','BED-202',NULL,NULL,'Acute Calculous Cholecystitis - RUQ pain radiating to right shoulder, positive Murphy sign.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(11,'PAT-2026-0011',NULL,'Daniel','Navarro','Padilla','1995-04-26','Male','AB-','23 Alabang-Zapote Rd, Muntinlupa City','09171234011','daniel.navarro@gmail.com','Karla Navarro','09181234011','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Bronchial Asthma in Mild Exacerbation - Wheezing, shortness of breath after upper respiratory infection.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(12,'PAT-2026-0012',NULL,'Rodolfo','Quizon','Vera','1970-07-25','Male','A+','44 Espana Blvd, Sampaloc, Manila','09171234012','rodolfo.quizon@gmail.com','Zsa Quizon','09181234012','Inpatient','Admitted','ADM-2026-0012','Surgical Ward B','BED-210',NULL,NULL,'Right Inguinal Hernia - Reduceable bulge in right groin region.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(13,'PAT-2026-0013',NULL,'Vic','Castelo','Sotto','1968-04-28','Male','O+','89 Ortigas Ave, San Juan City','09171234013','vic.castelo@gmail.com','Pauleen Castelo','09181234013','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Hyperuricemia with Gouty Arthritis - Acute pain and erythema right 1st metatarsophalangeal joint.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(14,'PAT-2026-0014',NULL,'Joey','Mercado','De Leon','1969-10-14','Male','B+','15 Timog Ave, Sacred Heart, Quezon City','09171234014','joey.mercado@gmail.com','Eileen Mercado','09181234014','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Chronic Erosive Gastritis - Epigastric discomfort, postprandial fullness.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(15,'PAT-2026-0015',NULL,'Andrea','Diaz','Brillantes','2003-03-12','Female','A+','67 Bonifacio High Street, BGC, Taguig City','09171234015','andrea.diaz@gmail.com','Belle Diaz','09181234015','Inpatient','Admitted','ADM-2026-0015','Pediatric Isolation Ward','PED-03',NULL,NULL,'Dengue Fever Warning Signs - High grade fever 4 days, petechiae, thrombocytopenia (PLT 85k).','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(16,'PAT-2026-0016',NULL,'Catriona','Rivera','Gray','1994-01-06','Female','O+','92 Ayala Avenue, Makati City','09171234016','catriona.rivera@gmail.com','Sam Rivera','09181234016','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Episodic Migraine without Aura - Unilateral throbbing headache with photophobia.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(17,'PAT-2026-0017',NULL,'Pia','Morales','Wurtzbach','1989-09-24','Female','AB+','31 McKinley Hill, Taguig City','09171234017','pia.morales@gmail.com','Jeremy Morales','09181234017','Inpatient','Admitted','ADM-2026-0017','Gynecology Ward','OB-108',NULL,NULL,'Benign Right Ovarian Cyst - Scheduled for laparoscopic cystectomy.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(18,'PAT-2026-0018',NULL,'Emmanuel','Salazar','Pacquiao','1978-12-17','Male','O+','55 General Santos Highway, GenSan City','09171234018','emmanuel.salazar@gmail.com','Jinkee Salazar','09181234018','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Right Rotator Cuff Tendinopathy - Shoulder joint pain during abduction.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(19,'PAT-2026-0019',NULL,'Efren','Santiago','Reyes','1954-08-26','Male','A+','18 Angeles City Rd, Pampanga','09171234019','efren.santiago@gmail.com','Bata Santiago','09181234019','Inpatient','Admitted','ADM-2026-0019','Neurology Ward 2','BED-205',NULL,NULL,'Acute Ischemic Stroke MCA territory - Right hemiparesis, expressive dysphasia.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(20,'PAT-2026-0020',NULL,'Lea','Guzman','Salonga','1971-02-22','Female','B+','73 Tomas Morato Ave, Quezon City','09171234020','lea.guzman@gmail.com','Robert Guzman','09181234020','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Vocal Cord Strain & Nodules - Hoarseness of voice for 3 weeks.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(21,'PAT-2026-0021',NULL,'Arnel','Pascual','Pineda','1967-09-05','Male','O-','29 Olongapo Highway, Subic, Zambales','09171234021','arnel.pascual@gmail.com','Cherry Pascual','09181234021','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Acute Viral Upper Respiratory Tract Infection - Sore throat, dry cough, malaise.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(22,'PAT-2026-0022',NULL,'Regine','Soriano','Velasquez','1970-04-22','Female','A+','84 West Avenue, Quezon City','09171234022','regine.soriano@gmail.com','Ogie Soriano','09181234022','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Primary Hypothyroidism - Fatigue, weight gain, elevated TSH levels.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(23,'PAT-2026-0023',NULL,'Ogie','Torres','Alcasid','1967-08-27','Male','AB+','84 West Avenue, Quezon City','09171234023','ogie.torres@gmail.com','Regine Torres','09181234023','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Lumbar Spondylosis - Chronic lower back stiffness and discomfort.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(24,'PAT-2026-0024',NULL,'Sarah','Roxas','Geronimo','1988-07-25','Female','O+','51 Katipunan Extension, Quezon City','09171234024','sarah.roxas@gmail.com','Matteo Roxas','09181234024','Inpatient','Admitted','ADM-2026-0024','Maternity Ward 1','OB-205',NULL,NULL,'Hyperemesis Gravidarum - 10 weeks gestation, persistent vomiting, electrolyte imbalance.','2026-10-18 04:40:25','2026-11-21 12:51:11',NULL),(25,'PAT-2026-0025',NULL,'Matteo','Domingo','Guidicelli','1990-03-26','Male','B+','51 Katipunan Extension, Quezon City','09171234025','matteo.domingo@gmail.com','Sarah Domingo','09181234025','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Annual Pre-employment Executive Physical Examination.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(26,'PAT-2026-0026',NULL,'Dingdong','Dela Rosa','Dantes','1980-08-02','Male','A+','37 Corinthian Gardens, Quezon City','09171234026','dingdong.delarosa@gmail.com','Marian Dela Rosa','09181234026','Inpatient','Admitted','ADM-2026-0026','ICU Unit 2','ICU-01',NULL,NULL,'Severe Urosepsis - High grade fever, hypotension, altered mental status secondary to Complicated UTI.','2026-10-18 04:40:25','2026-11-21 12:51:12',NULL),(27,'PAT-2026-0027',NULL,'Marian','Dizon','Rivera','1984-08-12','Female','O+','37 Corinthian Gardens, Quezon City','09171234027','marian.dizon@gmail.com','Dingdong Dizon','09181234027','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Iron Deficiency Anemia secondary to Menorrhagia.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(28,'PAT-2026-0028',NULL,'Judy Ann','Toledo','Santos','1978-05-11','Female','AB-','63 Maginhawa St, Teacher\'s Village, Quezon City','09171234028','judyann.toledo@gmail.com','Ryan Toledo','09181234028','Inpatient','Admitted','ADM-2026-0028','Medical Ward 1','BED-112',NULL,NULL,'Acute Uncomplicated Pyelonephritis - Flank pain, fever, dysuria, costovertebral angle tenderness.','2026-10-18 04:40:25','2026-11-21 12:51:12',NULL),(29,'PAT-2026-0029',NULL,'Jericho','Castro','Rosales','1979-09-22','Male','B-','90 Palanca St, Legaspi Village, Makati City','09171234029','jericho.castro@gmail.com','Kim Castro','09181234029','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Acute Lumbar Muscle Strain post-heavy lifting.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(30,'PAT-2026-0030',NULL,'Heart','Alonzo','Evangelista','1985-02-14','Female','A+','14 Forbes Park, Makati City','09171234030','heart.alonzo@gmail.com','Chiz Alonzo','09181234030','Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,'Tension-Type Headache & Mild Anxiety Disorder.','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL),(31,'P-6ae97d9e394aa',NULL,'A','B',NULL,'1990-01-01','Male',NULL,NULL,NULL,NULL,NULL,NULL,'Outpatient',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-02 22:22:22','2026-11-12 21:39:24',NULL);
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission_role`
--

DROP TABLE IF EXISTS `permission_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permission_role` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `permission_role_role_id_foreign` (`role_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission_role`
--

LOCK TABLES `permission_role` WRITE;
/*!40000 ALTER TABLE `permission_role` DISABLE KEYS */;
INSERT INTO `permission_role` VALUES (26,1),(27,1),(28,1),(29,1),(41,1),(42,1),(43,1),(44,1),(45,1),(46,1),(47,1),(48,1),(49,1),(54,1),(58,1),(59,1),(63,1),(65,1),(69,1),(70,1),(73,1),(75,1),(77,1),(78,1),(79,1),(80,1),(81,1),(82,1),(83,1),(84,1),(85,1),(86,1),(87,1),(88,1),(89,1),(90,1),(91,1),(92,1),(93,1),(94,1),(95,1),(96,1),(97,1),(98,1),(99,1),(100,1),(101,1),(103,1),(106,1),(109,1),(4,2),(31,2),(32,2),(34,2),(35,2),(40,2),(41,2),(42,2),(44,2),(48,2),(49,2),(50,2),(51,2),(52,2),(53,2),(54,2),(55,2),(56,2),(57,2),(58,2),(59,2),(63,2),(65,2),(103,2),(105,2),(106,2),(7,3),(8,3),(30,3),(31,3),(33,3),(101,3),(102,3),(103,3),(104,3),(105,3),(106,3),(107,3),(109,3),(9,4),(34,4),(36,4),(37,4),(10,5),(34,5),(38,5),(39,5),(40,5),(11,6),(12,6),(59,6),(60,6),(61,6),(62,6),(63,6),(64,6),(65,6),(66,6),(67,6),(68,6),(69,6),(70,6),(71,6),(72,6),(73,6),(74,6),(75,6),(77,6),(78,6),(79,6),(80,6),(81,6),(82,6),(83,6),(84,6),(85,6),(86,6),(87,6),(88,6),(90,6),(91,6),(92,6),(94,6),(96,6),(97,6),(98,6),(99,6),(100,6),(41,8),(43,8),(44,8),(45,8),(46,8),(47,8),(48,8),(15,10),(16,10),(17,10),(18,10),(19,10),(20,10),(21,10),(22,10),(23,10),(24,10),(25,10),(41,10),(42,10),(43,10),(44,10),(45,10),(46,10),(47,10),(48,10),(69,10),(70,10),(73,10),(76,10),(77,10),(78,10),(79,10),(80,10),(81,10),(82,10),(83,10),(84,10),(85,10),(86,10),(87,10),(88,10),(89,10),(90,10),(91,10),(92,10),(93,10),(94,10),(95,10),(96,10),(97,10),(98,10),(99,10),(100,10),(101,10),(103,10),(106,10),(107,10),(108,10),(109,10),(44,11),(46,11);
/*!40000 ALTER TABLE `permission_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'Access Medical Records','clinical.records.view','Clinical Care','2026-10-18 04:40:44','2026-10-18 04:40:44'),(2,'Create Clinical Consultation','clinical.consultations.create','Clinical Care','2026-10-18 04:40:44','2026-10-18 04:40:44'),(3,'Sign Clinical Notes','clinical.notes.sign','Clinical Care','2026-10-18 04:40:44','2026-10-18 04:40:44'),(4,'Order Diagnostics','diagnostics.order','Clinical Care','2026-10-18 04:40:44','2026-10-18 04:40:44'),(5,'Prescribe Medication','clinical.prescribe','Clinical Care','2026-10-18 04:40:44','2026-10-18 04:40:44'),(6,'Access MediSense AI','medisense.access','Clinical Care','2026-10-18 04:40:44','2026-10-18 04:40:44'),(7,'Enter Lab Results','lis.results.enter','Laboratory','2026-10-18 04:40:44','2026-10-18 04:40:44'),(8,'Release Lab Results','lis.results.release','Laboratory','2026-10-18 04:40:44','2026-10-18 04:40:44'),(9,'Upload Radiology Images','ris.images.upload','Radiology','2026-10-18 04:40:44','2026-10-18 04:40:44'),(10,'Release Radiology Report','ris.reports.release','Radiology','2026-10-18 04:40:44','2026-10-18 04:40:44'),(11,'Verify Prescription','pms.prescriptions.verify','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(12,'Dispense Medication','pms.dispense','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(13,'Manage Appointments','appointments.manage','Hospital Operations','2026-10-18 04:40:44','2026-10-18 04:40:44'),(14,'Access Patient Portal','patient.portal.access','Patient Portal','2026-10-18 04:40:44','2026-10-18 04:40:44'),(15,'View Super Admin dashboard','superadmin.dashboard.view','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(16,'Manage security settings','settings.security.manage','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(17,'Manage maintenance mode','settings.maintenance.manage','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(18,'Manage database backups','settings.backup.manage','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(19,'Manage master diagnostic/service catalog','catalog.master.manage','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(20,'Manage clinical code systems','clinical-codes.manage','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(21,'View protected audit vault','audit.vault.view','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(22,'Export protected audit vault','audit.vault.export','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(23,'Manage privileged Admin accounts','accounts.admin.manage','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(24,'Authorize Doctor account provisioning','accounts.doctor-provisioning.authorize','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(25,'Review roles and access structure','access.roles.review','Super Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(26,'Manage Doctor accounts','accounts.doctor.manage','Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(27,'Manage Staff accounts','accounts.staff.manage','Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(28,'Manage hospital branding and settings','settings.hospital.manage','Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(29,'View operational monitoring','operations.monitor.view','Admin','2026-10-18 04:41:01','2026-10-18 04:41:01'),(30,'Verify Lab Results','lis.results.verify','Laboratory','2026-10-18 05:11:00','2026-10-18 05:11:00'),(31,'View Lab Requests','lis.requests.view','Laboratory','2026-11-02 23:20:31','2026-11-02 23:20:31'),(32,'Create Lab Requests','lis.requests.create','Laboratory','2026-11-02 23:20:31','2026-11-02 23:20:31'),(33,'Process Lab Specimens','lis.specimens.process','Laboratory','2026-11-02 23:20:31','2026-11-02 23:20:31'),(34,'View Imaging Requests','ris.requests.view','Radiology','2026-11-02 23:20:31','2026-11-02 23:20:31'),(35,'Create Imaging Requests','ris.requests.create','Radiology','2026-11-02 23:20:31','2026-11-02 23:20:31'),(36,'Manage Imaging Procedures','ris.procedures.manage','Radiology','2026-11-02 23:20:31','2026-11-02 23:20:31'),(37,'Prepare Radiology Reports','ris.reports.prepare','Radiology','2026-11-02 23:20:31','2026-11-02 23:20:31'),(38,'Review Radiology Reports','ris.reports.review','Radiology','2026-11-02 23:20:31','2026-11-02 23:20:31'),(39,'Approve Radiology Reports','ris.reports.approve','Radiology','2026-11-02 23:20:31','2026-11-02 23:20:31'),(40,'View Diagnostic Results','diagnostics.results.view','Clinical Care','2026-11-02 23:20:31','2026-11-02 23:20:31'),(41,'View Surgery Requests','sors.requests.view','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(42,'Create Surgery Requests','sors.requests.create','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(43,'Manage Surgery Requests','sors.requests.manage','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(44,'View OR Schedules','sors.schedules.view','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(45,'Manage OR Schedules','sors.schedules.manage','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(46,'Update OR Readiness','sors.readiness.update','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(47,'Execute OR Procedures','sors.procedures.execute','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(48,'View Surgery Reports','sors.reports.view','SORS','2026-11-05 23:13:36','2026-11-05 23:13:36'),(49,'View Diet Requests','dnms.requests.view','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(50,'Create Diet Requests','dnms.requests.create','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(51,'Manage Own Diet Requests','dnms.requests.manage','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(52,'Create Nutrition Assessments','dnms.assessments.create','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(53,'Update Nutrition Assessments','dnms.assessments.update','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(54,'View Diet Plans','dnms.plans.view','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(55,'Create Diet Plans','dnms.plans.create','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(56,'Update Diet Plans','dnms.plans.update','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(57,'Complete Diet Plans','dnms.plans.complete','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(58,'View Nutrition Reports','dnms.reports.view','DNMS','2026-11-06 00:25:08','2026-11-06 00:25:08'),(59,'View Prescriptions','pms.prescriptions.view','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(60,'Access Pharmacy POS & Process Sales','pms.pos.access','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(61,'Apply POS Discounts','pms.pos.discount','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(62,'Process POS Refunds & Voids','pms.pos.refund_void','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(63,'View Pharmacy Inventory','pms.inventory.view','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(64,'Prepare Demo Replenishment Requests','pms.replenishment.demo','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(65,'View Pharmacy Reports','pms.reports.view','Pharmacy','2026-11-07 22:31:37','2026-11-07 22:31:37'),(66,'View Pharmacy Sales & Transaction Records','pms.sales.view','Pharmacy','2026-11-14 22:49:43','2026-11-14 22:49:43'),(67,'Manage Inpatient Medication Charges','pms.charges.manage','Pharmacy','2026-11-14 22:49:43','2026-11-14 22:49:43'),(68,'Manage & Adjust Pharmacy Discounts','pms.discounts.manage','Pharmacy','2026-11-14 22:49:43','2026-11-14 22:49:43'),(69,'View Product Catalog','pms.products.view','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(70,'Add New Medicine to Product Catalog','pms.products.create','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(71,'Update Pharmacy Product Information','pms.products.update','Pharmacy','2026-11-15 00:09:56','2026-11-15 00:09:56'),(72,'Activate or Deactivate Pharmacy Products','pms.products.activate','Pharmacy','2026-11-15 00:09:56','2026-11-15 00:09:56'),(73,'View Pharmacy Price Management','pms.pricing.view','Pharmacy','2026-11-15 00:09:56','2026-11-15 00:09:56'),(74,'Submit Proposed Price Adjustments','pms.pricing.request','Pharmacy','2026-11-15 00:09:56','2026-11-15 00:09:56'),(75,'Record Paper Approval for Price Changes','pms.pricing.approve','Pharmacy','2026-11-15 00:09:56','2026-11-15 00:09:56'),(76,'Encode & Implement Approved Price Changes','pms.pricing.implement','Pharmacy','2026-11-15 00:09:56','2026-11-15 00:09:56'),(77,'View Product Price History','pms.pricing.history','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(78,'Manage Product Pricing','pms.pricing.manage','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(79,'Forward & Retry Inpatient Billing Charges','pms.billing.forward','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(80,'Create & Manage Subsystem Order Requests','pms.orders.manage','Pharmacy','2026-11-17 17:40:21','2026-11-17 17:40:21'),(81,'View Inpatient Billing Forwarding Records','pms.billing.view','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(82,'View Subsystem Order Requests & PDF','pms.orders.view','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(83,'Create Subsystem Order Requests','pms.orders.create','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(84,'Submit Subsystem Order Requests','pms.orders.submit','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(85,'Approve & Receive Subsystem Orders','pms.orders.approve','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(86,'Fulfill Subsystem Order Requests','pms.orders.fulfill','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(87,'Cancel or Reject Subsystem Orders','pms.orders.cancel','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(88,'Apply Institutional Employee Discounts','pms.discounts.institutional','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(89,'Approve Custom Override Discounts','pms.discounts.custom_override','Pharmacy','2026-11-17 18:47:23','2026-11-17 18:47:23'),(90,'Edit Pharmacy Product Details','pms.products.edit','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(91,'View Stock Monitoring & Movements','pms.stock.view','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(92,'Perform Physical Inventory Counts','pms.counts.perform','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(93,'Review & Approve Inventory Counts','pms.counts.review','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(94,'Create Stock Adjustment Requests','pms.adjustments.create','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(95,'Approve or Reject Stock Adjustments','pms.adjustments.approve','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(96,'Create Internal Supply Requests','pms.supply_requests.create','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(97,'Submit Internal Supply Requests','pms.supply_requests.submit','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(98,'Track Internal Supply Requests','pms.supply_requests.track','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(99,'Record Supply Deliveries','pms.receiving.record','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(100,'Confirm Supply Delivery Receipt','pms.receiving.confirm','Pharmacy','2026-11-21 19:31:58','2026-11-21 19:31:58'),(101,'View Laboratory Specimens','lis.specimens.view','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(102,'Receive & Manage Lab Specimens','lis.specimens.manage','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(103,'View Critical Lab Alerts','lis.alerts.view','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(104,'Record Critical Alert Notifications','lis.alerts.manage','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(105,'Acknowledge Critical Lab Alerts','lis.alerts.acknowledge','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(106,'View Lab Test Catalog & Ranges','lis.catalog.view','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(107,'Manage Lab Test Technical Config','lis.catalog.manage','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(108,'Approve Lab Ranges & Critical Limits','lis.catalog.approve_ranges','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07'),(109,'Monitor Lab Reagents & Consumables','lis.resources.view','Laboratory','2026-11-29 01:40:07','2026-11-29 01:40:07');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_billing_forwardings`
--

DROP TABLE IF EXISTS `pharmacy_billing_forwardings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_billing_forwardings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `forwarding_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `idempotency_key` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `transaction_reference` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `patient_admission_id` bigint unsigned DEFAULT NULL,
  `patient_reference` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `admission_reference` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_date` timestamp NOT NULL,
  `items_payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_charge` decimal(12,2) NOT NULL DEFAULT '0.00',
  `pharmacy_department` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Central Hospital Pharmacy (PMS)',
  `receiving_subsystem` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Hospital Inpatient Billing Subsystem',
  `external_billing_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reversal_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `integration_mode` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending External Billing Contract',
  `attempts` int unsigned NOT NULL DEFAULT '0',
  `forwarded_at` timestamp NULL DEFAULT NULL,
  `last_attempted_at` timestamp NULL DEFAULT NULL,
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `forwarded_by` bigint unsigned DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_billing_forwardings_forwarding_no_unique` (`forwarding_no`),
  UNIQUE KEY `pharmacy_billing_forwardings_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `pharmacy_billing_forwardings_pharmacy_pos_transaction_id_unique` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_billing_forwardings_transaction_reference_index` (`transaction_reference`),
  KEY `pharmacy_billing_forwardings_patient_id_index` (`patient_id`),
  KEY `pharmacy_billing_forwardings_patient_admission_id_index` (`patient_admission_id`),
  KEY `pharmacy_billing_forwardings_patient_reference_index` (`patient_reference`),
  KEY `pharmacy_billing_forwardings_admission_reference_index` (`admission_reference`),
  KEY `pharmacy_billing_forwardings_transaction_date_index` (`transaction_date`),
  KEY `pharmacy_billing_forwardings_external_billing_reference_index` (`external_billing_reference`),
  KEY `pharmacy_billing_forwardings_status_index` (`status`),
  KEY `pharmacy_billing_forwardings_forwarded_by_index` (`forwarded_by`),
  KEY `pharmacy_billing_forwardings_cancelled_by_index` (`cancelled_by`),
  CONSTRAINT `fk_pbf_admission_id` FOREIGN KEY (`patient_admission_id`) REFERENCES `patient_admissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pbf_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pbf_pos_txn_id` FOREIGN KEY (`pharmacy_pos_transaction_id`) REFERENCES `pharmacy_pos_transactions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_billing_forwardings`
--

LOCK TABLES `pharmacy_billing_forwardings` WRITE;
/*!40000 ALTER TABLE `pharmacy_billing_forwardings` DISABLE KEYS */;
INSERT INTO `pharmacy_billing_forwardings` VALUES (1,'BFW-20261122-0001','BFW-TXN-11-e5cf79cb-15f0-432f-b495-139b8ca131d6',11,'POS-20261122-0011',24,NULL,'PAT-2026-0024','ADM-2026-0024','2026-11-21 18:35:35','[{\"medicine_code\":\"MED-001\",\"medication_name\":\"Paracetamol 500mg Tablet\",\"generic_name\":\"Paracetamol\",\"brand_name\":\"Biogesic\",\"strength\":\"500mg\",\"dosage_form\":\"Tablet\",\"unit\":\"tablet\",\"quantity\":1,\"unit_price\":8.5,\"line_total\":8.5},{\"medicine_code\":\"MED-007\",\"medication_name\":\"Omeprazole 20mg Capsule\",\"generic_name\":\"Omeprazole\",\"brand_name\":\"Losec\",\"strength\":\"20mg\",\"dosage_form\":\"Capsule\",\"unit\":\"capsule\",\"quantity\":1,\"unit_price\":22,\"line_total\":22}]',30.50,'Central Hospital Pharmacy (PMS)','Hospital Inpatient Billing Subsystem',NULL,NULL,'Pending','Pending External Billing Contract',1,NULL,'2026-11-21 19:02:26','External Hospital Billing Subsystem integration contract is not yet connected. Record preserved as Pending.',6,NULL,NULL,NULL,'2026-11-21 18:35:35','2026-11-21 19:02:26'),(2,'BFW-20261122-0002','BFW-TXN-12-INP-dcf10dd9-6e1a-45d3-ba09-c2884d3aa92d',12,'INP-20261122-0012',1,NULL,'PAT-2026-0001','ADM-2026-0001','2026-11-21 19:42:30','[{\"medicine_code\":\"MED-002\",\"medication_name\":\"Amoxicillin 500mg Capsule\",\"generic_name\":\"Amoxicillin Trihydrate\",\"brand_name\":\"Amoxil\",\"strength\":\"500mg\",\"dosage_form\":\"Capsule\",\"unit\":\"capsule\",\"quantity\":1,\"unit_price\":18,\"line_total\":18}]',18.00,'Central Hospital Pharmacy (PMS)','Hospital Inpatient Billing Subsystem',NULL,NULL,'Pending','Pending External Billing Contract',0,NULL,NULL,NULL,6,NULL,NULL,NULL,'2026-11-21 19:42:30','2026-11-21 19:42:30'),(3,'BFW-20261122-0003','BFW-TXN-13-65d54479-2c87-459d-b483-b6bebcf761f3',13,'POS-20261122-0013',1,NULL,'PAT-2026-0001','ADM-2026-0001','2026-11-22 02:01:36','[{\"medicine_code\":\"MED-004\",\"medication_name\":\"Alaxan FR Tablet\",\"generic_name\":\"Ibuprofen + Paracetamol\",\"brand_name\":\"Alaxan FR\",\"strength\":\"200mg\\/325mg\",\"dosage_form\":\"Tablet\",\"unit\":\"tablet\",\"quantity\":1,\"unit_price\":12,\"line_total\":12}]',12.00,'Central Hospital Pharmacy (PMS)','Hospital Inpatient Billing Subsystem',NULL,NULL,'Pending','Pending External Billing Contract',0,NULL,NULL,NULL,6,NULL,NULL,NULL,'2026-11-22 02:01:36','2026-11-22 02:01:36'),(4,'BFW-20261124-0004','BFW-TXN-15-f63ca9ae-c27b-4036-a662-a0fa4777f047',15,'POS-20261124-0015',26,NULL,'PAT-2026-0026','ADM-2026-0026','2026-11-23 20:56:14','[{\"medicine_code\":\"MED-004\",\"medication_name\":\"Alaxan FR Tablet\",\"generic_name\":\"Ibuprofen + Paracetamol\",\"brand_name\":\"Alaxan FR\",\"strength\":\"200mg\\/325mg\",\"dosage_form\":\"Tablet\",\"unit\":\"tablet\",\"quantity\":1,\"unit_price\":12,\"line_total\":12},{\"medicine_code\":\"MED-005\",\"medication_name\":\"Cefuroxime 500mg Tablet\",\"generic_name\":\"Cefuroxime Axetil\",\"brand_name\":\"Zinnat\",\"strength\":\"500mg\",\"dosage_form\":\"Tablet\",\"unit\":\"tablet\",\"quantity\":1,\"unit_price\":65,\"line_total\":65}]',77.00,'Central Hospital Pharmacy (PMS)','Hospital Inpatient Billing Subsystem',NULL,NULL,'Pending','Pending External Billing Contract',0,NULL,NULL,NULL,6,NULL,NULL,NULL,'2026-11-23 20:56:14','2026-11-23 20:56:14'),(5,'BFW-20261124-0005','BFW-TXN-16-3611cdf8-ae06-4f5b-8483-2fc141b91ce3',16,'POS-20261124-0016',19,NULL,'PAT-2026-0019','ADM-2026-0019','2026-11-23 20:59:11','[{\"medicine_code\":\"MED-004\",\"medication_name\":\"Alaxan FR Tablet\",\"generic_name\":\"Ibuprofen + Paracetamol\",\"brand_name\":\"Alaxan FR\",\"strength\":\"200mg\\/325mg\",\"dosage_form\":\"Tablet\",\"unit\":\"tablet\",\"quantity\":1,\"unit_price\":12,\"line_total\":12},{\"medicine_code\":\"MED-003\",\"medication_name\":\"Solmoux 500mg Capsule\",\"generic_name\":\"Carbocisteine\",\"brand_name\":\"Solmux\",\"strength\":\"500mg\",\"dosage_form\":\"Capsule\",\"unit\":\"capsule\",\"quantity\":1,\"unit_price\":14.5,\"line_total\":14.5},{\"medicine_code\":\"MED-002\",\"medication_name\":\"Amoxicillin 500mg Capsule\",\"generic_name\":\"Amoxicillin Trihydrate\",\"brand_name\":\"Amoxil\",\"strength\":\"500mg\",\"dosage_form\":\"Capsule\",\"unit\":\"capsule\",\"quantity\":1,\"unit_price\":18,\"line_total\":18},{\"medicine_code\":\"MED-001\",\"medication_name\":\"Paracetamol 500mg Tablet\",\"generic_name\":\"Paracetamol\",\"brand_name\":\"Biogesic\",\"strength\":\"500mg\",\"dosage_form\":\"Tablet\",\"unit\":\"tablet\",\"quantity\":1,\"unit_price\":8.5,\"line_total\":8.5},{\"medicine_code\":\"MED-007\",\"medication_name\":\"Omeprazole 20mg Capsule\",\"generic_name\":\"Omeprazole\",\"brand_name\":\"Losec\",\"strength\":\"20mg\",\"dosage_form\":\"Capsule\",\"unit\":\"capsule\",\"quantity\":1,\"unit_price\":22,\"line_total\":22},{\"medicine_code\":\"MED-007B\",\"medication_name\":\"Losec (Omeprazole 40mg)\",\"generic_name\":\"Omeprazole\",\"brand_name\":\"Losec\",\"strength\":\"40mg\",\"dosage_form\":\"Capsule\",\"unit\":\"capsule\",\"quantity\":1,\"unit_price\":55,\"line_total\":55}]',130.00,'Central Hospital Pharmacy (PMS)','Hospital Inpatient Billing Subsystem',NULL,NULL,'Pending','Pending External Billing Contract',0,NULL,NULL,NULL,6,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11');
/*!40000 ALTER TABLE `pharmacy_billing_forwardings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_categories`
--

DROP TABLE IF EXISTS `pharmacy_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_categories_name_unique` (`name`),
  KEY `pharmacy_categories_is_active_index` (`is_active`),
  KEY `pharmacy_categories_created_by_index` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_categories`
--

LOCK TABLES `pharmacy_categories` WRITE;
/*!40000 ALTER TABLE `pharmacy_categories` DISABLE KEYS */;
INSERT INTO `pharmacy_categories` VALUES (1,'Allergy',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(2,'Best Seller',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(3,'Cough & Cold',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(4,'Default',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(5,'Gastro / Stomach',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(6,'Others / Special',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(7,'Vitamins & Supplements',1,NULL,'2026-11-21 23:56:21','2026-11-21 23:56:21'),(8,'Antibiotics',1,6,'2026-11-22 01:53:04','2026-11-22 01:53:04');
/*!40000 ALTER TABLE `pharmacy_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_discount_adjustments`
--

DROP TABLE IF EXISTS `pharmacy_discount_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_discount_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `patient_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Discount Applied',
  `previous_discount_type` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_discount_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_discount_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `new_discount_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vatable_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_exempt_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `previous_discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `previous_net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Approved',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `applied_by` bigint unsigned NOT NULL,
  `authorized_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_discount_adjustments_adjustment_no_unique` (`adjustment_no`),
  KEY `pharmacy_discount_adjustments_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_discount_adjustments_patient_id_index` (`patient_id`),
  KEY `pharmacy_discount_adjustments_approval_status_index` (`approval_status`),
  KEY `pharmacy_discount_adjustments_applied_by_index` (`applied_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_discount_adjustments`
--

LOCK TABLES `pharmacy_discount_adjustments` WRITE;
/*!40000 ALTER TABLE `pharmacy_discount_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_discount_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_inventory_batches`
--

DROP TABLE IF EXISTS `pharmacy_inventory_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_inventory_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiry_date` date NOT NULL,
  `quantity_received` int NOT NULL DEFAULT '0',
  `quantity_on_hand` int NOT NULL DEFAULT '0',
  `unit_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `supplier_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receiving_date` date NOT NULL,
  `batch_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `reconciliation_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Physical Reconciliation',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_inventory_batches_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_inventory_batches_medicine_code_index` (`medicine_code`),
  KEY `pharmacy_inventory_batches_lot_number_index` (`lot_number`),
  KEY `pharmacy_inventory_batches_expiry_date_index` (`expiry_date`),
  KEY `pharmacy_inventory_batches_batch_status_index` (`batch_status`),
  KEY `pharmacy_inventory_batches_reconciliation_status_index` (`reconciliation_status`),
  CONSTRAINT `fk_pib_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_inventory_batches`
--

LOCK TABLES `pharmacy_inventory_batches` WRITE;
/*!40000 ALTER TABLE `pharmacy_inventory_batches` DISABLE KEYS */;
INSERT INTO `pharmacy_inventory_batches` VALUES (1,1,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','2027-12-31',120,116,5.20,'Unilab Institutional Healthcare','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-23 20:59:11'),(2,2,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','2027-09-30',85,69,11.50,'Zuellig Pharma Corporation','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-23 20:59:11'),(3,3,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','2027-08-31',65,62,9.25,'Unilab Institutional Healthcare','2026-11-18','Active','Verified','2026-11-17 18:47:23','2026-11-23 21:14:17'),(4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31',75,69,7.80,'Unilab Institutional Healthcare','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-23 20:59:11'),(5,5,'MED-005','Cefuroxime 500mg Tablet','CEF-2026-099','2027-01-02',8,6,45.00,'Zuellig Pharma Corporation','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-23 20:56:14'),(6,6,'MED-006','Mefenamic Acid 500mg Tablet','MEF-2025-012','2027-05-15',0,0,9.80,'MetroMed Pharma Distribution Inc.','2026-11-18','Depleted','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-17 18:47:23'),(7,7,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','2026-12-08',200,197,14.50,'Zuellig Pharma Corporation','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-23 20:59:11'),(8,8,'MED-007B','Losec (Omeprazole 40mg)','LOS-2026-402','2027-12-31',25,23,38.00,'Zuellig Pharma Corporation','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-23 20:59:11'),(9,9,'MED-008','Metformin 500mg Tablet','MET-2025-888','2026-10-19',5,5,5.60,'MetroMed Pharma Distribution Inc.','2026-11-18','Expired','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-17 18:47:23'),(10,10,'MED-009','Amlodipine 5mg Tablet','AML-2025-004','2026-09-19',0,0,7.20,'Zuellig Pharma Corporation','2026-11-18','Expired','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-17 18:47:23'),(11,11,'MED-010','Losartan 50mg Tablet','LOS-2026-112','2027-11-20',60,60,10.40,'MetroMed Pharma Distribution Inc.','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-17 18:47:23'),(12,12,'MED-011','Cetirizine 10mg Tablet','CET-2026-077','2027-10-10',18,18,8.10,'Zuellig Pharma Corporation','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-17 18:47:23'),(13,13,'MED-012','Azithromycin 500mg Tablet','AZI-2026-204','2027-01-17',40,40,58.00,'Zuellig Pharma Corporation','2026-11-18','Active','Pending Physical Reconciliation','2026-11-17 18:47:23','2026-11-17 18:47:23'),(14,14,'MED-018','Cefalexin 500mg Capsule','CEF-2026-000','2027-12-31',50,50,16.00,'Unilab Institutional Healthcare','2026-11-18','Active','Verified','2026-11-17 18:47:23','2026-11-22 01:56:02'),(15,16,'MED-019','Cefuroxime 500mg Tablet [MED-019]','PENDING-BATCH','2028-11-22',50,50,25.00,'Inventory Restock','2026-11-22','Active','Verified','2026-11-22 01:58:26','2026-11-22 01:58:26');
/*!40000 ALTER TABLE `pharmacy_inventory_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_inventory_count_items`
--

DROP TABLE IF EXISTS `pharmacy_inventory_count_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_inventory_count_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_inventory_count_id` bigint unsigned NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `system_quantity` int NOT NULL DEFAULT '0',
  `physical_quantity` int DEFAULT NULL,
  `variance` int DEFAULT NULL,
  `pharmacy_stock_adjustment_id` bigint unsigned DEFAULT NULL,
  `remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_inventory_count_items_pharmacy_inventory_count_id_index` (`pharmacy_inventory_count_id`),
  KEY `pharmacy_inventory_count_items_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_inventory_count_items_medicine_code_index` (`medicine_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_inventory_count_items`
--

LOCK TABLES `pharmacy_inventory_count_items` WRITE;
/*!40000 ALTER TABLE `pharmacy_inventory_count_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_inventory_count_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_inventory_counts`
--

DROP TABLE IF EXISTS `pharmacy_inventory_counts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_inventory_counts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `count_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_scope` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `count_date` date NOT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `counted_by` bigint unsigned NOT NULL,
  `counted_at` timestamp NULL DEFAULT NULL,
  `submitted_by` bigint unsigned DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `review_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_inventory_counts_count_no_unique` (`count_no`),
  KEY `pharmacy_inventory_counts_category_scope_index` (`category_scope`),
  KEY `pharmacy_inventory_counts_count_date_index` (`count_date`),
  KEY `pharmacy_inventory_counts_status_index` (`status`),
  KEY `pharmacy_inventory_counts_counted_by_index` (`counted_by`),
  KEY `pharmacy_inventory_counts_submitted_by_index` (`submitted_by`),
  KEY `pharmacy_inventory_counts_reviewed_by_index` (`reviewed_by`),
  KEY `pharmacy_inventory_counts_approved_by_index` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_inventory_counts`
--

LOCK TABLES `pharmacy_inventory_counts` WRITE;
/*!40000 ALTER TABLE `pharmacy_inventory_counts` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_inventory_counts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_order_request_items`
--

DROP TABLE IF EXISTS `pharmacy_order_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_order_request_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_order_request_id` bigint unsigned NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `generic_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `strength` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dosage_form` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `current_stock` int NOT NULL DEFAULT '0',
  `quantity_requested` int NOT NULL,
  `quantity_fulfilled` int NOT NULL DEFAULT '0',
  `specifications` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_order_request_items_pharmacy_order_request_id_index` (`pharmacy_order_request_id`),
  KEY `pharmacy_order_request_items_pharmacy_product_id_index` (`pharmacy_product_id`),
  CONSTRAINT `fk_pori_order_id` FOREIGN KEY (`pharmacy_order_request_id`) REFERENCES `pharmacy_order_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pori_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_order_request_items`
--

LOCK TABLES `pharmacy_order_request_items` WRITE;
/*!40000 ALTER TABLE `pharmacy_order_request_items` DISABLE KEYS */;
INSERT INTO `pharmacy_order_request_items` VALUES (1,1,13,'MED-012','Azithromycin 500mg Tablet','Azithromycin Dihydrate','Zithromax','500mg','Tablet','tablet',40,50,0,NULL,'2026-11-23 21:31:46','2026-11-23 21:31:46'),(2,1,12,'MED-011','Cetirizine 10mg Tablet','Cetirizine Dihydrochloride','Virlix','10mg','Tablet','tablet',18,50,0,NULL,'2026-11-23 21:31:46','2026-11-23 21:31:46'),(3,1,8,'MED-007B','Losec (Omeprazole 40mg)','Omeprazole','Losec','40mg','Capsule','capsule',23,50,0,NULL,'2026-11-23 21:31:46','2026-11-23 21:31:46'),(4,2,2,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','500mg','Capsule','capsule',69,50,0,NULL,'2026-11-23 21:33:04','2026-11-23 21:33:04'),(5,2,3,'MED-003','Solmoux 500mg Capsule','Carbocisteine','Solmux','500mg','Capsule','capsule',62,50,0,NULL,'2026-11-23 21:33:04','2026-11-23 21:33:04'),(6,2,9,'MED-008','Metformin 500mg Tablet','Metformin HCl','Glucophage','500mg','Tablet','tablet',5,50,0,NULL,'2026-11-23 21:33:04','2026-11-23 21:33:04');
/*!40000 ALTER TABLE `pharmacy_order_request_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_order_requests`
--

DROP TABLE IF EXISTS `pharmacy_order_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_order_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_reference` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requesting_department` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Central Hospital Pharmacy (PMS)',
  `destination_subsystem` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Normal',
  `requested_by` bigint unsigned NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `integration_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Subsystem Integration',
  `external_subsystem_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `integration_error` text COLLATE utf8mb4_unicode_ci,
  `approved_by_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text COLLATE utf8mb4_unicode_ci,
  `fulfilled_by_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fulfilled_by_user_id` bigint unsigned DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `fulfillment_notes` text COLLATE utf8mb4_unicode_ci,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_order_requests_order_reference_unique` (`order_reference`),
  KEY `pharmacy_order_requests_destination_subsystem_index` (`destination_subsystem`),
  KEY `pharmacy_order_requests_requested_by_index` (`requested_by`),
  KEY `pharmacy_order_requests_request_date_index` (`request_date`),
  KEY `pharmacy_order_requests_status_index` (`status`),
  KEY `pharmacy_order_requests_priority_index` (`priority`),
  KEY `pharmacy_order_requests_cancelled_by_index` (`cancelled_by`),
  CONSTRAINT `fk_por_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_order_requests`
--

LOCK TABLES `pharmacy_order_requests` WRITE;
/*!40000 ALTER TABLE `pharmacy_order_requests` DISABLE KEYS */;
INSERT INTO `pharmacy_order_requests` VALUES (1,'POR-20261124-0001','Central Hospital Pharmacy (PMS)','Central Supply & Inventory Subsystem','Normal',6,'2026-11-23 21:31:46','Internal pharmacy stock replenishment request',NULL,'Draft','Not Sent (Draft)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-23 21:31:46','2026-11-23 21:31:46'),(2,'POR-20261124-0002','Central Hospital Pharmacy (PMS)','Central Supply & Inventory Subsystem','Normal',6,'2026-11-23 21:33:04','Internal pharmacy stock replenishment request',NULL,'Submitted','Pending Subsystem Integration',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-23 21:33:04',NULL,NULL,NULL,'2026-11-23 21:33:04','2026-11-23 21:33:04');
/*!40000 ALTER TABLE `pharmacy_order_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_pos_refunds`
--

DROP TABLE IF EXISTS `pharmacy_pos_refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_pos_refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `refund_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `refund_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full',
  `refund_amount` decimal(12,2) NOT NULL,
  `refund_reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Processed',
  `processed_by` bigint unsigned NOT NULL,
  `processed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `idempotency_key` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_pos_refunds_refund_no_unique` (`refund_no`),
  UNIQUE KEY `pharmacy_pos_refunds_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_pos_refunds_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_pos_refunds_refund_type_index` (`refund_type`),
  KEY `pharmacy_pos_refunds_status_index` (`status`),
  KEY `pharmacy_pos_refunds_processed_by_index` (`processed_by`),
  KEY `pharmacy_pos_refunds_processed_at_index` (`processed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_pos_refunds`
--

LOCK TABLES `pharmacy_pos_refunds` WRITE;
/*!40000 ALTER TABLE `pharmacy_pos_refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_pos_refunds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_pos_transaction_items`
--

DROP TABLE IF EXISTS `pharmacy_pos_transaction_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_pos_transaction_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `prescription_item_id` bigint unsigned DEFAULT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `generic_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `strength` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dosage_form` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `original_selling_price` decimal(12,2) DEFAULT NULL,
  `line_subtotal` decimal(12,2) NOT NULL,
  `is_discount_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `requires_prescription` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_pos_transaction_items_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_pos_transaction_items_prescription_item_id_index` (`prescription_item_id`),
  KEY `pharmacy_pos_transaction_items_pharmacy_product_id_index` (`pharmacy_product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_pos_transaction_items`
--

LOCK TABLES `pharmacy_pos_transaction_items` WRITE;
/*!40000 ALTER TABLE `pharmacy_pos_transaction_items` DISABLE KEYS */;
INSERT INTO `pharmacy_pos_transaction_items` VALUES (1,1,NULL,NULL,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',2,12.00,12.00,24.00,1,0,'2026-11-12 22:04:37','2026-11-12 22:04:37'),(2,2,NULL,NULL,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-12 22:47:53','2026-11-12 22:47:53'),(3,2,NULL,NULL,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','Best Seller','500mg','Capsule','capsule','AMOX-2026-042','2027-09-30',10,18.00,18.00,180.00,1,0,'2026-11-12 22:47:53','2026-11-12 22:47:53'),(4,3,NULL,NULL,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-12 22:51:57','2026-11-12 22:51:57'),(5,3,NULL,NULL,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','Best Seller','500mg','Capsule','capsule','AMOX-2026-042','2027-09-30',11,18.00,18.00,198.00,1,0,'2026-11-12 22:51:57','2026-11-12 22:51:57'),(6,3,NULL,NULL,'MED-001','Paracetamol 500mg Tablet','Paracetamol','Biogesic','Best Seller','500mg','Tablet','tablet','PARA-2026-001','2027-12-31',2,8.50,8.50,17.00,1,0,'2026-11-12 22:51:57','2026-11-12 22:51:57'),(7,4,NULL,4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-21 15:43:58','2026-11-21 15:43:58'),(8,5,12,2,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','Best Seller','500mg','Capsule','capsule','AMOX-2026-042','2027-09-30',14,18.00,18.00,252.00,1,1,'2026-11-21 15:44:19','2026-11-21 15:44:19'),(9,6,NULL,4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-21 17:38:27','2026-11-21 17:38:27'),(10,6,NULL,3,'MED-003','Solmoux 500mg Capsule','Carbocisteine','Solmux','Cough & Cold','500mg','Capsule','capsule','SOL-2026-015','2027-08-31',1,14.50,14.50,14.50,1,0,'2026-11-21 17:38:27','2026-11-21 17:38:27'),(11,7,NULL,1,'MED-001','Paracetamol 500mg Tablet','Paracetamol','Biogesic','Best Seller','500mg','Tablet','tablet','PARA-2026-001','2027-12-31',1,8.50,8.50,8.50,1,0,'2026-11-21 17:38:37','2026-11-21 17:38:37'),(12,7,NULL,7,'MED-007','Omeprazole 20mg Capsule','Omeprazole','Losec','Gastro / Stomach','20mg','Capsule','capsule','OME-2026-301','2026-12-08',1,22.00,22.00,22.00,1,0,'2026-11-21 17:38:37','2026-11-21 17:38:37'),(13,7,NULL,8,'MED-007B','Losec (Omeprazole 40mg)','Omeprazole','Losec','Gastro / Stomach','40mg','Capsule','capsule','LOS-2026-402','2027-12-31',1,55.00,55.00,55.00,1,0,'2026-11-21 17:38:37','2026-11-21 17:38:37'),(14,8,NULL,5,'MED-005','Cefuroxime 500mg Tablet','Cefuroxime Axetil','Zinnat','Others / Special','500mg','Tablet','tablet','CEF-2026-099','2027-01-02',1,65.00,65.00,65.00,1,1,'2026-11-21 17:56:58','2026-11-21 17:56:58'),(15,9,NULL,3,'MED-003','Solmoux 500mg Capsule','Carbocisteine','Solmux','Cough & Cold','500mg','Capsule','capsule','SOL-2026-015','2027-08-31',1,14.50,14.50,14.50,1,0,'2026-11-21 18:10:21','2026-11-21 18:10:21'),(16,10,NULL,1,'MED-001','Paracetamol 500mg Tablet','Paracetamol','Biogesic','Best Seller','500mg','Tablet','tablet','PARA-2026-001','2027-12-31',1,8.50,8.50,8.50,1,0,'2026-11-21 18:10:28','2026-11-21 18:10:28'),(17,11,NULL,1,'MED-001','Paracetamol 500mg Tablet','Paracetamol','Biogesic','Best Seller','500mg','Tablet','tablet','PARA-2026-001','2027-12-31',1,8.50,8.50,8.50,1,0,'2026-11-21 18:35:35','2026-11-21 18:35:35'),(18,11,NULL,7,'MED-007','Omeprazole 20mg Capsule','Omeprazole','Losec','Gastro / Stomach','20mg','Capsule','capsule','OME-2026-301','2026-12-08',1,22.00,22.00,22.00,1,0,'2026-11-21 18:35:35','2026-11-21 18:35:35'),(19,12,NULL,2,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','Best Seller','500mg','Capsule','capsule','AMOX-2026-042','2027-09-30',1,18.00,18.00,18.00,1,1,'2026-11-21 19:42:30','2026-11-21 19:42:30'),(20,13,NULL,4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-22 02:01:36','2026-11-22 02:01:36'),(21,14,NULL,4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-23 20:55:50','2026-11-23 20:55:50'),(22,15,NULL,4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-23 20:56:14','2026-11-23 20:56:14'),(23,15,NULL,5,'MED-005','Cefuroxime 500mg Tablet','Cefuroxime Axetil','Zinnat','Others / Special','500mg','Tablet','tablet','CEF-2026-099','2027-01-02',1,65.00,65.00,65.00,1,1,'2026-11-23 20:56:14','2026-11-23 20:56:14'),(24,16,NULL,4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','200mg/325mg','Tablet','tablet','ALA-2026-008','2028-03-31',1,12.00,12.00,12.00,1,0,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(25,16,NULL,3,'MED-003','Solmoux 500mg Capsule','Carbocisteine','Solmux','Cough & Cold','500mg','Capsule','capsule','SOL-2026-015','2027-08-31',1,14.50,14.50,14.50,1,0,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(26,16,NULL,2,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','Best Seller','500mg','Capsule','capsule','AMOX-2026-042','2027-09-30',1,18.00,18.00,18.00,1,1,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(27,16,NULL,1,'MED-001','Paracetamol 500mg Tablet','Paracetamol','Biogesic','Best Seller','500mg','Tablet','tablet','PARA-2026-001','2027-12-31',1,8.50,8.50,8.50,1,0,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(28,16,NULL,7,'MED-007','Omeprazole 20mg Capsule','Omeprazole','Losec','Gastro / Stomach','20mg','Capsule','capsule','OME-2026-301','2026-12-08',1,22.00,22.00,22.00,1,0,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(29,16,NULL,8,'MED-007B','Losec (Omeprazole 40mg)','Omeprazole','Losec','Gastro / Stomach','40mg','Capsule','capsule','LOS-2026-402','2027-12-31',1,55.00,55.00,55.00,1,0,'2026-11-23 20:59:11','2026-11-23 20:59:11');
/*!40000 ALTER TABLE `pharmacy_pos_transaction_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_pos_transactions`
--

DROP TABLE IF EXISTS `pharmacy_pos_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_pos_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sale_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'walk_in',
  `patient_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Outpatient',
  `prescription_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned DEFAULT NULL,
  `patient_admission_id` bigint unsigned DEFAULT NULL,
  `admission_no` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ward_room` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admission_status_snapshot` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pharmacist_id` bigint unsigned NOT NULL,
  `terminal_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'POS-TERM-01',
  `store_code` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DTCS-PHARM-MAIN',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `discount_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `patient_id_number` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_authorized_by` bigint unsigned DEFAULT NULL,
  `discount_approval_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Approved',
  `vatable_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_exempt_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(7,4) NOT NULL DEFAULT '0.1200',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Cash',
  `amount_tendered` decimal(12,2) NOT NULL DEFAULT '0.00',
  `change_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `charge_status` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_forwarding_status` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_type` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dispensing_status_snapshot` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_finalized` tinyint(1) NOT NULL DEFAULT '1',
  `posted_by` bigint unsigned DEFAULT NULL,
  `posted_at` timestamp NULL DEFAULT NULL,
  `voided_by` bigint unsigned DEFAULT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `refund_amount` decimal(12,2) DEFAULT NULL,
  `refund_type` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_reason` text COLLATE utf8mb4_unicode_ci,
  `refunded_by` bigint unsigned DEFAULT NULL,
  `refunded_at` timestamp NULL DEFAULT NULL,
  `idempotency_key` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `transacted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_pos_transactions_transaction_no_unique` (`transaction_no`),
  UNIQUE KEY `pharmacy_pos_transactions_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_pos_transactions_prescription_id_index` (`prescription_id`),
  KEY `pharmacy_pos_transactions_patient_id_index` (`patient_id`),
  KEY `pharmacy_pos_transactions_pharmacist_id_index` (`pharmacist_id`),
  KEY `pharmacy_pos_transactions_status_index` (`status`),
  KEY `pharmacy_pos_transactions_transacted_at_index` (`transacted_at`),
  KEY `pharmacy_pos_transactions_payment_status_index` (`payment_status`),
  KEY `pharmacy_pos_transactions_charge_status_index` (`charge_status`),
  KEY `pharmacy_pos_transactions_admission_no_index` (`admission_no`),
  KEY `pharmacy_pos_transactions_patient_admission_id_index` (`patient_admission_id`),
  KEY `pharmacy_pos_transactions_billing_forwarding_status_index` (`billing_forwarding_status`),
  KEY `pharmacy_pos_transactions_refunded_by_index` (`refunded_by`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_pos_transactions`
--

LOCK TABLES `pharmacy_pos_transactions` WRITE;
/*!40000 ALTER TABLE `pharmacy_pos_transactions` DISABLE KEYS */;
INSERT INTO `pharmacy_pos_transactions` VALUES (1,'POS-20261113-0001','walk_in','Outpatient',NULL,30,NULL,NULL,NULL,NULL,'Heart Alonzo',6,'POS-TERM-01','DTCS-PHARM-MAIN',24.00,'senior_citizen',0.2000,4.29,'3254',NULL,6,'Approved',0.00,21.43,0.1200,0.00,17.14,'Cash',100.00,82.86,NULL,'Paid','Paid',NULL,NULL,NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'4fc2e7ff-9e95-4b45-ba09-44ee8d08fe19',NULL,'2026-11-12 22:04:37','2026-11-12 22:04:37','2026-11-12 22:04:37'),(2,'POS-20261113-0002','walk_in','Outpatient',NULL,5,NULL,NULL,NULL,NULL,'Bayani Garcia',6,'POS-TERM-01','DTCS-PHARM-MAIN',192.00,'senior_citizen',0.2000,34.29,'12345678',NULL,6,'Approved',0.00,171.43,0.1200,0.00,137.14,'Cash',1000.00,862.86,NULL,'Paid','Paid',NULL,NULL,NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'14e522de-a1c4-4bdc-bcb9-9d9a609b60ea',NULL,'2026-11-12 22:47:53','2026-11-12 22:47:53','2026-11-12 22:47:53'),(3,'POS-20261113-0003','walk_in','Outpatient',NULL,5,NULL,NULL,NULL,NULL,'Bayani Garcia',6,'POS-TERM-01','DTCS-PHARM-MAIN',227.00,'pwd',0.2000,40.54,'123454678',NULL,6,'Approved',0.00,202.68,0.1200,0.00,162.14,'Cash',1000.00,837.86,NULL,'Paid','Paid',NULL,NULL,NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'04a73b5c-6f9e-45ff-9993-a57fb0443efd',NULL,'2026-11-12 22:51:57','2026-11-12 22:51:57','2026-11-12 22:51:57'),(4,'POS-20261121-0004','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',12.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,12.00,'Cash',500.00,488.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT',NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'d6d903f4-fb52-4a7f-8e17-694327858ea1',NULL,'2026-11-21 15:43:58','2026-11-21 15:43:58','2026-11-21 15:43:58'),(5,'POS-20261121-0005','prescription','Outpatient',9,30,NULL,NULL,NULL,'Outpatient','Heart Evangelista Alonzo',6,'POS-TERM-01','DTCS-PHARM-MAIN',252.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,252.00,'Cash',500.00,248.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT','Dispensed','Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'20b70d46-7244-47b7-80a7-b91fae54c872',NULL,'2026-11-21 15:44:19','2026-11-21 15:44:19','2026-11-21 15:44:19'),(6,'POS-20261122-0006','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',26.50,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,26.50,'Cash',26.50,0.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT',NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'7470f9e9-0104-43e9-8a8e-3ff28e199768',NULL,'2026-11-21 17:38:27','2026-11-21 17:38:27','2026-11-21 17:38:27'),(7,'POS-20261122-0007','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',85.50,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,85.50,'Cash',85.50,0.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT',NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'4f0df2ce-5c9f-4b4d-8b7d-87735f4dda94',NULL,'2026-11-21 17:38:37','2026-11-21 17:38:37','2026-11-21 17:38:37'),(8,'POS-20261122-0008','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',65.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,65.00,'Cash',1000.00,935.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT',NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'29ff6f5b-0897-47ed-ae84-053a1482daea',NULL,'2026-11-21 17:56:58','2026-11-21 17:56:58','2026-11-21 17:56:58'),(9,'POS-20261122-0009','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',14.50,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,14.50,'Cash',14.50,0.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT',NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'68422adf-9648-44da-9d0b-67fd1dfd0687',NULL,'2026-11-21 18:10:21','2026-11-21 18:10:21','2026-11-21 18:10:21'),(10,'POS-20261122-0010','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',8.50,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,8.50,'Cash',8.50,0.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT',NULL,'Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'5e4b93bd-8a86-44fa-9710-2a415fb24132',NULL,'2026-11-21 18:10:28','2026-11-21 18:10:28','2026-11-21 18:10:28'),(11,'POS-20261122-0011','walk_in','Inpatient',NULL,24,NULL,'ADM-2026-0024','Maternity Ward 1 / OB-205','Admitted','Sarah Roxas',6,'POS-TERM-01','DTCS-PHARM-MAIN',30.50,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,30.50,'Hospital Billing',0.00,0.00,NULL,'Unpaid','Pending Charge','Pending','INPATIENT CHARGE',NULL,'Completed',0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'e5cf79cb-15f0-432f-b495-139b8ca131d6',NULL,'2026-11-21 18:35:35','2026-11-21 18:35:35','2026-11-21 18:35:35'),(12,'INP-20261122-0012','walk_in','Inpatient',NULL,1,NULL,'ADM-2026-0001','St. Luke Ward 3A / BED-301','Admitted','Juan Santos Dela Cruz',6,'PMS-INP-01','DTCS-PHARM-MAIN',18.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,18.00,'Hospital Billing',0.00,0.00,NULL,'Unpaid','Unpaid','Pending','INPATIENT CHARGE',NULL,'Completed',0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'INP-dcf10dd9-6e1a-45d3-ba09-c2884d3aa92d','Inpatient pharmacy medication charge pending external hospital account reconciliation.','2026-11-21 19:42:30','2026-11-21 19:42:30','2026-11-21 19:42:30'),(13,'POS-20261122-0013','walk_in','Inpatient',NULL,1,NULL,'ADM-2026-0001','St. Luke Ward 3A / BED-301','Admitted','Juan Dela Cruz',6,'POS-TERM-01','DTCS-PHARM-MAIN',12.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,12.00,'Hospital Billing',0.00,0.00,NULL,'Unpaid','Pending Charge','Pending','INPATIENT CHARGE',NULL,'Completed',0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'65d54479-2c87-459d-b483-b6bebcf761f3',NULL,'2026-11-22 02:01:36','2026-11-22 02:01:36','2026-11-22 02:01:36'),(14,'POS-20261124-0014','walk_in','Outpatient',NULL,NULL,NULL,NULL,NULL,'Outpatient','Walk-In Customer',6,'POS-TERM-01','DTCS-PHARM-MAIN',12.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,12.00,'Cash',200.00,188.00,NULL,'Paid','Paid','Not Applicable','PAID RECEIPT','Dispensed (Direct Release)','Completed',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'9abb04c9-6b03-40bb-9376-29423d861cc4',NULL,'2026-11-23 20:55:50','2026-11-23 20:55:50','2026-11-23 20:55:50'),(15,'POS-20261124-0015','walk_in','Inpatient',NULL,26,NULL,'ADM-2026-0026','ICU Unit 2 / ICU-01','Admitted','Dingdong Dela Rosa',6,'POS-TERM-01','DTCS-PHARM-MAIN',77.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,77.00,'Hospital Billing',0.00,0.00,NULL,'Unpaid','Pending Charge','Pending','INPATIENT CHARGE',NULL,'Completed',0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'f63ca9ae-c27b-4036-a662-a0fa4777f047',NULL,'2026-11-23 20:56:14','2026-11-23 20:56:14','2026-11-23 20:56:14'),(16,'POS-20261124-0016','walk_in','Inpatient',NULL,19,NULL,'ADM-2026-0019','Neurology Ward 2 / BED-205','Admitted','Efren Santiago',6,'POS-TERM-01','DTCS-PHARM-MAIN',130.00,'none',0.0000,0.00,NULL,NULL,NULL,'Approved',0.00,0.00,0.0000,0.00,130.00,'Hospital Billing',0.00,0.00,NULL,'Unpaid','Pending Charge','Pending','INPATIENT CHARGE',NULL,'Completed',0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'3611cdf8-ae06-4f5b-8483-2fc141b91ce3',NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11','2026-11-23 20:59:11');
/*!40000 ALTER TABLE `pharmacy_pos_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_price_adjustments`
--

DROP TABLE IF EXISTS `pharmacy_price_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_price_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `adjustment_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Price Correction',
  `current_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proposed_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `current_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proposed_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `price_difference` decimal(12,2) NOT NULL DEFAULT '0.00',
  `percentage_change` decimal(8,2) NOT NULL DEFAULT '0.00',
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `supporting_document_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_effective_date` date NOT NULL,
  `requested_by` bigint unsigned NOT NULL,
  `adjusted_by` bigint unsigned DEFAULT NULL,
  `requested_at` timestamp NULL DEFAULT NULL,
  `adjusted_at` timestamp NULL DEFAULT NULL,
  `approval_reference_no` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approver_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approver_position` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `approval_document_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_remarks` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `implemented_by` bigint unsigned DEFAULT NULL,
  `implemented_at` timestamp NULL DEFAULT NULL,
  `implementation_remarks` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Approval',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_price_adjustments_request_no_unique` (`request_no`),
  KEY `pharmacy_price_adjustments_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_price_adjustments_requested_by_index` (`requested_by`),
  KEY `pharmacy_price_adjustments_approval_reference_no_index` (`approval_reference_no`),
  KEY `pharmacy_price_adjustments_effective_date_index` (`effective_date`),
  KEY `pharmacy_price_adjustments_status_index` (`status`),
  KEY `pharmacy_price_adjustments_adjustment_type_index` (`adjustment_type`),
  KEY `pharmacy_price_adjustments_adjusted_by_index` (`adjusted_by`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_price_adjustments`
--

LOCK TABLES `pharmacy_price_adjustments` WRITE;
/*!40000 ALTER TABLE `pharmacy_price_adjustments` DISABLE KEYS */;
INSERT INTO `pharmacy_price_adjustments` VALUES (1,'PAJ-202611-0001',15,'Price Increase',1.00,1.00,0.00,4.00,4.00,100.00,'new',NULL,'2026-11-22',6,6,'2026-11-22 00:28:30','2026-11-22 00:28:30','PRC-ADJ-20261122-0002','Pedro Garcia','Pharmacist','2026-11-22',NULL,NULL,6,'2026-11-22 00:28:30','2026-11-22',6,'2026-11-22 00:28:30',NULL,'Superseded / Historical','2026-11-22 00:28:30','2026-11-23 21:13:42'),(2,'PAJ-202611-0002',15,'Price Increase',1.00,1.00,4.00,5.00,1.00,25.00,'asd',NULL,'2026-11-24',6,6,'2026-11-23 21:13:42','2026-11-23 21:13:42','PRC-ADJ-20261124-0003','Pedro Garcia','Pharmacist','2026-11-24',NULL,NULL,6,'2026-11-23 21:13:42','2026-11-24',6,'2026-11-23 21:13:42',NULL,'Active','2026-11-23 21:13:42','2026-11-23 21:13:42');
/*!40000 ALTER TABLE `pharmacy_price_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_price_histories`
--

DROP TABLE IF EXISTS `pharmacy_price_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_price_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `change_ref_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `pharmacy_price_adjustment_id` bigint unsigned DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjustment_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Price Correction',
  `previous_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `previous_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `price_difference` decimal(12,2) NOT NULL DEFAULT '0.00',
  `percentage_change` decimal(8,2) NOT NULL DEFAULT '0.00',
  `change_reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `approval_reference` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_by_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_by_position` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `implemented_by_user_id` bigint unsigned DEFAULT NULL,
  `adjusted_by` bigint unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `effective_date` date NOT NULL,
  `adjusted_at` timestamp NULL DEFAULT NULL,
  `change_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_price_histories_change_ref_no_unique` (`change_ref_no`),
  KEY `pharmacy_price_histories_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_price_histories_pharmacy_price_adjustment_id_index` (`pharmacy_price_adjustment_id`),
  KEY `pharmacy_price_histories_sku_index` (`sku`),
  KEY `pharmacy_price_histories_effective_date_index` (`effective_date`),
  KEY `pharmacy_price_histories_change_status_index` (`change_status`),
  KEY `pharmacy_price_histories_adjustment_type_index` (`adjustment_type`),
  KEY `pharmacy_price_histories_adjusted_by_index` (`adjusted_by`),
  KEY `pharmacy_price_histories_adjusted_at_index` (`adjusted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_price_histories`
--

LOCK TABLES `pharmacy_price_histories` WRITE;
/*!40000 ALTER TABLE `pharmacy_price_histories` DISABLE KEYS */;
INSERT INTO `pharmacy_price_histories` VALUES (1,'PRC-BASE-0001',1,NULL,'Paracetamol 500mg Tablet','MED-001','Price Correction',5.20,5.20,8.50,8.50,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(2,'PRC-BASE-0002',2,NULL,'Amoxicillin 500mg Capsule','MED-002','Price Correction',11.50,11.50,18.00,18.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(3,'PRC-BASE-0003',3,NULL,'Solmoux 500mg Capsule','MED-003','Price Correction',9.25,9.25,14.50,14.50,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(4,'PRC-BASE-0004',4,NULL,'Alaxan FR Tablet','MED-004','Price Correction',7.80,7.80,12.00,12.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(5,'PRC-BASE-0005',5,NULL,'Cefuroxime 500mg Tablet','MED-005','Price Correction',45.00,45.00,65.00,65.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(6,'PRC-BASE-0006',6,NULL,'Mefenamic Acid 500mg Tablet','MED-006','Price Correction',9.80,9.80,15.00,15.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(7,'PRC-BASE-0007',7,NULL,'Omeprazole 20mg Capsule','MED-007','Price Correction',14.50,14.50,22.00,22.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(8,'PRC-BASE-0008',8,NULL,'Losec (Omeprazole 40mg)','MED-007B','Price Correction',38.00,38.00,55.00,55.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(9,'PRC-BASE-0009',9,NULL,'Metformin 500mg Tablet','MED-008','Price Correction',5.60,5.60,9.00,9.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(10,'PRC-BASE-0010',10,NULL,'Amlodipine 5mg Tablet','MED-009','Price Correction',7.20,7.20,11.50,11.50,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(11,'PRC-BASE-0011',11,NULL,'Losartan 50mg Tablet','MED-010','Price Correction',10.40,10.40,16.00,16.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(12,'PRC-BASE-0012',12,NULL,'Cetirizine 10mg Tablet','MED-011','Price Correction',8.10,8.10,12.75,12.75,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(13,'PRC-BASE-0013',13,NULL,'Azithromycin 500mg Tablet','MED-012','Price Correction',58.00,58.00,85.00,85.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(14,'PRC-BASE-0014',14,NULL,'Cefalexin 500mg Capsule','MED-018','Price Correction',16.00,16.00,25.00,25.00,0.00,0.00,'Initial hospital formulary baseline price.','FORMULARY-BASE-2026','Hospital Pharmacy & Therapeutics Committee','Formulary Board',NULL,NULL,NULL,'2026-11-15','2026-11-15',NULL,'Active','2026-11-15 00:09:56','2026-11-15 00:09:56'),(15,'PCH-202611-0015',15,1,'Losartan 50mg Tablet [LOSAAR]','LOSAAR','Price Increase',1.00,1.00,0.00,4.00,4.00,100.00,'new','PRC-ADJ-20261122-0002','Pedro Garcia','Pharmacist',6,6,6,'2026-11-22','2026-11-22','2026-11-22 00:28:30','Superseded / Historical','2026-11-22 00:28:30','2026-11-23 21:13:42'),(16,'PCH-202611-0016',15,2,'Losartan 50mg Tablet [LOSAAR]','LOSAAR','Price Increase',1.00,1.00,4.00,5.00,1.00,25.00,'asd','PRC-ADJ-20261124-0003','Pedro Garcia','Pharmacist',6,6,6,'2026-11-24','2026-11-24','2026-11-23 21:13:42','Active','2026-11-23 21:13:42','2026-11-23 21:13:42');
/*!40000 ALTER TABLE `pharmacy_price_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_products`
--

DROP TABLE IF EXISTS `pharmacy_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `generic_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Default',
  `barcode` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manufacturer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supplier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fda_registration_no` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fda_verification_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unverified',
  `fda_verification_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fda_verified_by` bigint unsigned DEFAULT NULL,
  `fda_verified_at` timestamp NULL DEFAULT NULL,
  `strength` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dosage_form` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tablet',
  `route_of_administration` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Oral',
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tablet',
  `packaging_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Blister Pack / Box',
  `pack_size` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '100s',
  `description` text COLLATE utf8mb4_unicode_ci,
  `storage_requirements` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Store at temperatures not exceeding 30°C',
  `min_stock_level` int NOT NULL DEFAULT '10',
  `reorder_level` int NOT NULL DEFAULT '20',
  `stock_tracking_unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `requires_batch_tracking` tinyint(1) NOT NULL DEFAULT '1',
  `requires_expiration_tracking` tinyint(1) NOT NULL DEFAULT '1',
  `requires_prescription` tinyint(1) NOT NULL DEFAULT '0',
  `regulatory_classification_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Flagged for Pharmacist Review',
  `is_discount_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proposed_selling_price` decimal(12,2) DEFAULT NULL,
  `approved_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `price_effective_date` date DEFAULT NULL,
  `pricing_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Approved',
  `status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `is_base_catalog` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `activated_by` bigint unsigned DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `deactivated_by` bigint unsigned DEFAULT NULL,
  `deactivated_at` timestamp NULL DEFAULT NULL,
  `deactivation_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_products_sku_unique` (`sku`),
  UNIQUE KEY `pharmacy_products_barcode_unique` (`barcode`),
  KEY `pharmacy_products_medication_name_index` (`medication_name`),
  KEY `pharmacy_products_generic_name_index` (`generic_name`),
  KEY `pharmacy_products_category_index` (`category`),
  KEY `pharmacy_products_fda_registration_no_index` (`fda_registration_no`),
  KEY `pharmacy_products_fda_verification_status_index` (`fda_verification_status`),
  KEY `pharmacy_products_pricing_status_index` (`pricing_status`),
  KEY `pharmacy_products_status_index` (`status`),
  KEY `pharmacy_products_requires_prescription_index` (`requires_prescription`),
  KEY `pharmacy_products_is_discount_eligible_index` (`is_discount_eligible`),
  KEY `pharmacy_products_regulatory_classification_status_index` (`regulatory_classification_status`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_products`
--

LOCK TABLES `pharmacy_products` WRITE;
/*!40000 ALTER TABLE `pharmacy_products` DISABLE KEYS */;
INSERT INTO `pharmacy_products` VALUES (1,'MED-001','Paracetamol 500mg Tablet','Paracetamol','Biogesic','Best Seller','4800016000010','Unilab Inc.','Unilab Institutional Healthcare','DRP-1001-01','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1001-01)',NULL,NULL,'500mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,0,'Reviewed - Over-The-Counter (OTC)',1,5.20,8.50,8.50,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(2,'MED-002','Amoxicillin 500mg Capsule','Amoxicillin Trihydrate','Amoxil','Best Seller','4800016000027','GlaxoSmithKline','Zuellig Pharma Corporation','DRP-1002-02','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1002-02)',NULL,NULL,'500mg','Capsule','Oral','capsule','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'capsule',1,1,1,'Reviewed - Prescription Required (Rx)',1,11.50,18.00,18.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(3,'MED-003','Solmoux 500mg Capsule','Carbocisteine','Solmux','Cough & Cold','4800016000034','Unilab Inc.','Unilab Institutional Healthcare','DRP-1003-03','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1003-03)',NULL,NULL,'500mg','Capsule','Oral','capsule','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'capsule',1,1,0,'Reviewed - Over-The-Counter (OTC)',1,9.25,14.50,14.50,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(4,'MED-004','Alaxan FR Tablet','Ibuprofen + Paracetamol','Alaxan FR','Best Seller','4800016000041','Unilab Inc.','Unilab Institutional Healthcare','DRP-1004-04','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1004-04)',NULL,NULL,'200mg/325mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,0,'Reviewed - Over-The-Counter (OTC)',1,7.80,12.00,12.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(5,'MED-005','Cefuroxime 500mg Tablet','Cefuroxime Axetil','Zinnat','Others / Special','4800016000058','GlaxoSmithKline','Zuellig Pharma Corporation','DRP-1005-05','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1005-05)',NULL,NULL,'500mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,1,'Reviewed - Prescription Required (Rx)',1,45.00,65.00,65.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(6,'MED-006','Mefenamic Acid 500mg Tablet','Mefenamic Acid','Ponstan','Default','4800016000065','Pfizer Inc.','MetroMed Pharma Distribution Inc.','DRP-1006-06','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1006-06)',NULL,NULL,'500mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,1,'Reviewed - Prescription Required (Rx)',1,9.80,15.00,15.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(7,'MED-007','Omeprazole 20mg Capsule','Omeprazole','Losec','Gastro / Stomach','4800016000072','AstraZeneca','Zuellig Pharma Corporation','DRP-1007-07','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1007-07)',NULL,NULL,'20mg','Capsule','Oral','capsule','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'capsule',1,1,0,'Reviewed - Over-The-Counter (OTC)',1,14.50,22.00,22.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(8,'MED-007B','Losec (Omeprazole 40mg)','Omeprazole','Losec','Gastro / Stomach','4800016000073','AstraZeneca','Zuellig Pharma Corporation','DRP-1007-07B','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1007-07B)',NULL,NULL,'40mg','Capsule','Oral','capsule','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,10,'capsule',1,1,0,'Reviewed - Over-The-Counter (OTC)',1,38.00,55.00,55.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(9,'MED-008','Metformin 500mg Tablet','Metformin HCl','Glucophage','Default','4800016000089','Merck Inc.','MetroMed Pharma Distribution Inc.','DRP-1008-08','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1008-08)',NULL,NULL,'500mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,1,'Reviewed - Prescription Required (Rx)',1,5.60,9.00,9.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(10,'MED-009','Amlodipine 5mg Tablet','Amlodipine Besylate','Norvasc','Others / Special','4800016000096','Pfizer Inc.','Zuellig Pharma Corporation','DRP-1009-09','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1009-09)',NULL,NULL,'5mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,1,'Reviewed - Prescription Required (Rx)',1,7.20,11.50,11.50,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(11,'MED-010','Losartan 50mg Tablet','Losartan Potassium','Cozaar','Vitamins & Supplements','4800016000102','MSD Pharma','MetroMed Pharma Distribution Inc.','DRP-1010-10','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1010-10)',NULL,NULL,'50mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,1,'Reviewed - Prescription Required (Rx)',1,10.40,16.00,16.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(12,'MED-011','Cetirizine 10mg Tablet','Cetirizine Dihydrochloride','Virlix','Allergy','4800016000119','GlaxoSmithKline','Zuellig Pharma Corporation','DRP-1011-11','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1011-11)',NULL,NULL,'10mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,0,'Reviewed - Over-The-Counter (OTC)',1,8.10,12.75,12.75,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(13,'MED-012','Azithromycin 500mg Tablet','Azithromycin Dihydrate','Zithromax','Cough & Cold','4800016000126','Pfizer Inc.','Zuellig Pharma Corporation','DRP-1012-12','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1012-12)',NULL,NULL,'500mg','Tablet','Oral','tablet','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'tablet',1,1,1,'Reviewed - Prescription Required (Rx)',1,58.00,85.00,85.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(14,'MED-018','Cefalexin 500mg Capsule','Cefalexin','Cefalexin','Others / Special','4800016000187','Unilab Inc.','Unilab Institutional Healthcare','DRP-1018-18','Verified (Manual Portal Check)','https://verification.fda.gov.ph/ (DRP-1018-18)',NULL,NULL,'500mg','Capsule','Oral','capsule','Blister Pack / Box (100s)','100s','Standard hospital formulary medication.','Store at temperatures not exceeding 30°C',10,20,'capsule',1,1,1,'Reviewed - Prescription Required (Rx)',1,16.00,25.00,25.00,'2026-11-15','Approved','Active',1,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-15 00:09:56',NULL,NULL,NULL,'2026-11-15 00:09:56','2026-11-15 00:09:56'),(15,'LOSAAR','Losartan 50mg Tablet [LOSAAR]','Losartan','Losartan','Best Seller',NULL,NULL,NULL,NULL,'Unverified',NULL,NULL,NULL,'50mg','Tablet','Oral','tablet','Box / Blister Pack','100s',NULL,'Store at room temperature not exceeding 30°C',10,20,'tablet',1,1,0,'Flagged for Pharmacist Review',1,1.00,5.00,5.00,'2026-11-24','Active','Draft',0,6,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-21 23:46:30','2026-11-23 21:13:42'),(16,'MED-019','Cefuroxime 500mg Tablet [MED-019]','Cefuroxime',NULL,'Antibiotics',NULL,NULL,NULL,NULL,'Unverified',NULL,NULL,NULL,'500mg','Tablet','Oral','tablet','Standard','1',NULL,'Store at room temperature not exceeding 30°C',10,20,'tablet',1,1,1,'Flagged for Pharmacist Review',1,25.00,35.00,35.00,'2026-11-22','Active','Active',0,6,NULL,NULL,6,'2026-11-22 01:53:51',6,'2026-11-22 01:53:51',NULL,NULL,NULL,'2026-11-22 01:53:51','2026-11-22 01:53:51'),(17,'MED-020','Cefixime 500mg Tablet','Cefixime',NULL,'Antibiotics',NULL,NULL,NULL,NULL,'Unverified',NULL,NULL,NULL,'500mg','Tablet','Oral','tablet','Standard','1',NULL,'Store at room temperature not exceeding 30°C',10,20,'tablet',1,1,1,'Flagged for Pharmacist Review',1,123.00,3513.00,3513.00,'2026-11-22','Active','Active',0,6,NULL,NULL,6,'2026-11-22 01:55:39',6,'2026-11-22 01:55:39',NULL,NULL,NULL,'2026-11-22 01:55:39','2026-11-22 01:55:39');
/*!40000 ALTER TABLE `pharmacy_products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_replenishment_requests`
--

DROP TABLE IF EXISTS `pharmacy_replenishment_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_replenishment_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacist_id` bigint unsigned NOT NULL,
  `requesting_department` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Central Pharmacy (PMS)',
  `target_subsystem` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Inventory / Supply Chain Subsystem (Demo Boundary)',
  `items_payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_items` int unsigned NOT NULL DEFAULT '0',
  `total_units_requested` int unsigned NOT NULL DEFAULT '0',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `demo_status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `is_demo` tinyint(1) NOT NULL DEFAULT '1',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_replenishment_requests_request_no_unique` (`request_no`),
  KEY `pharmacy_replenishment_requests_pharmacist_id_index` (`pharmacist_id`),
  KEY `pharmacy_replenishment_requests_demo_status_index` (`demo_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_replenishment_requests`
--

LOCK TABLES `pharmacy_replenishment_requests` WRITE;
/*!40000 ALTER TABLE `pharmacy_replenishment_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_replenishment_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_stock_adjustments`
--

DROP TABLE IF EXISTS `pharmacy_stock_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_stock_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `inventory_batch_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `adjustment_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Restock / Delivery',
  `quantity_delta` int NOT NULL,
  `previous_quantity` int DEFAULT NULL,
  `new_quantity` int DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Completed',
  `supporting_document_ref` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inventory_count_id` bigint unsigned DEFAULT NULL,
  `adjusted_by` bigint unsigned DEFAULT NULL,
  `adjusted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_stock_adjustments_adjustment_no_unique` (`adjustment_no`),
  KEY `pharmacy_stock_adjustments_medicine_code_index` (`medicine_code`),
  KEY `pharmacy_stock_adjustments_medication_name_index` (`medication_name`),
  KEY `pharmacy_stock_adjustments_adjusted_by_index` (`adjusted_by`),
  KEY `pharmacy_stock_adjustments_adjusted_at_index` (`adjusted_at`),
  KEY `pharmacy_stock_adjustments_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_stock_adjustments_inventory_batch_id_index` (`inventory_batch_id`),
  KEY `pharmacy_stock_adjustments_status_index` (`status`),
  KEY `pharmacy_stock_adjustments_inventory_count_id_index` (`inventory_count_id`),
  KEY `pharmacy_stock_adjustments_reviewed_by_index` (`reviewed_by`),
  KEY `pharmacy_stock_adjustments_approved_by_index` (`approved_by`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_stock_adjustments`
--

LOCK TABLES `pharmacy_stock_adjustments` WRITE;
/*!40000 ALTER TABLE `pharmacy_stock_adjustments` DISABLE KEYS */;
INSERT INTO `pharmacy_stock_adjustments` VALUES (1,'ADJ-202611-0001',NULL,NULL,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31','POS Dispensing / Sale',-1,75,74,'Dispensed via POS Transaction [POS-20261121-0004] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 15:43:58',NULL,NULL,NULL,NULL,NULL,'2026-11-21 15:43:58','2026-11-21 15:43:58'),(2,'ADJ-202611-0002',NULL,NULL,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','2027-09-30','POS Dispensing / Sale',-14,85,71,'Dispensed via POS Transaction [POS-20261121-0005] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 15:44:19',NULL,NULL,NULL,NULL,NULL,'2026-11-21 15:44:19','2026-11-21 15:44:19'),(3,'ADJ-202611-0003',NULL,NULL,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31','POS Dispensing / Sale',-1,74,73,'Dispensed via POS Transaction [POS-20261122-0006] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 17:38:27',NULL,NULL,NULL,NULL,NULL,'2026-11-21 17:38:27','2026-11-21 17:38:27'),(4,'ADJ-202611-0004',NULL,NULL,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','2027-08-31','POS Dispensing / Sale',-1,15,14,'Dispensed via POS Transaction [POS-20261122-0006] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 17:38:27',NULL,NULL,NULL,NULL,NULL,'2026-11-21 17:38:27','2026-11-21 17:38:27'),(5,'ADJ-202611-0005',NULL,NULL,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','2027-12-31','POS Dispensing / Sale',-1,120,119,'Dispensed via POS Transaction [POS-20261122-0007] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 17:38:37',NULL,NULL,NULL,NULL,NULL,'2026-11-21 17:38:37','2026-11-21 17:38:37'),(6,'ADJ-202611-0006',NULL,NULL,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','2026-12-08','POS Dispensing / Sale',-1,200,199,'Dispensed via POS Transaction [POS-20261122-0007] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 17:38:37',NULL,NULL,NULL,NULL,NULL,'2026-11-21 17:38:37','2026-11-21 17:38:37'),(7,'ADJ-202611-0007',NULL,NULL,'MED-007B','Losec (Omeprazole 40mg)','LOS-2026-402','2027-12-31','POS Dispensing / Sale',-1,25,24,'Dispensed via POS Transaction [POS-20261122-0007] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 17:38:37',NULL,NULL,NULL,NULL,NULL,'2026-11-21 17:38:37','2026-11-21 17:38:37'),(8,'ADJ-202611-0008',NULL,NULL,'MED-005','Cefuroxime 500mg Tablet','CEF-2026-099','2027-01-02','POS Dispensing / Sale',-1,8,7,'Dispensed via POS Transaction [POS-20261122-0008] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 17:56:58',NULL,NULL,NULL,NULL,NULL,'2026-11-21 17:56:58','2026-11-21 17:56:58'),(9,'ADJ-202611-0009',NULL,NULL,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','2027-08-31','POS Dispensing / Sale',-1,14,13,'Dispensed via POS Transaction [POS-20261122-0009] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 18:10:21',NULL,NULL,NULL,NULL,NULL,'2026-11-21 18:10:21','2026-11-21 18:10:21'),(10,'ADJ-202611-0010',NULL,NULL,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','2027-12-31','POS Dispensing / Sale',-1,119,118,'Dispensed via POS Transaction [POS-20261122-0010] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-21 18:10:28',NULL,NULL,NULL,NULL,NULL,'2026-11-21 18:10:28','2026-11-21 18:10:28'),(11,'ADJ-202611-0011',NULL,NULL,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','2027-12-31','POS Dispensing / Sale',-1,118,117,'Dispensed via POS Transaction [POS-20261122-0011] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-21 18:35:35',NULL,NULL,NULL,NULL,NULL,'2026-11-21 18:35:35','2026-11-21 18:35:35'),(12,'ADJ-202611-0012',NULL,NULL,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','2026-12-08','POS Dispensing / Sale',-1,199,198,'Dispensed via POS Transaction [POS-20261122-0011] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-21 18:35:35',NULL,NULL,NULL,NULL,NULL,'2026-11-21 18:35:35','2026-11-21 18:35:35'),(13,'ADJ-202611-0013',NULL,NULL,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','2027-09-30','POS Dispensing / Sale',-1,71,70,'Inpatient Medication Charge [INP-20261122-0012] (Unpaid).','Completed',NULL,NULL,6,'2026-11-21 19:42:30',NULL,NULL,NULL,NULL,NULL,'2026-11-21 19:42:30','2026-11-21 19:42:30'),(14,'ADJ-202611-0014',NULL,NULL,'MED-018','Cefalexin 500mg Capsule','CEF-2026-000','2027-12-31','Restock / Delivery',50,0,50,'Stock updated via Stock Monitoring workspace.','Completed',NULL,NULL,6,'2026-11-22 01:56:02',NULL,NULL,NULL,NULL,NULL,'2026-11-22 01:56:02','2026-11-22 01:56:02'),(15,'ADJ-202611-0015',NULL,NULL,'MED-019','Cefuroxime 500mg Tablet [MED-019]','PENDING-BATCH','2028-11-22','Restock / Delivery',50,0,50,'Stock updated via Stock Monitoring workspace.','Completed',NULL,NULL,6,'2026-11-22 01:58:26',NULL,NULL,NULL,NULL,NULL,'2026-11-22 01:58:26','2026-11-22 01:58:26'),(16,'ADJ-202611-0016',NULL,NULL,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31','POS Dispensing / Sale',-1,73,72,'Dispensed via POS Transaction [POS-20261122-0013] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-22 02:01:36',NULL,NULL,NULL,NULL,NULL,'2026-11-22 02:01:36','2026-11-22 02:01:36'),(17,'ADJ-202611-0017',NULL,NULL,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31','POS Dispensing / Sale',-1,72,71,'Dispensed via POS Transaction [POS-20261124-0014] (Outpatient Sale).','Completed',NULL,NULL,6,'2026-11-23 20:55:50',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:55:50','2026-11-23 20:55:50'),(18,'ADJ-202611-0018',NULL,NULL,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31','POS Dispensing / Sale',-1,71,70,'Dispensed via POS Transaction [POS-20261124-0015] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:56:14',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:56:14','2026-11-23 20:56:14'),(19,'ADJ-202611-0019',NULL,NULL,'MED-005','Cefuroxime 500mg Tablet','CEF-2026-099','2027-01-02','POS Dispensing / Sale',-1,7,6,'Dispensed via POS Transaction [POS-20261124-0015] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:56:14',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:56:14','2026-11-23 20:56:14'),(20,'ADJ-202611-0020',NULL,NULL,'MED-004','Alaxan FR Tablet','ALA-2026-008','2028-03-31','POS Dispensing / Sale',-1,70,69,'Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:59:11',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(21,'ADJ-202611-0021',NULL,NULL,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','2027-08-31','POS Dispensing / Sale',-1,13,12,'Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:59:11',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(22,'ADJ-202611-0022',NULL,NULL,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','2027-09-30','POS Dispensing / Sale',-1,70,69,'Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:59:11',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(23,'ADJ-202611-0023',NULL,NULL,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','2027-12-31','POS Dispensing / Sale',-1,117,116,'Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:59:11',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(24,'ADJ-202611-0024',NULL,NULL,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','2026-12-08','POS Dispensing / Sale',-1,198,197,'Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:59:11',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(25,'ADJ-202611-0025',NULL,NULL,'MED-007B','Losec (Omeprazole 40mg)','LOS-2026-402','2027-12-31','POS Dispensing / Sale',-1,24,23,'Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','Completed',NULL,NULL,6,'2026-11-23 20:59:11',NULL,NULL,NULL,NULL,NULL,'2026-11-23 20:59:11','2026-11-23 20:59:11'),(26,'ADJ-202611-0026',NULL,NULL,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','2027-08-31','Restock / Delivery',50,12,62,'Stock updated via Stock Monitoring workspace.','Completed',NULL,NULL,6,'2026-11-23 21:14:17',NULL,NULL,NULL,NULL,NULL,'2026-11-23 21:14:17','2026-11-23 21:14:17');
/*!40000 ALTER TABLE `pharmacy_stock_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_stock_movements`
--

DROP TABLE IF EXISTS `pharmacy_stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `movement_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `inventory_batch_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `movement_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL,
  `previous_quantity` int NOT NULL DEFAULT '0',
  `new_quantity` int NOT NULL DEFAULT '0',
  `reference_type` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `performed_by` bigint unsigned DEFAULT NULL,
  `movement_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_stock_movements_movement_no_unique` (`movement_no`),
  KEY `pharmacy_stock_movements_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_stock_movements_inventory_batch_id_index` (`inventory_batch_id`),
  KEY `pharmacy_stock_movements_medicine_code_index` (`medicine_code`),
  KEY `pharmacy_stock_movements_movement_type_index` (`movement_type`),
  KEY `pharmacy_stock_movements_reference_no_index` (`reference_no`),
  KEY `pharmacy_stock_movements_performed_by_index` (`performed_by`),
  KEY `pharmacy_stock_movements_movement_date_index` (`movement_date`),
  CONSTRAINT `fk_psm_batch_id` FOREIGN KEY (`inventory_batch_id`) REFERENCES `pharmacy_inventory_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_psm_performed_by` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_psm_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_stock_movements`
--

LOCK TABLES `pharmacy_stock_movements` WRITE;
/*!40000 ALTER TABLE `pharmacy_stock_movements` DISABLE KEYS */;
INSERT INTO `pharmacy_stock_movements` VALUES (1,'MOV-INIT-0001',1,1,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','Receiving',120,0,120,'OpeningReconciliation',1,'RECON-INIT-MED-001',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(2,'MOV-INIT-0002',2,2,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','Receiving',85,0,85,'OpeningReconciliation',2,'RECON-INIT-MED-002',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(3,'MOV-INIT-0003',3,3,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','Receiving',15,0,15,'OpeningReconciliation',3,'RECON-INIT-MED-003',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(4,'MOV-INIT-0004',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','Receiving',75,0,75,'OpeningReconciliation',4,'RECON-INIT-MED-004',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(5,'MOV-INIT-0005',5,5,'MED-005','Cefuroxime 500mg Tablet','CEF-2026-099','Receiving',8,0,8,'OpeningReconciliation',5,'RECON-INIT-MED-005',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(6,'MOV-INIT-0006',6,6,'MED-006','Mefenamic Acid 500mg Tablet','MEF-2025-012','Receiving',0,0,0,'OpeningReconciliation',6,'RECON-INIT-MED-006',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(7,'MOV-INIT-0007',7,7,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','Receiving',200,0,200,'OpeningReconciliation',7,'RECON-INIT-MED-007',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(8,'MOV-INIT-0008',8,8,'MED-007B','Losec (Omeprazole 40mg)','LOS-2026-402','Receiving',25,0,25,'OpeningReconciliation',8,'RECON-INIT-MED-007B',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(9,'MOV-INIT-0009',9,9,'MED-008','Metformin 500mg Tablet','MET-2025-888','Receiving',5,0,5,'OpeningReconciliation',9,'RECON-INIT-MED-008',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(10,'MOV-INIT-0010',10,10,'MED-009','Amlodipine 5mg Tablet','AML-2025-004','Receiving',0,0,0,'OpeningReconciliation',10,'RECON-INIT-MED-009',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(11,'MOV-INIT-0011',11,11,'MED-010','Losartan 50mg Tablet','LOS-2026-112','Receiving',60,0,60,'OpeningReconciliation',11,'RECON-INIT-MED-010',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(12,'MOV-INIT-0012',12,12,'MED-011','Cetirizine 10mg Tablet','CET-2026-077','Receiving',18,0,18,'OpeningReconciliation',12,'RECON-INIT-MED-011',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(13,'MOV-INIT-0013',13,13,'MED-012','Azithromycin 500mg Tablet','AZI-2026-204','Receiving',40,0,40,'OpeningReconciliation',13,'RECON-INIT-MED-012',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(14,'MOV-INIT-0014',14,14,'MED-018','Cefalexin 500mg Capsule','CEF-2026-000','Receiving',0,0,0,'OpeningReconciliation',14,'RECON-INIT-MED-018',NULL,'2026-11-17 18:47:23','Migrated baseline batch balance flagged as Pending Physical Reconciliation.','2026-11-17 18:47:23','2026-11-17 18:47:23'),(15,'MOV-202611-0015',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','POS Dispensing',-1,75,74,'App\\Models\\PharmacyPosTransaction',4,'POS-20261121-0004',6,'2026-11-21 15:43:58','Dispensed via POS Transaction [POS-20261121-0004] (Outpatient Sale).','2026-11-21 15:43:58','2026-11-21 15:43:58'),(16,'MOV-202611-0016',2,2,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','POS Dispensing',-14,85,71,'App\\Models\\PharmacyPosTransaction',5,'POS-20261121-0005',6,'2026-11-21 15:44:19','Dispensed via POS Transaction [POS-20261121-0005] (Outpatient Sale).','2026-11-21 15:44:19','2026-11-21 15:44:19'),(17,'MOV-202611-0017',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','POS Dispensing',-1,74,73,'App\\Models\\PharmacyPosTransaction',6,'POS-20261122-0006',6,'2026-11-21 17:38:27','Dispensed via POS Transaction [POS-20261122-0006] (Outpatient Sale).','2026-11-21 17:38:27','2026-11-21 17:38:27'),(18,'MOV-202611-0018',3,3,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','POS Dispensing',-1,15,14,'App\\Models\\PharmacyPosTransaction',6,'POS-20261122-0006',6,'2026-11-21 17:38:27','Dispensed via POS Transaction [POS-20261122-0006] (Outpatient Sale).','2026-11-21 17:38:27','2026-11-21 17:38:27'),(19,'MOV-202611-0019',1,1,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','POS Dispensing',-1,120,119,'App\\Models\\PharmacyPosTransaction',7,'POS-20261122-0007',6,'2026-11-21 17:38:37','Dispensed via POS Transaction [POS-20261122-0007] (Outpatient Sale).','2026-11-21 17:38:37','2026-11-21 17:38:37'),(20,'MOV-202611-0020',7,7,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','POS Dispensing',-1,200,199,'App\\Models\\PharmacyPosTransaction',7,'POS-20261122-0007',6,'2026-11-21 17:38:37','Dispensed via POS Transaction [POS-20261122-0007] (Outpatient Sale).','2026-11-21 17:38:37','2026-11-21 17:38:37'),(21,'MOV-202611-0021',8,8,'MED-007B','Losec (Omeprazole 40mg)','LOS-2026-402','POS Dispensing',-1,25,24,'App\\Models\\PharmacyPosTransaction',7,'POS-20261122-0007',6,'2026-11-21 17:38:37','Dispensed via POS Transaction [POS-20261122-0007] (Outpatient Sale).','2026-11-21 17:38:37','2026-11-21 17:38:37'),(22,'MOV-202611-0022',5,5,'MED-005','Cefuroxime 500mg Tablet','CEF-2026-099','POS Dispensing',-1,8,7,'App\\Models\\PharmacyPosTransaction',8,'POS-20261122-0008',6,'2026-11-21 17:56:58','Dispensed via POS Transaction [POS-20261122-0008] (Outpatient Sale).','2026-11-21 17:56:58','2026-11-21 17:56:58'),(23,'MOV-202611-0023',3,3,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','POS Dispensing',-1,14,13,'App\\Models\\PharmacyPosTransaction',9,'POS-20261122-0009',6,'2026-11-21 18:10:21','Dispensed via POS Transaction [POS-20261122-0009] (Outpatient Sale).','2026-11-21 18:10:21','2026-11-21 18:10:21'),(24,'MOV-202611-0024',1,1,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','POS Dispensing',-1,119,118,'App\\Models\\PharmacyPosTransaction',10,'POS-20261122-0010',6,'2026-11-21 18:10:27','Dispensed via POS Transaction [POS-20261122-0010] (Outpatient Sale).','2026-11-21 18:10:27','2026-11-21 18:10:28'),(25,'MOV-202611-0025',1,1,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','POS Dispensing',-1,118,117,'App\\Models\\PharmacyPosTransaction',11,'POS-20261122-0011',6,'2026-11-21 18:35:35','Dispensed via POS Transaction [POS-20261122-0011] (Inpatient Charge).','2026-11-21 18:35:35','2026-11-21 18:35:35'),(26,'MOV-202611-0026',7,7,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','POS Dispensing',-1,199,198,'App\\Models\\PharmacyPosTransaction',11,'POS-20261122-0011',6,'2026-11-21 18:35:35','Dispensed via POS Transaction [POS-20261122-0011] (Inpatient Charge).','2026-11-21 18:35:35','2026-11-21 18:35:35'),(27,'MOV-202611-0027',2,2,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','POS Dispensing',-1,71,70,'App\\Models\\PharmacyPosTransaction',12,'INP-20261122-0012',6,'2026-11-21 19:42:30','Inpatient Medication Charge [INP-20261122-0012] (Unpaid).','2026-11-21 19:42:30','2026-11-21 19:42:30'),(28,'MOV-202611-0028',14,14,'MED-018','Cefalexin 500mg Capsule','CEF-2026-000','Receiving',50,0,50,'App\\Models\\PharmacyStockAdjustment',14,'ADJ-202611-0014',6,'2026-11-22 01:56:02','Stock updated via Stock Monitoring workspace.','2026-11-22 01:56:02','2026-11-22 01:56:02'),(29,'MOV-202611-0029',16,15,'MED-019','Cefuroxime 500mg Tablet [MED-019]','PENDING-BATCH','Receiving',50,0,50,'App\\Models\\PharmacyStockAdjustment',15,'ADJ-202611-0015',6,'2026-11-22 01:58:26','Stock updated via Stock Monitoring workspace.','2026-11-22 01:58:26','2026-11-22 01:58:26'),(30,'MOV-202611-0030',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','POS Dispensing',-1,73,72,'App\\Models\\PharmacyPosTransaction',13,'POS-20261122-0013',6,'2026-11-22 02:01:36','Dispensed via POS Transaction [POS-20261122-0013] (Inpatient Charge).','2026-11-22 02:01:36','2026-11-22 02:01:36'),(31,'MOV-202611-0031',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','POS Dispensing',-1,72,71,'App\\Models\\PharmacyPosTransaction',14,'POS-20261124-0014',6,'2026-11-23 20:55:50','Dispensed via POS Transaction [POS-20261124-0014] (Outpatient Sale).','2026-11-23 20:55:50','2026-11-23 20:55:50'),(32,'MOV-202611-0032',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','POS Dispensing',-1,71,70,'App\\Models\\PharmacyPosTransaction',15,'POS-20261124-0015',6,'2026-11-23 20:56:14','Dispensed via POS Transaction [POS-20261124-0015] (Inpatient Charge).','2026-11-23 20:56:14','2026-11-23 20:56:14'),(33,'MOV-202611-0033',5,5,'MED-005','Cefuroxime 500mg Tablet','CEF-2026-099','POS Dispensing',-1,7,6,'App\\Models\\PharmacyPosTransaction',15,'POS-20261124-0015',6,'2026-11-23 20:56:14','Dispensed via POS Transaction [POS-20261124-0015] (Inpatient Charge).','2026-11-23 20:56:14','2026-11-23 20:56:14'),(34,'MOV-202611-0034',4,4,'MED-004','Alaxan FR Tablet','ALA-2026-008','POS Dispensing',-1,70,69,'App\\Models\\PharmacyPosTransaction',16,'POS-20261124-0016',6,'2026-11-23 20:59:11','Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','2026-11-23 20:59:11','2026-11-23 20:59:11'),(35,'MOV-202611-0035',3,3,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','POS Dispensing',-1,13,12,'App\\Models\\PharmacyPosTransaction',16,'POS-20261124-0016',6,'2026-11-23 20:59:11','Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','2026-11-23 20:59:11','2026-11-23 20:59:11'),(36,'MOV-202611-0036',2,2,'MED-002','Amoxicillin 500mg Capsule','AMOX-2026-042','POS Dispensing',-1,70,69,'App\\Models\\PharmacyPosTransaction',16,'POS-20261124-0016',6,'2026-11-23 20:59:11','Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','2026-11-23 20:59:11','2026-11-23 20:59:11'),(37,'MOV-202611-0037',1,1,'MED-001','Paracetamol 500mg Tablet','PARA-2026-001','POS Dispensing',-1,117,116,'App\\Models\\PharmacyPosTransaction',16,'POS-20261124-0016',6,'2026-11-23 20:59:11','Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','2026-11-23 20:59:11','2026-11-23 20:59:11'),(38,'MOV-202611-0038',7,7,'MED-007','Omeprazole 20mg Capsule','OME-2026-301','POS Dispensing',-1,198,197,'App\\Models\\PharmacyPosTransaction',16,'POS-20261124-0016',6,'2026-11-23 20:59:11','Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','2026-11-23 20:59:11','2026-11-23 20:59:11'),(39,'MOV-202611-0039',8,8,'MED-007B','Losec (Omeprazole 40mg)','LOS-2026-402','POS Dispensing',-1,24,23,'App\\Models\\PharmacyPosTransaction',16,'POS-20261124-0016',6,'2026-11-23 20:59:11','Dispensed via POS Transaction [POS-20261124-0016] (Inpatient Charge).','2026-11-23 20:59:11','2026-11-23 20:59:11'),(40,'MOV-202611-0040',3,3,'MED-003','Solmoux 500mg Capsule','SOL-2026-015','Receiving',50,12,62,'App\\Models\\PharmacyStockAdjustment',26,'ADJ-202611-0026',6,'2026-11-23 21:14:17','Stock updated via Stock Monitoring workspace.','2026-11-23 21:14:17','2026-11-23 21:14:17');
/*!40000 ALTER TABLE `pharmacy_stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_supply_receiving_items`
--

DROP TABLE IF EXISTS `pharmacy_supply_receiving_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_supply_receiving_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_supply_receiving_id` bigint unsigned NOT NULL,
  `pharmacy_order_request_item_id` bigint unsigned DEFAULT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `requested_quantity` int NOT NULL DEFAULT '0',
  `delivered_quantity` int NOT NULL DEFAULT '0',
  `accepted_quantity` int NOT NULL DEFAULT '0',
  `rejected_quantity` int NOT NULL DEFAULT '0',
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `inventory_batch_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pms_rcv_items_rcv_id_idx` (`pharmacy_supply_receiving_id`),
  KEY `pms_rcv_items_req_item_idx` (`pharmacy_order_request_item_id`),
  KEY `pms_rcv_items_prod_id_idx` (`pharmacy_product_id`),
  KEY `pms_rcv_items_batch_id_idx` (`inventory_batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_supply_receiving_items`
--

LOCK TABLES `pharmacy_supply_receiving_items` WRITE;
/*!40000 ALTER TABLE `pharmacy_supply_receiving_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_supply_receiving_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pharmacy_supply_receivings`
--

DROP TABLE IF EXISTS `pharmacy_supply_receivings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_supply_receivings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `receiving_no` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pharmacy_order_request_id` bigint unsigned NOT NULL,
  `supplying_department` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_reference` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `received_date` date NOT NULL,
  `received_by` bigint unsigned NOT NULL,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `status` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Receipt',
  `idempotency_key` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_supply_receivings_receiving_no_unique` (`receiving_no`),
  UNIQUE KEY `pharmacy_supply_receivings_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_supply_receivings_pharmacy_order_request_id_index` (`pharmacy_order_request_id`),
  KEY `pharmacy_supply_receivings_supplying_department_index` (`supplying_department`),
  KEY `pharmacy_supply_receivings_delivery_reference_index` (`delivery_reference`),
  KEY `pharmacy_supply_receivings_received_date_index` (`received_date`),
  KEY `pharmacy_supply_receivings_received_by_index` (`received_by`),
  KEY `pharmacy_supply_receivings_confirmed_by_index` (`confirmed_by`),
  KEY `pharmacy_supply_receivings_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pharmacy_supply_receivings`
--

LOCK TABLES `pharmacy_supply_receivings` WRITE;
/*!40000 ALTER TABLE `pharmacy_supply_receivings` DISABLE KEYS */;
/*!40000 ALTER TABLE `pharmacy_supply_receivings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescription_items`
--

DROP TABLE IF EXISTS `prescription_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prescription_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` bigint unsigned NOT NULL,
  `medication_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dosage` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `route` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `frequency` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Dispensed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prescription_items_prescription_id_foreign` (`prescription_id`),
  KEY `prescription_items_status_index` (`status`),
  CONSTRAINT `prescription_items_prescription_id_foreign` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescription_items`
--

LOCK TABLES `prescription_items` WRITE;
/*!40000 ALTER TABLE `prescription_items` DISABLE KEYS */;
INSERT INTO `prescription_items` VALUES (1,1,'Metformin Hydrochloride','500 mg','Oral','Twice daily with meals','30 days',60,'Take with breakfast and dinner.','Pending','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,1,'Gliclazide','80 mg','Oral','Once daily before breakfast','30 days',30,'Swallow whole with water.','Pending','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,2,'Oral Rehydration Salts (ORS)','1 sachet in 1L water','Oral','After each loose stool','5 days',10,'Dissolve completely in clean drinking water.','Pending','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,2,'Zinc Sulfate','20 mg','Oral','Once daily','10 days',10,'Take after food.','Pending','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,3,'Colchicine','500 mcg','Oral','Three times daily','7 days',21,'Stop if diarrhea occurs.','Dispensed','2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,3,'Febuxostat','40 mg','Oral','Once daily','30 days',30,'Take continuously for uric acid control.','Pending','2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,4,'Omeprazole','20 mg','Oral','Twice daily before meals','14 days',28,'Take 30 mins before morning & evening meals.','Dispensed','2026-10-18 04:40:25','2026-10-18 04:40:25'),(8,4,'Amoxicillin','1000 mg','Oral','Twice daily','14 days',28,'Finish full course of antibiotics.','Dispensed','2026-10-18 04:40:25','2026-10-18 04:40:25'),(9,5,'Mefenamic Acid','500 mg','Oral','Three times daily PRN pain','5 days',15,'Cancelled by doctor.','Pending','2026-10-18 04:40:25','2026-10-18 04:40:25'),(10,6,'Paracetamol','500 mg','Oral','Every 6 hours PRN fever/pain','5 days',20,'Do not exceed 4000mg per 24 hours.','Dispensed','2026-10-18 04:40:25','2026-10-18 04:40:25'),(11,8,'Meffenamic','500mg','Oral','OD','7 days',1,NULL,'Pending','2026-11-12 22:41:21','2026-11-12 22:41:21'),(12,9,'Amoxicillin','500mg','Oral','OD','7 days',14,NULL,'Dispensed','2026-11-21 15:27:23','2026-11-21 15:44:19');
/*!40000 ALTER TABLE `prescription_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescriptions`
--

DROP TABLE IF EXISTS `prescriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prescriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `status` enum('Pending','Dispensed','Cancelled','Rejected','Returned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `diagnosis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prescribed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_notes` text COLLATE utf8mb4_unicode_ci,
  `dispensing_hold` tinyint(1) NOT NULL DEFAULT '0',
  `dispensing_hold_reason` text COLLATE utf8mb4_unicode_ci,
  `dispensing_hold_by` bigint unsigned DEFAULT NULL,
  `dispensing_hold_at` timestamp NULL DEFAULT NULL,
  `clarification_requested` tinyint(1) NOT NULL DEFAULT '0',
  `clarification_reason` text COLLATE utf8mb4_unicode_ci,
  `clarification_requested_by` bigint unsigned DEFAULT NULL,
  `clarification_requested_at` timestamp NULL DEFAULT NULL,
  `clarification_resolved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prescriptions_prescription_no_unique` (`prescription_no`),
  KEY `prescriptions_patient_id_foreign` (`patient_id`),
  KEY `prescriptions_doctor_id_foreign` (`doctor_id`),
  KEY `prescriptions_status_index` (`status`),
  KEY `prescriptions_verified_by_index` (`verified_by`),
  KEY `idx_rx_doctor_status` (`doctor_id`,`status`),
  KEY `fk_rx_dispensing_hold_by` (`dispensing_hold_by`),
  KEY `fk_rx_clarification_req_by` (`clarification_requested_by`),
  CONSTRAINT `fk_rx_clarification_req_by` FOREIGN KEY (`clarification_requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rx_dispensing_hold_by` FOREIGN KEY (`dispensing_hold_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prescriptions_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `prescriptions_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `prescriptions_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescriptions`
--

LOCK TABLES `prescriptions` WRITE;
/*!40000 ALTER TABLE `prescriptions` DISABLE KEYS */;
INSERT INTO `prescriptions` VALUES (1,'RX-2026-0001',4,2,'Pending','Administer with meals. Monitor blood glucose levels daily.','Type 2 Diabetes Mellitus','2026-10-18 04:40:25',6,'2026-11-15 01:07:04',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-11-15 01:07:04'),(2,'RX-2026-0002',5,2,'Pending','Oral rehydration therapy and anti-diarrheal regimen.','Acute Gastroenteritis','2026-10-18 04:40:25',6,'2026-10-18 04:40:25',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'RX-2026-0003',13,2,'Pending','Patient requested 1-week partial supply first.','Acute Gouty Arthritis','2026-10-18 04:40:25',6,'2026-10-18 04:40:25',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,'RX-2026-0004',14,2,'Dispensed','Complete 14-day anti-ulcer triple therapy course.','Chronic Erosive Gastritis','2026-10-18 04:40:25',6,'2026-10-18 04:40:25',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,'RX-2026-0005',18,2,'Cancelled','Discontinued due to patient reported NSAID allergy.','Rotator Cuff Tendinopathy','2026-10-18 04:40:25',NULL,NULL,NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,'RX-2026-0006',21,2,'Dispensed','Symptomatic relief for viral URI symptoms.','Acute Viral URTI','2026-10-18 04:40:25',6,'2026-10-18 04:40:25',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,'RX-2026-0007',22,2,'Pending','Levothyroxine maintenance dose. Take early morning on empty stomach.','Primary Hypothyroidism','2026-10-18 04:40:25',6,'2026-10-18 04:40:25',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(8,'RX-2026-0008',5,2,'Pending',NULL,NULL,'2026-11-12 22:41:21',6,'2026-11-12 22:45:35',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-12 22:41:21','2026-11-12 22:45:35'),(9,'RX-2026-0009',30,2,'Dispensed',NULL,NULL,'2026-11-21 15:27:23',6,'2026-11-21 15:44:19',NULL,0,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-21 15:27:23','2026-11-21 15:44:19');
/*!40000 ALTER TABLE `prescriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `privileged_access_requests`
--

DROP TABLE IF EXISTS `privileged_access_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `privileged_access_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'doctor_provisioning',
  `payload` longtext COLLATE utf8mb4_unicode_ci COMMENT 'JSON, non-secret',
  `status` enum('pending','approved','rejected','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_by` bigint unsigned DEFAULT NULL,
  `requested_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `result_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `privileged_access_requests_status_index` (`status`,`created_at`),
  KEY `par_requested_by_foreign` (`requested_by`),
  KEY `par_decided_by_foreign` (`decided_by`),
  KEY `par_result_user_id_foreign` (`result_user_id`),
  CONSTRAINT `par_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `par_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `par_result_user_id_foreign` FOREIGN KEY (`result_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `privileged_access_requests`
--

LOCK TABLES `privileged_access_requests` WRITE;
/*!40000 ALTER TABLE `privileged_access_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `privileged_access_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `queue_sequences`
--

DROP TABLE IF EXISTS `queue_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `queue_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'diagnostic | treatment',
  `ticket_date` date NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `queue_sequences_type_date_unique` (`queue_type`,`ticket_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `queue_sequences`
--

LOCK TABLES `queue_sequences` WRITE;
/*!40000 ALTER TABLE `queue_sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `queue_sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `queue_tickets`
--

DROP TABLE IF EXISTS `queue_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `queue_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ticket_date` date NOT NULL,
  `sequence` int unsigned NOT NULL,
  `prefix` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Prefix as issued; later prefix changes never rewrite this',
  `ticket_no` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `queue_tickets_type_date_seq_unique` (`queue_type`,`ticket_date`,`sequence`),
  UNIQUE KEY `queue_tickets_date_no_unique` (`ticket_date`,`ticket_no`),
  KEY `queue_tickets_issued_by_foreign` (`issued_by`),
  CONSTRAINT `queue_tickets_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `queue_tickets`
--

LOCK TABLES `queue_tickets` WRITE;
/*!40000 ALTER TABLE `queue_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `queue_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radiology_images`
--

DROP TABLE IF EXISTS `radiology_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `radiology_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `radiology_request_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `uploaded_by` bigint unsigned NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `radiology_images_radiology_request_id_foreign` (`radiology_request_id`),
  KEY `radiology_images_uploaded_by_index` (`uploaded_by`),
  CONSTRAINT `radiology_images_radiology_request_id_foreign` FOREIGN KEY (`radiology_request_id`) REFERENCES `radiology_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `radiology_images_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radiology_images`
--

LOCK TABLES `radiology_images` WRITE;
/*!40000 ALTER TABLE `radiology_images` DISABLE KEYS */;
INSERT INTO `radiology_images` VALUES (1,3,'/storage/radiology/femur_rad_0003_ap.dcm','femur_rad_0003_ap.dcm','DICOM',15420100,4,'2026-10-18 04:40:25','AP view right femur demonstrating mid-shaft transverse fracture.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,4,'/storage/radiology/abd_us_0004_gb.jpg','abd_us_0004_gb.jpg','JPEG',2450100,4,'2026-10-18 04:40:25','Sonogram showing distended gallbladder with 1.2cm cholelithiasis.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,6,'/storage/radiology/mri_brain_0006_dwi.dcm','mri_brain_0006_dwi.dcm','DICOM',48200100,4,'2026-10-18 04:40:25','DWI sequence showing hyperintensity in left MCA territory.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,10,'radiology/10/xR0IthqcHg248Yi35SsxUCrWxy5i8bScHxeH1eyq.jpg','chest.jpg','jpg',20379,4,'2026-11-12 19:40:46','done','2026-11-12 19:40:46','2026-11-12 19:40:46'),(5,10,'radiology/10/Ex6WrUGFTGveae2Uf9Wtsc9RbY5kzIrhJ71Bhccy.pdf','IM41002-MAKEUP-QUIZZES.pdf','pdf',81938,4,'2026-11-12 19:40:46','done','2026-11-12 19:40:46','2026-11-12 19:40:46'),(6,11,'radiology/11/DL0mpiM3qT0dF3UhCZDQORWiO3ahA0yAVBDQuyKF.jpg','chest.jpg','jpg',20379,4,'2026-11-12 20:05:18',NULL,'2026-11-12 20:05:18','2026-11-12 20:05:18'),(7,11,'radiology/11/zEWxmnngpfkn7jlSW87baZ4x1snH0ALXdxlgKt7b.pdf','IM41002-MAKEUP-QUIZZES.pdf','pdf',81938,4,'2026-11-12 20:05:18',NULL,'2026-11-12 20:05:18','2026-11-12 20:05:18');
/*!40000 ALTER TABLE `radiology_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radiology_reports`
--

DROP TABLE IF EXISTS `radiology_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `radiology_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `radiology_request_id` bigint unsigned NOT NULL,
  `radiologist_id` bigint unsigned NOT NULL,
  `findings` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `impression` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `recommendations` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Draft','Approved','Released') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `approved_by` bigint unsigned DEFAULT NULL,
  `released_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `radiology_reports_radiology_request_id_unique` (`radiology_request_id`),
  KEY `radiology_reports_radiologist_id_index` (`radiologist_id`),
  KEY `radiology_reports_approved_by_index` (`approved_by`),
  KEY `radiology_reports_released_by_index` (`released_by`),
  CONSTRAINT `radiology_reports_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `radiology_reports_radiologist_id_foreign` FOREIGN KEY (`radiologist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `radiology_reports_radiology_request_id_foreign` FOREIGN KEY (`radiology_request_id`) REFERENCES `radiology_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `radiology_reports_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radiology_reports`
--

LOCK TABLES `radiology_reports` WRITE;
/*!40000 ALTER TABLE `radiology_reports` DISABLE KEYS */;
INSERT INTO `radiology_reports` VALUES (1,3,5,'Complete transverse fracture of the mid-diaphysis of the right femur with 1.5 cm apex-anterior angulation and lateral displacement.','Complete transverse fracture mid-shaft right femur.','Immediate orthopedic surgery consultation for open reduction and internal fixation (ORIF).','Draft',NULL,NULL,NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,4,5,'Distended gallbladder with diffusely thickened gallbladder wall measuring 4.5 mm. Multiple hyperechoic foci with acoustic shadowing noted within the gallbladder lumen, largest measuring 1.2 cm.','Acute Calculous Cholecystitis with Cholelithiasis.','Surgical evaluation for laparoscopic cholecystectomy recommended.','Approved',5,NULL,'2026-10-18 04:40:25',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,6,5,'Diffusion-weighted imaging (DWI) demonstrates marked hyperintensity in the left insular cortex and frontal subcortical white matter with corresponding hypointensity on ADC map.','Acute Ischemic Infarct, Left Middle Cerebral Artery (MCA) territory.','Correlate with neurology clinical exam; serial neuro imaging as indicated.','Released',5,5,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,7,5,'Gallbladder wall thickening','Acute Cholecystitis',NULL,'Approved',NULL,NULL,'2026-11-02 22:23:01',NULL,'2026-11-02 22:23:01','2026-11-02 22:23:01'),(5,10,5,'Normal Normal n','Normal','NA','Draft',NULL,NULL,NULL,NULL,'2026-11-12 19:43:17','2026-11-12 20:04:08'),(6,11,5,'normal result','normal','na','Released',5,5,'2026-11-12 20:09:26','2026-11-12 20:09:29','2026-11-12 20:06:35','2026-11-12 20:09:29');
/*!40000 ALTER TABLE `radiology_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radiology_requests`
--

DROP TABLE IF EXISTS `radiology_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `radiology_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `modality` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_part` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clinical_information` text COLLATE utf8mb4_unicode_ci,
  `priority` enum('Routine','Urgent','STAT') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Routine',
  `status` enum('Pending','Scheduled','In Progress','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `scheduled_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `radiology_requests_request_no_unique` (`request_no`),
  KEY `radiology_requests_patient_id_foreign` (`patient_id`),
  KEY `radiology_requests_doctor_id_foreign` (`doctor_id`),
  KEY `radiology_requests_status_index` (`status`),
  KEY `idx_rad_req_doctor_status` (`doctor_id`,`status`),
  CONSTRAINT `radiology_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `radiology_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radiology_requests`
--

LOCK TABLES `radiology_requests` WRITE;
/*!40000 ALTER TABLE `radiology_requests` DISABLE KEYS */;
INSERT INTO `radiology_requests` VALUES (1,'RAD-2026-0001',2,2,'X-Ray','Chest AP/Lateral','Routine pre-employment baseline chest radiograph.','Routine','Pending','2026-10-18 04:40:25',NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,'RAD-2026-0002',6,2,'Ultrasound','Echocardiogram (2D Echo with Doppler)','Evaluate ejection fraction and cardiac wall motion in CHF patient.','Urgent','Scheduled','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'RAD-2026-0003',8,2,'X-Ray','Right Femur AP/Lateral','Post-trauma evaluation for femur fracture angulation and displacement.','STAT','In Progress','2026-10-18 04:40:25','2026-10-18 04:40:25',NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,'RAD-2026-0004',10,2,'Ultrasound','Whole Abdomen','Evaluate gall bladder wall thickening and gallstones (Acute Cholecystitis).','Urgent','Completed','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,'RAD-2026-0005',11,2,'CT Scan','Chest High Resolution','Patient symptom improved; request cancelled by physician.','Routine','Cancelled','2026-10-18 04:40:25',NULL,NULL,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,'RAD-2026-0006',19,2,'MRI','Brain plain & contrast','Evaluate middle cerebral artery acute ischemic stroke infarct extent.','STAT','Completed','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(7,'RAD-URG-6ae97dc500c58',1,1,'Ultrasound','Gallbladder',NULL,'Urgent','Completed','2026-11-02 22:23:01',NULL,NULL,'2026-11-02 22:23:01','2026-11-02 22:23:01'),(8,'RR-2026-0008',13,2,'CT Scan','chest','asap','Urgent','Pending','2026-11-12 19:32:00',NULL,NULL,'2026-11-12 19:32:00','2026-11-12 19:32:00'),(9,'RR-2026-0009',10,2,'X-Ray','chest','na','Urgent','Scheduled','2026-11-12 19:37:07','2026-11-12 19:37:24',NULL,'2026-11-12 19:37:07','2026-11-12 19:37:24'),(10,'RR-2026-0010',5,2,'X-Ray','chest','asap','STAT','Completed','2026-11-12 19:39:41','2026-11-12 19:39:57','2026-11-12 19:40:46','2026-11-12 19:39:41','2026-11-12 19:40:46'),(11,'RR-2026-0011',5,2,'X-Ray','chest','asap','STAT','Completed','2026-11-12 20:04:42','2026-11-12 20:04:52','2026-11-12 20:05:18','2026-11-12 20:04:42','2026-11-12 20:05:18');
/*!40000 ALTER TABLE `radiology_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_user`
--

DROP TABLE IF EXISTS `role_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_user` (
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `role_user_role_id_foreign` (`role_id`),
  CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_user`
--

LOCK TABLES `role_user` WRITE;
/*!40000 ALTER TABLE `role_user` DISABLE KEYS */;
INSERT INTO `role_user` VALUES (1,1),(2,2),(10,2),(12,2),(3,3),(4,4),(5,5),(6,6),(7,7),(8,8),(9,10);
/*!40000 ALTER TABLE `role_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dashboard_route` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Named route to redirect after login',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'System Administrator','admin','admin.dashboard','Full access to all modules and system settings','2026-10-18 04:40:08','2026-10-18 04:40:08'),(2,'Doctor','doctor','doctor.dashboard','Order tests, prescriptions, surgeries, and diet requests','2026-10-18 04:40:08','2026-10-18 04:40:08'),(3,'Medical Technologist','med-tech','lab.dashboard','Receive and process laboratory requests, encode results','2026-10-18 04:40:08','2026-10-18 04:40:08'),(4,'Radiologic Technologist','rad-tech','radiology.dashboard','Perform imaging procedures and upload images','2026-10-18 04:40:08','2026-10-18 04:40:08'),(5,'Radiologist','radiologist','radiology.dashboard','Interpret imaging results and approve radiology reports','2026-10-18 04:40:08','2026-10-18 04:40:08'),(6,'Pharmacist','pharmacist','pharmacy.dashboard','Verify and dispense prescriptions','2026-10-18 04:40:08','2026-10-18 04:40:08'),(7,'Dietitian / Nutritionist','dietitian','diet.dashboard','Create and manage therapeutic diet plans','2026-10-18 04:40:08','2026-10-18 04:40:08'),(8,'OR Coordinator','or-coordinator','surgery.dashboard','Manage surgery requests, schedule operations, assign operating rooms, and coordinate OR readiness','2026-11-05 23:13:36','2026-11-05 23:13:36'),(9,'Patient','patient','patient.dashboard',NULL,'2026-10-18 04:40:44','2026-10-18 04:40:44'),(10,'Super Administrator','super_admin','super-admin.dashboard','Master system authority: governance, security, catalogs. No automatic clinical or patient-data access.','2026-10-18 04:41:01','2026-10-18 04:41:01'),(11,'OR Staff','or-staff','surgery.dashboard','View assigned surgery schedules, update operating-room preparation/readiness, and record authorized operational updates','2026-11-05 23:13:36','2026-11-05 23:13:36');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `setting_histories`
--

DROP TABLE IF EXISTS `setting_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `setting_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_value` longtext COLLATE utf8mb4_unicode_ci,
  `new_value` longtext COLLATE utf8mb4_unicode_ci,
  `changed_by` bigint unsigned DEFAULT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `setting_histories_key_index` (`setting_key`,`created_at`),
  KEY `setting_histories_changed_by_index` (`changed_by`),
  CONSTRAINT `setting_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `setting_histories`
--

LOCK TABLES `setting_histories` WRITE;
/*!40000 ALTER TABLE `setting_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `setting_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surgery_requests`
--

DROP TABLE IF EXISTS `surgery_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surgery_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `procedure_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diagnosis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `urgency` enum('Elective','Urgent','Emergency') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Elective',
  `status` enum('Pending','Scheduled','In Progress','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `anesthesia_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estimated_duration` int DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surgery_requests_request_no_unique` (`request_no`),
  KEY `surgery_requests_patient_id_foreign` (`patient_id`),
  KEY `surgery_requests_doctor_id_foreign` (`doctor_id`),
  KEY `surgery_requests_status_index` (`status`),
  KEY `idx_surg_req_doctor_status` (`doctor_id`,`status`),
  CONSTRAINT `surgery_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `surgery_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surgery_requests`
--

LOCK TABLES `surgery_requests` WRITE;
/*!40000 ALTER TABLE `surgery_requests` DISABLE KEYS */;
INSERT INTO `surgery_requests` VALUES (1,'SURG-2026-0001',1,2,'Laparoscopic Appendectomy','Acute Appendicitis','Emergency','Pending','NPO status started. Prepare OR for acute appendectomy.','General Anesthesia',90,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,'SURG-2026-0002',8,2,'Open Reduction Internal Fixation (ORIF) Right Femur','Closed Fracture Right Femur','Urgent','Scheduled','Crossmatched 2 units PRBC. Femoral nerve block planned.','General with Epidural',180,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'SURG-2026-0003',12,2,'Laparoscopic Inguinal Hernioplasty','Right Inguinal Hernia','Elective','In Progress','Patient currently in OR Room 1. Mesh repair in progress.','Spinal Anesthesia',120,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,'SURG-2026-0004',17,2,'Laparoscopic Ovarian Cystectomy','Right Ovarian Cyst','Elective','Completed','Successfully excised 4cm benign right ovarian cyst. Minimal blood loss.','General Anesthesia',100,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,'SURG-2026-0005',21,2,'Excision of Lipoma Back','Benign Lipoma','Elective','Cancelled','Cancelled due to active URTI symptoms; rescheduled after recovery.','Local Anesthesia',45,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25'),(6,'SURG-2026-0006',26,2,'Emergency Cystoscopy & Debridement','Complicated Urosepsis','Emergency','Scheduled','Postponed until hemodynamic stability achieved in ICU.','General Anesthesia',60,'2026-10-18 04:40:25','2026-10-18 04:40:25','2026-10-18 04:40:25');
/*!40000 ALTER TABLE `surgery_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surgery_schedules`
--

DROP TABLE IF EXISTS `surgery_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surgery_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `surgery_request_id` bigint unsigned NOT NULL,
  `operating_room_id` bigint unsigned NOT NULL,
  `surgical_team_id` bigint unsigned DEFAULT NULL,
  `scheduled_by` bigint unsigned NOT NULL,
  `scheduled_at` timestamp NOT NULL,
  `duration_minutes` int NOT NULL DEFAULT '60',
  `status` enum('Scheduled','In Progress','Completed','Cancelled','Postponed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Scheduled',
  `actual_start` timestamp NULL DEFAULT NULL,
  `actual_end` timestamp NULL DEFAULT NULL,
  `previous_readiness_status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `readiness_status` enum('Pending Prep','Preparing','Ready') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Prep',
  `readiness_notes` text COLLATE utf8mb4_unicode_ci,
  `readiness_updated_by` bigint unsigned DEFAULT NULL,
  `readiness_updated_at` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `surgery_schedules_surgery_request_id_foreign` (`surgery_request_id`),
  KEY `surgery_schedules_operating_room_id_foreign` (`operating_room_id`),
  KEY `surgery_schedules_surgical_team_id_foreign` (`surgical_team_id`),
  KEY `surgery_schedules_scheduled_by_index` (`scheduled_by`),
  KEY `surgery_schedules_status_index` (`status`),
  KEY `idx_surg_sched_at_status` (`scheduled_at`,`status`),
  CONSTRAINT `surgery_schedules_operating_room_id_foreign` FOREIGN KEY (`operating_room_id`) REFERENCES `operating_rooms` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `surgery_schedules_scheduled_by_foreign` FOREIGN KEY (`scheduled_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `surgery_schedules_surgery_request_id_foreign` FOREIGN KEY (`surgery_request_id`) REFERENCES `surgery_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `surgery_schedules_surgical_team_id_foreign` FOREIGN KEY (`surgical_team_id`) REFERENCES `surgical_teams` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surgery_schedules`
--

LOCK TABLES `surgery_schedules` WRITE;
/*!40000 ALTER TABLE `surgery_schedules` DISABLE KEYS */;
INSERT INTO `surgery_schedules` VALUES (1,2,1,2,8,'2026-10-19 04:40:25',180,'Scheduled',NULL,NULL,NULL,'Pending Prep',NULL,NULL,NULL,'OR Room 1 reserved 08:00 AM tomorrow.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,3,1,1,8,'2026-10-18 04:40:25',120,'In Progress',NULL,NULL,NULL,'Pending Prep',NULL,NULL,NULL,'Surgical incision made at 10:15 AM.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,4,1,3,8,'2026-10-17 04:40:25',100,'Completed',NULL,NULL,NULL,'Pending Prep',NULL,NULL,NULL,'Procedure uncomplicated. Patient transferred to PACU in stable condition.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(4,5,3,1,8,'2026-10-20 04:40:25',45,'Cancelled',NULL,NULL,NULL,'Pending Prep',NULL,NULL,NULL,'Slot released back to OR pool.','2026-10-18 04:40:25','2026-10-18 04:40:25'),(5,6,2,1,8,'2026-10-18 10:40:25',60,'Postponed',NULL,NULL,NULL,'Pending Prep',NULL,NULL,NULL,'Postponed pending ICU clearance for blood pressure stabilization.','2026-10-18 04:40:25','2026-10-18 04:40:25');
/*!40000 ALTER TABLE `surgery_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surgical_team_members`
--

DROP TABLE IF EXISTS `surgical_team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surgical_team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `surgical_team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `role_in_team` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surgical_team_members_team_user_unique` (`surgical_team_id`,`user_id`),
  KEY `surgical_team_members_user_id_foreign` (`user_id`),
  CONSTRAINT `surgical_team_members_surgical_team_id_foreign` FOREIGN KEY (`surgical_team_id`) REFERENCES `surgical_teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `surgical_team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surgical_team_members`
--

LOCK TABLES `surgical_team_members` WRITE;
/*!40000 ALTER TABLE `surgical_team_members` DISABLE KEYS */;
INSERT INTO `surgical_team_members` VALUES (1,1,2,'Primary Lead Surgeon','2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,1,8,'OR Nurse Coordinator','2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,2,2,'Primary Orthopedic Surgeon','2026-10-18 04:40:25','2026-10-18 04:40:25');
/*!40000 ALTER TABLE `surgical_team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surgical_teams`
--

DROP TABLE IF EXISTS `surgical_teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surgical_teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `surgeon_id` bigint unsigned NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `surgical_teams_surgeon_id_index` (`surgeon_id`),
  CONSTRAINT `surgical_teams_surgeon_id_foreign` FOREIGN KEY (`surgeon_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surgical_teams`
--

LOCK TABLES `surgical_teams` WRITE;
/*!40000 ALTER TABLE `surgical_teams` DISABLE KEYS */;
INSERT INTO `surgical_teams` VALUES (1,'General Surgery Team Alpha',2,'Lead Surgeon: Dr. Juan Dela Cruz (General & Laparoscopic)',1,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(2,'Orthopedic Surgery Team',2,'Specialized in trauma & joint reconstruction',1,'2026-10-18 04:40:25','2026-10-18 04:40:25'),(3,'OB-GYN Surgical Team',2,'Specialized in gynecologic laparoscopy & cesarean section',1,'2026-10-18 04:40:25','2026-10-18 04:40:25');
/*!40000 ALTER TABLE `surgical_teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'super_admin | admin',
  `value` longtext COLLATE utf8mb4_unicode_ci COMMENT 'JSON-encoded typed value. Never a secret.',
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`setting_key`),
  KEY `system_settings_updated_by_index` (`updated_by`),
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `patient_id` bigint unsigned DEFAULT NULL COMMENT 'Optional link to patient profile for Patient Portal users',
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_token` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_session_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `failed_attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `locked_at` timestamp NULL DEFAULT NULL,
  `lockout_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_employee_id_unique` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','EMP-0001','Administration',NULL,'09000000001',NULL,1,'kirito.zoldyck75@gmail.com',NULL,'$2y$12$/AhJtJdY/RR6gPfx91emgeY3sjxR/QVHUV9oyY1FccW8Be5mBZtaC','YFwQ9roCA2RRhBaaSpgTcm0epNElF39TPP6UDt14ToFpQZnps8zM8vbph7xb',NULL,NULL,'2026-11-30 16:16:48',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-30 16:17:04',NULL),(2,'Dr. Juan Dela Cruz','EMP-0002','Internal Medicine',NULL,'09000000002',NULL,1,'heike.hugo101@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,NULL,NULL,'2026-11-28 17:55:55',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-28 17:56:15',NULL),(3,'Maria Santos','EMP-0003','Laboratory',NULL,'09000000003',NULL,1,'medtech@dtcs.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,'eyJpdiI6IjNiWXhBZ2NsMVA0TlBXRjZKZmJxWWc9PSIsInZhbHVlIjoidDVJV2ZGeWFkZFdpQzY2Vk8ybEkvZlFzWmJGbE9rZXNhRGRBTGNZb1k2UEVMNHZDMVpIZWpJTldLVkg0Z3Uwc2VzaDRrdVlYeFkraU5HQ1lXNDQ3VXVkMXZkeXJoY0NhOHhVQXE3d2s2c2c9IiwibWFjIjoiOTdjMGZjNzQ4Mjk5Nzg3YWJjMGQ0NzE2ZDY3ZmRhZjUyZDJjODcwOWU1YmNmOWJhOWI3N2FmOGFmN2Y3ZWJiYyIsInRhZyI6IiJ9','i5XJdMm7N44MQirdad174KDgbcvpHGYqfHeZHRsZ','2026-11-30 06:07:27',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-30 06:07:27',NULL),(4,'Jose Reyes','EMP-0004','Radiology',NULL,'09000000004',NULL,1,'l7489624@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,NULL,NULL,'2026-11-12 20:10:21',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-12 20:10:27',NULL),(5,'Dr. Ana Lim','EMP-0005','Radiology',NULL,'09000000005',NULL,1,'l9756381@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,NULL,NULL,'2026-11-17 20:12:45',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-17 20:13:02',NULL),(6,'Pedro Garcia','EMP-0006','Pharmacy',NULL,'09000000006',NULL,1,'pharma@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,NULL,NULL,'2026-11-30 00:08:00',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-30 00:08:04',NULL),(7,'Rosa Mendoza','EMP-0007','Nutrition & Dietetics',NULL,'09000000007',NULL,1,'l50588668@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,NULL,NULL,'2026-11-12 22:02:34',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-12 22:02:36',NULL),(8,'Carlos Torres','EMP-0008','Operating Room',NULL,'09000000008',NULL,1,'orcoord@dtcs.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,NULL,NULL,'2026-11-05 23:45:53',0,NULL,NULL,'2026-10-18 04:40:08','2026-11-05 23:45:53',NULL),(9,'Super Admin',NULL,NULL,NULL,NULL,NULL,1,'ljhon2x@gmail.com','2026-10-17 20:49:19','$2y$12$C3zfGryhLk/pXDuLdNr4WOOTX3LOmFc93ygCzpGOxNrDPKCNEomd.',NULL,'eyJpdiI6Ikx4eUhuYVZBRDV0SERXT1VxRUZDNFE9PSIsInZhbHVlIjoicm9leGsrTXBOSmdHZW9sckZ2ZjlRWlp6YVB3R0djeHJXTGRIRXBrMUxaVkdCQWZHVmp1cHErckhYVkFnN1JxRjdmVUZWWnVzNXpuYktKNDJrdHN3Vm1zTjhPZlNSRVhubUViNkJOcEFRbDQ9IiwibWFjIjoiNWExNGVhMzUyNGNiZjZiYzQyYmEzZTNmNmIyOThjYWY0ZmRlYjU4MDEyODJkNDIzNzc2N2YwMWVlNzMxN2IyNSIsInRhZyI6IiJ9','0NsdqIK2leqCQy9caeIVTFoi0jBarrOa78VbR1E5','2026-11-12 23:23:50',0,NULL,NULL,'2026-10-17 20:49:19','2026-11-12 23:23:50',NULL),(10,'Dr. Test','EMP-999','Internal Medicine',NULL,NULL,NULL,1,'doc_6ae97d644bac8@test.com',NULL,'$2y$12$vHTi0VJHRjqaf90BZxwsb.eXrOUcw7fRoNRoDbxf7kg79Oz4jkSZG',NULL,NULL,NULL,NULL,0,NULL,NULL,'2026-11-02 22:21:24','2026-11-02 22:21:24',NULL),(12,'Dr. Test','EMP-63226','Internal Medicine',NULL,NULL,NULL,1,'doc_6ae97d9df2002@test.com',NULL,'$2y$12$xeAZBg4Bptr9gAvGazJ3guNErZtANmqidFMeU6rzgfQ6MqKSCRis6',NULL,NULL,NULL,NULL,0,NULL,NULL,'2026-11-02 22:22:22','2026-11-02 22:22:22',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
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

-- Dump completed on 2026-12-01  8:36:33

-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.0.45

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
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `actor_label` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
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
-- Table structure for table `directions`
--

DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `placeholder_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_name_unique` (`name`),
  UNIQUE KEY `directions_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `directions`
--

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (1,'Уборка парков и скверов','parks','Очищаем зелёные зоны от мусора, листвы и сухих веток.','/assets/images/event-park.jpg','2026-12-06 08:40:58','2026-12-06 08:40:58'),(2,'Очистка берегов водоёмов','rivers','Собираем пластик и бытовые отходы на берегах рек и озёр.','/assets/images/event-river.jpg','2026-12-06 08:40:58','2026-12-06 08:40:58'),(3,'Уборка городских улиц','streets','Приводим в порядок дворы, улицы и общественные пространства.','/assets/images/event-street.jpg','2026-12-06 08:40:58','2026-12-06 08:40:58'),(4,'Озеленение территорий','greening','Высаживаем деревья, кустарники и цветы, ухаживаем за посадками.','/assets/images/event-greening.jpg','2026-12-06 08:40:58','2026-12-06 08:40:58');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registration_members`
--

DROP TABLE IF EXISTS `event_registration_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registration_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  `marked_at` timestamp NULL DEFAULT NULL,
  `marked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reg_member_unique` (`event_registration_id`,`user_id`),
  KEY `event_registration_members_marked_by_foreign` (`marked_by`),
  KEY `event_registration_members_user_id_attended_index` (`user_id`,`attended`),
  CONSTRAINT `event_registration_members_event_registration_id_foreign` FOREIGN KEY (`event_registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `event_registration_members_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_registration_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registration_members`
--

LOCK TABLES `event_registration_members` WRITE;
/*!40000 ALTER TABLE `event_registration_members` DISABLE KEYS */;
INSERT INTO `event_registration_members` VALUES (1,1,3,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(2,1,4,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(3,1,5,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(4,1,6,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(5,1,7,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(6,2,8,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(7,2,9,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(8,2,10,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(9,2,11,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(10,2,12,NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(11,2,13,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(12,2,14,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(13,3,15,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(14,3,16,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(15,3,17,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(16,3,18,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(17,3,19,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(18,3,20,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(19,3,21,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(20,3,22,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(21,4,15,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(22,4,16,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(23,4,17,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(24,4,18,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(25,4,19,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(26,4,20,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(27,4,21,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(28,4,22,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(29,6,23,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(30,6,24,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(31,6,25,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(32,7,26,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(33,7,27,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(34,8,3,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(35,8,4,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(36,8,5,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(37,8,6,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(38,9,15,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(39,9,16,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(40,9,17,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(41,9,18,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(42,9,19,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(43,9,20,1,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(44,9,21,0,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(45,9,22,0,'2026-11-16 05:00:00',1,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(46,10,8,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(47,10,9,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(48,10,10,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(49,10,11,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(50,10,12,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(51,10,13,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(52,10,14,NULL,NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01');
/*!40000 ALTER TABLE `event_registration_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `team_size` int unsigned NOT NULL DEFAULT '0',
  `exclusion_reason` text COLLATE utf8mb4_unicode_ci,
  `waitlisted_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_pair` varchar(64) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when (`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')) then concat(`event_id`,_utf8mb4':',`team_id`) else NULL end)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event_registrations_active` (`active_pair`),
  KEY `event_registrations_event_id_status_waitlisted_at_index` (`event_id`,`status`,`waitlisted_at`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `status`, `team_size`, `exclusion_reason`, `waitlisted_at`, `confirmed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES (1,1,1,'confirmed',5,NULL,NULL,'2026-12-03 02:00:00',NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(2,1,2,'confirmed',7,NULL,NULL,'2026-12-04 04:00:00',NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(3,2,3,'confirmed',8,NULL,NULL,'2026-12-03 05:00:00',NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(4,3,3,'confirmed',8,NULL,NULL,'2026-12-04 00:00:00',NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(5,3,1,'waitlisted',5,NULL,'2026-12-05 01:00:00',NULL,NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(6,4,4,'confirmed',3,NULL,NULL,'2026-11-30 02:00:00',NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(7,4,5,'confirmed',2,NULL,NULL,'2026-12-01 06:00:00',NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(8,5,1,'confirmed',4,NULL,NULL,'2026-11-08 00:00:00',NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(9,5,3,'confirmed',8,NULL,NULL,'2026-11-09 01:00:00',NULL,'2026-12-06 08:41:01','2026-12-06 08:41:01'),(10,6,2,'cancelled_by_event',7,NULL,NULL,NULL,'2026-12-02 00:00:00','2026-12-06 08:41:01','2026-12-06 08:41:01');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_histories`
--

DROP TABLE IF EXISTS `event_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `from_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_histories_changed_by_foreign` (`changed_by`),
  KEY `event_status_histories_event_id_created_at_index` (`event_id`,`created_at`),
  CONSTRAINT `event_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_status_histories_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_histories`
--

LOCK TABLES `event_status_histories` WRITE;
/*!40000 ALTER TABLE `event_status_histories` DISABLE KEYS */;
INSERT INTO `event_status_histories` VALUES (1,4,'draft','registration_open',1,NULL,'2026-11-25 23:00:00'),(2,4,'registration_open','registration_closed',1,NULL,'2026-12-05 13:59:00'),(3,5,'draft','registration_open',1,NULL,'2026-10-31 23:00:00'),(4,5,'registration_open','registration_closed',1,NULL,'2026-11-14 13:59:00'),(5,5,'registration_closed','completed',1,NULL,'2026-11-16 04:00:00'),(6,6,'draft','registration_open',1,NULL,'2026-11-25 23:00:00'),(7,6,'registration_open','cancelled',1,'Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-04 00:00:00');
/*!40000 ALTER TABLE `event_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `registration_starts_at` timestamp NOT NULL,
  `registration_ends_at` timestamp NOT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `image_thumb` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_full` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_direction_id_foreign` (`direction_id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_title_index` (`title`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_registration_ends_at_index` (`registration_ends_at`),
  KEY `events_status_index` (`status`),
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_events_dates` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `chk_events_max_participants` CHECK ((`max_participants` > 0)),
  CONSTRAINT `chk_events_reg_before_start` CHECK ((`registration_ends_at` <= `starts_at`)),
  CONSTRAINT `chk_events_reg_dates` CHECK ((`registration_ends_at` >= `registration_starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'Субботник в Центральном парке',1,'Весенняя уборка аллей и газонов Центрального парка. Соберём мусор, сухие ветки и приведём в порядок зоны отдыха. Инвентарь, перчатки и мешки предоставляются на месте.','2026-12-13 00:00:00','2026-12-13 04:00:00','Центральный парк, Астана',20,'2026-11-30 14:00:00','2026-12-11 13:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(2,'Очистка берега реки Есиль',2,'Очищаем береговую линию реки Есиль от пластика и бытовых отходов. Собранный пластик будет отсортирован и отправлен на переработку.','2026-12-13 03:00:00','2026-12-13 07:00:00','Набережная реки Есиль, Астана',15,'2026-11-30 14:00:00','2026-12-12 13:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(3,'Чистые улицы Старого города',3,'Уборка тротуаров, дворов и остановочных павильонов в историческом центре города. Приглашаем команды с опытом раздельного сбора отходов.','2026-12-17 23:00:00','2026-12-18 02:00:00','Старый город, ул. Кенесары, Астана',10,'2026-12-02 14:00:00','2026-12-16 13:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(4,'Высадка деревьев в сквере Победы',4,'Высаживаем молодые саженцы берёзы и клёна, обустраиваем приствольные лунки и поливаем растения. Саженцы и лопаты предоставляет EcoCity.','2026-12-08 00:00:00','2026-12-08 05:00:00','Сквер Победы, Астана',30,'2026-11-25 14:00:00','2026-12-05 13:59:00','registration_closed',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(5,'Весенняя уборка набережной',2,'Завершённая акция по очистке прибрежной зоны после схода снега. Волонтёры собрали более двух тонн раздельного мусора.','2026-11-16 00:00:00','2026-11-16 03:00:00','Правый берег набережной, Астана',25,'2026-10-31 14:00:00','2026-11-14 13:59:00','completed',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(6,'Эко-марафон',3,'Городской марафон чистоты по центральным проспектам с мастер-классом по сортировке отходов для жителей.','2026-12-20 22:00:00','2026-12-21 02:00:00','Проспект Мангилик Ел, Астана',50,'2026-11-25 14:00:00','2026-12-16 13:59:00','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(7,'Озеленение школьного двора',4,'Совместная акция со школьниками и родителями по высадке кустарников и оформлению клумб на территории школы.','2027-01-05 00:00:00','2027-01-05 03:00:00','Школа-лицей №1, Астана',20,'2026-12-10 14:00:00','2026-12-31 13:59:00','draft',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(8,'Уборка лесопарка',1,'Экологический выезд в городской лесопарк для очистки тропинок и полян от бытового мусора и сухостоя.','2026-12-31 00:00:00','2026-12-31 04:00:00','Зелёный пояс, лесопарковая зона, Астана',40,'2026-12-07 14:00:00','2026-12-26 13:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-06 08:41:00','2026-12-06 08:41:00');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_directions_table',1),(5,'2026_01_01_000002_create_teams_and_membership_tables',1),(6,'2026_01_01_000003_create_volunteer_applications_table',1),(7,'2026_01_01_000004_create_events_and_registrations_tables',1),(8,'2026_01_01_000005_create_notifications_and_audit_logs_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('9af6f131-87a6-4749-b356-3d2146a99b29','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"\\u0420\\u0435\\u0433\\u0438\\u0441\\u0442\\u0440\\u0430\\u0446\\u0438\\u044f \\u043f\\u043e\\u0434\\u0442\\u0432\\u0435\\u0440\\u0436\\u0434\\u0435\\u043d\\u0430\",\"message\":\"\\u0420\\u0435\\u0433\\u0438\\u0441\\u0442\\u0440\\u0430\\u0446\\u0438\\u044f \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u044b \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043d\\u0430 \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u0435 \\u00ab\\u0421\\u0443\\u0431\\u0431\\u043e\\u0442\\u043d\\u0438\\u043a \\u0432 \\u0426\\u0435\\u043d\\u0442\\u0440\\u0430\\u043b\\u044c\\u043d\\u043e\\u043c \\u043f\\u0430\\u0440\\u043a\\u0435\\u00bb \\u043f\\u043e\\u0434\\u0442\\u0432\\u0435\\u0440\\u0436\\u0434\\u0435\\u043d\\u0430.\",\"url\":\"\\/events\\/1\",\"category\":\"registrations\"}',NULL,'2026-12-06 08:41:02','2026-12-06 08:41:02'),('a8637a56-4832-4e0b-ad98-2596b68a539c','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"\\u041a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0430 \\u0432 \\u043b\\u0438\\u0441\\u0442\\u0435 \\u043e\\u0436\\u0438\\u0434\\u0430\\u043d\\u0438\\u044f\",\"message\":\"\\u041a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0430 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043f\\u043e\\u0441\\u0442\\u0430\\u0432\\u043b\\u0435\\u043d\\u0430 \\u0432 \\u043b\\u0438\\u0441\\u0442 \\u043e\\u0436\\u0438\\u0434\\u0430\\u043d\\u0438\\u044f \\u043d\\u0430 \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u0435 \\u00ab\\u0427\\u0438\\u0441\\u0442\\u044b\\u0435 \\u0443\\u043b\\u0438\\u0446\\u044b \\u0421\\u0442\\u0430\\u0440\\u043e\\u0433\\u043e \\u0433\\u043e\\u0440\\u043e\\u0434\\u0430\\u00bb.\",\"url\":\"\\/events\\/3\",\"category\":\"waitlist\"}',NULL,'2026-12-06 08:41:02','2026-12-06 08:41:02'),('e42b9d20-ea71-44e9-8eb2-f8556fe30983','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"\\u041d\\u043e\\u0432\\u0430\\u044f \\u0437\\u0430\\u044f\\u0432\\u043a\\u0430 \\u043d\\u0430 \\u0432\\u0441\\u0442\\u0443\\u043f\\u043b\\u0435\\u043d\\u0438\\u0435\",\"message\":\"\\u041f\\u043e\\u043b\\u044c\\u0437\\u043e\\u0432\\u0430\\u0442\\u0435\\u043b\\u044c \\u041d\\u0438\\u043a\\u0438\\u0442\\u0430 \\u041c\\u043e\\u0440\\u043e\\u0437\\u043e\\u0432 \\u043f\\u043e\\u0434\\u0430\\u043b \\u0437\\u0430\\u044f\\u0432\\u043a\\u0443 \\u043d\\u0430 \\u0432\\u0441\\u0442\\u0443\\u043f\\u043b\\u0435\\u043d\\u0438\\u0435 \\u0432 \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0443 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb.\",\"url\":\"\\/teams\\/1\",\"category\":\"teams\"}','2026-12-06 08:41:02','2026-12-06 08:41:02','2026-12-06 08:41:02');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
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
-- Table structure for table `team_invitations`
--

DROP TABLE IF EXISTS `team_invitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invitations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `max_uses` int unsigned NOT NULL,
  `uses_count` int unsigned NOT NULL DEFAULT '0',
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invitations_token_hash_unique` (`token_hash`),
  KEY `team_invitations_created_by_foreign` (`created_by`),
  KEY `team_invitations_team_id_expires_at_index` (`team_id`,`expires_at`),
  CONSTRAINT `team_invitations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `team_invitations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_team_invitations_max_uses` CHECK ((`max_uses` > 0)),
  CONSTRAINT `chk_team_invitations_uses_count` CHECK ((`uses_count` <= `max_uses`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invitations`
--

LOCK TABLES `team_invitations` WRITE;
/*!40000 ALTER TABLE `team_invitations` DISABLE KEYS */;
INSERT INTO `team_invitations` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-09 08:40:58',5,0,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-05 08:40:58',5,0,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00');
/*!40000 ALTER TABLE `team_invitations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_join_requests`
--

DROP TABLE IF EXISTS `team_join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_join_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `team_join_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `team_join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `team_join_requests_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `team_join_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` VALUES (1,4,29,'pending',NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(2,1,30,'pending',NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(3,3,30,'pending',NULL,NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(4,2,31,'rejected',NULL,8,'2026-12-06 06:40:58','2026-12-06 08:41:00','2026-12-06 08:41:00');
/*!40000 ALTER TABLE `team_join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` timestamp NOT NULL,
  `left_at` timestamp NULL DEFAULT NULL,
  `leave_reason` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS ((case when (`left_at` is null) then `user_id` else NULL end)) VIRTUAL,
  `active_captain_team_id` bigint unsigned GENERATED ALWAYS AS ((case when ((`left_at` is null) and (`is_captain` = 1)) then `team_id` else NULL end)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_members_active_user` (`active_user_id`),
  UNIQUE KEY `uq_team_members_active_captain` (`active_captain_team_id`),
  KEY `team_members_team_id_left_at_index` (`team_id`,`left_at`),
  KEY `team_members_user_id_left_at_index` (`user_id`,`left_at`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `leave_reason`, `created_at`, `updated_at`) VALUES (1,1,3,1,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:40:59','2026-12-06 08:40:59'),(2,1,4,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:40:59','2026-12-06 08:40:59'),(3,1,5,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:40:59','2026-12-06 08:40:59'),(4,1,6,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:40:59','2026-12-06 08:40:59'),(5,1,7,0,'2026-11-26 00:00:00',NULL,NULL,'2026-12-06 08:40:59','2026-12-06 08:40:59'),(6,2,8,1,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(7,2,9,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(8,2,10,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(9,2,11,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(10,2,12,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(11,2,13,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(12,2,14,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(13,3,15,1,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(14,3,16,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(15,3,17,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(16,3,18,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(17,3,19,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(18,3,20,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(19,3,21,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(20,3,22,0,'2026-10-27 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(21,4,23,1,'2026-11-01 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(22,4,24,0,'2026-11-01 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(23,4,25,0,'2026-11-01 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(24,5,26,1,'2026-11-01 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(25,5,27,0,'2026-11-01 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(26,6,28,1,'2026-11-16 00:00:00',NULL,NULL,'2026-12-06 08:41:00','2026-12-06 08:41:00'),(27,7,29,1,'2026-10-12 00:00:00','2026-11-06 08:00:00','Команда расформирована','2026-12-06 08:41:00','2026-12-06 08:41:00');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `captain_id` bigint unsigned DEFAULT NULL,
  `disbanded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_normalized_name` varchar(150) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when (`disbanded_at` is null) then lower(regexp_replace(trim(`name`),_utf8mb4'[[:space:]]+',_utf8mb4' ')) else NULL end)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teams_active_name` (`active_normalized_name`),
  KEY `teams_captain_id_foreign` (`captain_id`),
  KEY `teams_name_index` (`name`),
  KEY `teams_disbanded_at_index` (`disbanded_at`),
  CONSTRAINT `teams_captain_id_foreign` FOREIGN KEY (`captain_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `captain_id`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','Активная команда волонтёров, занимающаяся уборкой парков и набережных.',3,NULL,'2026-10-26 23:00:00','2026-12-06 08:40:59'),(2,'Чистый берег','Команда по очистке береговой линии и защите водоёмов города.',8,NULL,'2026-10-26 23:00:00','2026-12-06 08:40:59'),(3,'Эко-десант','Оперативная волонтёрская команда для масштабных городских акций.',15,NULL,'2026-10-26 23:00:00','2026-12-06 08:41:00'),(4,'Листопад','Дружная команда по озеленению и уходу за скверами.',23,NULL,'2026-10-31 23:00:00','2026-12-06 08:41:00'),(5,'Городские садовники','Высаживаем деревья и создаём зелёные уголки во дворах.',26,NULL,'2026-10-31 23:00:00','2026-12-06 08:41:00'),(6,'Одиночка','Новая команда в поисках единомышленников.',28,NULL,'2026-11-15 23:00:00','2026-12-06 08:41:00'),(7,'Старая гвардия','Историческая команда первого сезона.',NULL,'2026-11-06 08:00:00','2026-10-06 23:00:00','2026-12-06 08:41:00');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` text COLLATE utf8mb4_unicode_ci,
  `blocked_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_name_index` (`name`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77010000098',NULL,'$2y$12$s8KWqCxBvLE9e4MdiGohA.LKaZxGBK1q8KJ0q4CdTqbPK5KhrLbC.','admin',0,NULL,NULL,0,NULL,'2026-10-06 23:00:00','2026-12-06 08:40:59'),(2,'Второй администратор','admin2@ecocity.wsk','+77010000099',NULL,'$2y$12$tMO/vGTSMF1aTrS44owwoeKKBzdMUwb4Smkl3llBLAx57VU/Tcaz2','admin',0,NULL,NULL,0,NULL,'2026-10-07 23:00:00','2026-12-06 08:40:59'),(3,'Айгерим Садыкова','user01@ecocity.wsk','+77010000001',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-18 00:00:00','2026-12-06 08:40:59'),(4,'Данияр Нурланов','user02@ecocity.wsk','+77010000002',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-19 00:00:00','2026-12-06 08:40:59'),(5,'Алина Касымова','user03@ecocity.wsk','+77010000003',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-20 00:00:00','2026-12-06 08:40:59'),(6,'Тимур Сериков','user04@ecocity.wsk','+77010000004',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-21 00:00:00','2026-12-06 08:40:59'),(7,'Мадина Омарова','user05@ecocity.wsk','+77010000005',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-22 00:00:00','2026-12-06 08:40:59'),(8,'Арман Жумабаев','user06@ecocity.wsk','+77010000006',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-23 00:00:00','2026-12-06 08:40:59'),(9,'Камила Алиева','user07@ecocity.wsk','+77010000007',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-24 00:00:00','2026-12-06 08:40:59'),(10,'Нурсултан Болатов','user08@ecocity.wsk','+77010000008',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-25 00:00:00','2026-12-06 08:40:59'),(11,'Динара Тулегенова','user09@ecocity.wsk','+77010000009',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-26 00:00:00','2026-12-06 08:40:59'),(12,'Ерлан Смагулов','user10@ecocity.wsk','+77010000010',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-27 00:00:00','2026-12-06 08:40:59'),(13,'Жанар Кусаинова','user11@ecocity.wsk','+77010000011',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-28 00:00:00','2026-12-06 08:40:59'),(14,'Руслан Искаков','user12@ecocity.wsk','+77010000012',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-29 00:00:00','2026-12-06 08:40:59'),(15,'Сауле Мухамедова','user13@ecocity.wsk','+77010000013',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-30 00:00:00','2026-12-06 08:40:59'),(16,'Асхат Рахимов','user14@ecocity.wsk','+77010000014',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-10-31 00:00:00','2026-12-06 08:40:59'),(17,'Гульназ Есенова','user15@ecocity.wsk','+77010000015',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-01 00:00:00','2026-12-06 08:40:59'),(18,'Бауыржан Кенжебаев','user16@ecocity.wsk','+77010000016',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-02 00:00:00','2026-12-06 08:40:59'),(19,'Асель Досанова','user17@ecocity.wsk','+77010000017',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-03 00:00:00','2026-12-06 08:40:59'),(20,'Максим Ким','user18@ecocity.wsk','+77010000018',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-04 00:00:00','2026-12-06 08:40:59'),(21,'Екатерина Попова','user19@ecocity.wsk','+77010000019',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-05 00:00:00','2026-12-06 08:40:59'),(22,'Олжас Сулейменов','user20@ecocity.wsk','+77010000020',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-06 00:00:00','2026-12-06 08:40:59'),(23,'Алия Нургалиева','user21@ecocity.wsk','+77010000021',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-07 00:00:00','2026-12-06 08:40:59'),(24,'Виктор Соколов','user22@ecocity.wsk','+77010000022',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-08 00:00:00','2026-12-06 08:40:59'),(25,'Лаура Бектурова','user23@ecocity.wsk','+77010000023',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-09 00:00:00','2026-12-06 08:40:59'),(26,'Сергей Волков','user24@ecocity.wsk','+77010000024',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-10 00:00:00','2026-12-06 08:40:59'),(27,'Тахмина Ахметова','user25@ecocity.wsk','+77010000025',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-11 00:00:00','2026-12-06 08:40:59'),(28,'Ильяс Калиев','user26@ecocity.wsk','+77010000026',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-12 00:00:00','2026-12-06 08:40:59'),(29,'Зарина Мамедова','user27@ecocity.wsk','+77010000027',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-13 00:00:00','2026-12-06 08:40:59'),(30,'Никита Морозов','user28@ecocity.wsk','+77010000028',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-14 00:00:00','2026-12-06 08:40:59'),(31,'Амина Сагитова','user29@ecocity.wsk','+77010000029',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',0,NULL,NULL,0,NULL,'2026-11-15 00:00:00','2026-12-06 08:40:59'),(32,'Марат Тажибаев','user30@ecocity.wsk','+77010000030',NULL,'$2y$12$pDCeFUlcQueRwz1RBJ5JU.zluinGQki2R4tCJrwW0pyxEjuOS9SGK','user',1,'Нарушение правил сообщества','2026-12-05 02:00:00',0,NULL,'2026-11-16 00:00:00','2026-12-06 08:40:59');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_applications`
--

DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participation_format` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `preferred_times` json NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_created_user_id_foreign` (`created_user_id`),
  KEY `volunteer_applications_created_at_index` (`created_at`),
  KEY `volunteer_applications_email_index` (`email`),
  KEY `volunteer_applications_status_index` (`status`),
  CONSTRAINT `volunteer_applications_created_user_id_foreign` FOREIGN KEY (`created_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES (1,'Айдана Кайратова','aidana.vol@example.com','+77021112233','individual',NULL,1,'[\"Выходные дни\"]','Хочу помогать с уборкой парков по выходным.','pending',NULL,NULL,NULL,NULL,'2026-12-03 01:00:00','2026-12-06 08:41:02'),(2,'Ернар Жандосов','ernar.vol@example.com','+77021112244','team','Листопад',4,'[\"Будние дни вечером\", \"Выходные дни\"]','Друзья уже состоят в команде Листопад.','pending',NULL,NULL,NULL,NULL,'2026-12-04 05:00:00','2026-12-06 08:41:02'),(3,'Диас Бекетов','dias.vol@example.com','+77021112255','team','Новые лица',3,'[\"Будние дни утром\"]',NULL,'pending',NULL,NULL,NULL,NULL,'2026-12-05 06:00:00','2026-12-06 08:41:02'),(4,'Амина Сагитова','user29@ecocity.wsk','+77010000029','individual',NULL,2,'[\"Выходные дни\"]','Готова участвовать в очистке берегов.','approved',NULL,1,'2026-11-21 02:00:00',31,'2026-11-20 00:00:00','2026-12-06 08:41:02'),(5,'Тест Отклонённый','rejected.vol@example.com','+77021112266','individual',NULL,1,'[\"Будние дни утром\"]','Неполная заявка.','rejected','Указаны некорректные контактные данные для связи.',1,'2026-11-26 04:00:00',NULL,'2026-11-24 23:00:00','2026-12-06 08:41:02');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'ecocity'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-06 18:41:02

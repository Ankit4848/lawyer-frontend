-- ============================================================================
-- Adv. Jay A. Tamakuwala — website database (MySQL 8)
-- Import once (phpMyAdmin → Import), then open /admin/setup.php to create the
-- first admin account. Contact details are then filled in under Site Settings.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `lawyer_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lawyer_db`;

-- ---------------------------------------------------------------- admins
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- login_attempts
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ip` (`ip`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------- settings
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- consent_logs
-- One row per "I Agree" on the disclaimer popup (admin → Consent Logs).
-- Also created automatically by include/consent.php if it is missing.
CREATE TABLE IF NOT EXISTS `consent_logs` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_id` char(32) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `device_type` varchar(20) NOT NULL DEFAULT '',
  `device_name` varchar(80) NOT NULL DEFAULT '',
  `os` varchar(60) NOT NULL DEFAULT '',
  `browser` varchar(60) NOT NULL DEFAULT '',
  `browser_version` varchar(30) NOT NULL DEFAULT '',
  `landing_page` varchar(255) NOT NULL DEFAULT '',
  `last_page` varchar(255) NOT NULL DEFAULT '',
  `language` varchar(5) NOT NULL DEFAULT 'en',
  `consent_version` char(8) NOT NULL DEFAULT '',
  `consented_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `last_visit_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `visitor` (`visitor_id`, `ip`, `expires_at`),
  KEY `consented_at` (`consented_at`),
  KEY `ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- practice_categories
CREATE TABLE IF NOT EXISTS `practice_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(90) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- practice_areas
CREATE TABLE IF NOT EXISTS `practice_areas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scales',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`,`sort_order`),
  CONSTRAINT `practice_areas_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `practice_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- nav_items
CREATE TABLE IF NOT EXISTS `nav_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned DEFAULT NULL,
  `label` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'page',
  `link_value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `new_tab` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`,`sort_order`),
  CONSTRAINT `nav_items_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `nav_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- pages
CREATE TABLE IF NOT EXISTS `pages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `heading` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `intro` text COLLATE utf8mb4_unicode_ci,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- content_blocks
CREATE TABLE IF NOT EXISTS `content_blocks` (
  `content_key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`content_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed data: categories, practice areas and the main menu
-- ============================================================================
INSERT INTO `practice_categories` (`id`, `name`, `slug`, `sort_order`, `is_active`) VALUES
  (48, 'Litigation', 'litigation', 25, 1),
  (49, 'Revenue & Land', 'revenue-land', 26, 1),
  (50, 'Banking & Recovery', 'banking-recovery', 27, 1),
  (51, 'Tax & Customs', 'tax-customs', 28, 1),
  (52, 'Corporate & Service', 'corporate-service', 29, 1),
  (53, 'Additional', 'additional', 30, 1);

INSERT INTO `practice_areas` (`id`, `category_id`, `title`, `description`, `points`, `icon`, `sort_order`, `is_active`) VALUES
  (118, 48, 'Criminal Law', 'Advice and representation where a complaint, FIR or prosecution is involved — from bail to trial.', 'Criminal Defence\nBail & Anticipatory Bail\nCriminal Complaints & Trials', 'scales', 1, 1),
  (119, 48, 'Civil Law', 'Civil claims over property, contracts and money — assessed on documents first, then pursued before the proper court.', 'Civil Suits & Litigation\nProperty & Contract Disputes\nInjunctions & Recovery Matters', 'columns', 2, 1),
  (120, 48, 'Family Law', 'Matrimonial and family matters handled with discretion — from separation to maintenance and custody.', 'Divorce & Separation\nMaintenance & Alimony\nChild Custody & Family Disputes', 'family', 3, 1),
  (121, 48, 'Consumer Law', 'Complaints before consumer commissions over deficient services and defective goods.', 'Consumer Complaints\nProduct & Service Disputes\nConsumer Protection Matters', 'chat', 4, 1),
  (122, 50, 'SARFAESI Matters', 'Matters under the SARFAESI Act, including possession measures and challenges before DRT/DRAT.', 'SARFAESI Proceedings\nRecovery & Possession Matters\nRepresentation before DRT/DRAT', 'house', 1, 1);

INSERT INTO `nav_items` (`id`, `parent_id`, `label`, `link_type`, `link_value`, `new_tab`, `sort_order`, `is_active`) VALUES
  (1, NULL, 'Home', 'page', 'index.php', 0, 1, 1),
  (2, NULL, 'About', 'page', 'about.php', 0, 2, 1),
  (3, NULL, 'Practice Areas', 'page', 'practice-areas.php', 0, 3, 1),
  (4, NULL, 'Our Team', 'page', 'team.php', 0, 4, 1),
  (5, NULL, 'Legal Awareness', 'page', 'legal-awareness.php', 0, 5, 1),
  (6, NULL, 'Contact Us', 'none', '', 0, 6, 1),
  (7, 6, 'Contact Us', 'page', 'contact.php', 0, 1, 1),
  (8, 6, 'Consulting Form', 'page', 'consulting-form.php', 0, 2, 1);


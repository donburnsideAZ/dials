-- ============================================================
-- Dial System — install.sql
-- Run this in cPanel > phpMyAdmin, or via MySQL CLI:
--   mysql -u youruser -p yourdbname < install.sql
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `email`         VARCHAR(255)    NOT NULL,
  `password_hash` VARCHAR(255)    NOT NULL,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entries table
CREATE TABLE IF NOT EXISTS `entries` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `logged_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pressure`   TINYINT       NOT NULL DEFAULT 0,
  `friction`   TINYINT       NOT NULL DEFAULT 0,
  `energy`     TINYINT       NOT NULL DEFAULT 0,
  `note`       TEXT,
  PRIMARY KEY (`id`),
  KEY `user_logged` (`user_id`, `logged_at`),
  CONSTRAINT `fk_entries_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

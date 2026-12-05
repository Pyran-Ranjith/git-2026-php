-- =====================================================================
-- TaskFlow Database Schema (MySQL 8.x / MariaDB 10.4+, InnoDB, utf8mb4)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `taskflow`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `taskflow`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------
-- Table: users
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) NULL DEFAULT NULL,
    `whatsapp` VARCHAR(30) NULL DEFAULT NULL,
    `email_optin` TINYINT(1) NOT NULL DEFAULT 1,
    `sms_optin` TINYINT(1) NOT NULL DEFAULT 0,
    `whatsapp_optin` TINYINT(1) NOT NULL DEFAULT 0,
    `remember_token` VARCHAR(255) NULL DEFAULT NULL,
    `reset_token` VARCHAR(255) NULL DEFAULT NULL,
    `reset_expires` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: tasks
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tasks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `due_date` DATETIME NOT NULL,
    `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    `status` ENUM('pending', 'done') NOT NULL DEFAULT 'pending',
    `reminder_sent_email` TINYINT(1) NOT NULL DEFAULT 0,
    `reminder_sent_sms` TINYINT(1) NOT NULL DEFAULT 0,
    `reminder_sent_whatsapp` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_tasks_user_due_status` (`user_id`, `due_date`, `status`),
    CONSTRAINT `fk_tasks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: notifications_log
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `task_id` INT UNSIGNED NULL DEFAULT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `channel` ENUM('email', 'sms', 'whatsapp') NOT NULL,
    `status` ENUM('sent', 'failed') NOT NULL,
    `response` TEXT NULL,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user_sent` (`user_id`, `sent_at`),
    KEY `idx_notifications_task` (`task_id`),
    CONSTRAINT `fk_notifications_task`
        FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: login_attempts (Rate limiting: max 5 attempts / 15 min / IP+email)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ip_address` VARCHAR(45) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_login_attempts_lookup` (`ip_address`, `email`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Seed Data: 1 Demo User + 3 Sample Tasks
-- Demo Login:
--   Email   : demo@taskflow.local
--   Password: Password123!
-- ---------------------------------------------------------------------
INSERT INTO `users` (
    `id`, `name`, `email`, `password_hash`, `phone`, `whatsapp`,
    `email_optin`, `sms_optin`, `whatsapp_optin`
) VALUES (
    1,
    'Demo User',
    'demo@taskflow.local',
    '$2y$10$B.9C0ZBau5iRjhiZSX830Okgzu4nxugdZL6ZY6A0AwH2Z6XvrxJj.',
    '+15550101234',
    '+15550101234',
    1,
    0,
    0
) ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

INSERT INTO `tasks` (
    `user_id`, `title`, `description`, `due_date`, `priority`, `status`,
    `reminder_sent_email`, `reminder_sent_sms`, `reminder_sent_whatsapp`
) VALUES
(
    1,
    'Prepare Q4 Project Kickoff Presentation',
    'Finalize slide deck, share agenda with stakeholders, and confirm meeting room.',
    DATE_ADD(NOW(), INTERVAL 6 HOUR),
    'high',
    'pending',
    0, 0, 0
),
(
    1,
    'Renew Cloud Hosting SSL Certificate',
    'Verify domain DNS records and renew wildcard SSL certificate before expiration.',
    DATE_SUB(NOW(), INTERVAL 2 DAY),
    'medium',
    'pending',
    0, 0, 0
),
(
    1,
    'Weekly Team Standup Notes',
    'Summarize sprint progress, blockers, and action items for engineering sync.',
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    'low',
    'done',
    1, 0, 0
);

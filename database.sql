-- =====================================================================
-- Hawassa Luxury Real Estate Portal - Master Database Schema
-- Version: 2.0 (Synchronized & Hardened)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `hawassa_realestate` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hawassa_realestate`;

-- ---------------------------------------------------------------------
-- 1. Table: users
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin', 'agent') DEFAULT 'user',
    `phone` VARCHAR(20) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `verification_code` VARCHAR(10) DEFAULT NULL,
    `verification_expires` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Table: categories
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Table: properties
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `properties` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(15,2) NOT NULL,
    `type` ENUM('sale', 'rent') DEFAULT 'sale',
    `property_type` VARCHAR(50) DEFAULT 'Residential',
    `bedrooms` INT DEFAULT 0,
    `bathrooms` INT DEFAULT 0,
    `area_sqft` INT DEFAULT 0,
    `address` VARCHAR(255) DEFAULT NULL,
    `city` VARCHAR(100) DEFAULT NULL,
    `state` VARCHAR(50) DEFAULT NULL,
    `zip` VARCHAR(20) DEFAULT NULL,
    `latitude` DECIMAL(10,7) DEFAULT NULL,
    `longitude` DECIMAL(10,7) DEFAULT NULL,
    `category_id` INT DEFAULT NULL,
    `agent_id` INT DEFAULT NULL,
    `featured` TINYINT(1) DEFAULT 0,
    `status` ENUM('active', 'pending', 'sold') DEFAULT 'active',
    `image_main` VARCHAR(255) DEFAULT NULL,
    `image_gallery` TEXT DEFAULT NULL,
    `virtual_tour_url` VARCHAR(255) DEFAULT NULL,
    `video_url` VARCHAR(255) DEFAULT NULL,
    `floor_plan_image` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `category_id` (`category_id`),
    KEY `agent_id` (`agent_id`),
    KEY `idx_prop_status_featured` (`status`, `featured`, `created_at`),
    KEY `idx_prop_status_type_price` (`status`, `type`, `price`),
    KEY `idx_prop_status_category` (`status`, `category_id`),
    KEY `idx_prop_city_status` (`city`, `status`),
    KEY `idx_prop_bedrooms` (`bedrooms`, `bathrooms`),
    CONSTRAINT `fk_properties_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_properties_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Table: property_features
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `property_features` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `feature_name` VARCHAR(100) NOT NULL,
    KEY `property_id` (`property_id`),
    CONSTRAINT `fk_features_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4b. Table: property_images (Multi-Photo Gallery)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `property_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) DEFAULT NULL,
    `sort_order` INT DEFAULT 0,
    `is_primary` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_prop_images_prop_sort` (`property_id`, `sort_order`),
    KEY `idx_prop_images_primary` (`property_id`, `is_primary`),
    CONSTRAINT `fk_property_images_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Table: blog_posts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `blog_posts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `category` VARCHAR(50) DEFAULT 'General',
    `content` TEXT DEFAULT NULL,
    `excerpt` TEXT DEFAULT NULL,
    `author_id` INT DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('published', 'draft') DEFAULT 'draft',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `author_id` (`author_id`),
    KEY `idx_blog_status_created` (`status`, `created_at`),
    KEY `idx_blog_category` (`category`, `status`),
    CONSTRAINT `fk_blog_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Table: inquiries
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inquiries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT DEFAULT NULL,
    `agent_id` INT DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `preferred_time` VARCHAR(50) DEFAULT 'Anytime',
    `message` TEXT DEFAULT NULL,
    `status` ENUM('new', 'contacted', 'converted', 'closed') DEFAULT 'new',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `property_id` (`property_id`),
    KEY `idx_inquiries_agent_status` (`agent_id`, `status`),
    KEY `idx_inquiries_created` (`created_at` DESC),
    CONSTRAINT `fk_inquiries_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inquiries_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Table: testimonials
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `testimonials` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `position` VARCHAR(100) DEFAULT NULL,
    `content` TEXT DEFAULT NULL,
    `rating` TINYINT DEFAULT 5,
    `image` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Table: site_settings
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. Table: saved_properties
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `saved_properties` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `property_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_user_saved_property` (`user_id`, `property_id`),
    KEY `property_id` (`property_id`),
    CONSTRAINT `fk_saved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_saved_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. Table: saved_searches
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `saved_searches` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `search_name` VARCHAR(100) DEFAULT NULL,
    `criteria` JSON NOT NULL,
    `receive_alerts` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `user_id` (`user_id`),
    CONSTRAINT `fk_searches_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. Table: reservations
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `property_id` INT NOT NULL,
    `reservation_date` DATE NOT NULL,
    `status` ENUM('active', 'pending_verification', 'completed', 'cancelled', 'rejected') DEFAULT 'active',
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `transaction_reference` VARCHAR(100) DEFAULT NULL,
    `hold_amount` DECIMAL(15,2) DEFAULT NULL,
    `deposit_slip_url` VARCHAR(255) DEFAULT NULL,
    `bank_name` VARCHAR(100) DEFAULT NULL,
    `admin_notes` TEXT DEFAULT NULL,
    `verified_at` DATETIME DEFAULT NULL,
    `verified_by` INT DEFAULT NULL,
    `expires_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `active_property_id` INT GENERATED ALWAYS AS (IF(`status` IN ('active', 'pending_verification'), `property_id`, NULL)) VIRTUAL,
    UNIQUE KEY `unique_active_reservation` (`active_property_id`),
    KEY `user_id` (`user_id`),
    KEY `idx_reservations_property` (`property_id`),
    KEY `idx_reservations_status_expires` (`status`, `expires_at`),
    CONSTRAINT `fk_reservations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reservations_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reservations_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. Table: payments
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `property_id` INT NOT NULL,
    `reservation_id` INT DEFAULT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `currency` VARCHAR(10) DEFAULT 'ETB',
    `payment_method` VARCHAR(50) NOT NULL,
    `transaction_reference` VARCHAR(100) NOT NULL,
    `gateway_reference` VARCHAR(100) DEFAULT NULL,
    `raw_response` TEXT DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'success',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `user_id` (`user_id`),
    KEY `property_id` (`property_id`),
    KEY `fk_payments_reservation` (`reservation_id`),
    KEY `idx_payments_tx_ref` (`transaction_reference`),
    CONSTRAINT `fk_payments_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payments_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. Table: tour_schedules
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tour_schedules` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `guest_name` VARCHAR(100) DEFAULT NULL,
    `guest_email` VARCHAR(100) DEFAULT NULL,
    `guest_phone` VARCHAR(20) DEFAULT NULL,
    `property_id` INT NOT NULL,
    `agent_id` INT DEFAULT NULL,
    `tour_date` DATE NOT NULL,
    `tour_time` TIME NOT NULL,
    `tour_type` ENUM('in-person', 'video') DEFAULT 'in-person',
    `status` ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'pending',
    `meeting_link` VARCHAR(255) DEFAULT NULL,
    `agent_notes` TEXT DEFAULT NULL,
    `message` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `user_id` (`user_id`),
    KEY `property_id` (`property_id`),
    KEY `idx_tours_agent_status` (`agent_id`, `status`),
    KEY `idx_tours_date` (`tour_date`),
    CONSTRAINT `fk_tours_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tours_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tours_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. Table: password_resets
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(100) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_pwd_reset_email` (`email`),
    KEY `idx_pwd_reset_token` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `chat_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT DEFAULT NULL,
    `client_user_id` INT DEFAULT NULL,
    `session_id` VARCHAR(100) DEFAULT NULL,
    `agent_id` INT NOT NULL,
    `property_id` INT DEFAULT NULL,
    `message` TEXT NOT NULL,
    `is_agent` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `agent_id` (`agent_id`),
    KEY `client_user_id` (`client_user_id`),
    KEY `idx_chat_session_agent` (`session_id`, `agent_id`),
    CONSTRAINT `fk_chat_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

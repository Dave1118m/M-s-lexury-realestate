-- =====================================================================
-- Migration: Fix Reservation Uniqueness and Add Performance Indexes
-- Date: 2026-11-28
-- =====================================================================

-- 1. Fix reservation unique constraint bug
-- Drop legacy unique key that crashed when multiple reservations were cancelled for the same property
ALTER TABLE `reservations` ADD INDEX `idx_reservations_property` (`property_id`);
ALTER TABLE `reservations` DROP INDEX `unique_active_reservation`;

-- Add virtual generated column and conditional unique key
ALTER TABLE `reservations` ADD COLUMN `active_property_id` INT GENERATED ALWAYS AS (IF(`status` = 'active', `property_id`, NULL)) VIRTUAL;
ALTER TABLE `reservations` ADD UNIQUE KEY `unique_active_reservation` (`active_property_id`);

-- 2. Add performance search indexes
ALTER TABLE `properties` ADD INDEX `idx_prop_status_featured` (`status`, `featured`, `created_at`);
ALTER TABLE `properties` ADD INDEX `idx_prop_status_type_price` (`status`, `type`, `price`);
ALTER TABLE `properties` ADD INDEX `idx_prop_status_category` (`status`, `category_id`);
ALTER TABLE `properties` ADD INDEX `idx_prop_city_status` (`city`, `status`);
ALTER TABLE `properties` ADD INDEX `idx_prop_bedrooms` (`bedrooms`, `bathrooms`);

-- 3. Add chat and blog indexes
ALTER TABLE `chat_messages` ADD COLUMN `client_user_id` INT NULL AFTER `agent_id`;
ALTER TABLE `chat_messages` ADD INDEX `idx_chat_client` (`client_user_id`);
ALTER TABLE `chat_messages` ADD INDEX `idx_chat_session_agent` (`session_id`, `agent_id`);

ALTER TABLE `blog_posts` ADD INDEX `idx_blog_status_created` (`status`, `created_at`);
ALTER TABLE `blog_posts` ADD INDEX `idx_blog_category` (`category`, `status`);

ALTER TABLE `inquiries` ADD INDEX `idx_inquiries_created` (`created_at` DESC);

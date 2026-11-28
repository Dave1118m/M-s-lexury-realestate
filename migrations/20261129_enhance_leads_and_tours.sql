-- Migration: Enhance inquiries and tour_schedules for Phase 5 Lead & Tour CRM
-- Date: 2026-11-29

-- 1. Inquiries Table Enhancements
ALTER TABLE `inquiries` ADD COLUMN `status` ENUM('new', 'contacted', 'converted', 'closed') DEFAULT 'new' AFTER `message`;
ALTER TABLE `inquiries` ADD COLUMN `preferred_time` VARCHAR(50) DEFAULT 'Anytime' AFTER `phone`;
ALTER TABLE `inquiries` ADD COLUMN `agent_id` INT NULL AFTER `property_id`;
ALTER TABLE `inquiries` ADD COLUMN `notes` TEXT NULL AFTER `status`;
ALTER TABLE `inquiries` ADD CONSTRAINT `fk_inquiries_agent` FOREIGN KEY (`agent_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;
ALTER TABLE `inquiries` ADD INDEX `idx_inquiries_agent_status` (`agent_id`, `status`);

-- 2. Tour Schedules Table Enhancements
ALTER TABLE `tour_schedules` MODIFY COLUMN `user_id` INT NULL;
ALTER TABLE `tour_schedules` ADD COLUMN `agent_id` INT NULL AFTER `property_id`;
ALTER TABLE `tour_schedules` ADD COLUMN `guest_name` VARCHAR(100) NULL AFTER `user_id`;
ALTER TABLE `tour_schedules` ADD COLUMN `guest_email` VARCHAR(100) NULL AFTER `guest_name`;
ALTER TABLE `tour_schedules` ADD COLUMN `guest_phone` VARCHAR(20) NULL AFTER `guest_email`;
ALTER TABLE `tour_schedules` MODIFY COLUMN `status` ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'pending';
ALTER TABLE `tour_schedules` ADD COLUMN `meeting_link` VARCHAR(255) NULL AFTER `status`;
ALTER TABLE `tour_schedules` ADD COLUMN `agent_notes` TEXT NULL AFTER `meeting_link`;
ALTER TABLE `tour_schedules` ADD CONSTRAINT `fk_tours_agent` FOREIGN KEY (`agent_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;
ALTER TABLE `tour_schedules` ADD INDEX `idx_tours_agent_status` (`agent_id`, `status`);
ALTER TABLE `tour_schedules` ADD INDEX `idx_tours_date` (`tour_date`);

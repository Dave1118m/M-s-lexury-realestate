-- Migration: Enhance Reservations and Payments for Real Financial Workflows
-- Date: 2026-11-29

-- 1. Enhance Reservations Table
ALTER TABLE `reservations` 
    MODIFY COLUMN `status` ENUM('active', 'pending_verification', 'completed', 'cancelled', 'rejected') DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS `deposit_slip_url` VARCHAR(255) NULL AFTER `hold_amount`,
    ADD COLUMN IF NOT EXISTS `bank_name` VARCHAR(100) NULL AFTER `deposit_slip_url`,
    ADD COLUMN IF NOT EXISTS `admin_notes` TEXT NULL AFTER `bank_name`,
    ADD COLUMN IF NOT EXISTS `verified_at` DATETIME NULL AFTER `admin_notes`,
    ADD COLUMN IF NOT EXISTS `verified_by` INT NULL AFTER `verified_at`,
    ADD COLUMN IF NOT EXISTS `expires_at` DATETIME NULL AFTER `verified_by`,
    ADD INDEX IF NOT EXISTS `idx_reservations_status_expires` (`status`, `expires_at`),
    ADD CONSTRAINT `fk_reservations_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- 2. Enhance Payments Table
ALTER TABLE `payments` 
    ADD COLUMN IF NOT EXISTS `currency` VARCHAR(10) DEFAULT 'ETB' AFTER `amount`,
    ADD COLUMN IF NOT EXISTS `gateway_reference` VARCHAR(100) NULL AFTER `transaction_reference`,
    ADD COLUMN IF NOT EXISTS `raw_response` TEXT NULL AFTER `gateway_reference`,
    ADD INDEX IF NOT EXISTS `idx_payments_tx_ref` (`transaction_reference`);

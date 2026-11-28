-- Migration: Add bio column to users table
-- Date: 2026-11-28

ALTER TABLE `users` ADD COLUMN `bio` TEXT NULL AFTER `phone`;

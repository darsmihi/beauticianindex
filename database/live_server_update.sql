-- ============================================================
-- Beautician Index – Live Server Database Update
-- Target Database: u194459539_beautician (or your live database)
--
-- How to apply:
-- 1. Log in to your Hostinger Control Panel (hPanel).
-- 2. Open phpMyAdmin for your database.
-- 3. Click the "SQL" tab at the top.
-- 4. Copy and paste ALL the queries below, then click "Go".
--
-- This script is 100% IDEMPOTENT (safe to run multiple times).
-- It will NEVER throw "Duplicate column" or "Duplicate key" errors!
-- ============================================================

-- 1. Password Resets Table (Required for Forgot Password flow)
CREATE TABLE IF NOT EXISTS `password_resets_tbl` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  INDEX `idx_token` (`token`),
  INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Add owner_phone column to listings_tbl (if not already added)
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listings_tbl' AND COLUMN_NAME = 'owner_phone');
SET @sql = IF(@col_exists = 0, 
  'ALTER TABLE `listings_tbl` ADD COLUMN `owner_phone` VARCHAR(20) DEFAULT NULL COMMENT \'Private contact phone of owner\' AFTER `phone`', 
  'SELECT "owner_phone already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Performance Indexes (Safely added only if missing)

-- listings_tbl: idx_is_featured
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listings_tbl' AND INDEX_NAME = 'idx_is_featured');
SET @sql = IF(@idx_exists = 0, 'ALTER TABLE `listings_tbl` ADD INDEX `idx_is_featured` (`is_featured`)', 'SELECT "idx_is_featured exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- listings_tbl: idx_city
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listings_tbl' AND INDEX_NAME = 'idx_city');
SET @sql = IF(@idx_exists = 0, 'ALTER TABLE `listings_tbl` ADD INDEX `idx_city` (`city`)', 'SELECT "idx_city exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- payments_tbl: idx_status
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments_tbl' AND INDEX_NAME = 'idx_status');
SET @sql = IF(@idx_exists = 0, 'ALTER TABLE `payments_tbl` ADD INDEX `idx_status` (`status`)', 'SELECT "idx_status exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- payments_tbl: idx_created_at
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments_tbl' AND INDEX_NAME = 'idx_created_at');
SET @sql = IF(@idx_exists = 0, 'ALTER TABLE `payments_tbl` ADD INDEX `idx_created_at` (`created_at`)', 'SELECT "idx_created_at exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- reviews_tbl: idx_listing_approved
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews_tbl' AND INDEX_NAME = 'idx_listing_approved');
SET @sql = IF(@idx_exists = 0, 'ALTER TABLE `reviews_tbl` ADD INDEX `idx_listing_approved` (`listing_id`, `is_approved`)', 'SELECT "idx_listing_approved exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

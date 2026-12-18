-- ============================================================
-- Beautician Index — Carousel Ads Migration v2
-- Run this in phpMyAdmin or MySQL CLI on both local and production
-- ============================================================

-- 1. Add new columns to ads_tbl
ALTER TABLE `ads_tbl`
  ADD COLUMN `description` TEXT          DEFAULT NULL    AFTER `title`,
  ADD COLUMN `cta_text`    VARCHAR(80)   DEFAULT NULL    AFTER `link`,
  ADD COLUMN `cta_url`     VARCHAR(300)  DEFAULT NULL    AFTER `cta_text`,
  ADD COLUMN `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- 2. Create site_settings_tbl (key/value store)
CREATE TABLE IF NOT EXISTS `site_settings_tbl` (
  `setting_key`   VARCHAR(100)  NOT NULL PRIMARY KEY,
  `setting_value` TEXT          DEFAULT NULL,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Seed: carousel enabled by default
INSERT INTO `site_settings_tbl` (`setting_key`, `setting_value`)
  VALUES ('carousel_enabled', '1')
  ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

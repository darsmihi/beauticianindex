-- ============================================================
-- Beautician Index – Database Migration v2
-- Adds missing columns to listings_tbl for full data persistence
-- Run once on your database (phpMyAdmin or MySQL CLI)
-- ============================================================

ALTER TABLE `listings_tbl`
  ADD COLUMN `display_name`   VARCHAR(200) DEFAULT NULL  COMMENT 'Name shown on site (from form)',
  ADD COLUMN `applicant_name` VARCHAR(200) DEFAULT NULL  COMMENT 'Owner / director name',
  ADD COLUMN `state`          VARCHAR(100) DEFAULT NULL  COMMENT 'Indian state',
  ADD COLUMN `specialization` VARCHAR(300) DEFAULT NULL  COMMENT 'Parlour/MUA specialization',
  ADD COLUMN `instagram`      VARCHAR(200) DEFAULT NULL  COMMENT '@handle without @',
  ADD COLUMN `facebook`       VARCHAR(200) DEFAULT NULL  COMMENT '@handle without @',
  ADD COLUMN `telegram`       VARCHAR(200) DEFAULT NULL  COMMENT '@handle without @',
  ADD COLUMN `logo`           VARCHAR(300) DEFAULT NULL  COMMENT 'relative path under /uploads/logos/',
  ADD COLUMN `video_path`     VARCHAR(300) DEFAULT NULL  COMMENT 'relative path under /uploads/videos/',
  ADD COLUMN `map_url`        VARCHAR(500) DEFAULT NULL  COMMENT 'Google Maps embed/share URL';

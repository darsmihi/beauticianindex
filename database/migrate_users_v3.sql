-- ============================================================
-- Beautician Index — Users Phone Column Migration v3
-- Run this in phpMyAdmin or MySQL CLI on both local and production
-- ============================================================

-- 1. Add phone column to users_tbl
ALTER TABLE `users_tbl`
  ADD COLUMN `phone` VARCHAR(30) DEFAULT NULL AFTER `email`;

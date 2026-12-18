-- =============================================================================
-- 0002_schema_integrity_and_indexes.sql
-- Purely additive & safe schema integrity improvements for existing databases.
-- Does NOT modify, delete, or overwrite any existing rows or pricing plans.
--
-- Pre-requisites:
--   1. Take a verified mysqldump backup before running on production.
--   2. Test on a staging copy first.
--
-- Rollback (if ever needed):
--   ALTER TABLE `payments_tbl`
--     DROP COLUMN `applied_coupon_code`,
--     DROP COLUMN `applied_promo_name`,
--     DROP COLUMN `discount_amount`,
--     DROP COLUMN `original_amount`,
--     DROP COLUMN `webhook_verified_at`;
--   ALTER TABLE `users_tbl` DROP COLUMN `session_version`;
-- =============================================================================

-- 1. Normalize events_tbl collation to utf8mb4_unicode_ci (preserves all data)
ALTER TABLE `events_tbl` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. Add coupon/promo/webhook audit columns to payments_tbl (all nullable/defaulted)
ALTER TABLE `payments_tbl`
  ADD COLUMN IF NOT EXISTS `original_amount`     INT(11)      DEFAULT NULL AFTER `amount`,
  ADD COLUMN IF NOT EXISTS `discount_amount`     INT(11)      NOT NULL DEFAULT 0 AFTER `original_amount`,
  ADD COLUMN IF NOT EXISTS `applied_coupon_code` VARCHAR(50)  DEFAULT NULL AFTER `discount_amount`,
  ADD COLUMN IF NOT EXISTS `applied_promo_name`  VARCHAR(120) DEFAULT NULL AFTER `applied_coupon_code`,
  ADD COLUMN IF NOT EXISTS `webhook_verified_at` DATETIME     DEFAULT NULL AFTER `applied_promo_name`;

-- 3. Add session_version column to users_tbl (for future explicit revocation)
ALTER TABLE `users_tbl`
  ADD COLUMN IF NOT EXISTS `session_version` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `is_active`;

-- 4. Drop redundant non-unique idx_slug indexes (UNIQUE KEY `slug` already covers them)
ALTER TABLE `categories_tbl` DROP INDEX IF EXISTS `idx_slug`;
ALTER TABLE `listings_tbl`   DROP INDEX IF EXISTS `idx_slug`;

-- 5. Add index on coupon_sales_tbl.coupon_code for faster lookup/reporting
ALTER TABLE `coupon_sales_tbl` ADD INDEX IF NOT EXISTS `idx_coupon_code` (`coupon_code`);
-- Note: Add UNIQUE constraints on payments_tbl only after verifying zero duplicates:
--   SELECT razorpay_order_id, COUNT(*) c FROM payments_tbl GROUP BY razorpay_order_id HAVING c > 1;
--   SELECT razorpay_payment_id, COUNT(*) c FROM payments_tbl WHERE razorpay_payment_id IS NOT NULL GROUP BY razorpay_payment_id HAVING c > 1;
-- Once confirmed 0 duplicates, uncomment or run:
--   ALTER TABLE `payments_tbl` ADD UNIQUE KEY `uk_razorpay_order_id` (`razorpay_order_id`);
--   ALTER TABLE `payments_tbl` ADD UNIQUE KEY `uk_razorpay_payment_id` (`razorpay_payment_id`);

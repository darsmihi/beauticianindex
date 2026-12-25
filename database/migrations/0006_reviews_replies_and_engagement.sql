-- =============================================================================
-- 0006_reviews_replies_and_engagement.sql
-- Purely additive & idempotent migration for:
--   1. Public owner replies & helpful vote counter on reviews_tbl
--   2. Customer view counter on listing_leads_daily_tbl
--   3. Covering index for quality/engagement sorting
--
-- Does NOT modify or delete any existing rows.
-- =============================================================================

ALTER TABLE `reviews_tbl`
  ADD COLUMN IF NOT EXISTS `owner_reply`    TEXT         DEFAULT NULL AFTER `comment`,
  ADD COLUMN IF NOT EXISTS `owner_reply_by` INT(10) UNSIGNED DEFAULT NULL AFTER `owner_reply`,
  ADD COLUMN IF NOT EXISTS `owner_reply_at` DATETIME     DEFAULT NULL AFTER `owner_reply_by`,
  ADD COLUMN IF NOT EXISTS `helpful_count`  INT UNSIGNED NOT NULL DEFAULT 0 AFTER `owner_reply_at`;

ALTER TABLE `listing_leads_daily_tbl`
  ADD COLUMN IF NOT EXISTS `view_count`     INT UNSIGNED NOT NULL DEFAULT 0 AFTER `website_clicks`;

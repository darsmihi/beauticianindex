-- =============================================================================
-- 0003_lead_counters_and_expiry_reminders.sql
-- Purely additive migration for:
--   1. Privacy-safe daily aggregated lead click counters per listing
--      (Call, WhatsApp, Map Directions, Website — stores ZERO visitor PII).
--   2. Idempotent subscription expiry reminder tracking (14d / 3d / expired).
--
-- Does NOT modify, delete, or overwrite any existing tables, rows, or plans.
--
-- Rollback (if ever needed):
--   DROP TABLE IF EXISTS `listing_leads_daily_tbl`;
--   DROP TABLE IF EXISTS `expiry_reminders_tbl`;
-- =============================================================================

CREATE TABLE IF NOT EXISTS `listing_leads_daily_tbl` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `listing_id`      INT(11)         NOT NULL,
  `lead_date`       DATE            NOT NULL,
  `call_clicks`     INT UNSIGNED    NOT NULL DEFAULT 0,
  `whatsapp_clicks` INT UNSIGNED    NOT NULL DEFAULT 0,
  `map_clicks`      INT UNSIGNED    NOT NULL DEFAULT 0,
  `website_clicks`  INT UNSIGNED    NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_listing_lead_date` (`listing_id`, `lead_date`),
  KEY `idx_lead_date` (`lead_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expiry_reminders_tbl` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `listing_id`    INT(11)      NOT NULL,
  `end_date`      DATE         NOT NULL,
  `reminder_type` ENUM('14d', '3d', 'expired') NOT NULL,
  `sent_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_listing_end_type` (`listing_id`, `end_date`, `reminder_type`),
  KEY `idx_sent_at` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

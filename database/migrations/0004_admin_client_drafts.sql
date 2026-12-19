-- =============================================================================
-- 0004_admin_client_drafts.sql
-- Purely additive migration for Admin-Assisted Client Onboarding & Safe Payment
-- Links (with explicit client Google Login consent + Scenario 2 post-live claim).
--
-- Does NOT modify, delete, or overwrite any existing tables, rows, or plans.
--
-- Rollback (if ever needed):
--   DROP TABLE IF EXISTS `admin_client_drafts_tbl`;
-- =============================================================================

CREATE TABLE IF NOT EXISTS `admin_client_drafts_tbl` (
  `draft_id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_by_admin_id` INT UNSIGNED    NOT NULL,
  `client_name`         VARCHAR(150)    NOT NULL DEFAULT '',
  `client_email`        VARCHAR(255)    NOT NULL DEFAULT '',
  `client_phone`        VARCHAR(30)     NOT NULL DEFAULT '',
  `category_id`         INT UNSIGNED             DEFAULT NULL,
  `category_slug`       VARCHAR(80)     NOT NULL DEFAULT '',
  `business_name`       VARCHAR(255)    NOT NULL DEFAULT '',
  `login_mode`          ENUM('google_approval','email_password','existing_account') NOT NULL DEFAULT 'google_approval',
  `payment_mode`        ENUM('client_link','admin_pay') NOT NULL DEFAULT 'client_link',
  `applied_coupon_code` VARCHAR(50)              DEFAULT NULL,
  `listing_payload`     LONGTEXT        NOT NULL,
  `status`              ENUM('draft','awaiting_client','awaiting_payment','completed','revoked','expired') NOT NULL DEFAULT 'draft',
  `token_hash`          CHAR(64)                 DEFAULT NULL,
  `token_expires_at`    DATETIME                 DEFAULT NULL,
  `claim_allowed`       TINYINT(1)      NOT NULL DEFAULT 1,
  `approved_user_id`    INT UNSIGNED             DEFAULT NULL,
  `approved_email`      VARCHAR(255)             DEFAULT NULL,
  `google_approved_at`  DATETIME                 DEFAULT NULL,
  `razorpay_order_id`   VARCHAR(100)             DEFAULT NULL,
  `listing_id`          INT UNSIGNED             DEFAULT NULL,
  `last_sent_at`        DATETIME                 DEFAULT NULL,
  `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`draft_id`),
  UNIQUE KEY `uk_token_hash` (`token_hash`),
  KEY `idx_status_expires` (`status`, `token_expires_at`),
  KEY `idx_client_email` (`client_email`),
  KEY `idx_razorpay_order` (`razorpay_order_id`),
  KEY `idx_listing_id` (`listing_id`),
  KEY `idx_approved_user` (`approved_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Beautician Index – Database Schema
-- Database: beautician_index_db
-- Run: source /path/to/schema.sql  (in MySQL CLI or phpMyAdmin)
-- ============================================================


-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users_tbl` (
  `user_id`       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(120)  NOT NULL,
  `email`         VARCHAR(180)  NOT NULL UNIQUE,
  `password_hash` VARCHAR(255)  DEFAULT NULL COMMENT 'NULL for OAuth-only users',
  `role`          ENUM('admin','business','end') NOT NULL DEFAULT 'end',
  `google_id`     VARCHAR(100)  DEFAULT NULL UNIQUE,
  `avatar`        VARCHAR(300)  DEFAULT NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Categories ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `categories_tbl` (
  `category_id`   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(100)  NOT NULL,
  `slug`          VARCHAR(120)  NOT NULL UNIQUE,
  `icon`          VARCHAR(100)  DEFAULT 'bi-stars' COMMENT 'Bootstrap Icons class',
  `description`   TEXT          DEFAULT NULL,
  `sort_order`    INT           NOT NULL DEFAULT 0,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Listings ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `listings_tbl` (
  `listing_id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`       INT UNSIGNED  DEFAULT NULL COMMENT 'NULL for admin-added entries',
  `category_id`   INT UNSIGNED  NOT NULL,
  `name`          VARCHAR(200)  NOT NULL,
  `slug`          VARCHAR(220)  NOT NULL UNIQUE,
  `description`   TEXT          DEFAULT NULL,
  `address`       VARCHAR(350)  DEFAULT NULL,
  `city`          VARCHAR(100)  DEFAULT NULL,
  `phone`         VARCHAR(20)   DEFAULT NULL,
  `whatsapp`      VARCHAR(20)   DEFAULT NULL,
  `website`       VARCHAR(300)  DEFAULT NULL,
  `email`         VARCHAR(180)  DEFAULT NULL,
  `lat`           DECIMAL(10,7) DEFAULT NULL,
  `lng`           DECIMAL(10,7) DEFAULT NULL,
  `image`         VARCHAR(300)  DEFAULT NULL COMMENT 'relative path under /uploads/listings/',
  `gallery`       TEXT          DEFAULT NULL COMMENT 'JSON array of image paths',
  `working_hours` VARCHAR(200)  DEFAULT NULL,
  `is_featured`   TINYINT(1)    NOT NULL DEFAULT 0,
  `status`        ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_listing_user`     FOREIGN KEY (`user_id`)     REFERENCES `users_tbl`(`user_id`)      ON DELETE SET NULL,
  CONSTRAINT `fk_listing_category` FOREIGN KEY (`category_id`) REFERENCES `categories_tbl`(`category_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ── Services ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `services_tbl` (
  `service_id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id`    INT UNSIGNED  NOT NULL,
  `service_name`  VARCHAR(200)  NOT NULL,
  `price`         DECIMAL(10,2) DEFAULT NULL,
  `sort_order`    INT           NOT NULL DEFAULT 0,
  CONSTRAINT `fk_service_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings_tbl`(`listing_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Reviews ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `reviews_tbl` (
  `review_id`     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id`    INT UNSIGNED  NOT NULL,
  `user_name`     VARCHAR(120)  NOT NULL,
  `user_email`    VARCHAR(180)  DEFAULT NULL,
  `rating`        TINYINT       NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `comment`       TEXT          DEFAULT NULL,
  `is_approved`   TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_review_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings_tbl`(`listing_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Payments ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payments_tbl` (
  `payment_id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id`          INT UNSIGNED  DEFAULT NULL COMMENT 'Set after listing is saved',
  `user_id`             INT UNSIGNED  DEFAULT NULL,
  `razorpay_order_id`   VARCHAR(100)  NOT NULL,
  `razorpay_payment_id` VARCHAR(100)  DEFAULT NULL,
  `razorpay_signature`  VARCHAR(255)  DEFAULT NULL,
  `amount`              INT           NOT NULL COMMENT 'Amount in paise (e.g. 49900 = ₹499)',
  `currency`            VARCHAR(10)   NOT NULL DEFAULT 'INR',
  `status`              ENUM('created','paid','failed') NOT NULL DEFAULT 'created',
  `temp_listing_data`   LONGTEXT      DEFAULT NULL COMMENT 'JSON snapshot of pending listing before account creation',
  `created_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_payment_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings_tbl`(`listing_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payment_user`    FOREIGN KEY (`user_id`)    REFERENCES `users_tbl`(`user_id`)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Carousel Ads ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `ads_tbl` (
  `ad_id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title`         VARCHAR(200)  DEFAULT NULL,
  `image`         VARCHAR(300)  NOT NULL COMMENT 'relative path under /uploads/ads/',
  `link`          VARCHAR(300)  DEFAULT NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `sort_order`    INT           NOT NULL DEFAULT 0,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin user (password: Admin@1234)
INSERT INTO `users_tbl` (`name`, `email`, `password_hash`, `role`) VALUES
('Admin', 'admin@beauticianindex.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin');

-- 5 Categories
INSERT INTO `categories_tbl` (`name`, `slug`, `icon`, `description`, `sort_order`) VALUES
('Beauty Parlour',  'beauty-parlour',  'bi-scissors',       'Salons and beauty parlours offering hair, skin and grooming services', 1),
('Makeup Artist',   'makeup-artist',   'bi-brush',          'Professional makeup artists for weddings, events and shoots',          2),
('Beauty Academy',  'beauty-academy',  'bi-mortarboard',    'Training institutes and academies for beauty and cosmetology courses',  3),
('Shops',           'shops',           'bi-shop',           'Beauty product retailers and cosmetic stores',                          4),
('Events',          'events',          'bi-calendar-event', 'Beauty expos, workshops and trade events',                             5);

-- Sample placeholder ad (admin should replace image after install)
INSERT INTO `ads_tbl` (`title`, `image`, `link`, `is_active`, `sort_order`) VALUES
('Welcome to Beautician Index', 'placeholder_ad.jpg', '#', 1, 1);

-- ============================================================
-- Coupon Sales Tracker – Migration
-- Creates `coupon_sales_tbl` for monitoring coupon usage
-- Creates `coupon_sales_fields_tbl` for dynamic custom fields
-- ============================================================

CREATE TABLE IF NOT EXISTS `coupon_sales_tbl` (
  `entry_id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `coupon_code`      VARCHAR(100)  NOT NULL,
  `salesperson_name` VARCHAR(200)  NOT NULL,
  `employee_code`    VARCHAR(100)  NOT NULL,
  `entry_date`       DATE          NOT NULL,
  `parlour_name`     VARCHAR(300)  NOT NULL,
  `discount_amount`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `notes`            TEXT          DEFAULT NULL,
  `custom_data`      TEXT          DEFAULT NULL COMMENT 'JSON object of custom field values',
  `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `coupon_sales_fields_tbl` (
  `field_id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `field_name`  VARCHAR(200)  NOT NULL COMMENT 'Display label',
  `field_key`   VARCHAR(100)  NOT NULL UNIQUE COMMENT 'Snake_case key for JSON storage',
  `field_type`  ENUM('text','number','date','textarea') NOT NULL DEFAULT 'text',
  `is_required` TINYINT(1)    NOT NULL DEFAULT 0,
  `sort_order`  INT           NOT NULL DEFAULT 0,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

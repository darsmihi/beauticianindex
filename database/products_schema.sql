-- ============================================================
-- Beautician Index – E-commerce Products Schema
-- Run: mysql -u [user] -p [db_name] < database/products_schema.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `products_tbl` (
  `product_id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(255)  NOT NULL,
  `price`         DECIMAL(10,2) NOT NULL,
  `image`         VARCHAR(300)  NOT NULL COMMENT 'relative path under /uploads/products/',
  `buy_link`      VARCHAR(500)  NOT NULL COMMENT 'URL to buy the product',
  `phone`         VARCHAR(20)   DEFAULT NULL,
  `whatsapp`      VARCHAR(20)   DEFAULT NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

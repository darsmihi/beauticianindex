-- --------------------------------------------------------
-- Beautician Index Security Patch Schema
-- Objective: Brute-Force Rate Limiting Engine
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `login_attempts_tbl` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempt_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ip_time` (`ip_address`, `attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

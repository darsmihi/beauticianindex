-- ============================================================
-- migrate_events.sql  – Events table
-- Run once in phpMyAdmin → SQL tab
-- ============================================================

CREATE TABLE IF NOT EXISTS `events_tbl` (
  `event_id`    INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255)   NOT NULL,
  `description` TEXT,
  `price`       VARCHAR(100)   NOT NULL DEFAULT 'Free',
  `event_link`  VARCHAR(500)   DEFAULT NULL,
  `image`       VARCHAR(500)   DEFAULT NULL,
  `event_date`  VARCHAR(100)   DEFAULT NULL,
  `venue`       VARCHAR(255)   DEFAULT NULL,
  `status`      TINYINT(1)     NOT NULL DEFAULT 1,
  `sort_order`  INT            NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

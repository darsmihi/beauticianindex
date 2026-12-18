-- =============================================================================
-- database/seeds/0001_initial_seed.sql
-- Initial seed data for FRESH local/staging databases ONLY.
-- DO NOT run automatically on production! Existing plans/data are preserved
-- via INSERT IGNORE, but production already has its configured records.
-- =============================================================================

INSERT IGNORE INTO `categories_tbl` (`category_id`, `name`, `slug`, `icon`, `description`, `sort_order`) VALUES
  (1, 'Beauty Parlour', 'beauty-parlour', 'bi-scissors',      'Salons, hair styling, skincare, and parlour services', 1),
  (2, 'Makeup Artist',  'makeup-artist',  'bi-brush',         'Bridal, party, and professional makeup artists',       2),
  (3, 'Beauty Academy', 'beauty-academy', 'bi-mortarboard',   'Beauty training institutes and certification courses', 3),
  (4, 'Shops',          'shops',          'bi-bag-heart',     'Beauty products, cosmetics, and equipment stores',     4),
  (5, 'Events',         'events',         'bi-calendar-event','Workshops, expos, and beauty community events',        5);

INSERT IGNORE INTO `listing_plans_tbl` (`plan_id`, `name`, `description`, `base_price`, `duration_days`, `is_active`) VALUES
  (1, 'Annual Listing Plan', '12-month featured directory listing with full profile, gallery, services, and reviews.', 299900, 365, 1);

INSERT IGNORE INTO `site_settings_tbl` (`setting_key`, `setting_value`) VALUES
  ('carousel_enabled', '1'),
  ('home_events_enabled', '1');

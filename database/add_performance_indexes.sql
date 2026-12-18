-- ============================================================
-- Beautician Index – Performance Indexes
-- Applies crucial indexes to prevent Full-Table Scans 
-- on heavy traffic filters and search operations.
-- ============================================================

-- 1. listings_tbl: Core Directory Search & Filtering
-- Most queries filter by `status = 'active'`, `category_id`, or `is_featured`.
-- The search bar queries `city` natively.
ALTER TABLE `listings_tbl`
  ADD INDEX `idx_status` (`status`),
  ADD INDEX `idx_is_featured` (`is_featured`),
  ADD INDEX `idx_city` (`city`),
  ADD INDEX `idx_category_status` (`category_id`, `status`);

-- 2. payments_tbl: Admin Dashboards & User Order History
-- Admin dashboards order by `created_at` DESC frequently, and filter by status.
ALTER TABLE `payments_tbl`
  ADD INDEX `idx_status` (`status`),
  ADD INDEX `idx_created_at` (`created_at`);

-- 3. reviews_tbl: Public Profile Aggregation
-- The listing profile pulls all approved reviews for a single listing ID. 
-- Adding a composite index dramatically speeds up the read + where clause.
ALTER TABLE `reviews_tbl`
  ADD INDEX `idx_listing_approved` (`listing_id`, `is_approved`);

-- Note: `products_tbl` (if exists from Phase 8) will be indexed separately if active, 
-- but ensuring core schema is optimized first.

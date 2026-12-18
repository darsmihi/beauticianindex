-- ============================================================
-- Beautician Index – Performance Audit
-- Add missing indexes to improve query speeds under high traffic
-- ============================================================

-- 1. Listings Table Optimization
-- Often queried by status (active), slug (view details), and category_id (filtering)
ALTER TABLE `listings_tbl`
  ADD INDEX `idx_status` (`status`),
  ADD INDEX `idx_category_status` (`category_id`, `status`),
  ADD INDEX `idx_slug` (`slug`);

-- 2. Categories Table Optimization
-- Queried constantly by slug for category pages, and sorted
ALTER TABLE `categories_tbl`
  ADD INDEX `idx_slug` (`slug`),
  ADD INDEX `idx_sort_order` (`sort_order`);

-- 3. Reviews Table Optimization
-- Queried by listing_id and is_approved status to calculate averages
ALTER TABLE `reviews_tbl`
  ADD INDEX `idx_listing_approved` (`listing_id`, `is_approved`);

-- 4. Payments Table Optimization
-- Often looked up by razorpay_order_id during webhook verification
ALTER TABLE `payments_tbl`
  ADD INDEX `idx_razorpay_order` (`razorpay_order_id`);

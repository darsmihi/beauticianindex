-- =============================================================================
-- 0005_purge_bot_reviews.sql
-- Removes legacy automated bot/spam rows from reviews_tbl (Russian/link/SQLi
-- placeholder probes & unapproved bot queue) without affecting legitimate
-- customer reviews (English / Indian languages with is_approved = 1).
-- =============================================================================

DELETE FROM `reviews_tbl`
WHERE `is_approved` = 0
   OR LOWER(TRIM(`user_name`)) = 'your name'
   OR LOWER(`user_email`) LIKE '%email (optional)%'
   OR `user_email` REGEXP '["\'\\\\()]'
   OR CONCAT(`user_name`, ' ', COALESCE(`comment`, '')) REGEXP '<[[:space:]]*[a-z/]|href=|src=|https?://|t\\.me/|wa\\.me/|bit\\.ly/|tinyurl\\.|www\\.|\\.(ru|su|by|ua|kz|cn|tk|pw|cc|ws|casino|xyz|cfd|icu)([^[:alnum:]_]|$)|[a-z0-9-]+\\.(com|net|org|in|info|biz|top|club|shop|online|store|click)[/?>]|@[a-z0-9_]*bot([^[:alnum:]_]|$)'
   OR CONCAT(`user_name`, ' ', COALESCE(`comment`, '')) REGEXP '[А-Яа-яЁё]';

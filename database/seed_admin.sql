-- ============================================================
-- seed_admin.sql  –  Insert the admin user into the production DB
-- Run ONCE in phpMyAdmin → SQL tab on the production database
-- ============================================================

-- The password below is:  Admin@123
-- Change it immediately after first login!

INSERT INTO `users_tbl`
    (`name`, `email`, `password_hash`, `role`, `is_active`, `created_at`)
VALUES
    (
        'Admin',
        'admin@beauticianindex.com',
        '$2y$12$OjBW4pj7xKuYvwhDHWgNtelepsaU21F.erKGefnQeqUjbsigo2OcG',
        'admin',
        1,
        NOW()
    )
ON DUPLICATE KEY UPDATE
    `password_hash` = VALUES(`password_hash`),
    `role`          = 'admin',
    `is_active`     = 1;

-- ── Verify it was inserted ────────────────────────────────────
SELECT user_id, name, email, role, is_active FROM users_tbl WHERE email = 'admin@beauticianindex.com';

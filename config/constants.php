<?php
// ============================================================
// config/constants.php – Application-wide constants
// ============================================================

// ── App Identity ─────────────────────────────────────────────
define('APP_NAME',    'Beautician Index');
define('APP_TAGLINE', 'One click to connect with Beauticians');
define('APP_VERSION', '1.0.0');

// BASE_PATH must be defined before this file is loaded (done in index.php)
// APP_URL  must be defined before this file is loaded

// ── Roles ────────────────────────────────────────────────────
define('ROLE_ADMIN',     'admin');
define('ROLE_BUSINESS',  'business');
define('ROLE_END',       'end');
define('DEVELOPER_EMAIL', strtolower(trim((string)(getenv('BI_DEVELOPER_EMAIL') ?: 'darshannair1117@gmail.com'))));

// ── Listing Status ───────────────────────────────────────────
define('STATUS_PENDING',  'pending');
define('STATUS_ACTIVE',   'active');
define('STATUS_DISABLED', 'disabled');

// ── Listing feature & media limits (Single Source of Truth) ────
define('MAX_WORK_PHOTOS', 8);

// ── Pagination ───────────────────────────────────────────────
define('PER_PAGE', 12);

// ── Multi-step form steps ────────────────────────────────────
define('LISTING_STEPS', 5);

// ── Reviews ──────────────────────────────────────────────────
define('MAX_RATING', 5);
define('MIN_RATING', 1);

// ── Flash message types ──────────────────────────────────────
define('FLASH_SUCCESS', 'success');
define('FLASH_ERROR',   'danger');
define('FLASH_INFO',    'info');
define('FLASH_WARNING', 'warning');

// ── Social / Contact ─────────────────────────────────────────
define('SUPPORT_EMAIL', 'info@beauticianindex.com');
define('WHATSAPP_BASE', 'https://wa.me/');
define('MAPS_BASE',     'https://www.google.com/maps/search/?api=1&query=');

// ── Google reCAPTCHA v3 Keys (configured strictly via .env) ──
define('RECAPTCHA_SITE_KEY',   getenv('BI_RECAPTCHA_SITE_KEY')   ?: '');
define('RECAPTCHA_SECRET_KEY', getenv('BI_RECAPTCHA_SECRET_KEY') ?: '');

// ── Indian States & Union Territories (single source of truth) ──
const INDIAN_STATES = [
    'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
    'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka',
    'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram',
    'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana',
    'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
    'Andaman and Nicobar Islands', 'Chandigarh', 'Dadra and Nagar Haveli and Daman and Diu',
    'Delhi', 'Jammu and Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry',
];

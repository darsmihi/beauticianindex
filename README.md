# Beautician Index

Production PHP + MySQL directory platform for beauty parlours, makeup artists, beauty academies, shops, and events.

## Architecture Overview
- **Front Controller:** `index.php` (dispatches clean URLs and `?page=...` routes to controllers)
- **Controllers:** `controllers/` (`HomeController`, `ListingController`, `AddListingController`, `AuthController`, `PaymentController`, `DashboardController`, `AdminController`)
- **Models:** `models/` (PDO prepared statements + file object caching in `config/object_cache.php`)
- **Views:** `views/` (light-only Bootstrap 5 interface using brand palette `#a62a60`, `#db6c7c`, `#fdf0f3`, `#ffffff`)
- **Configuration:** `config/` (all secrets loaded strictly from `.env` via `config/env_loader.php`)
- **Database Migrations:** `database/migrations/` + CLI runner `database/migrate.php`

## Local Development Setup (WAMP / PHP 8.2)
1. Copy `.env.example` to `.env` and fill in local database credentials (never commit `.env`).
2. Create an empty MySQL database and run:
   ```powershell
   php database/migrate.php
   ```
   *(For a brand-new local database only, optionally import `database/seeds/0001_initial_seed.sql`.)*
3. Keep `BI_LOCAL_DEV_LOGIN=0` and `BI_LOCAL_PAYMENT_BYPASS=0` unless testing locally on loopback.
4. Run PHP syntax checks before pushing:
   ```powershell
   php -l index.php
   ```

## Deployment & Operations
See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for the complete **Local → GitHub → Hostinger** deployment workflow, database migration order, backup procedures, and rollback instructions.

## Security Rules
- Never commit `.env`, database dumps (`*.sql` outside `database/migrations/`), backup archives (`*.zip`), logs, or user `uploads/`.
- All live credentials (MySQL, Razorpay, Google OAuth, reCAPTCHA, SMTP, Cron key) belong strictly in Hostinger's `.env` file (recommended: one folder above `public_html`).

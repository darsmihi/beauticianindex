# Beautician Index — GitHub & Hostinger Deployment Guide

This guide gives you a safe, repeatable workflow:

**Local Development → GitHub (`staging` / `main`) → Hostinger → Live Website**

It ensures updates **never** overwrite your live `.env`, customer `uploads/`, database records, or pricing plans.

---

## 1. Deployment Method Comparison

| Method | Best For | Why |
|---|---|---|
| **GitHub Actions → SSH + `rsync`** *(Recommended)* | Hostinger plans with SSH access | Runs PHP syntax & secret checks **before** deploying; `rsync --exclude` guarantees `.env`, `uploads/`, `storage/`, and `cache/` are untouched; clears stale cache automatically. |
| **GitHub Actions → SFTP** *(Fallback)* | Hostinger plans without SSH | Works over FTP/SFTP credentials using an exclude list; DB migrations are run manually via phpMyAdmin. |
| **Hostinger Native Git** | Simple static sites only | Risky for live apps with `uploads/` and `.env` inside `public_html`; has no pre-deploy test gate or migration step. |

---

## 2. One-Time Setup: Push Project to Private GitHub Repo

> **Important:** Make sure `.gitignore` is intact before running `git add`. It automatically blocks `.env`, `u194459539_beautician.sql`, `v1.zip`, `config/error.log`, `uploads/*`, `cache/*`, and `*.sqlite`.

1. On [GitHub](https://github.com/new), create a **Private** repository named `beauticianindex` (do **not** initialize with README/license).
2. In PowerShell inside `l:\wamp64\www\beauticianindex`:
   ```powershell
   git init -b main
   git status          # DOUBLE-CHECK: u194459539_beautician.sql, v1.zip, .env, uploads/ must NOT appear!
   git add .
   git commit -m "Initial hardened Beautician Index release (Phases 1-6)"
   git remote add origin https://github.com/<YOUR_ORG_OR_USER>/beauticianindex.git
   git push -u origin main
   ```
3. Create the `staging` branch:
   ```powershell
   git checkout -b staging
   git push -u origin staging
   git checkout main
   ```
4. In GitHub **Settings → Branches**, protect `main`:
   - Enable **Require status checks to pass before merging** → select `PHP 8.2 Syntax Check`.

---

## 3. One-Time Setup: Hostinger Server

1. **Back up everything first** (hPanel → Files backup + phpMyAdmin SQL export).
2. **Clean webroot:** Download `u194459539_beautician.sql` and `v1.zip` to safe offline storage, then **delete them from Hostinger `public_html`**.
3. **Create production `.env`** (recommended: **one folder above `public_html`**, e.g. `/home/u194459539/domains/beauticianindex.com/.env` — `config/env_loader.php` checks there first, then project root `.env`):
   - Copy values from `.env.example` using **newly rotated** credentials:
     - `BI_APP_URL=https://beauticianindex.com/`
     - `BI_ALLOWED_HOSTS=beauticianindex.com,www.beauticianindex.com`
     - `BI_DB_HOST`, `BI_DB_PORT`, `BI_DB_NAME`, `BI_DB_USER`, `BI_DB_PASS`
     - `BI_RZP_KEY`, `BI_RZP_SECRET`, `BI_RZP_WEBHOOK_SECRET`
     - `BI_GOOGLE_CLIENT_ID`, `BI_GOOGLE_CLIENT_SECRET`
     - `BI_RECAPTCHA_SITE_KEY`, `BI_RECAPTCHA_SECRET_KEY`
     - `BI_CRON_KEY` (long random string)
     - `BI_SMTP_HOST`, `BI_SMTP_PORT`, `BI_SMTP_SECURE`, `BI_SMTP_USER`, `BI_SMTP_PASS`, `BI_SMTP_FROM`
     - `BI_DEBUG_ENABLED=0`, `BI_LOCAL_DEV_LOGIN=0`, `BI_LOCAL_PAYMENT_BYPASS=0`
   - Set file permission on `.env` to `0600`.
4. **Configure Razorpay Webhook:**
   - Razorpay Dashboard → **Settings → Webhooks → Add New Webhook**
   - URL: `https://beauticianindex.com/index.php?page=razorpay_webhook`
   - Secret: exact match of `BI_RZP_WEBHOOK_SECRET`
   - Events: `payment.captured`, `order.paid`
5. **Check permissions:** Directories `0755`, files `0644`. Ensure `uploads/`, `cache/`, and `storage/` are writable by PHP.
6. **Set up Private Developer-Only Logs (outside `public_html`):**
   ```bash
   mkdir -p /home/u194459539/bi_private_logs
   chmod 700 /home/u194459539/bi_private_logs
   ```
   Add to your production `.env`:
   - `BI_LOG_DIR=/home/u194459539/bi_private_logs/`
   - `BI_LOG_RETENTION_DAYS=60`
   - Optional web viewer (leave `BI_DEV_LOG_KEY` empty for SSH-only mode, returning `404` to everyone including normal admins):
     - `BI_DEV_LOG_KEY=<32+ random characters or bcrypt hash>`
     - `BI_DEV_LOG_SLUG=<unguessable custom slug>`
     - `BI_DEV_LOG_IPS=<optional comma-separated static IPs>`
   Read logs anytime over SSH (even if MySQL or Apache has an error):
   ```bash
   cd /home/u194459539/domains/beauticianindex.com/public_html
   php helpers/dev_logs_cli.php errors --tail=50
   php helpers/dev_logs_cli.php auth --grep=failed
   php helpers/dev_logs_cli.php req REQ-XXXXXXXX
   ```
7. **Optional Daily Cron Job (Subscription Expiry Reminders — after running `php database/migrate.php` and setting SMTP in `.env`):**
   In **Hostinger hPanel → Advanced → Cron Jobs**, schedule **once daily** (e.g. `0 9 * * *`):
   ```bash
   php /home/u194459539/domains/beauticianindex.com/public_html/helpers/send_expiry_reminders.php
   ```
   Test safely first with `--dry-run`.

---

## 4. Connect GitHub Actions to Hostinger (SSH + `rsync`)

1. Enable SSH in **Hostinger hPanel → Advanced → SSH Access**. Note your Host, Port (usually `65002`), Username, and full path to `public_html` (e.g. `/home/u194459539/domains/beauticianindex.com/public_html`).
2. Generate a dedicated deploy SSH key on your PC (no passphrase for CI):
   ```powershell
   ssh-keygen -t ed25519 -C "github-actions-deploy" -f "$env:USERPROFILE\.ssh\bi_deploy" -N ""
   ```
3. Paste the contents of `bi_deploy.pub` into Hostinger hPanel → **SSH Access → Add SSH Key**.
4. In GitHub repo **Settings → Secrets and variables → Actions → New repository secret**, add:
   - `HOSTINGER_SSH_HOST` (e.g., `123.45.67.89` or SSH host from hPanel)
   - `HOSTINGER_SSH_PORT` (`65002`)
   - `HOSTINGER_SSH_USER` (e.g., `u194459539`)
   - `HOSTINGER_SSH_KEY` (full contents of private key `bi_deploy`)
   - `HOSTINGER_PROD_PATH` (exact `public_html` path on Hostinger, **double-check trailing path carefully!**)

> **If your Hostinger plan does NOT include SSH:** Replace the `deploy-production` SSH steps with `SamKirkland/FTP-Deploy-Action@v4.3.5` using SFTP/FTPS secrets and the same `exclude` list (`.env`, `.env.*`, `uploads/**`, `storage/**`, `cache/*.html`, `cache/*.dat`, `.git/**`, `.github/**`, `*.zip`, `u194459539_beautician.sql`).

---

## 5. Safe Workflow for Every Future Update

### Code-Only Changes (PHP / CSS / JS / HTML)
1. Test locally.
2. Commit & push to `staging` (verify on staging if configured).
3. Merge/push to `main`.
4. GitHub Actions automatically runs `php -l` + secret scan → deploys changed files via `rsync` → clears `cache/*.html` & `cache/*.dat`.
5. Run a quick live smoke test (homepage, search, listing detail, login, admin).

### Updates That Include Database Changes
Always run migrations **before** deploying code that relies on new columns/tables:
1. Commit new numbered SQL file inside `database/migrations/` (never edit an already-applied migration!).
2. Test migration on staging first: `php database/migrate.php --dry-run` then `php database/migrate.php`.
3. Take a verified production MySQL backup via **phpMyAdmin** or `mysqldump`.
4. Run on production via SSH:
   ```bash
   cd /home/u194459539/domains/beauticianindex.com/public_html
   php database/migrate.php --status
   php database/migrate.php
   ```
   *(If no SSH, import the new `.sql` file in phpMyAdmin and insert its version/checksum into `schema_migrations_tbl`. Pending migrations include `0004_admin_client_drafts.sql` for Admin Client Onboarding & Payment Links.)*
5. Push/merge to `main` to deploy the matching PHP code.
6. Run post-deployment smoke test.

---

## 6. Backup & Rollback Guide

> **Golden Rule:** Never restore an old database backup over newer live production data during a code rollback — you would lose new customer accounts, listings, and payments.

| Component | How to Back Up | How to Roll Back Safely |
|---|---|---|
| **Source Code** | Tag releases on `main` (`git tag v1.0.0 && git push --tags`). | Run `git revert <bad-commit>` and push to `main`. GitHub Actions redeploys cleanly and clears cache. |
| **Database** | Automated Hostinger daily backups + manual phpMyAdmin export before every migration. | Prefer **additive** migrations (add nullable columns first; drop old columns later). Only restore a full DB dump if data was corrupted while site is in maintenance mode. |
| **Uploads (`uploads/`)** | Weekly Hostinger backup / offline copy. | Never touched by `rsync` deploys. Restore only missing/damaged files from backup. |
| **Config (`.env`)** | Encrypted offline copy in password manager. | Never committed to Git. Restore directly on Hostinger if accidentally changed. |

---

## 7. Quick Post-Deployment Smoke Test Checklist
- [ ] Homepage loads over HTTPS with light theme (even with OS Dark Mode ON) and existing SVG ad banners visible.
- [ ] Search, Featured filter (`?page=search&featured=1`), Shop (`?page=shop`), and Listing Detail pages load cleanly.
- [ ] Registration page loads with zero console errors; Login & POST Logout work.
- [ ] Admin Overview, Client Onboarding (`?page=admin_client_listings`), Listings filters/toggles/pagination, Ads order drag/arrows, and Payment Report work.
- [ ] Direct requests to `/.env`, `/config/db_config.php`, `/geocode.php`, `/storage/`, and `/u194459539_beautician.sql` return `403` or `404`.
- [ ] Razorpay Webhook test event returns HTTP `200`.

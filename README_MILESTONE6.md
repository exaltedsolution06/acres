# Milestone 6 – Hardening, readiness checks and release documents

Overlay on everything before it:

```bash
unzip -o realestate-m6.zip -d .
php artisan test
php artisan marketplace:doctor
```
No new migration. Overwrites (patched earlier files): `routes/web.php`, `routes/console.php`, `routes/properties.php`,
`NotificationController.php`, `RequirementController.php`, `HomeController.php`, `PropertySearch.php`, `PrepareUploads.php`,
`public/uploads/.htaccess`, `layouts/admin.blade.php`. Add `.env` values from `.env.production.example` as needed
(`CSP_MODE`, `ADMIN_IP_ALLOWLIST`, session settings).

## What is new
- **Security audit and fixes**: see `docs/SECURITY_REVIEW.md` for the method, eight findings (two medium: a bypassable
  notification-link check and an un-gated requirement page), what was verified sound, and residual risks.
- **Security headers** on every page (nosniff, frame, referrer, permissions, HSTS over HTTPS in production, Content-Security-Policy
  in `report-only` by default), `no-store` and `noindex` on private pages, and an optional **admin IP allowlist**.
- **System checks**: `php artisan marketplace:doctor [--strict] [--json]` and Admin > System status verify environment, PHP and
  extensions, database and seed data, writable folders and upload safety, queue and cron heartbeat, email, SMS, Razorpay and
  GST settings, and session/cache/CSP settings. A failing check says exactly what to run or set.
- **Demo data**: `php artisan db:seed --class=DemoSeeder` creates three demo accounts (password `Password123`) and 22 sample listings
  (refuses to run in production).
- **Deployment kit**: `.htaccess` for `public_html` (HTTPS redirect, hidden files blocked), `backup.sh` (database and uploads, 14-day
  retention), `assemble.sh` (rebuilds the full project from the delivery zips, including the two fix zips), `.env.production.example`.
- **Documents** in `docs/`: `DEPLOYMENT.md` (cPanel step by step, cron, backups and restore, updating, troubleshooting),
  `GO_LIVE_CHECKLIST.md`, `SMOKE_TEST.md` (a 45-minute click-through with expected results), `SECURITY_REVIEW.md`.

## Honest status
The code has never been run by its author: every milestone was checked for syntax and structure only. The tests describe the
intended behaviour and are the quickest way to find mistakes: run `php artisan test`, fix or report failures, then do the
smoke test on a local copy before touching a live server. Payments, SMS and email were never exercised against real providers.

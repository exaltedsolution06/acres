# Deploying on cPanel (public_html as the web root)

Paths below use `ACCOUNT` for your cPanel username. Adjust the PHP binary name to what your host shows
(for example `/usr/local/bin/php` or `/usr/local/bin/ea-php82`).

## 1. What the server needs
- PHP 8.2 or newer (cPanel > MultiPHP Manager), extensions: mbstring, openssl, pdo_mysql, tokenizer, xml, ctype, json,
  fileinfo, **gd**, exif, curl.
- MySQL 8 or MariaDB 10.6+. SSH access makes this far easier (Composer, artisan). Without SSH, build `vendor/` on a machine
  with the same PHP version and upload it.
- PHP settings (MultiPHP INI Editor): `upload_max_filesize = 32M`, `post_max_size = 32M`, `memory_limit = 256M`.
- A cron job (cPanel > Cron Jobs). No queue daemon is needed: the scheduler runs the queue every minute.

## 2. Folder layout
```
/home/ACCOUNT/
  realestate_app/        <- the whole Laravel project (private, NOT web-accessible)
    .env  app/  vendor/  storage/  bootstrap/  ...
  public_html/           <- web root
    index.php            <- from deploy/public_html/index.php
    .htaccess            <- from deploy/public_html/.htaccess
    robots.txt  favicon.ico
    uploads/             <- public uploads (photos, banners, blog images)
```
Never put `.env`, `vendor`, `storage` or the source folders inside `public_html`. Verification documents live in
`realestate_app/storage/app/private/documents`, outside the web root.

## 3. Install
1. Create the database and a database user in cPanel (MySQL Databases).
2. Upload and extract the project into `/home/ACCOUNT/realestate_app`.
   (To rebuild it from the delivery zips: `composer create-project laravel/laravel realestate_app "^12.0"`, then
   `bash deploy/scripts/assemble.sh realestate_app /path/to/zips`.)
3. `cd ~/realestate_app && composer install --no-dev --optimize-autoloader`
4. `cp .env.production.example .env` and fill every value (database, `APP_URL`, `UPLOADS_PATH=/home/ACCOUNT/public_html/uploads`,
   mail, SMS, Razorpay, company GST details). Then `php artisan key:generate`.
5. Copy `deploy/public_html/index.php` and `deploy/public_html/.htaccess` into `public_html`. If your folder is not
   `realestate_app`, edit the path at the top of `index.php`.
6. ```
   php artisan migrate --force
   php artisan db:seed --force                      # fresh install only: roles, features, sample packages, catalogue, notification settings, billing packs
   php artisan marketplace:create-admin you@example.com --name="Your Name"
   php artisan marketplace:prepare-uploads          # creates upload folders and blocks script execution in them
   php artisan marketplace:write-robots             # writes public_html/robots.txt with your sitemap URL (copy it into public_html if it lands elsewhere)
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   php artisan marketplace:doctor                   # must show no FAIL lines
   ```
   `UPLOADS_PATH` must be set before `config:cache`, otherwise the cached config points uploads at the wrong folder.
7. Cron (every minute):
   `* * * * * /usr/local/bin/php /home/ACCOUNT/realestate_app/artisan schedule:run >> /dev/null 2>&1`
   After a minute, `marketplace:doctor` (or Admin > System status) shows the scheduler heartbeat as passing.
8. Admin > Packages: review the sample plans and prices (they are illustrations). Admin > Site settings, Pages, FAQs.

Sample demo data for a test server only: `php artisan db:seed --class=DemoSeeder` (refuses to run in production).

## 4. Email, SMS and payments
- **Email**: set `MAIL_*`. Add SPF and DKIM records for your sending domain (cPanel > Email Deliverability) so messages
  are not marked as spam. Notifications are queued; the cron entry above delivers them.
- **SMS (OTP)**: set `SMS_DRIVER=http` and your provider's URL, headers and field names. In India you must register the
  sender ID and the OTP message template (DLT); the text in `OtpService::send()` must match the approved template.
- **Razorpay**: complete KYC, put live keys in `.env`, and add a webhook to `https://YOUR-DOMAIN/webhooks/payments/razorpay`
  with events `payment.captured`, `order.paid`, `payment.failed`, `refund.processed` and the same secret as
  `RAZORPAY_WEBHOOK_SECRET`. Test with test keys first: one successful payment, one failed payment, one refund.

## 5. Backups
- `deploy/scripts/backup.sh` writes a compressed database dump and an archive of uploads and verification documents,
  and deletes copies older than 14 days. Cron example: `30 2 * * * /home/ACCOUNT/realestate_app/deploy/scripts/backup.sh >> /home/ACCOUNT/backups/backup.log 2>&1`
- A backup on the same account is not a backup. Copy `/home/ACCOUNT/backups` to another place daily (another server, cloud
  storage, or cPanel's own off-site backup option).
- **Practice a restore once** before launch: create a scratch database, `gunzip < db-....sql.gz | mysql ...`, check it opens.
- Restore: put the files back, import the SQL, run `php artisan migrate --force` (no-op if current), `php artisan optimize:clear`, then `config:cache`.

## 6. Logs and monitoring
- `LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=14` keeps `storage/logs` small. Check it after launch day and weekly.
- Watch Admin > System status and `marketplace:doctor` output. A failing scheduler, a stuck queue or failed jobs show up there.
- Optional: an uptime monitor on `https://YOUR-DOMAIN/up` and an error tracker such as Sentry.

## 7. Updating
```
php artisan down
# upload the new files over realestate_app (never overwrite .env or storage/)
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan marketplace:doctor
php artisan up
```
Rollback: `php artisan down`, restore the previous files and the pre-update database backup, clear caches, `php artisan up`.
Take a backup immediately before every update. Do not run seeders on update.

## 8. Troubleshooting
| Symptom | Check |
|---|---|
| 500 error, blank page | `storage/logs/laravel-DATE.log`; folder permissions (`storage` and `bootstrap/cache` writable); PHP version; `.env` exists |
| "Class not found", missing vendor | `composer install` was not run, or `vendor/` was built for another PHP version |
| Images and uploads do not show | `UPLOADS_PATH` points to `public_html/uploads`; `ASSET_URL` and `APP_URL` are right; run `config:cache` again after changing `.env` |
| 419 Page Expired on every form | `SESSION_SECURE_COOKIE=true` while the site is opened over http; clear cookies; `APP_URL` matches the address |
| Too many redirects | The host terminates HTTPS at a proxy: in `bootstrap/app.php` add `->withMiddleware(function ($m) { $m->trustProxies(at: '*'); })` |
| OTP not arriving | `SMS_DRIVER=http`, provider URL and template; look for the provider's error in the log |
| Emails not arriving | The cron entry runs; `php artisan queue:failed`; SMTP details; SPF/DKIM |
| Customer paid, plan not active | The webhook is configured with the right secret; Admin > Payments > the payment's gateway log |
| A feature seems to ignore your edit | `php artisan optimize:clear` then `config:cache`, `route:cache`, `view:cache` |

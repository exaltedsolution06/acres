<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\NotificationSetting;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\PropertyCategory;
use App\Models\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Readiness checks used by `php artisan marketplace:doctor` and the admin System status page. */
class SystemCheck
{
    public const PASS = 'pass';
    public const INFO = 'info';
    public const WARN = 'warn';
    public const FAIL = 'fail';

    private array $results = [];

    /** @return array<int, array{group: string, label: string, status: string, detail: string}> */
    public function run(): array
    {
        $this->results = [];
        $production = app()->isProduction();

        $this->environment($production);
        $this->php();
        $this->database();
        $this->storage();
        $this->queueAndScheduler($production);
        $this->integrations($production);
        $this->security($production);

        return $this->results;
    }

    /** @return array{pass: int, info: int, warn: int, fail: int} */
    public function summary(array $results): array
    {
        $counts = [self::PASS => 0, self::INFO => 0, self::WARN => 0, self::FAIL => 0];

        foreach ($results as $r) {
            $counts[$r['status']]++;
        }

        return $counts;
    }

    private function add(string $group, string $label, string $status, string $detail = ''): void
    {
        $this->results[] = compact('group', 'label', 'status', 'detail');
    }

    private function environment(bool $production): void
    {
        $g = 'Environment';
        $this->add($g, 'APP_KEY is set', config('app.key') ? self::PASS : self::FAIL, config('app.key') ? '' : 'Run php artisan key:generate.');
        $debug = (bool) config('app.debug');
        $this->add($g, 'APP_DEBUG is off', ! $debug ? self::PASS : ($production ? self::FAIL : self::WARN), $debug ? 'Debug pages expose configuration and secrets. It must be false in production.' : '');
        $this->add($g, 'APP_ENV is production', $production ? self::PASS : self::WARN, 'Currently "'.app()->environment().'".');
        $https = str_starts_with((string) config('app.url'), 'https://');
        $this->add($g, 'APP_URL uses https', $https ? self::PASS : ($production ? self::WARN : self::INFO), 'Currently '.config('app.url').'. Links, sitemap and emails use this value.');

        // SEO housekeeping
        $robots = public_path('robots.txt');
        $staleRobots = is_file($robots) && ! str_contains((string) file_get_contents($robots), rtrim((string) config('app.url'), '/').'/sitemap.xml');
        $this->add($g, 'robots.txt points to this site', $staleRobots ? ($production ? self::WARN : self::INFO) : self::PASS, 'public/robots.txt names a different domain. Delete it (the site serves a correct one) or run php artisan marketplace:write-robots.');
    }

    private function php(): void
    {
        $g = 'PHP';
        $this->add($g, 'PHP 8.2 or newer', version_compare(PHP_VERSION, '8.2.0', '>=') ? self::PASS : self::FAIL, 'Running '.PHP_VERSION.'.');

        $missing = array_filter(['mbstring', 'openssl', 'pdo', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo'], fn ($e) => ! extension_loaded($e));
        $this->add($g, 'Required extensions', $missing ? self::FAIL : self::PASS, $missing ? 'Missing: '.implode(', ', $missing) : '');
        $this->add($g, 'GD (photo resizing and thumbnails)', extension_loaded('gd') ? self::PASS : self::WARN, extension_loaded('gd') ? '' : 'Photos would be stored unresized without thumbnails.');
        $this->add($g, 'EXIF (phone photo rotation)', extension_loaded('exif') ? self::PASS : self::WARN, '');

        $upload = $this->bytes((string) ini_get('upload_max_filesize'));
        $post = $this->bytes((string) ini_get('post_max_size'));
        $ok = $upload >= 32 * 1048576 && $post >= 32 * 1048576;
        $this->add($g, 'Upload limits allow 30 MB videos', $ok ? self::PASS : self::WARN, 'upload_max_filesize='.ini_get('upload_max_filesize').', post_max_size='.ini_get('post_max_size').' (set both to 32M or more).');

        $memory = $this->bytes((string) ini_get('memory_limit'));
        $this->add($g, 'Memory limit for image processing', ($memory === -1 || $memory >= 256 * 1048576) ? self::PASS : self::WARN, 'memory_limit='.ini_get('memory_limit').' (256M recommended).');
    }

    private function database(): void
    {
        $g = 'Database';

        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->add($g, 'Connection', self::FAIL, 'Cannot connect: '.$e->getMessage());

            return;
        }

        $this->add($g, 'Connection', self::PASS, DB::connection()->getDriverName());

        $missing = array_filter(['users', 'roles', 'packages', 'subscriptions', 'properties', 'enquiries', 'requirements', 'payments', 'invoices',
            'verification_requests', 'property_reports', 'pages', 'url_redirects', 'notifications', 'jobs'], fn ($t) => ! Schema::hasTable($t));
        $this->add($g, 'Tables are migrated', $missing ? self::FAIL : self::PASS, $missing ? 'Missing: '.implode(', ', $missing).'. Run php artisan migrate --force.' : '');

        if ($missing) {
            return;
        }

        $seeded = Role::count() >= 4 && Package::count() > 0 && PackageFeature::count() > 0 && PropertyCategory::count() > 0;
        $this->add($g, 'Roles, packages, features and catalogue are seeded', $seeded ? self::PASS : self::FAIL, $seeded ? '' : 'Run php artisan db:seed --force on a fresh install.');
        $this->add($g, 'Notification settings are seeded', NotificationSetting::count() > 0 ? self::PASS : self::WARN, 'Run php artisan db:seed --class=NotificationSettingSeeder --force.');
        $admin = Admin::where('role', 'super_admin')->where('is_active', true)->exists();
        $this->add($g, 'A super admin exists', $admin ? self::PASS : self::FAIL, $admin ? '' : 'Run php artisan marketplace:create-admin you@example.com');
    }

    private function storage(): void
    {
        $g = 'Files';

        foreach (['storage/logs' => storage_path('logs'), 'bootstrap/cache' => base_path('bootstrap/cache'), 'storage/framework' => storage_path('framework')] as $label => $path) {
            $this->add($g, "{$label} is writable", is_dir($path) && is_writable($path) ? self::PASS : self::FAIL, $path);
        }

        $uploads = (string) config('filesystems.disks.uploads.root');
        $this->add($g, 'Uploads folder exists and is writable', is_dir($uploads) && is_writable($uploads) ? self::PASS : self::FAIL, $uploads.' (run php artisan marketplace:prepare-uploads)');
        $this->add($g, 'Uploads folder blocks script execution', is_file($uploads.'/.htaccess') ? self::PASS : self::WARN, 'Needs the .htaccess written by marketplace:prepare-uploads (or the equivalent rule on nginx).');

        $private = (string) config('filesystems.disks.private_documents.root');
        $public = realpath(public_path()) ?: public_path();
        $inside = str_starts_with(realpath($private) ?: $private, $public);
        $this->add($g, 'Verification documents are outside the web root', ! $inside ? self::PASS : self::FAIL, $private);
        $this->add($g, 'No .env file in the web root', ! file_exists(public_path('.env')) ? self::PASS : self::FAIL, 'The .env file holds your secrets and must never be reachable by URL.');
        $this->add($g, 'robots.txt exists', is_file(public_path('robots.txt')) ? self::PASS : self::WARN, 'Run php artisan marketplace:write-robots.');
    }

    private function queueAndScheduler(bool $production): void
    {
        $g = 'Background jobs';
        $connection = config('queue.default');
        $this->add($g, 'Queue runs outside the web request', $connection !== 'sync' ? self::PASS : ($production ? self::WARN : self::INFO), "QUEUE_CONNECTION={$connection}. With sync, emails and alerts slow down the page that triggers them.");

        if ($connection === 'database' && Schema::hasTable('jobs')) {
            $oldest = DB::table('jobs')->min('created_at');
            $stuck = $oldest && \Illuminate\Support\Carbon::createFromTimestamp($oldest)->diffInMinutes(now()) > 15; // older date first: Carbon 3 diffs are signed
            $this->add($g, 'Queue is being processed', $stuck ? self::WARN : self::PASS, $stuck ? 'Jobs have waited more than 15 minutes. Check that the cron entry runs schedule:run every minute.' : DB::table('jobs')->count().' waiting.');
            $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
            $this->add($g, 'No failed jobs', $failed === 0 ? self::PASS : self::WARN, $failed ? "{$failed} failed. Inspect with php artisan queue:failed." : '');
        }

        $beat = Cache::get('scheduler.last_run');
        $age = $beat ? (int) \Illuminate\Support\Carbon::parse($beat)->diffInMinutes(now()) : null;
        $this->add($g, 'Scheduler (cron) is running', ($age !== null && $age <= 5) ? self::PASS : ($production ? self::WARN : self::INFO),
            $beat ? "Last run {$age} minute(s) ago." : 'No heartbeat yet. Add the cron entry and wait a minute.');
    }

    private function integrations(bool $production): void
    {
        $g = 'Email, SMS and payments';
        $mailer = config('mail.default');
        $this->add($g, 'Email is delivered', ! in_array($mailer, ['log', 'array'], true) ? self::PASS : ($production ? self::WARN : self::INFO), "MAIL_MAILER={$mailer}.");
        $from = (string) config('mail.from.address');
        $this->add($g, 'Email sender address is yours', ! in_array($from, ['hello@example.com', ''], true) ? self::PASS : self::WARN, $from);

        $sms = config('sms.driver');
        $smsOk = $sms === 'http' && config('sms.http.url');
        $this->add($g, 'SMS provider configured', $smsOk ? self::PASS : ($production ? self::FAIL : self::INFO), "SMS_DRIVER={$sms}. OTP login and mobile registration need a real provider in production.");

        $driver = config('payments.driver');
        $this->add($g, 'Payment driver is real', $driver === 'razorpay' ? self::PASS : ($production ? self::FAIL : self::INFO), "PAYMENT_DRIVER={$driver}.");

        if ($driver === 'razorpay') {
            $keyId = (string) config('payments.razorpay.key_id');
            $this->add($g, 'Razorpay keys are set', $keyId && config('payments.razorpay.key_secret') ? self::PASS : ($production ? self::FAIL : self::WARN), '');
            $live = str_starts_with($keyId, 'rzp_live_');
            $this->add($g, 'Razorpay keys match the environment', ($production === $live || $keyId === '') ? self::PASS : self::WARN, $production ? 'Production should use rzp_live_ keys.' : 'You are using live keys outside production.');
            $this->add($g, 'Razorpay webhook secret is set', config('payments.razorpay.webhook_secret') ? self::PASS : self::WARN, 'Without it, customers who close the tab after paying are not activated automatically.');
        }

        $company = config('payments.company');
        $this->add($g, 'Invoice company details', ($company['gstin'] && $company['state'] && $company['address']) ? self::PASS : self::WARN, 'Set COMPANY_GSTIN, COMPANY_STATE and COMPANY_ADDRESS so invoices are complete and GST splits correctly.');
    }

    private function security(bool $production): void
    {
        $g = 'Security';
        $secure = (bool) config('session.secure');
        $this->add($g, 'Session cookie is HTTPS-only', $secure ? self::PASS : ($production ? self::WARN : self::INFO), 'Set SESSION_SECURE_COOKIE=true once the site runs on HTTPS.');
        $this->add($g, 'Session cookie is HTTP-only', config('session.http_only') ? self::PASS : self::WARN, '');
        $this->add($g, 'Cache store is shared', config('cache.default') !== 'array' ? self::PASS : ($production ? self::WARN : self::INFO), 'CACHE_STORE=array forgets everything on each request: login throttling and double-click locks stop working.');

        $mode = config('security.csp_mode');
        $this->add($g, 'Content Security Policy', $mode === 'enforce' ? self::PASS : ($mode === 'report-only' ? self::INFO : self::WARN), "CSP_MODE={$mode}. Switch report-only to enforce after browsing the site with the console open.");
        $this->add($g, 'Admin area limited by IP', config('security.admin_ip_allowlist') ? self::PASS : self::INFO, 'Optional: set ADMIN_IP_ALLOWLIST if your team has fixed addresses.');
        $this->add($g, 'Logs rotate daily', config('logging.default') === 'daily' || str_contains((string) config('logging.default'), 'daily') ? self::PASS : self::INFO, 'LOG_CHANNEL=daily with LOG_DAILY_DAYS=14 keeps the log folder small.');
    }

    private function bytes(string $value): int
    {
        $value = trim($value);

        if ($value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }
}

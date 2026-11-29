<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Property;
use App\Models\Requirement;
use App\Models\User;
use App\Notifications\EventNotification;
use App\Services\SystemCheck;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesProperties;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use MakesProperties, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        $this->app['env'] = 'testing';
        parent::tearDown();
    }

    private function resetAuth(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
    }

    private function check(array $results, string $label): array
    {
        foreach ($results as $r) {
            if ($r['label'] === $label) {
                return $r;
            }
        }

        $this->fail("No check named [{$label}].");
    }

    // ---------- security headers ----------

    public function test_every_page_carries_the_basic_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')->assertHeader('Permissions-Policy')
            ->assertHeaderMissing('X-Robots-Tag')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('/no-such-page')->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_content_security_policy_modes(): void
    {
        $this->get('/')->assertHeader('Content-Security-Policy-Report-Only')->assertHeaderMissing('Content-Security-Policy');
        $policy = $this->get('/')->headers->get('Content-Security-Policy-Report-Only');
        foreach (['frame-ancestors', 'checkout.razorpay.com', 'cdn.jsdelivr.net', "object-src 'none'"] as $needle) {
            $this->assertStringContainsString($needle, $policy);
        }

        config(['security.csp_mode' => 'enforce']);
        $this->get('/')->assertHeader('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');

        config(['security.csp_mode' => 'off']);
        $this->get('/')->assertHeaderMissing('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_hsts_is_sent_only_over_https_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');

        $this->app['env'] = 'testing';
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_private_pages_are_not_cached_or_indexed(): void
    {
        foreach (['/login', '/register', '/admin/login', '/dashboard'] as $path) {
            $response = $this->get($path);
            $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'), $path);
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'), $path);
        }

        $this->get('/pricing')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_the_security_wrapper_does_not_break_public_pages(): void
    {
        foreach (['/', '/search', '/pricing', '/faq', '/blog', '/sitemap.xml', '/buy-property-in-kolkata', '/login', '/register', '/admin/login'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    // ---------- admin IP allowlist ----------

    public function test_the_admin_area_can_be_limited_to_listed_addresses(): void
    {
        $this->get('/admin/login')->assertOk(); // no allowlist: open

        config(['security.admin_ip_allowlist' => ['10.1.2.3', '192.168.7.0/24']]);

        $this->get('/admin/login')->assertNotFound();
        $this->get('/admin')->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])->get('/admin/login')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.7.200'])->get('/admin/login')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.8.1'])->get('/admin/login')->assertNotFound();

        $this->get('/')->assertOk(); // the public site is untouched
        $this->postJson('/webhooks/payments/fake', [], ['X-Razorpay-Signature' => 'bad'])->assertStatus(400); // webhooks are not under /admin, so the gateway can still reach them
    }

    // ---------- fixes from the audit ----------

    public function test_notification_links_must_stay_on_this_site(): void
    {
        $user = $this->marketUser(['tenant']);
        $make = fn (string $url) => tap(new EventNotification(['database'], 'T', 'B', $url, 'x'), fn ($n) => $user->notify($n));

        foreach ([url('/enquiries'), 'http://localhost.evil.test/phish', 'https://evil.test/', 'javascript:alert(1)', 'http://user@localhost/x', '//evil.test/x'] as $url) {
            $make($url);
        }

        $this->actingAs($user, 'web');
        foreach ($user->notifications()->get() as $n) {
            $target = $n->data['url'];
            $expected = $target === url('/enquiries') ? $target : route('notifications.index');
            $this->get(route('notifications.open', $n->id))->assertRedirect($expected);
        }
    }

    public function test_requirement_pages_need_the_same_plan_as_browsing_them(): void
    {
        $tenant = $this->marketUser(['tenant']);
        $requirement = Requirement::create(['user_id' => $tenant->id, 'role' => 'tenant', 'purpose' => 'rent', 'title' => 'Flat wanted in Salt Lake', 'city_id' => $this->locality('salt-lake-kolkata')->parent_id, 'status' => 'active', 'expires_at' => now()->addDays(30)]);

        $free = $this->marketUser(['owner']);
        $this->actingAs($free, 'web')->get(route('requirements.show', $requirement))->assertSessionHasErrors('feature');

        $paid = $this->marketUser(['owner']);
        $this->subscribeTo($paid, 'owner-premium');
        $this->actingAs($paid, 'web')->get(route('requirements.show', $requirement))->assertOk()->assertSee('Flat wanted in Salt Lake');
    }

    public function test_public_property_and_landing_pages_are_rate_limited(): void
    {
        foreach (['property.show', 'landing', 'landing.category'] as $name) {
            $this->assertContains('throttle:120,1', Route::getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }
    }

    public function test_the_uploads_htaccess_blocks_scripts_sniffing_and_listing(): void
    {
        Storage::fake('uploads');
        Artisan::call('marketplace:prepare-uploads');

        $rules = file_get_contents(config('filesystems.disks.uploads.root').'/.htaccess');
        foreach (['Require all denied', 'php', '-Indexes', 'nosniff'] as $needle) {
            $this->assertStringContainsString($needle, $rules);
        }
        $this->assertDirectoryExists(config('filesystems.disks.uploads.root').'/properties');
    }

    // ---------- system check ----------

    public function test_the_system_check_flags_unsafe_production_settings(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true, 'payments.driver' => 'fake', 'sms.driver' => 'log', 'cache.default' => 'array', 'session.secure' => false]);

        $results = app(SystemCheck::class)->run();

        $this->assertSame('fail', $this->check($results, 'APP_DEBUG is off')['status']);
        $this->assertSame('fail', $this->check($results, 'Payment driver is real')['status']);
        $this->assertSame('fail', $this->check($results, 'SMS provider configured')['status']);
        $this->assertSame('warn', $this->check($results, 'Cache store is shared')['status']);
        $this->assertSame('warn', $this->check($results, 'Session cookie is HTTPS-only')['status']);
    }

    public function test_the_system_check_passes_a_healthy_setup(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false, 'app.url' => 'https://example.com', 'payments.driver' => 'razorpay', 'payments.razorpay.key_id' => 'rzp_live_abc', 'payments.razorpay.key_secret' => 's',
            'payments.razorpay.webhook_secret' => 'w', 'sms.driver' => 'http', 'sms.http.url' => 'https://sms.example/send', 'cache.default' => 'database', 'session.secure' => true,
            'mail.default' => 'smtp', 'mail.from.address' => 'no-reply@acres.example', 'queue.default' => 'database',
        ]);
        Admin::create(['name' => 'Boss', 'email' => 'boss@example.com', 'password' => 'a-long-password-1', 'role' => 'super_admin', 'is_active' => true]);
        Cache::put('scheduler.last_run', now()->toIso8601String());

        $results = app(SystemCheck::class)->run();

        foreach (['APP_DEBUG is off', 'Payment driver is real', 'SMS provider configured', 'Razorpay keys are set', 'Razorpay keys match the environment', 'Razorpay webhook secret is set',
            'Cache store is shared', 'Session cookie is HTTPS-only', 'Email is delivered', 'A super admin exists', 'Roles, packages, features and catalogue are seeded', 'Scheduler (cron) is running', 'Tables are migrated'] as $label) {
            $this->assertSame('pass', $this->check($results, $label)['status'], $label);
        }
    }

    public function test_test_keys_in_production_and_stale_cron_are_warnings(): void
    {
        $this->app['env'] = 'production';
        config(['payments.driver' => 'razorpay', 'payments.razorpay.key_id' => 'rzp_test_abc', 'payments.razorpay.key_secret' => 's']);
        Cache::put('scheduler.last_run', now()->subMinutes(30)->toIso8601String());

        $results = app(SystemCheck::class)->run();

        $this->assertSame('warn', $this->check($results, 'Razorpay keys match the environment')['status']);
        $this->assertSame('warn', $this->check($results, 'Scheduler (cron) is running')['status']);
    }

    public function test_the_doctor_command_reports_and_sets_its_exit_code(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true]);

        $this->artisan('marketplace:doctor')->expectsOutputToContain('APP_DEBUG is off')->assertFailed();

        Artisan::call('marketplace:doctor', ['--json' => true]);
        $json = json_decode(Artisan::output(), true);
        $this->assertGreaterThan(0, $json['summary']['fail']);
        $this->assertNotEmpty($json['checks']);
    }

    public function test_the_system_page_is_for_super_admins(): void
    {
        $this->actingAs($this->adminUser('staff'), 'admin')->get('/admin/system')->assertForbidden();
        $this->actingAs($this->adminUser(), 'admin')->get('/admin/system')->assertOk()->assertSee('System status')->assertSee('APP_KEY is set')->assertSee('marketplace:doctor');
        $this->resetAuth();
        $this->get('/admin/system')->assertRedirect(route('admin.login'));
    }

    // ---------- demo data ----------

    public function test_the_demo_seeder_builds_a_usable_sample_and_is_repeatable(): void
    {
        $this->seed(DemoSeeder::class);
        $listings = Property::count();
        $users = User::count();

        $this->assertSame(22, $listings); // two listings in each of the 11 seeded localities
        $this->assertTrue(User::where('email', 'broker@demo.test')->first()->hasRole('broker'));
        $this->assertSame(1, Requirement::count());
        $this->get('/search')->assertOk()->assertSee('demo');

        $this->seed(DemoSeeder::class);
        $this->assertSame($listings, Property::count());
        $this->assertSame($users, User::count());

        $this->post('/login', ['email' => 'owner@demo.test', 'password' => 'Password123'])->assertRedirect(route('dashboard'));
    }

    public function test_the_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        app(DemoSeeder::class)->run();

        $this->assertSame(0, User::where('email', 'like', '%@demo.test')->count());
        $this->assertSame(0, Property::count());
    }
}

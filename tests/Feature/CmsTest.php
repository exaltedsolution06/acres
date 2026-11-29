<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Testimonial;
use App\Models\UrlRedirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesProperties;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use MakesProperties, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('uploads');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function resetAuth(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
    }

    private function staff()
    {
        return $this->actingAs($this->adminUser('staff'), 'admin');
    }

    private function boss()
    {
        return $this->actingAs($this->adminUser(), 'admin');
    }

    private function ist(string $modify): string
    {
        return now(config('marketplace.timezone'))->modify($modify)->format('Y-m-d\TH:i');
    }

    private function page(array $overrides = []): Page
    {
        return Page::create($overrides + ['title' => 'About us', 'slug' => 'about-us', 'body' => 'We help people find homes.', 'status' => 'published']);
    }

    // ---------- pages ----------

    public function test_staff_publish_pages_and_markdown_is_sanitised(): void
    {
        $this->staff()->post(route('admin.cms.store', 'pages'), [
            'title' => 'About us', 'status' => 'published', 'show_in_footer' => '1', 'sort_order' => 1,
            'body' => "# Hello\n\n<script>alert('x')</script>\n\n[bad](javascript:alert(1)) and [good](https://example.com)",
        ])->assertSessionHasNoErrors();

        $page = Page::firstOrFail();
        $this->assertSame('about-us', $page->slug);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'cms.pages.created']);

        $this->resetAuth();
        $this->get('/p/about-us')->assertOk()->assertSee('<h1>Hello</h1>', false)->assertSee('https://example.com')
            ->assertDontSee('<script>alert', false)->assertDontSee('javascript:', false)
            ->assertSee('<link rel="canonical" href="'.url('/p/about-us').'">', false);
        $this->get('/')->assertSee('About us'); // footer link
    }

    public function test_drafts_are_hidden_and_slugs_are_unique(): void
    {
        $this->staff()->post(route('admin.cms.store', 'pages'), ['title' => 'Terms', 'body' => 'Draft text', 'status' => 'draft']);
        $this->post(route('admin.cms.store', 'pages'), ['title' => 'Terms', 'body' => 'Second', 'status' => 'published']);

        $this->assertSame(['terms', 'terms-2'], Page::orderBy('id')->pluck('slug')->all());

        $this->resetAuth();
        $this->get('/p/terms')->assertNotFound();
        $this->get('/p/terms-2')->assertOk();
    }

    public function test_page_validation(): void
    {
        $this->page();
        $this->staff();

        $this->post(route('admin.cms.store', 'pages'), ['title' => '', 'body' => 'x', 'status' => 'draft'])->assertSessionHasErrors('title');
        $this->post(route('admin.cms.store', 'pages'), ['title' => 'T', 'body' => 'x', 'status' => 'live'])->assertSessionHasErrors('status');
        $this->post(route('admin.cms.store', 'pages'), ['title' => 'T', 'slug' => 'Bad Slug!', 'body' => 'x', 'status' => 'draft'])->assertSessionHasErrors('slug');
        $this->post(route('admin.cms.store', 'pages'), ['title' => 'T', 'slug' => 'about-us', 'body' => 'x', 'status' => 'draft'])->assertSessionHasErrors('slug');
    }

    public function test_renaming_a_pages_address_keeps_the_old_one_working(): void
    {
        $page = $this->page();

        $this->staff()->put(route('admin.cms.update', ['pages', $page->id]), ['title' => 'About us', 'slug' => 'who-we-are', 'body' => 'We help people.', 'status' => 'published'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('url_redirects', ['from_path' => '/p/about-us', 'to_path' => '/p/who-we-are', 'status' => 301]);
        $this->resetAuth();
        $this->get('/p/about-us')->assertStatus(301)->assertRedirect(url('/p/who-we-are'));
        $this->get('/p/who-we-are')->assertOk();
    }

    public function test_deleting_a_page_removes_it(): void
    {
        $page = $this->page();
        $this->staff()->delete(route('admin.cms.destroy', ['pages', $page->id]))->assertRedirect();

        $this->assertSame(0, Page::count());
        $this->resetAuth();
        $this->get('/p/about-us')->assertNotFound();
    }

    // ---------- blog ----------

    public function test_blog_posts_with_cover_images_json_ld_and_scheduling(): void
    {
        $this->staff()->post(route('admin.cms.store', 'blog'), [
            'title' => 'Buying your first home', 'excerpt' => 'A short guide.', 'body' => "## Step one\n\nSave for a down payment.", 'status' => 'published',
            'cover' => UploadedFile::fake()->image('holiday photo.png', 900, 500),
        ])->assertSessionHasNoErrors();

        $post = BlogPost::firstOrFail();
        $this->assertNotNull($post->published_at); // published without a date goes live now
        $this->assertStringStartsWith('site/blog/', $post->cover_path);
        $this->assertStringNotContainsString('holiday', $post->cover_path);
        Storage::disk('uploads')->assertExists($post->cover_path);

        $this->post(route('admin.cms.store', 'blog'), ['title' => 'Coming soon', 'body' => 'Later.', 'status' => 'published', 'published_at' => $this->ist('+2 days')])->assertSessionHasNoErrors();

        $this->resetAuth();
        $this->get('/blog')->assertOk()->assertSee('Buying your first home')->assertDontSee('Coming soon');
        $this->get('/blog/buying-your-first-home')->assertOk()->assertSee('BlogPosting', false)->assertSee('<h2>Step one</h2>', false)->assertSee('og:image', false);
        $this->get('/blog/coming-soon')->assertNotFound();

        Carbon::setTestNow(now()->addDays(3));
        $this->get('/blog/coming-soon')->assertOk();
    }

    public function test_the_blog_index_paginates_and_renamed_posts_redirect(): void
    {
        foreach (range(1, 10) as $i) {
            BlogPost::create(['title' => "Post {$i}", 'slug' => "post-{$i}", 'body' => 'Body', 'status' => 'published', 'published_at' => now()->subMinutes($i)]);
        }

        $this->get('/blog')->assertOk()->assertSee('Post 1')->assertDontSee('Post 10');
        $this->get('/blog?page=2')->assertOk()->assertSee('Post 10');

        $post = BlogPost::where('slug', 'post-1')->first();
        $this->staff()->put(route('admin.cms.update', ['blog', $post->id]), ['title' => 'Post 1', 'slug' => 'first-post', 'body' => 'Body', 'status' => 'published', 'published_at' => $this->ist('-1 day')]);
        $this->resetAuth();
        $this->get('/blog/post-1')->assertStatus(301)->assertRedirect(url('/blog/first-post'));
    }

    public function test_non_images_are_refused_as_covers(): void
    {
        $this->staff()->post(route('admin.cms.store', 'blog'), ['title' => 'Bad cover', 'body' => 'x', 'status' => 'draft', 'cover' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php')])->assertSessionHasErrors('cover');
        $this->assertSame(0, BlogPost::count());
    }

    // ---------- FAQs and testimonials ----------

    public function test_the_faq_page_groups_questions_and_adds_structured_data(): void
    {
        Faq::create(['question' => 'How do I list a property?', 'answer' => 'Go to **My listings** and post it.', 'category' => 'Listing', 'sort_order' => 1, 'is_active' => true]);
        Faq::create(['question' => 'Hidden question?', 'answer' => 'Hidden', 'category' => 'Listing', 'is_active' => false]);

        $this->get('/faq')->assertOk()->assertSee('How do I list a property?')->assertSee('<strong>My listings</strong>', false)
            ->assertSee('FAQPage', false)->assertDontSee('Hidden question?');
    }

    public function test_testimonials_show_on_the_homepage_unless_switched_off(): void
    {
        $this->staff()->post(route('admin.cms.store', 'testimonials'), [
            'name' => 'Asha Roy', 'role' => 'Tenant', 'city' => 'Kolkata', 'quote' => 'Found my flat in two days.', 'rating' => 5, 'is_active' => '1',
            'photo' => UploadedFile::fake()->image('asha.jpg', 200, 200),
        ])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('site/testimonials/', Testimonial::first()->photo_path);

        $this->resetAuth();
        $this->get('/')->assertSee('Found my flat in two days.')->assertSee('Asha Roy');

        $this->boss()->put(route('admin.settings.update'), $this->settingsPayload(['home_show_testimonials' => null]))->assertSessionHasNoErrors();
        $this->resetAuth();
        $this->get('/')->assertDontSee('Found my flat in two days.');
    }

    public function test_deleting_a_testimonial_removes_its_photo(): void
    {
        $this->staff()->post(route('admin.cms.store', 'testimonials'), ['name' => 'A', 'quote' => 'Great service overall.', 'is_active' => '1', 'photo' => UploadedFile::fake()->image('a.jpg')]);
        $t = Testimonial::firstOrFail();

        $this->delete(route('admin.cms.destroy', ['testimonials', $t->id]));

        Storage::disk('uploads')->assertMissing($t->photo_path);
    }

    // ---------- banners ----------

    private function bannerPayload(array $overrides = []): array
    {
        return $overrides + ['title' => 'Diwali offer', 'placement' => 'home_top', 'image' => UploadedFile::fake()->image('b.jpg', 1200, 200), 'alt' => 'Diwali offer', 'link_url' => 'https://example.com/offer', 'is_active' => '1'];
    }

    public function test_banners_are_for_super_admins_and_links_are_safe(): void
    {
        $this->staff()->get(route('admin.cms.index', 'banners'))->assertForbidden();
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload())->assertForbidden();

        $this->boss();
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['link_url' => 'javascript:alert(1)']))->assertSessionHasErrors('link_url');
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['link_url' => '//evil.example/x']))->assertSessionHasErrors('link_url');
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['link_url' => 'http://insecure.example']))->assertSessionHasErrors('link_url');
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['image' => null]))->assertSessionHasErrors('image');
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['placement' => 'footer']))->assertSessionHasErrors('placement');
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['link_url' => '/pricing']))->assertSessionHasNoErrors();
        $this->assertSame(1, Banner::count());
    }

    public function test_banners_show_by_placement_and_date_and_count_clicks(): void
    {
        $this->boss();
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['title' => 'Home', 'placement' => 'home_top']));
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['title' => 'Search', 'placement' => 'search_top', 'alt' => 'Search banner']));
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['title' => 'Category', 'placement' => 'category_top', 'alt' => 'Category banner']));
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['title' => 'Future', 'placement' => 'home_top', 'alt' => 'Future banner', 'starts_at' => $this->ist('+1 day')]));
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['title' => 'Over', 'placement' => 'home_top', 'alt' => 'Expired banner', 'ends_at' => $this->ist('-1 hour')]));
        $this->post(route('admin.cms.store', 'banners'), $this->bannerPayload(['title' => 'Off', 'placement' => 'home_top', 'alt' => 'Disabled banner', 'is_active' => null]));
        $this->resetAuth();

        $this->get('/')->assertSee('Diwali offer', false)->assertSee('sponsored', false)->assertSee('Advertisement')
            ->assertDontSee('Future banner', false)->assertDontSee('Expired banner', false)->assertDontSee('Disabled banner', false);
        $this->get('/search')->assertSee('Search banner', false)->assertDontSee('Category banner', false);
        $this->get('/buy-property-in-kolkata/apartment-flat')->assertSee('Category banner', false);

        $home = Banner::where('title', 'Home')->first();
        $this->get(route('banners.go', $home))->assertStatus(302)->assertRedirect('https://example.com/offer');
        $this->assertSame(1, $home->fresh()->clicks);
        $this->get(route('banners.go', Banner::where('title', 'Off')->first()))->assertNotFound();
    }

    // ---------- settings ----------

    private function settingsPayload(array $overrides = []): array
    {
        $base = ['hero_title' => 'Your next home starts here', 'hero_subtitle' => 'Owners, tenants, buyers and brokers.', 'home_show_testimonials' => '1', 'home_show_blog' => '1'];

        return array_filter($overrides + $base, fn ($v) => $v !== null);
    }

    public function test_settings_are_for_super_admins_and_take_effect_immediately(): void
    {
        $this->staff()->get(route('admin.settings.index'))->assertForbidden();
        $this->put(route('admin.settings.update'), $this->settingsPayload())->assertForbidden();

        $this->resetAuth();
        $this->get('/')->assertSee('Find, buy, rent and invest in property'); // default, and it warms the cache

        $this->boss()->put(route('admin.settings.update'), $this->settingsPayload([
            'footer_about' => 'We connect owners and seekers.', 'contact_email' => 'hello@example.com', 'social_instagram' => 'https://instagram.com/acres',
            'google_site_verification' => 'abcdefghijklmnopqrstuvwxyz012345', 'analytics_id' => 'G-ABC123XYZ9', 'home_title' => 'Acres - homes in India',
        ]))->assertSessionHasNoErrors();

        $this->resetAuth();
        $html = $this->get('/')->assertOk()->assertSee('Your next home starts here')->assertSee('We connect owners and seekers.')->assertSee('hello@example.com')
            ->assertSee('https://instagram.com/acres')->assertSee('<title>Acres - homes in India', false)
            ->assertSee('name="google-site-verification"', false)->assertSee('googletagmanager.com/gtag/js?id=G-ABC123XYZ9', false)->getContent();
        $this->assertStringNotContainsString('Find, buy, rent and invest in property', $html);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'settings.updated']);
    }

    public function test_settings_reject_unsafe_values(): void
    {
        $this->boss();

        $this->put(route('admin.settings.update'), $this->settingsPayload(['analytics_id' => 'G-"><script>alert(1)</script>']))->assertSessionHasErrors('analytics_id');
        $this->put(route('admin.settings.update'), $this->settingsPayload(['google_site_verification' => 'short']))->assertSessionHasErrors('google_site_verification');
        $this->put(route('admin.settings.update'), $this->settingsPayload(['social_x' => 'javascript:alert(1)']))->assertSessionHasErrors('social_x');
        $this->put(route('admin.settings.update'), $this->settingsPayload(['social_x' => 'http://insecure.example']))->assertSessionHasErrors('social_x');
        $this->put(route('admin.settings.update'), $this->settingsPayload(['default_og_image' => 'http://insecure.example/x.jpg']))->assertSessionHasErrors('default_og_image');
    }

    public function test_user_entered_settings_are_escaped_in_the_footer(): void
    {
        $this->boss()->put(route('admin.settings.update'), $this->settingsPayload(['footer_about' => '<script>alert(1)</script>']))->assertSessionHasNoErrors();

        $this->resetAuth();
        $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    // ---------- redirects ----------

    public function test_redirects_apply_only_to_unknown_addresses(): void
    {
        $this->boss()->post(route('admin.redirects.store'), ['from_path' => '/old-pricing', 'to_path' => '/pricing', 'status' => 301])->assertSessionHasNoErrors();
        $this->post(route('admin.redirects.store'), ['from_path' => '/partner', 'to_path' => 'https://example.com/partner', 'status' => 302])->assertSessionHasNoErrors();

        $this->resetAuth();
        $this->get('/old-pricing')->assertStatus(301)->assertRedirect(url('/pricing'));
        $this->get('/partner')->assertStatus(302)->assertRedirect('https://example.com/partner');
        $this->assertSame(1, UrlRedirect::where('from_path', '/old-pricing')->value('hits'));
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_redirect_validation_and_permissions(): void
    {
        $this->staff()->get(route('admin.redirects.index'))->assertForbidden();

        $this->boss();
        $this->post(route('admin.redirects.store'), ['from_path' => '/a', 'to_path' => '/b', 'status' => 301]);
        $this->post(route('admin.redirects.store'), ['from_path' => '/a', 'to_path' => '/c', 'status' => 301])->assertSessionHasErrors('from_path');
        $this->post(route('admin.redirects.store'), ['from_path' => 'no-slash', 'to_path' => '/b', 'status' => 301])->assertSessionHasErrors('from_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/x', 'to_path' => '//evil.example', 'status' => 301])->assertSessionHasErrors('to_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/x', 'to_path' => 'javascript:alert(1)', 'status' => 301])->assertSessionHasErrors('to_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/x', 'to_path' => '/x/', 'status' => 301])->assertSessionHasErrors('to_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/y', 'to_path' => '/b', 'status' => 307])->assertSessionHasErrors('status');

        $this->delete(route('admin.redirects.destroy', UrlRedirect::first()))->assertRedirect();
        $this->assertSame(0, UrlRedirect::count());
    }

    // ---------- sitemap and admin screens ----------

    public function test_the_sitemap_lists_live_cms_content_only(): void
    {
        $this->page(['title' => 'Terms', 'slug' => 'terms']);
        $this->page(['title' => 'Secret', 'slug' => 'secret', 'status' => 'draft']);
        BlogPost::create(['title' => 'Live', 'slug' => 'live-post', 'body' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);
        BlogPost::create(['title' => 'Later', 'slug' => 'later-post', 'body' => 'x', 'status' => 'published', 'published_at' => now()->addDay()]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (['/p/terms', '/blog/live-post', '/blog', '/faq'] as $path) {
            $this->assertStringContainsString(url($path), $xml);
        }
        $this->assertStringNotContainsString('/p/secret', $xml);
        $this->assertStringNotContainsString('/blog/later-post', $xml);
    }

    public function test_every_admin_cms_screen_renders(): void
    {
        $page = $this->page();
        $post = BlogPost::create(['title' => 'P', 'slug' => 'p', 'body' => 'x', 'status' => 'published', 'published_at' => now()]);
        $faq = Faq::create(['question' => 'Q?', 'answer' => 'A', 'category' => 'General']);
        $testimonial = Testimonial::create(['name' => 'N', 'quote' => 'Nice service overall.']);
        $banner = Banner::create(['title' => 'B', 'placement' => 'home_top', 'image_path' => 'site/banners/x.jpg']);

        $this->boss();
        foreach (['pages' => $page, 'blog' => $post, 'faqs' => $faq, 'testimonials' => $testimonial, 'banners' => $banner] as $type => $item) {
            $this->get(route('admin.cms.index', $type))->assertOk();
            $this->get(route('admin.cms.create', $type))->assertOk();
            $this->get(route('admin.cms.edit', [$type, $item->id]))->assertOk();
        }
        $this->get(route('admin.settings.index'))->assertOk()->assertSee('Google Analytics');
        $this->get(route('admin.redirects.index'))->assertOk();
        $this->get('/admin')->assertOk()->assertSee('Site settings');
        $this->get('/admin/cms/nonsense')->assertNotFound();
    }

    public function test_content_screens_need_an_admin_login(): void
    {
        $this->resetAuth();
        $this->get('/admin/cms/pages')->assertRedirect(route('admin.login'));
        $this->get('/admin/settings')->assertRedirect(route('admin.login'));
    }

    public function test_public_pages_carry_the_footer_with_default_copyright(): void
    {
        $this->get('/faq')->assertOk()->assertSee('Plans and pricing')->assertSee('© '.date('Y'));
    }
}

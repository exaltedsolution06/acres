<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyPriceHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesProperties;
use Tests\TestCase;

/** Features and SEO work added for the PropNexa release: compare, price history, maps, WhatsApp, landing copy, robots, errors. */
class PropNexaFeaturesTest extends TestCase
{
    use MakesProperties, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ---------- comparison ----------

    public function test_visitors_can_compare_up_to_four_properties(): void
    {
        $props = collect(range(1, 5))->map(fn () => $this->published());

        foreach ($props->take(4) as $p) {
            $this->post(route('compare.add', $p))->assertSessionHasNoErrors();
        }
        $this->post(route('compare.add', $props[4]))->assertSessionHasErrors('compare');

        $page = $this->get(route('compare.show'))->assertOk()->assertSee('Compare properties');
        foreach ($props->take(4) as $p) {
            $page->assertSee($p->title);
        }
        $page->assertDontSee($props[4]->title);
    }

    public function test_compare_remove_clear_and_dedupe(): void
    {
        [$a, $b] = [$this->published(), $this->published()];

        $this->post(route('compare.add', $a));
        $this->post(route('compare.add', $a));
        $this->assertSame([$a->id], session('compare_ids'));

        $this->post(route('compare.add', $b));
        $this->delete(route('compare.remove', $a));
        $this->assertSame([$b->id], array_values(session('compare_ids')));

        $this->delete(route('compare.clear'))->assertRedirect(route('compare.show'));
        $this->assertEmpty(session('compare_ids', []));
        $this->get(route('compare.show'))->assertOk()->assertSee('Nothing to compare yet');
    }

    public function test_unavailable_properties_cannot_be_compared_and_the_page_is_not_indexed(): void
    {
        $draft = $this->draft($this->marketUser(['owner']));
        $this->post(route('compare.add', $draft))->assertNotFound();
        $this->get(route('compare.show'))->assertSee('noindex', false);
    }

    // ---------- price history ----------

    public function test_every_price_change_is_recorded_and_shown(): void
    {
        $p = $this->published(['purpose' => 'sell', 'price' => 6000000]);
        $this->assertSame(1, PropertyPriceHistory::where('property_id', $p->id)->count());
        $this->get(route('property.show', $p->slug))->assertDontSee('Price history');

        $p->update(['price' => 5700000]);
        $p->update(['title' => 'A new title that changes nothing about price']);
        $p->update(['price' => 5700000]);

        $this->assertSame([6000000, 5700000], PropertyPriceHistory::where('property_id', $p->id)->orderBy('id')->pluck('price')->all());
        $this->get(route('property.show', $p->fresh()->slug))->assertSee('Price history')->assertSee('Reduced 5.0%');
    }

    // ---------- maps and privacy ----------

    public function test_the_property_map_shows_an_approximate_area_only(): void
    {
        $p = $this->published(['latitude' => 22.5812345, 'longitude' => 88.4012345]);

        $html = $this->get(route('property.show', $p->slug))->assertOk()->assertSee('propertyMap')->getContent();

        $this->assertStringContainsString('22.58', $html);
        $this->assertStringNotContainsString('22.5812345', $html);
        $this->assertStringNotContainsString('88.4012345', $html);
        $this->assertSame([22.58, 88.4], [$p->approxLatitude(), $p->approxLongitude()]);
    }

    public function test_map_search_follows_the_map_search_package_feature(): void
    {
        $this->published(['latitude' => 22.57, 'longitude' => 88.36]);

        $this->get('/search')->assertOk()->assertSee('Map view is included in Premium plans')->assertDontSee('resultsMap');

        $free = $this->marketUser(['buyer']);
        $this->actingAs($free)->get('/search')->assertDontSee('resultsMap');

        $premium = $this->marketUser(['buyer']);
        $this->subscribeTo($premium, 'buyer-premium');
        $this->actingAs($premium)->get('/search')->assertSee('resultsMap')->assertDontSee('22.5700001');
    }

    // ---------- WhatsApp ----------

    public function test_whatsapp_link_appears_only_for_a_fully_revealed_number(): void
    {
        $owner = User::factory()->create(['mobile' => '9876501234']);
        $p = $this->published(['user_id' => $owner->id]);
        $tenant = $this->marketUser(['tenant']);

        // Not revealed yet: nothing in the page.
        $this->actingAs($tenant)->get(route('property.show', $p->slug))->assertDontSee('wa.me')->assertDontSee('9876501234');

        // Masked plans never get a WhatsApp link.
        $this->setContactMode('tenant-free', 'masked');
        $this->post(route('property.contact', $p))->assertSessionHasNoErrors();
        $this->get(route('property.show', $p->slug))->assertSee('Masked number')->assertDontSee('wa.me')->assertDontSee('9876501234');

        // A plan that shows the full number does.
        $this->setContactMode('tenant-free', 'on_click');
        $this->post(route('property.contact', $p))->assertSessionHasNoErrors();
        $this->get(route('property.show', $p->slug))->assertSee('https://wa.me/919876501234', false)->assertSee('Chat on WhatsApp');
    }

    private function setContactMode(string $package, string $mode): void
    {
        \App\Models\PackageFeatureValue::updateOrCreate(
            ['package_id' => \App\Models\Package::where('slug', $package)->value('id'), 'feature_id' => \App\Models\PackageFeature::where('key', 'contact_visibility')->value('id')],
            ['value' => $mode, 'is_unlimited' => false],
        );
        \App\Models\PackageFeatureValue::updateOrCreate(
            ['package_id' => \App\Models\Package::where('slug', $package)->value('id'), 'feature_id' => \App\Models\PackageFeature::where('key', 'daily_contact_views')->value('id')],
            ['value' => '5', 'is_unlimited' => false],
        );
        \Illuminate\Support\Facades\Cache::flush();
    }

    // ---------- landing pages, home, robots, errors ----------

    public function test_landing_pages_carry_data_driven_copy_faq_and_schema(): void
    {
        $locality = $this->locality('salt-lake-kolkata');
        $this->published(['purpose' => 'sell', 'price' => 5000000, 'city_id' => $locality->parent_id, 'locality_id' => $locality->id]);
        $this->published(['purpose' => 'sell', 'price' => 9000000, 'city_id' => $locality->parent_id, 'locality_id' => $locality->id]);

        $html = $this->get('/buy-property-in-kolkata')->assertOk()
            ->assertSee('lists 2 properties for sale in Kolkata')
            ->assertSee('Frequently asked questions')
            ->assertSee('"FAQPage"', false)->assertSee('"ItemList"', false)
            ->getContent();

        $this->assertStringContainsString('₹50 Lakh', $html);
        $this->assertStringContainsString('₹90 Lakh', $html);
    }

    public function test_an_empty_landing_page_stays_out_of_search_engines(): void
    {
        $this->get('/rent-property-in-kolkata')->assertOk()->assertSee('noindex,follow', false)->assertSee('no properties for rent in Kolkata');
    }

    public function test_home_has_site_schema_faq_and_city_links(): void
    {
        $this->seed(\Database\Seeders\PropNexaContentSeeder::class);

        $this->get('/')->assertOk()
            ->assertSee('"WebSite"', false)->assertSee('"SearchAction"', false)->assertSee('"Organization"', false)->assertSee('"FAQPage"', false)
            ->assertSee('Explore property by city')->assertSee('/buy-property-in-kolkata', false)
            ->assertSee('index,follow', false);
    }

    public function test_the_content_seeder_is_safe_to_run_twice(): void
    {
        $this->seed(\Database\Seeders\PropNexaContentSeeder::class);
        $this->seed(\Database\Seeders\PropNexaContentSeeder::class);

        $this->assertSame(5, \App\Models\Page::count());
        $this->assertSame(12, \App\Models\Faq::count());
        $this->assertSame(6, \App\Models\BlogPost::count());
        $this->get('/p/about-us')->assertOk();
        $this->get('/blog/how-to-spot-a-fake-property-listing')->assertOk()->assertSee('BlogPosting', false);
    }

    public function test_robots_txt_points_to_this_sites_sitemap(): void
    {
        $body = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();

        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $body);
        $this->assertStringContainsString('Disallow: /admin', $body);
    }

    public function test_private_pages_are_noindex_and_public_pages_are_indexable(): void
    {
        $this->get('/login')->assertSee('noindex,follow', false);
        $this->get('/pricing')->assertSee('index,follow', false)->assertSee('canonical', false);
    }

    public function test_error_pages_are_branded_and_work_without_the_layout(): void
    {
        $this->get('/no-such-page-at-all')->assertNotFound()->assertSee('We could not find that page')->assertSee('images/brand/logo-nav.png', false);
        $this->get('/admin/login')->assertOk();
        $this->view('errors.500')->assertSee('Something went wrong');
    }

    public function test_the_logo_assets_exist(): void
    {
        foreach (['logo-nav', 'logo-mark', 'logo-full', 'logo-stacked', 'icon-512', 'og-default', 'apple-touch-icon', 'favicon-32'] as $f) {
            $this->assertFileExists(public_path("images/brand/{$f}.png"));
        }
        $this->assertFileExists(public_path('css/propnexa.css'));
        $this->assertFileExists(public_path('favicon.ico'));
    }
}

<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Support\Cms;
use App\Support\Seo;

class HomeController extends Controller
{
    public function index()
    {
        $with = ['category', 'city', 'locality', 'cover', 'user:id,status,owner_verified_until,broker_verified_until'];
        $cities = Location::active()->ofType('city')->orderBy('name')->get();
        $categories = PropertyCategory::active()->orderBy('sort_order')->get();
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->limit(8)->get();

        $cityCounts = Property::visible()->selectRaw('properties.city_id, count(*) as total')->groupBy('properties.city_id')->pluck('total', 'city_id');
        $listingCount = (int) $cityCounts->sum();

        // Busiest cities first, then the rest by name.
        $cities = $cities->sortByDesc(fn ($c) => $cityCounts[$c->id] ?? 0)->values();

        $faqSchema = Seo::faqPage($faqs->map(fn ($f) => [$f->question, $f->answer]));
        $graph = Seo::site();
        if ($faqSchema) {
            $graph['@graph'][] = $faqSchema;
        }

        $cityNames = $cities->take(3)->pluck('name')->implode(', ');

        return view('home', [
            'latest' => Property::visible()->with($with)->orderByDesc('priority')->orderByDesc('published_at')->limit(8)->get(),
            'featured' => Property::visible()->with($with)->where('homepage_until', '>', now())->inRandomOrder()->limit(4)->get(),
            'cities' => $cities,
            'cityCounts' => $cityCounts,
            'categories' => $categories,
            'listingCount' => $listingCount,
            'faqs' => $faqs,
            'testimonials' => Cms::setting('home_show_testimonials') === '1' ? Cms::testimonials(6) : collect(),
            'posts' => Cms::setting('home_show_blog') === '1' ? Cms::latestPosts(3) : collect(),
            'jsonLd' => $graph,
            'seo' => [
                'title' => Cms::setting('home_title') ?: config('app.name').': Buy, Rent & Lease Property in India',
                'description' => Cms::setting('home_description') ?: ('Find apartments, houses, plots and commercial space for sale and rent'.($cityNames ? " in {$cityNames}" : '').'. Verified owners and brokers on '.config('app.name').'.'),
                'canonical' => url('/'),
            ],
        ]);
    }
}

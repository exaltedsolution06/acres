<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Real, data-driven copy for SEO landing pages (/buy-property-in-kolkata ...).
 * Every figure comes from published listings, so pages differ from each other and never claim more than the data shows.
 */
class LandingContent
{
    /** @return array{total:int,min:?string,max:?string,intro:string,localities:array,types:array,siblings:array,nearby:array,faqs:array} */
    public function build(string $verb, string $purpose, string $label, Location $location, ?PropertyCategory $category, string $place, string $noun): array
    {
        $areaColumn = $location->type === 'city' ? 'properties.city_id' : 'properties.locality_id';
        $base = fn () => Property::visible()->where('properties.purpose', $purpose)->where($areaColumn, $location->id)
            ->when($category, fn ($q) => $q->where('properties.category_id', $category->id));

        $total = (clone $base())->count();
        $range = (clone $base())->whereNotNull('properties.list_price')->selectRaw('min(properties.list_price) as mn, max(properties.list_price) as mx')->first();
        $fmt = fn ($n) => $n === null ? null : ($purpose === 'sell' ? Money::inr((int) $n) : '₹'.number_format((int) $n).'/month');
        $min = $fmt($range?->mn);
        $max = $fmt($range?->mx);

        $minArea = (int) config('property.min_listings_area_landing');
        $minType = (int) config('property.min_listings_category_landing');

        // Popular localities (city pages only)
        $localities = [];
        if ($location->type === 'city' && $total > 0) {
            $rows = (clone $base())->selectRaw('properties.locality_id, count(*) as total')->groupBy('properties.locality_id')->orderByDesc('total')->limit(8)->get();
            $locs = Location::active()->whereIn('id', $rows->pluck('locality_id'))->get()->keyBy('id');
            foreach ($rows as $r) {
                if ($r->total >= $minArea && isset($locs[$r->locality_id])) {
                    $localities[] = ['name' => $locs[$r->locality_id]->name, 'count' => $r->total, 'url' => route('landing', [$verb, $locs[$r->locality_id]->seo_slug])];
                }
            }
        }

        // Property types available here (only types with enough listings are linked)
        $types = [];
        if (! $category) {
            $rows = Property::visible()->where('properties.purpose', $purpose)->where($areaColumn, $location->id)
                ->selectRaw('properties.category_id, count(*) as total')->groupBy('properties.category_id')->orderByDesc('total')->get();
            $cats = PropertyCategory::active()->whereIn('id', $rows->pluck('category_id'))->get()->keyBy('id');
            foreach ($rows as $r) {
                if ($r->total >= $minType && isset($cats[$r->category_id])) {
                    $types[] = ['name' => $cats[$r->category_id]->name, 'count' => $r->total, 'url' => route('landing.category', [$verb, $location->seo_slug, $cats[$r->category_id]->slug])];
                }
            }
        }

        // The same place for other purposes (buy / rent / lease)
        $siblings = [];
        $byPurpose = Property::visible()->where($areaColumn, $location->id)->selectRaw('properties.purpose, count(*) as total')->groupBy('properties.purpose')->pluck('total', 'purpose');
        foreach (config('property.url_verbs') as $v => $p) {
            if ($v !== $verb && ($byPurpose[$p] ?? 0) >= $minArea) {
                $siblings[] = ['name' => ucfirst($v).' property in '.$location->name, 'count' => $byPurpose[$p], 'url' => route('landing', [$v, $location->seo_slug])];
            }
        }

        // Neighbouring localities (locality pages only)
        $nearby = [];
        if ($location->type === 'locality') {
            $rows = Property::visible()->where('properties.purpose', $purpose)->where('properties.city_id', $location->parent_id)->where('properties.locality_id', '!=', $location->id)
                ->selectRaw('properties.locality_id, count(*) as total')->groupBy('properties.locality_id')->orderByDesc('total')->limit(8)->get();
            $locs = Location::active()->whereIn('id', $rows->pluck('locality_id'))->get()->keyBy('id');
            foreach ($rows as $r) {
                if ($r->total >= $minArea && isset($locs[$r->locality_id])) {
                    $nearby[] = ['name' => $locs[$r->locality_id]->name, 'count' => $r->total, 'url' => route('landing', [$verb, $locs[$r->locality_id]->seo_slug])];
                }
            }
        }

        $lowerNoun = Str::lower($noun);
        $lowerLabel = Str::lower($label);
        $app = config('app.name');
        $areaNames = collect($localities ?: $nearby)->take(3)->pluck('name');

        $intro = $total > 0
            ? "{$app} lists {$total} {$lowerNoun} {$lowerLabel} in {$place}, posted directly by owners and brokers."
                .($min && $max && $min !== $max ? " Listed prices run from {$min} to {$max}." : ($min ? " Listed price: {$min}." : ''))
                .($areaNames->isNotEmpty() ? ' '.($location->type === 'city' ? 'Active areas include ' : 'Nearby areas with listings include ').$areaNames->implode(', ').'.' : '')
                .' Narrow the results by price, BHK, area, furnishing and amenities, then save your search to get an alert when a new matching property is published.'
            : "There are no {$lowerNoun} {$lowerLabel} in {$place} on {$app} right now. Save a search to be alerted when one is published, post a requirement so owners and brokers can contact you, or list your own property.";

        $faqs = [];
        if ($total > 0) {
            $faqs[] = ["How many {$lowerNoun} {$lowerLabel} are available in {$place}?", "There are {$total} {$lowerNoun} {$lowerLabel} in {$place} on {$app} right now. Listings change as owners and brokers publish, pause and update them, so save your search to get alerts."];
            if ($min && $max) {
                $faqs[] = ["What is the price range of {$lowerNoun} {$lowerLabel} in {$place}?", $min === $max ? "The current listing is priced at {$min}." : "Listed prices currently range from {$min} to {$max}. The final price depends on size, floor, age, amenities and negotiation."];
            }
            if ($localities) {
                $faqs[] = ["Which areas of {$place} have the most listings?", 'Areas with active listings include '.collect($localities)->take(5)->pluck('name')->implode(', ').'.'];
            }
        }
        $faqs[] = ['How do I contact the owner or broker?', 'Create a free account, open a listing and choose View contact number. What you can see each day depends on your plan, and the full number is only released after the server checks your permission.'];
        $faqs[] = ['Are the listings verified?', 'Some listings and posters carry a verified badge. Each badge says exactly what was checked, for example a mobile number or owner documents. A badge is not a legal title check, so have ownership documents reviewed by a lawyer before you pay.'];
        $faqs[] = $purpose === 'sell'
            ? ['What should I check before buying a property?', 'Have a lawyer review the ownership documents and any loans on the property, confirm RERA registration for new projects where it applies, visit the property, and compare the price per sq ft with similar listings nearby.']
            : ['What should I check before renting a property?', 'Read the rent agreement carefully, confirm the security deposit, notice period and maintenance charges, and photograph the condition of the property when you move in.'];

        return compact('total', 'min', 'max', 'intro', 'localities', 'types', 'siblings', 'nearby', 'faqs');
    }
}

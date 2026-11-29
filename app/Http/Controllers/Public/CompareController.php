<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

/** Compare up to four properties side by side. The list lives in the visitor's session. */
class CompareController extends Controller
{
    private const KEY = 'compare_ids';

    public function show(Request $request)
    {
        $ids = (array) $request->session()->get(self::KEY, []);

        $properties = Property::visible()
            ->with(['category', 'city', 'locality', 'cover', 'amenities', 'user:id,status,owner_verified_until,broker_verified_until'])
            ->whereIn('properties.id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids, true))->values();

        // Forget anything that is no longer public.
        $request->session()->put(self::KEY, $properties->pluck('id')->all());

        return view('public.compare', [
            'properties' => $properties,
            'seo' => ['title' => 'Compare properties', 'description' => 'Compare properties side by side.', 'canonical' => route('compare.show'), 'robots' => 'noindex,follow'],
        ]);
    }

    public function add(Request $request, Property $property)
    {
        abort_unless($property->isVisible(), 404);

        $ids = (array) $request->session()->get(self::KEY, []);
        $max = (int) config('property.compare_max');

        if (in_array($property->id, $ids, true)) {
            return back()->with('status', 'Already in your comparison.');
        }

        if (count($ids) >= $max) {
            return back()->withErrors(['compare' => "You can compare up to {$max} properties. Remove one first."]);
        }

        $request->session()->put(self::KEY, array_merge($ids, [$property->id]));

        return back()->with('status', 'Added to comparison.');
    }

    public function remove(Request $request, Property $property)
    {
        $request->session()->put(self::KEY, array_values(array_diff((array) $request->session()->get(self::KEY, []), [$property->id])));

        return back();
    }

    public function clear(Request $request)
    {
        $request->session()->forget(self::KEY);

        return redirect()->route('compare.show');
    }
}

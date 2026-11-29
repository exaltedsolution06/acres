@extends('layouts.app')
@section('title', $seo['title'])
@section('indexable', '1')
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => $crumbs, 'jsonLd' => $jsonLd ?? null])@endpush
@section('content')
@include('partials.breadcrumbs', ['crumbs' => $crumbs])
<div class="row g-4">
    <aside class="col-lg-3">
        <button class="btn btn-outline-primary w-100 d-lg-none mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#pnFilters" aria-expanded="false" aria-controls="pnFilters"><i class="bi bi-sliders me-1"></i>Filters</button>
        <div class="collapse d-lg-block" id="pnFilters">
        <form method="GET" action="{{ $formAction }}" class="card card-body shadow-sm small">
            @if($formAction === route('search'))
                <label class="form-label mb-1">Purpose</label>
                <select name="purpose" class="form-select form-select-sm mb-2"><option value="">Any</option>@foreach(config('property.purposes') as $k => $label)<option value="{{ $k }}" @selected(($filters['purpose'] ?? '') === $k)>{{ $label }}</option>@endforeach</select>
                <label class="form-label mb-1">City</label>
                <select name="city_id" id="f-city" class="form-select form-select-sm mb-2"><option value="">Any</option>@foreach($cities as $c)<option value="{{ $c->id }}" @selected(($filters['city_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select>
                <label class="form-label mb-1">Locality</label>
                <select name="locality_id" id="f-locality" class="form-select form-select-sm mb-2"><option value="">Any</option>@foreach($localities as $l)<option value="{{ $l->id }}" data-city="{{ $l->parent_id }}" @selected(($filters['locality_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach</select>
            @endif
            <label class="form-label mb-1">Keyword / PIN code</label>
            <input name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm mb-2">
            @if(! $category)
                <label class="form-label mb-1">Property type</label>
                <div class="mb-2" style="max-height:140px;overflow:auto">@foreach($categories as $c)
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="category_ids[]" value="{{ $c->id }}" id="c{{ $c->id }}" @checked(in_array($c->id, (array) ($filters['category_ids'] ?? [])))><label class="form-check-label" for="c{{ $c->id }}">{{ $c->name }}</label></div>@endforeach</div>
            @endif
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label mb-1">Min price (₹)</label><input type="number" name="price_min" value="{{ $filters['price_min'] ?? '' }}" class="form-control form-control-sm"></div>
                <div class="col-6"><label class="form-label mb-1">Max price (₹)</label><input type="number" name="price_max" value="{{ $filters['price_max'] ?? '' }}" class="form-control form-control-sm"></div>
            </div>
            <label class="form-label mb-1">BHK</label>
            <div class="mb-2">@foreach([1, 2, 3, 4, 5] as $b)<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="bhk[]" value="{{ $b }}" id="b{{ $b }}" @checked(in_array($b, array_map('intval', (array) ($filters['bhk'] ?? []))))><label class="form-check-label" for="b{{ $b }}">{{ $b === 5 ? '5+' : $b }}</label></div>@endforeach</div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label mb-1">Min area (sq ft)</label><input type="number" name="area_min" value="{{ $filters['area_min'] ?? '' }}" class="form-control form-control-sm"></div>
                <div class="col-6"><label class="form-label mb-1">Max area</label><input type="number" name="area_max" value="{{ $filters['area_max'] ?? '' }}" class="form-control form-control-sm"></div>
            </div>
            <label class="form-label mb-1">Furnishing</label>
            <div class="mb-2">@foreach(config('property.furnishing') as $k => $label)<div class="form-check"><input class="form-check-input" type="checkbox" name="furnishing[]" value="{{ $k }}" id="fu{{ $k }}" @checked(in_array($k, (array) ($filters['furnishing'] ?? [])))><label class="form-check-label" for="fu{{ $k }}">{{ $label }}</label></div>@endforeach</div>
            <label class="form-label mb-1">Status</label>
            <select name="availability" class="form-select form-select-sm mb-2"><option value="">Any</option>@foreach(config('property.availability') as $k => $label)<option value="{{ $k }}" @selected(($filters['availability'] ?? '') === $k)>{{ $label }}</option>@endforeach</select>
            <label class="form-label mb-1">Posted by</label>
            <select name="posted_by" class="form-select form-select-sm mb-2"><option value="">Anyone</option><option value="owner" @selected(($filters['posted_by'] ?? '') === 'owner')>Owner</option><option value="broker" @selected(($filters['posted_by'] ?? '') === 'broker')>Broker</option></select>
            <label class="form-label mb-1">Maximum age (years)</label>
            <input type="number" min="0" name="age_max" value="{{ $filters['age_max'] ?? '' }}" class="form-control form-control-sm mb-2">
            <label class="form-label mb-1">Amenities</label>
            <div class="mb-2" style="max-height:120px;overflow:auto">@foreach($amenities as $a)<div class="form-check"><input class="form-check-input" type="checkbox" name="amenities[]" value="{{ $a->id }}" id="a{{ $a->id }}" @checked(in_array($a->id, array_map('intval', (array) ($filters['amenities'] ?? []))))><label class="form-check-label" for="a{{ $a->id }}">{{ $a->name }}</label></div>@endforeach</div>
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="verified" value="1" id="verified" @checked(! empty($filters['verified']))><label class="form-check-label" for="verified">Verified listings only</label></div>
            <input type="hidden" name="sort" value="{{ $sort }}">
            <button class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel me-1"></i>Apply filters</button>
            <a class="btn btn-link btn-sm" href="{{ $formAction }}">Clear</a>
        </form>
        </div>
    </aside>
    <section class="col-lg-9">
        @include('partials.banners', ['placement' => $category ? 'category_top' : 'search_top'])
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h1 class="h4 mb-0">{{ $heading ?? ($location ? ($category ? $category->name : 'Properties').' in '.$location->name : 'Search results') }} <span class="text-muted fs-6">({{ $results->total() }})</span></h1>
            <form method="GET" action="{{ $formAction }}" class="d-flex align-items-center gap-2">
                @foreach(request()->except(['sort', 'page']) as $k => $v)@if(is_array($v))@foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach @else<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">@foreach(config('property.sort') as $k => $label)<option value="{{ $k }}" @selected($sort === $k)>{{ $label }}</option>@endforeach</select>
            </form>
        </div>
        @auth
            <form method="POST" action="{{ route('saved.searches.store') }}" class="d-flex flex-wrap gap-2 mb-3">@csrf
                <input type="hidden" name="filters" value="{{ json_encode($filters) }}">
                <input name="name" class="form-control form-control-sm w-auto" placeholder="Name this search" maxlength="100" required>
                <button class="btn btn-sm btn-outline-primary"><i class="bi bi-bell me-1"></i>Save search and get alerts</button>
            </form>
        @endauth
        @if($results->isEmpty())
            <div class="card card-body text-center py-5"><div class="fs-1 text-primary"><i class="bi bi-search"></i></div><h2 class="h5 mt-2">No properties match these filters</h2><p class="text-muted mb-3">Try a wider price range or fewer filters.</p><div><a class="btn btn-outline-primary btn-sm" href="{{ $formAction }}">Clear filters</a></div></div>
        @else
            @php
                $mapPoints = $results->getCollection()->filter(fn ($p) => $p->approxLatitude() !== null)
                    ->map(fn ($p) => ['lat' => $p->approxLatitude(), 'lng' => $p->approxLongitude(), 'title' => $p->title, 'price' => $p->displayPrice(), 'url' => route('property.show', $p->slug)])->values();
            @endphp
            @if($mapPoints->isNotEmpty() && ! $canMap)
                <a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('pricing') }}"><i class="bi bi-lock me-1"></i>Map view is included in Premium plans</a>
            @endif
            @if($mapPoints->isNotEmpty() && $canMap)
                @include('partials.map-assets')
                <button class="btn btn-outline-primary btn-sm mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#resultsMapBox" aria-expanded="false" aria-controls="resultsMapBox"><i class="bi bi-map me-1"></i>Show {{ $mapPoints->count() }} on map</button>
                <div class="collapse mb-3" id="resultsMapBox"><div id="resultsMap" style="height:420px" class="rounded border" role="img" aria-label="Map of the properties on this page"></div><div class="form-text">Pins show approximate areas, not exact addresses.</div></div>
                @push('scripts')<script>document.addEventListener('DOMContentLoaded', function () {
                    var box = document.getElementById('resultsMapBox'), map = null, pts = @json($mapPoints);
                    box.addEventListener('shown.bs.collapse', function () { if (!map) { map = pnMap('resultsMap', pts); } else { map.invalidateSize(); } });
                });</script>@endpush
            @endif
            <div class="row g-3">@foreach($results as $p)<div class="col-sm-6 col-xl-4">@include('partials.property-card', ['p' => $p])</div>@endforeach</div>
            <div class="mt-4">{{ $results->links('pagination::bootstrap-5') }}</div>
        @endif

        @isset($content)
        <section class="card shadow-sm mt-5" aria-labelledby="about-area"><div class="card-body p-4">
            <h2 id="about-area" class="h4">About {{ $heading }}</h2>
            <p class="mb-3">{{ $content['intro'] }}</p>

            @if(count($content['localities']))
                <h3 class="h6 mt-4">Popular areas in {{ $location->name }}</h3>
                <div class="d-flex flex-wrap gap-2">@foreach($content['localities'] as $l)<a class="pn-chip" href="{{ $l['url'] }}">{{ $l['name'] }} <span class="text-muted fw-normal">({{ $l['count'] }})</span></a>@endforeach</div>
            @endif
            @if(count($content['nearby']))
                <h3 class="h6 mt-4">Nearby areas</h3>
                <div class="d-flex flex-wrap gap-2">@foreach($content['nearby'] as $l)<a class="pn-chip" href="{{ $l['url'] }}">{{ $l['name'] }} <span class="text-muted fw-normal">({{ $l['count'] }})</span></a>@endforeach</div>
            @endif
            @if(count($content['types']))
                <h3 class="h6 mt-4">Property types in {{ $location->name }}</h3>
                <div class="d-flex flex-wrap gap-2">@foreach($content['types'] as $t)<a class="pn-chip" href="{{ $t['url'] }}">{{ $t['name'] }} <span class="text-muted fw-normal">({{ $t['count'] }})</span></a>@endforeach</div>
            @endif
            @if(count($content['siblings']))
                <h3 class="h6 mt-4">More in {{ $location->name }}</h3>
                <div class="d-flex flex-wrap gap-2">@foreach($content['siblings'] as $l)<a class="pn-chip" href="{{ $l['url'] }}">{{ $l['name'] }} <span class="text-muted fw-normal">({{ $l['count'] }})</span></a>@endforeach</div>
            @endif

            <h3 class="h5 mt-4 mb-3">Frequently asked questions</h3>
            <div class="accordion" id="area-faq">
            @foreach($content['faqs'] as $i => $f)
                <div class="accordion-item">
                    <h4 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#af-{{ $i }}" aria-expanded="false">{{ $f[0] }}</button></h4>
                    <div id="af-{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#area-faq"><div class="accordion-body">{{ $f[1] }}</div></div>
                </div>
            @endforeach
            </div>
        </div></section>
        @endisset
        @if($recent->isNotEmpty())
            <h2 class="h6 mt-5 mb-3">Recently viewed</h2>
            <div class="row g-3">@foreach($recent as $p)<div class="col-sm-6 col-xl-4">@include('partials.property-card', ['p' => $p])</div>@endforeach</div>
        @endif
    </section>
</div>
@endsection
@push('scripts')
<script>
(function () {
    var city = document.getElementById('f-city'), loc = document.getElementById('f-locality');
    if (!city || !loc) return;
    function sync() { Array.prototype.forEach.call(loc.options, function (o) { o.hidden = o.value && city.value && o.dataset.city !== city.value; }); }
    city.addEventListener('change', function () { loc.value = ''; sync(); }); sync();
})();
</script>
@endpush

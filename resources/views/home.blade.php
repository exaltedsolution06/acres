@extends('layouts.app')
@section('title', $seo['title'])
@section('indexable', '1')
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => null, 'jsonLd' => $jsonLd])@endpush

@section('hero')
<section class="pn-hero">
    <div class="container">
        @include('partials.banners', ['placement' => 'home_top'])
        <h1>{{ \App\Support\Cms::setting('hero_title') }}</h1>
        <p class="lead mt-3 mb-0">{{ \App\Support\Cms::setting('hero_subtitle') }}</p>

        <form action="{{ route('search') }}" method="GET" class="pn-find" role="search" aria-label="Search property">
            <div class="pn-tabs" role="radiogroup" aria-label="I want to">
                @foreach(['sell' => 'Buy', 'rent' => 'Rent', 'lease' => 'Lease'] as $k => $label)
                    <input type="radio" name="purpose" value="{{ $k }}" id="hp-{{ $k }}" @checked($k === 'sell')><label for="hp-{{ $k }}">{{ $label }}</label>
                @endforeach
            </div>
            <div class="row g-2">
                <div class="col-12 col-md-3">
                    <label class="visually-hidden" for="hp-city">City</label>
                    <select id="hp-city" name="city_id" class="form-select"><option value="">Any city</option>@foreach($cities as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                </div>
                <div class="col-12 col-md">
                    <label class="visually-hidden" for="hp-q">Locality, PIN code or keyword</label>
                    <div class="input-group"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span><input id="hp-q" name="q" class="form-control border-start-0" placeholder="Locality, PIN code or keyword"></div>
                </div>
                <div class="col-12 col-md-auto"><button class="btn btn-accent w-100 px-4 py-2">Search</button></div>
            </div>
        </form>

        @if($cities->isNotEmpty())
            <div class="pn-hero-links">Popular:
                @foreach($cities->take(5) as $c)<a href="{{ route('search', ['city_id' => $c->id]) }}">{{ $c->name }}</a>@endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@section('content')
<section class="pn-section pt-0">
    <div class="row g-3">
        <div class="col-6 col-lg-3"><a class="pn-tile" href="{{ route('search', ['purpose' => 'sell']) }}"><span class="pn-ico"><i class="bi bi-search-heart"></i></span><h3>Find</h3><p>Filter by price, BHK, area and amenities.</p></a></div>
        <div class="col-6 col-lg-3"><a class="pn-tile is-accent" href="{{ route('search', ['purpose' => 'sell']) }}"><span class="pn-ico"><i class="bi bi-house-check"></i></span><h3>Buy</h3><p>Apartments, villas, plots and commercial space.</p></a></div>
        <div class="col-6 col-lg-3"><a class="pn-tile" href="{{ route('search', ['purpose' => 'rent']) }}"><span class="pn-ico"><i class="bi bi-key"></i></span><h3>Rent</h3><p>Homes and offices direct from owners.</p></a></div>
        <div class="col-6 col-lg-3"><a class="pn-tile is-accent" href="{{ route('search', ['purpose' => 'lease']) }}"><span class="pn-ico"><i class="bi bi-graph-up-arrow"></i></span><h3>Invest</h3><p>Lease and commercial listings with clear numbers.</p></a></div>
    </div>
</section>

@if($featured->isNotEmpty())
<section class="pn-section">
    <div class="pn-section-head"><div><h2>Featured properties</h2><p>Promoted by owners and brokers.</p></div><a class="pn-link-more" href="{{ route('search') }}">View all listings <i class="bi bi-arrow-right"></i></a></div>
    <div class="row g-3">@foreach($featured as $p)<div class="col-sm-6 col-lg-3">@include('partials.property-card', ['p' => $p])</div>@endforeach</div>
</section>
@endif

<section class="pn-section">
    <div class="pn-section-head"><div><h2>Latest listings</h2><p>Freshly published and approved.</p></div>@if($latest->isNotEmpty())<a class="pn-link-more" href="{{ route('search', ['sort' => 'latest']) }}">See more <i class="bi bi-arrow-right"></i></a>@endif</div>
    @if($latest->isNotEmpty())
        <div class="row g-3">@foreach($latest as $p)<div class="col-sm-6 col-lg-3">@include('partials.property-card', ['p' => $p])</div>@endforeach</div>
    @else
        <div class="card card-body text-center py-5">
            <div class="fs-1 text-primary"><i class="bi bi-buildings"></i></div>
            <h3 class="h5 mt-2">No listings yet</h3>
            <p class="text-muted mb-3">Be the first to publish a property on PropNexa.</p>
            <div><a class="btn btn-accent" href="{{ auth()->check() ? route('listings.create') : route('register') }}">Post a property</a></div>
        </div>
    @endif
</section>


@if($cities->isNotEmpty())
<section class="pn-section" aria-labelledby="browse-cities">
    <div class="pn-section-head"><div><h2 id="browse-cities">Explore property by city</h2><p>Open a city to buy, rent or lease with local prices and areas.</p></div></div>
    <div class="row g-3">
    @foreach($cities->take(8) as $c)
        <div class="col-6 col-lg-3">
            <div class="pn-tile">
                <span class="pn-ico"><i class="bi bi-geo-alt"></i></span>
                <h3>{{ $c->name }}</h3>
                <p class="mb-2">{{ ($cityCounts[$c->id] ?? 0) > 0 ? number_format($cityCounts[$c->id]).' listings' : 'Be the first to list here' }}</p>
                <div class="d-flex flex-wrap gap-2 small">
                    <a href="{{ route('landing', ['buy', $c->seo_slug]) }}">Buy</a>
                    <a href="{{ route('landing', ['rent', $c->seo_slug]) }}">Rent</a>
                    <a href="{{ route('landing', ['lease', $c->seo_slug]) }}">Lease</a>
                </div>
            </div>
        </div>
    @endforeach
    </div>
</section>
@endif

@if($categories->isNotEmpty())
@php $topCity = $cities->first(); @endphp
<section class="pn-section" aria-labelledby="browse-types">
    <div class="pn-section-head"><div><h2 id="browse-types">Browse by property type</h2><p>Apartments, houses, plots, offices, shops and more.</p></div></div>
    <div class="d-flex flex-wrap gap-2">
        @foreach($categories as $cat)
            <a class="pn-chip" href="{{ $topCity ? route('landing.category', ['buy', $topCity->seo_slug, $cat->slug]) : route('search', ['category_ids' => [$cat->id]]) }}"><i class="bi {{ $cat->group === 'commercial' ? 'bi-shop' : 'bi-house-door' }}"></i>{{ $cat->name }}</a>
        @endforeach
    </div>
</section>
@endif

<section class="pn-section" aria-labelledby="why-us">
    <div class="pn-section-head"><div><h2 id="why-us">Why people use PropNexa</h2><p>Built for owners, tenants, buyers and brokers on one account.</p></div></div>
    <div class="row g-3">
        @foreach([
            ['bi-patch-check', 'Clear verification', 'Badges say exactly what was checked, such as mobile, email or owner documents. They never imply a legal title check.', false],
            ['bi-wallet2', 'Plans that fit', 'Start free. Owners, tenants, buyers and brokers each get their own plans, with daily limits shown up front.', true],
            ['bi-telephone-inbound', 'Protected contact details', 'Phone numbers are released only after a server-side permission check. They are never in the page source.', false],
            ['bi-megaphone', 'Post what you need', 'Buyers and tenants can post a requirement. Matching owners and brokers can respond to you.', true],
            ['bi-kanban', 'Lead tracking for brokers', 'Move enquiries from new to converted, add notes and set follow-ups in one place.', false],
            ['bi-phone', 'Fast on mobile', 'Lightweight pages, saved searches and alerts, so you can search from any phone.', true],
        ] as [$icon, $title, $text, $accent])
            <div class="col-md-6 col-lg-4"><div class="pn-tile {{ $accent ? 'is-accent' : '' }}"><span class="pn-ico"><i class="bi {{ $icon }}"></i></span><h3>{{ $title }}</h3><p>{{ $text }}</p></div></div>
        @endforeach
    </div>
</section>

<section class="pn-section" aria-labelledby="for-you">
    <div class="pn-section-head"><div><h2 id="for-you">One account, four ways to use it</h2><p>Switch roles from your dashboard at any time. Your plan usage stays with you.</p></div></div>
    <div class="row g-3">
        @foreach([
            ['Owners', 'bi-key', 'List for sale, rent or lease with photos and video. Receive enquiries and see who is interested.', route('listings.create'), 'Post a property'],
            ['Tenants', 'bi-house-heart', 'Filter by rent, BHK and furnishing, save searches and post a rental requirement.', route('search', ['purpose' => 'rent']), 'Find a rental'],
            ['Buyers', 'bi-bank', 'Compare homes, plots and commercial space, then show interest or request a visit.', route('search', ['purpose' => 'sell']), 'Find a property to buy'],
            ['Brokers', 'bi-briefcase', 'Publish listings, respond to requirements and manage clients in a lead CRM.', route('pricing'), 'See broker plans'],
        ] as [$name, $icon, $text, $url, $cta])
            <div class="col-md-6 col-lg-3"><div class="card h-100 shadow-sm"><div class="card-body d-flex flex-column">
                <div class="fs-2 text-primary"><i class="bi {{ $icon }}"></i></div>
                <h3 class="h5 mt-2">{{ $name }}</h3>
                <p class="text-muted small flex-grow-1">{{ $text }}</p>
                <a class="btn btn-outline-primary btn-sm align-self-start" href="{{ auth()->check() ? $url : route('register') }}">{{ $cta }}</a>
            </div></div></div>
        @endforeach
    </div>
</section>

<section class="pn-section" aria-labelledby="about-home">
    <div class="card shadow-sm"><div class="card-body p-4 p-lg-5 cms-body">
        <h2 id="about-home" class="h3">Buy, rent and invest in property with PropNexa</h2>
        <p>PropNexa is an online property marketplace for India. Owners and brokers publish listings for <a href="{{ route('search', ['purpose' => 'sell']) }}">sale</a>, <a href="{{ route('search', ['purpose' => 'rent']) }}">rent</a> and <a href="{{ route('search', ['purpose' => 'lease']) }}">lease</a>, and buyers and tenants search them by city, locality, price, BHK, area, furnishing and amenities.</p>
        <p>You can browse apartments and flats, independent houses, villas, builder floors, residential plots, offices, shops and warehouses. Every listing has its own page with photos, a full list of details and a map-ready location, and every search can be saved so you hear about new matches.</p>
        @if($cities->isNotEmpty())
            <p>We currently cover {{ $cities->pluck('name')->take(6)->implode(', ') }}@if($cities->count() > 6) and more cities @endif. Start with a city page such as <a href="{{ route('landing', ['buy', $cities->first()->seo_slug]) }}">property for sale in {{ $cities->first()->name }}</a> or <a href="{{ route('landing', ['rent', $cities->first()->seo_slug]) }}">property for rent in {{ $cities->first()->name }}</a>.</p>
        @endif
        <p>If you are selling or renting out, you can <a href="{{ auth()->check() ? route('listings.create') : route('register') }}">post your property</a> on the free plan and upgrade for more listings, more photos and featured placement. Read our <a href="{{ route('blog.index') }}">property guides</a> and <a href="{{ route('faq.index') }}">FAQ</a> before you decide, and always have ownership documents checked by a lawyer.</p>
    </div></div>
</section>

@if($faqs->isNotEmpty())
<section class="pn-section" aria-labelledby="home-faq">
    <div class="pn-section-head"><div><h2 id="home-faq">Frequently asked questions</h2></div><a class="pn-link-more" href="{{ route('faq.index') }}">All questions <i class="bi bi-arrow-right"></i></a></div>
    <div class="accordion shadow-sm" id="homeFaq">
    @foreach($faqs as $i => $faq)
        <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#hf-{{ $i }}" aria-expanded="false">{{ $faq->question }}</button></h3>
            <div id="hf-{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#homeFaq"><div class="accordion-body cms-body">{!! \App\Support\Cms::markdown($faq->answer) !!}</div></div>
        </div>
    @endforeach
    </div>
</section>
@endif

<section class="pn-section">
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="pn-cta h-100">
                <h2 class="h3">Own a property? List it free.</h2>
                <p class="mb-3">Reach buyers and tenants directly. Upgrade only when you need more listings, photos or featured placement.</p>
                <a class="btn btn-accent" href="{{ auth()->check() ? route('listings.create') : route('register') }}">Post property</a>
                <a class="btn btn-outline-light ms-1" href="{{ route('pricing') }}">See plans</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="pn-tile h-100">
                <span class="pn-ico"><i class="bi bi-megaphone"></i></span>
                <h3>Can’t find what you need?</h3>
                <p class="mb-3">Post your requirement and let matching owners and brokers come to you.</p>
                <a class="btn btn-outline-primary btn-sm" href="{{ auth()->check() ? route('requirements.create') : route('register') }}">Post a requirement</a>
            </div>
        </div>
    </div>
</section>

@if($testimonials->isNotEmpty())
<section class="pn-section">
    <div class="pn-section-head"><h2>What people say</h2></div>
    <div class="row g-3">
    @foreach($testimonials as $t)
        <div class="col-md-6 col-lg-4"><figure class="card h-100 shadow-sm mb-0"><div class="card-body d-flex flex-column">
            @if($t->rating)<div class="mb-2" style="color:var(--pn-orange)" aria-label="{{ $t->rating }} out of 5">@for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $t->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor</div>@endif
            <blockquote class="mb-3 flex-grow-1">&ldquo;{{ $t->quote }}&rdquo;</blockquote>
            <figcaption class="d-flex align-items-center gap-2">
                @if($t->photoUrl())<img src="{{ $t->photoUrl() }}" alt="" class="rounded-circle" style="width:40px;height:40px;object-fit:cover" loading="lazy">@endif
                <div class="small"><strong>{{ $t->name }}</strong><div class="text-muted">{{ collect([$t->role, $t->city])->filter()->implode(', ') }}</div></div>
            </figcaption>
        </div></figure></div>
    @endforeach
    </div>
</section>
@endif

@if($posts->isNotEmpty())
<section class="pn-section">
    <div class="pn-section-head"><h2>From the blog</h2><a class="pn-link-more" href="{{ route('blog.index') }}">All articles <i class="bi bi-arrow-right"></i></a></div>
    <div class="row g-3">@foreach($posts as $post)<div class="col-md-4"><a class="pn-tile" href="{{ route('blog.show', $post->slug) }}"><h3>{{ $post->title }}</h3><p>{{ $post->published_at->timezone(config('marketplace.timezone'))->format('d M Y') }}</p></a></div>@endforeach</div>
</section>
@endif
@endsection

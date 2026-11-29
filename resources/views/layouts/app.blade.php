<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @unless(View::hasSection('indexable'))<meta name="robots" content="noindex,follow">@endunless
    @stack('head')
    @include('partials.site-head')
    @include('partials.brand-head')
</head>
<body>
<a class="pn-skip" href="#main">Skip to content</a>
@php
    $authed = auth('web')->check();
    $webUser = auth('web')->user();
    $unread = $authed ? $webUser->unreadNotifications()->count() : 0;
    $purpose = request()->routeIs('search') ? request('purpose') : null;
    $initial = $authed ? strtoupper(mb_substr($webUser->name ?? 'U', 0, 1)) : '';
@endphp
<nav class="navbar navbar-expand-lg pn-nav" aria-label="Main">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home">
            <img src="{{ asset('images/brand/logo-nav.png') }}" alt="{{ config('app.name') }}" width="210" height="40">
        </a>
        <div class="d-flex align-items-center gap-2 order-lg-last">
            @if($authed)
                <a class="btn btn-ghost btn-sm pn-bell d-lg-none" href="{{ route('notifications.index') }}" aria-label="Alerts"><i class="bi bi-bell fs-5"></i>@if($unread)<span class="badge rounded-pill">{{ $unread }}</span>@endif</a>
            @endif
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#pnMenu" aria-controls="pnMenu" aria-expanded="false" aria-label="Toggle menu"><i class="bi bi-list fs-4"></i></button>
        </div>
        <div class="collapse navbar-collapse" id="pnMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link {{ $purpose === 'sell' ? 'active' : '' }}" href="{{ route('search', ['purpose' => 'sell']) }}">Buy</a></li>
                <li class="nav-item"><a class="nav-link {{ $purpose === 'rent' ? 'active' : '' }}" href="{{ route('search', ['purpose' => 'rent']) }}">Rent</a></li>
                <li class="nav-item"><a class="nav-link {{ $purpose === 'lease' ? 'active' : '' }}" href="{{ route('search', ['purpose' => 'lease']) }}">Lease</a></li>
                @if($authed)<li class="nav-item"><a class="nav-link {{ request()->routeIs('requirements.*') ? 'active' : '' }}" href="{{ route('requirements.index') }}">Requirements</a></li>@endif
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('pricing') ? 'active' : '' }}" href="{{ route('pricing') }}">Pricing</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('blog.*') ? 'active' : '' }}" href="{{ route('blog.index') }}">Blog</a></li>
            </ul>
            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2">
                @if($authed)
                    <a class="btn btn-accent btn-sm px-3" href="{{ route('listings.create') }}"><i class="bi bi-plus-lg me-1"></i>Post property</a>
                    <a class="btn btn-ghost btn-sm pn-bell d-none d-lg-inline-block" href="{{ route('notifications.index') }}" aria-label="Alerts{{ $unread ? ', '.$unread.' unread' : '' }}"><i class="bi bi-bell fs-5"></i>@if($unread)<span class="badge rounded-pill">{{ $unread }}</span>@endif</a>
                    <div class="dropdown">
                        <button class="btn btn-ghost d-flex align-items-center gap-2 py-1 px-2" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="pn-avatar">{{ $initial }}</span>
                            <span class="d-none d-xl-inline small fw-semibold">{{ \Illuminate\Support\Str::limit($webUser->name, 16) }}</span>
                            <i class="bi bi-chevron-down small"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="min-width:240px">
                            <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <li><h6 class="dropdown-header">Property</h6></li>
                            <li><a class="dropdown-item" href="{{ route('listings.index') }}"><i class="bi bi-building me-2"></i>My listings</a></li>
                            <li><a class="dropdown-item" href="{{ route('leads.index') }}"><i class="bi bi-people me-2"></i>Leads</a></li>
                            <li><a class="dropdown-item" href="{{ route('enquiries.index') }}"><i class="bi bi-chat-left-text me-2"></i>Enquiries</a></li>
                            <li><a class="dropdown-item" href="{{ route('saved.properties') }}"><i class="bi bi-heart me-2"></i>Saved</a></li>
                            <li><h6 class="dropdown-header">Account</h6></li>
                            <li><a class="dropdown-item" href="{{ route('billing.index') }}"><i class="bi bi-credit-card me-2"></i>Billing</a></li>
                            <li><a class="dropdown-item" href="{{ route('verification.index') }}"><i class="bi bi-patch-check me-2"></i>Verification</a></li>
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button></form></li>
                        </ul>
                    </div>
                @else
                    <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Log in</a>
                    <a class="btn btn-primary btn-sm px-3" href="{{ route('register') }}">Register</a>
                    <a class="btn btn-accent btn-sm px-3" href="{{ route('register') }}"><i class="bi bi-plus-lg me-1"></i>Post property</a>
                @endif
            </div>
        </div>
    </div>
</nav>

@yield('hero')

<main id="main" class="container {{ View::hasSection('hero') ? 'pt-2 pb-4' : 'py-4' }}">
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
@include('partials.footer')
@include('partials.compare-bar')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
@stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    @include('partials.brand-head')
</head>
<body class="pn-admin-body">
<div class="d-flex flex-column flex-md-row">
    <nav class="pn-sidebar" aria-label="Admin">
        <a class="pn-brand" href="{{ route('admin.dashboard') }}"><span class="tile"><img src="{{ asset('images/brand/logo-mark.png') }}" alt=""></span><strong>{{ config('app.name') }}<small>Admin console</small></strong></a>
        <ul class="nav nav-pills flex-column gap-1">
            <li><a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
            <li><a class="nav-link {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}" href="{{ route('admin.properties.index') }}">Properties</a></li>
            @php $pendingVerifications = \App\Models\VerificationRequest::where('status', 'pending')->count(); $openReports = \App\Models\PropertyReport::where('status', 'open')->count(); @endphp
            <li><a class="nav-link {{ request()->routeIs('admin.verifications.*') ? 'active' : '' }}" href="{{ route('admin.verifications.index') }}">Verifications @if($pendingVerifications)<span class="badge text-bg-warning">{{ $pendingVerifications }}</span>@endif</a></li>
            <li><a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">Reports @if($openReports)<span class="badge text-bg-danger">{{ $openReports }}</span>@endif</a></li>
            <li><a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Users</a></li>
            @if(auth('admin')->user()?->isSuper())
                <li><a class="nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}">Packages</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.features.*') ? 'active' : '' }}" href="{{ route('admin.features.index') }}">Features</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}">Notifications</a></li>
                <li class="pn-group">Finance</li>
                <li><a class="nav-link {{ request()->routeIs('admin.finance') ? 'active' : '' }}" href="{{ route('admin.finance') }}">Revenue</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">Payments</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.refunds.*') ? 'active' : '' }}" href="{{ route('admin.refunds.index') }}">Refunds</a></li>
                <li><a class="nav-link {{ request()->is('admin/billing/coupons') ? 'active' : '' }}" href="{{ route('admin.billing.index', 'coupons') }}">Coupons</a></li>
                <li><a class="nav-link {{ request()->is('admin/billing/credit-packs') ? 'active' : '' }}" href="{{ route('admin.billing.index', 'credit-packs') }}">Credit packs</a></li>
                <li><a class="nav-link {{ request()->is('admin/billing/promotion-packages') ? 'active' : '' }}" href="{{ route('admin.billing.index', 'promotion-packages') }}">Promotions</a></li>
                <li class="pn-group">Catalogue</li>
                <li><a class="nav-link {{ request()->is('admin/catalog/categories') ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'categories') }}">Categories</a></li>
                <li><a class="nav-link {{ request()->is('admin/catalog/amenities') ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'amenities') }}">Amenities</a></li>
                <li><a class="nav-link {{ request()->is('admin/catalog/locations') ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'locations') }}">Locations</a></li>
            @endif
            <li class="pn-group">Content</li>
            <li><a class="nav-link {{ request()->is('admin/cms/pages*') ? 'active' : '' }}" href="{{ route('admin.cms.index', 'pages') }}">Pages</a></li>
            <li><a class="nav-link {{ request()->is('admin/cms/blog*') ? 'active' : '' }}" href="{{ route('admin.cms.index', 'blog') }}">Blog</a></li>
            <li><a class="nav-link {{ request()->is('admin/cms/faqs*') ? 'active' : '' }}" href="{{ route('admin.cms.index', 'faqs') }}">FAQs</a></li>
            <li><a class="nav-link {{ request()->is('admin/cms/testimonials*') ? 'active' : '' }}" href="{{ route('admin.cms.index', 'testimonials') }}">Testimonials</a></li>
            @if(auth('admin')->user()?->isSuper())
                <li><a class="nav-link {{ request()->is('admin/cms/banners*') ? 'active' : '' }}" href="{{ route('admin.cms.index', 'banners') }}">Banners</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">Site settings</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.system') ? 'active' : '' }}" href="{{ route('admin.system') }}">System status</a></li>
                <li><a class="nav-link {{ request()->routeIs('admin.redirects.*') ? 'active' : '' }}" href="{{ route('admin.redirects.index') }}">Redirects</a></li>
            @endif
            <li><a class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}">Audit log</a></li>
        </ul>
        <hr class="border-secondary">
        <div class="small text-secondary mb-2">{{ auth('admin')->user()?->name }}</div>
        <form method="POST" action="{{ route('admin.logout') }}">@csrf
            <button class="btn btn-sm btn-outline-light w-100">Log out</button>
        </form>
    </nav>
    <main class="pn-admin-main">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>

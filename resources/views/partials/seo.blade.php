<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta name="robots" content="{{ !empty($seo['robots']) ? $seo['robots'] : 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1' }}">
<meta property="og:type" content="{{ $seo['og_type'] ?? 'website' }}">
<meta property="og:locale" content="en_IN">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
@php $ogImage = !empty($seo['og_image']) ? $seo['og_image'] : asset('images/brand/og-default.png'); @endphp
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ $ogImage }}">
@if(!empty($jsonLd))<script type="application/ld+json">{!! \App\Support\Seo::json($jsonLd) !!}</script>@endif
@if(!empty($crumbs))<script type="application/ld+json">{!! \App\Support\Seo::json(\App\Support\Seo::breadcrumbs($crumbs)) !!}</script>@endif

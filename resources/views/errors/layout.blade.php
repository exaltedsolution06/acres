<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('heading') | {{ config('app.name', 'PropNexa') }}</title>
    @include('partials.brand-head')
    <style>
        body { background: var(--pn-mist); min-height: 100vh; display: flex; flex-direction: column; }
        .pn-err { flex: 1; display: flex; align-items: center; padding: 2rem 0; }
        .pn-err-code { font-family: var(--pn-font-head); font-weight: 700; font-size: clamp(4rem, 14vw, 8rem); line-height: 1; background: linear-gradient(135deg, #ffb21a, var(--pn-orange) 55%, #ff4e00); -webkit-background-clip: text; background-clip: text; color: transparent; }
    </style>
</head>
<body>
<header class="pn-nav"><div class="container"><a class="navbar-brand" href="{{ url('/') }}"><img src="{{ asset('images/brand/logo-nav.png') }}" alt="{{ config('app.name', 'PropNexa') }}" width="210" height="40" style="height:40px;width:auto"></a></div></header>
<main class="pn-err"><div class="container text-center" style="max-width:640px">
    <div class="pn-err-code" aria-hidden="true">@yield('code')</div>
    <h1 class="h2 mt-2">@yield('heading')</h1>
    <p class="text-muted fs-5">@yield('message')</p>
    @yield('extra')
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
        <a class="btn btn-primary" href="{{ url('/') }}"><i class="bi bi-house-door me-1"></i>Go to home page</a>
        <a class="btn btn-outline-primary" href="{{ url('/search') }}"><i class="bi bi-search me-1"></i>Search property</a>
        <a class="btn btn-ghost" href="javascript:history.back()">Go back</a>
    </div>
</div></main>
</body>
</html>

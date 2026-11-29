<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login · {{ config('app.name') }}</title>
    @include('partials.brand-head')
</head>
<body class="pn-login-bg d-flex align-items-center">
<div class="container" style="max-width:420px">
    <div class="card" style="box-shadow:var(--pn-shadow-lg)"><div class="card-body p-4 p-md-5">
        <div class="text-center mb-4"><img src="{{ asset('images/brand/logo-nav.png') }}" alt="{{ config('app.name') }}" style="height:44px;width:auto"><div class="text-muted small mt-2">Admin console</div></div>
        <form method="POST" action="{{ route('admin.login.submit') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
            <button class="btn btn-primary w-100">Log in</button>
        </form>
    </div></div>
</div>
</body>
</html>

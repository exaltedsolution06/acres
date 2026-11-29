@if($verification = \App\Support\Cms::setting('google_site_verification'))<meta name="google-site-verification" content="{{ $verification }}">@endif
@if($analytics = \App\Support\Cms::setting('analytics_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $analytics }}"></script>
<script>window.dataLayer = window.dataLayer || []; function gtag() { dataLayer.push(arguments); } gtag('js', new Date()); gtag('config', @json($analytics));</script>
@endif

@php
    $footerPages = \App\Support\Cms::footerPages();
    $setting = fn ($name) => \App\Support\Cms::setting($name);
    $social = ['social_facebook' => ['Facebook', 'bi-facebook'], 'social_instagram' => ['Instagram', 'bi-instagram'], 'social_x' => ['X', 'bi-twitter-x'], 'social_youtube' => ['YouTube', 'bi-youtube'], 'social_linkedin' => ['LinkedIn', 'bi-linkedin']];
@endphp
<footer class="pn-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="pn-foot-logo d-inline-block mb-3" href="{{ route('home') }}"><img src="{{ asset('images/brand/logo-full.png') }}" alt="{{ config('app.name') }} — Find, Buy, Rent, Invest" loading="lazy"></a>
                <p class="text-muted mb-3">{{ $setting('footer_about') ?: 'Find, buy, rent and invest in property with verified owners and brokers.' }}</p>
                <div class="pn-social">@foreach($social as $key => [$label, $icon])@if($setting($key))<a href="{{ $setting($key) }}" rel="noopener nofollow" target="_blank" aria-label="{{ $label }}"><i class="bi {{ $icon }}"></i></a>@endif @endforeach</div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Property</h6>
                <ul>
                    <li><a href="{{ route('search', ['purpose' => 'sell']) }}">Buy property</a></li>
                    <li><a href="{{ route('search', ['purpose' => 'rent']) }}">Rent property</a></li>
                    <li><a href="{{ route('search', ['purpose' => 'lease']) }}">Lease property</a></li>
                    <li><a href="{{ route('search') }}">All listings</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6>PropNexa</h6>
                <ul>
                    <li><a href="{{ route('pricing') }}">Plans and pricing</a></li>
                    <li><a href="{{ route('blog.index') }}">Blog</a></li>
                    <li><a href="{{ route('faq.index') }}">FAQ</a></li>
                    @foreach($footerPages as $footerPage)<li><a href="{{ route('pages.show', $footerPage->slug) }}">{{ $footerPage->title }}</a></li>@endforeach
                </ul>
            </div>
            <div class="col-lg-4">
                <h6>Contact</h6>
                <ul class="text-muted">
                    @if($setting('contact_email'))<li><i class="bi bi-envelope me-2 text-primary"></i><a href="mailto:{{ $setting('contact_email') }}">{{ $setting('contact_email') }}</a></li>@endif
                    @if($setting('contact_phone'))<li><i class="bi bi-telephone me-2 text-primary"></i>{{ $setting('contact_phone') }}</li>@endif
                    @if($setting('contact_address'))<li class="d-flex"><i class="bi bi-geo-alt me-2 text-primary"></i><span style="white-space:pre-line">{{ $setting('contact_address') }}</span></li>@endif
                </ul>
            </div>
        </div>
        <div class="pn-footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>{{ $setting('footer_copyright') ?: '© '.date('Y').' '.config('app.name') }}</span>
            <span>Verified badges describe what was checked. They are not a legal title check.</span>
        </div>
    </div>
</footer>

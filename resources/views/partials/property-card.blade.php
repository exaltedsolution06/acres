<article class="pn-card">
    <a class="pn-card-media" href="{{ route('property.show', $p->slug) }}" aria-label="{{ $p->title }}">
        @if($p->cover)<img src="{{ $p->cover->thumbUrl() }}" alt="{{ $p->cover->alt }}" loading="lazy">
        @else<div class="pn-card-empty"><i class="bi bi-image"></i><span>No photo yet</span></div>@endif
        <span class="pn-ribbon">
            @if($p->isFeatured())<span class="badge pn-badge-feature"><i class="bi bi-star-fill me-1"></i>Featured</span>@endif
            @if($p->verificationLabel())<span class="badge pn-badge-verified"><i class="bi bi-patch-check-fill me-1"></i>{{ $p->verificationLabel() }}</span>@endif
        </span>
        <span class="pn-price-tag">{{ $p->displayPrice() }}</span>
    </a>
    <div class="pn-card-body">
        <h3 class="pn-card-title"><a href="{{ route('property.show', $p->slug) }}">{{ $p->title }}</a></h3>
        <div class="pn-card-loc"><i class="bi bi-geo-alt-fill me-1"></i>{{ $p->locality->name }}, {{ $p->city->name }}</div>
        <div class="pn-specs">
            <span><i class="bi bi-house-door"></i>{{ $p->typeLabel() }}</span>
            @if($p->areaSqft())<span><i class="bi bi-arrows-fullscreen"></i>{{ number_format($p->areaSqft()) }} sq ft</span>@endif
            @if($p->furnishing)<span><i class="bi bi-lamp"></i>{{ config('property.furnishing')[$p->furnishing] ?? '' }}</span>@endif
        </div>
        @php $inCompare = in_array($p->id, (array) session('compare_ids', []), true); @endphp
        @if($inCompare)
            <form method="POST" action="{{ route('compare.remove', $p) }}" class="mt-2">@csrf @method('DELETE')<button class="btn btn-sm btn-primary w-100"><i class="bi bi-check2-square me-1"></i>In comparison · Remove</button></form>
        @else
            <form method="POST" action="{{ route('compare.add', $p) }}" class="mt-2">@csrf<button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-columns-gap me-1"></i>Compare</button></form>
        @endif
    </div>
</article>

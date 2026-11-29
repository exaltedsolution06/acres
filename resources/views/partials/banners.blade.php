@foreach(\App\Support\Cms::banners($placement, $limit ?? 1) as $banner)
    <div class="mb-3 position-relative text-center">
        @if($banner->link_url)<a href="{{ route('banners.go', $banner) }}" rel="sponsored noopener" @if($banner->new_tab) target="_blank" @endif>@endif
        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->alt }}" class="img-fluid rounded w-100" style="max-height:200px;object-fit:cover">
        @if($banner->link_url)</a>@endif
        <span class="badge text-bg-light border position-absolute top-0 end-0 m-1" style="font-weight:400;font-size:.65rem">Advertisement</span>
    </div>
@endforeach

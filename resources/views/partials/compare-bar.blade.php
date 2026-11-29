@php $compareCount = count((array) session('compare_ids', [])); @endphp
@if($compareCount > 0 && ! request()->routeIs('compare.show'))
<div class="pn-compare-bar" role="region" aria-label="Comparison">
    <span><i class="bi bi-columns-gap me-1"></i><strong>{{ $compareCount }}</strong> selected to compare</span>
    <a class="btn btn-accent btn-sm" href="{{ route('compare.show') }}">Compare{{ $compareCount < 2 ? ' (add one more)' : '' }}</a>
    <form method="POST" action="{{ route('compare.clear') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-light" aria-label="Clear comparison"><i class="bi bi-x-lg"></i></button></form>
</div>
@endif

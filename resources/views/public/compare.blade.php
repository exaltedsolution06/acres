@extends('layouts.app')
@section('title', $seo['title'].' | '.config('app.name'))
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => null])@endpush
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h3 mb-1">Compare properties</h1><p class="text-muted mb-0">Up to {{ config('property.compare_max') }} properties side by side.</p></div>
    @if($properties->isNotEmpty())
        <form method="POST" action="{{ route('compare.clear') }}">@csrf @method('DELETE')<button class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg me-1"></i>Clear all</button></form>
    @endif
</div>

@if($properties->count() < 2)
    <div class="card card-body text-center py-5">
        <div class="fs-1 text-primary"><i class="bi bi-columns-gap"></i></div>
        <h2 class="h5 mt-2">{{ $properties->isEmpty() ? 'Nothing to compare yet' : 'Add one more property to compare' }}</h2>
        <p class="text-muted mb-3">Use the <strong>Compare</strong> button on any listing to add it here.</p>
        <div><a class="btn btn-primary" href="{{ route('search') }}">Browse properties</a></div>
    </div>
@endif

@if($properties->isNotEmpty())
@php
    $money = fn ($p) => $p->displayPrice();
    $rows = [
        'Price' => fn ($p) => '<strong>'.e($p->displayPrice()).'</strong>',
        'Price per sq ft' => fn ($p) => ($p->purpose === 'sell' && $p->price_per_sqft) ? '₹'.number_format($p->price_per_sqft) : null,
        'For' => fn ($p) => ['sell' => 'Sale', 'rent' => 'Rent', 'lease' => 'Lease', 'pg' => 'PG / Co-living'][$p->purpose] ?? null,
        'Type' => fn ($p) => $p->typeLabel(),
        'Locality' => fn ($p) => e($p->locality->name.', '.$p->city->name),
        'Area' => fn ($p) => $p->areaSqft() ? number_format($p->areaSqft()).' sq ft' : null,
        'Bedrooms' => fn ($p) => $p->bedrooms,
        'Bathrooms' => fn ($p) => $p->bathrooms,
        'Balconies' => fn ($p) => $p->balconies,
        'Furnishing' => fn ($p) => config('property.furnishing')[$p->furnishing] ?? null,
        'Floor' => fn ($p) => $p->floor_number !== null ? $p->floor_number.($p->total_floors ? ' of '.$p->total_floors : '') : null,
        'Age' => fn ($p) => $p->property_age !== null ? ($p->property_age === 0 ? 'New' : $p->property_age.' years') : null,
        'Facing' => fn ($p) => config('property.facing')[$p->facing] ?? null,
        'Parking' => fn ($p) => config('property.parking')[$p->parking] ?? null,
        'Security deposit' => fn ($p) => $p->security_deposit ? '₹'.number_format($p->security_deposit) : null,
        'Maintenance' => fn ($p) => $p->maintenance_charges ? '₹'.number_format($p->maintenance_charges).'/month' : null,
        'Posted by' => fn ($p) => ucfirst($p->posted_by).($p->verificationLabel() ? ' · '.e($p->verificationLabel()) : ''),
    ];
    $allAmenities = $properties->flatMap->amenities->unique('id')->sortBy('name');
@endphp
<div class="table-responsive">
<table class="table table-bordered align-middle bg-white">
    <thead>
        <tr>
            <th style="min-width:150px"></th>
            @foreach($properties as $p)
                <th style="min-width:220px" class="p-0 align-top">
                    <a href="{{ route('property.show', $p->slug) }}">@if($p->cover)<img src="{{ $p->cover->thumbUrl() }}" alt="{{ $p->cover->alt }}" class="w-100" style="aspect-ratio:4/3;object-fit:cover">@else<div class="pn-card-empty" style="aspect-ratio:4/3"><i class="bi bi-image"></i></div>@endif</a>
                    <div class="p-2">
                        <a class="fw-semibold text-decoration-none d-block mb-2" href="{{ route('property.show', $p->slug) }}">{{ $p->title }}</a>
                        <form method="POST" action="{{ route('compare.remove', $p) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Remove</button></form>
                    </div>
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
    @foreach($rows as $label => $get)
        @php $vals = $properties->map(fn ($p) => $get($p)); @endphp
        @if($vals->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
            <tr><th scope="row" class="bg-light small">{{ $label }}</th>@foreach($vals as $v)<td>{!! $v !== null && $v !== '' ? $v : '<span class="text-muted">&ndash;</span>' !!}</td>@endforeach</tr>
        @endif
    @endforeach
    @if($allAmenities->isNotEmpty())
        <tr><th scope="row" class="bg-light small" colspan="{{ $properties->count() + 1 }}">Amenities</th></tr>
        @foreach($allAmenities as $a)
            <tr><th scope="row" class="small fw-normal">{{ $a->name }}</th>@foreach($properties as $p)<td>@if($p->amenities->contains('id', $a->id))<i class="bi bi-check-circle-fill text-success"></i><span class="visually-hidden">Yes</span>@else<span class="text-muted">&ndash;</span>@endif</td>@endforeach</tr>
        @endforeach
    @endif
    </tbody>
</table>
</div>
@endif
@endsection

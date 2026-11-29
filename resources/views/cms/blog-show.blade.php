@extends('layouts.app')
@section('title', $seo['title'])
@section('indexable', '1')
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => $crumbs, 'jsonLd' => $jsonLd])@endpush
@section('content')
@include('partials.breadcrumbs', ['crumbs' => $crumbs])
<article class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h3">{{ $post->title }}</h1>
    <div class="small text-muted mb-3">{{ $post->published_at->timezone(config('marketplace.timezone'))->format('d M Y') }}</div>
    @if($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" class="img-fluid rounded mb-3 w-100" style="max-height:380px;object-fit:cover">@endif
    <div class="cms-body">{!! $html !!}</div>
</div></article>
@if($related->isNotEmpty())
    <h2 class="h5 mt-4 mb-3">More from the blog</h2>
    <div class="row g-3">@foreach($related as $r)<div class="col-md-4"><a class="card card-body shadow-sm text-decoration-none" href="{{ route('blog.show', $r->slug) }}"><div class="fw-semibold">{{ $r->title }}</div><div class="small text-muted">{{ $r->published_at->timezone(config('marketplace.timezone'))->format('d M Y') }}</div></a></div>@endforeach</div>
@endif
@endsection

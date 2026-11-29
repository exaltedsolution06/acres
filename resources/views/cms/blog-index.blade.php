@extends('layouts.app')
@section('title', $seo['title'])
@section('indexable', '1')
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => $crumbs])@endpush
@section('content')
@include('partials.breadcrumbs', ['crumbs' => $crumbs])
<h1 class="h4 mb-3">Blog</h1>
<div class="row g-3">
@forelse($posts as $post)
    <div class="col-md-6 col-lg-4"><div class="card h-100 shadow-sm">
        @if($post->coverUrl())<a href="{{ route('blog.show', $post->slug) }}"><img src="{{ $post->coverUrl() }}" alt="" class="card-img-top ph" loading="lazy"></a>@endif
        <div class="card-body">
            <h2 class="h6"><a class="text-decoration-none text-dark" href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a></h2>
            <div class="small text-muted mb-1">{{ $post->published_at->timezone(config('marketplace.timezone'))->format('d M Y') }}</div>
            <p class="small mb-0">{{ $post->excerpt }}</p>
        </div>
    </div></div>
@empty<div class="col-12 text-muted">No posts yet.</div>@endforelse
</div>
<div class="mt-4">{{ $posts->links('pagination::bootstrap-5') }}</div>
@endsection

@extends('layouts.app')
@section('title', $seo['title'])
@section('indexable', '1')
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => $crumbs])@endpush
@section('content')
@include('partials.breadcrumbs', ['crumbs' => $crumbs])
<article class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h3 mb-3">{{ $page->title }}</h1>
    <div class="cms-body">{!! $html !!}</div>
</div></article>
@endsection

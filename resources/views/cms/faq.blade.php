@extends('layouts.app')
@section('title', $seo['title'])
@section('indexable', '1')
@push('head')@include('partials.seo', ['seo' => $seo, 'crumbs' => $crumbs, 'jsonLd' => $jsonLd])@endpush
@section('content')
@include('partials.breadcrumbs', ['crumbs' => $crumbs])
<h1 class="h4 mb-3">Frequently asked questions</h1>
@forelse($groups as $category => $faqs)
    <h2 class="h6 text-muted mt-4">{{ $category }}</h2>
    <div class="accordion shadow-sm" id="faq-{{ $loop->index }}">
    @foreach($faqs as $faq)
        <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $loop->parent->index }}-{{ $loop->index }}">{{ $faq->question }}</button></h3>
            <div id="faq-{{ $loop->parent->index }}-{{ $loop->index }}" class="accordion-collapse collapse" data-bs-parent="#faq-{{ $loop->parent->index }}"><div class="accordion-body cms-body">{!! \App\Support\Cms::markdown($faq->answer) !!}</div></div>
        </div>
    @endforeach
    </div>
@empty
    <div class="alert alert-light border">No questions yet.</div>
@endforelse
@endsection

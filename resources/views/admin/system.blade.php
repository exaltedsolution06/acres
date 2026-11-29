@extends('layouts.admin')
@section('title', 'System status')
@section('content')
@php $badge = ['pass' => 'success', 'info' => 'secondary', 'warn' => 'warning', 'fail' => 'danger']; @endphp
<h1 class="h4 mb-1">System status</h1>
<p class="text-muted">{{ $summary['pass'] }} passed, {{ $summary['info'] }} notes, <strong>{{ $summary['warn'] }} warnings</strong>, <strong class="{{ $summary['fail'] ? 'text-danger' : '' }}">{{ $summary['fail'] }} failures</strong>. The same checks run from the command line with <code>php artisan marketplace:doctor</code>.</p>
@foreach($groups as $group => $rows)
    <div class="card shadow-sm mb-3"><div class="card-header">{{ $group }}</div>
        <ul class="list-group list-group-flush">
        @foreach($rows as $r)
            <li class="list-group-item d-flex gap-3"><span class="badge text-bg-{{ $badge[$r['status']] }} align-self-start" style="min-width:48px">{{ strtoupper($r['status']) }}</span>
                <div><div>{{ $r['label'] }}</div>@if($r['detail'] && $r['status'] !== 'pass')<div class="small text-muted">{{ $r['detail'] }}</div>@endif</div></li>
        @endforeach
        </ul></div>
@endforeach
@endsection

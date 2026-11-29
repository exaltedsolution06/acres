@extends('layouts.admin')
@section('title', 'Site settings')
@section('content')
<h1 class="h4 mb-3">Site settings</h1>
<form method="POST" action="{{ route('admin.settings.update') }}" style="max-width:860px">@csrf @method('PUT')
@foreach($groups as $group => $fields)
    <div class="card shadow-sm mb-3"><div class="card-header">{{ $group }}</div><div class="card-body">
    @foreach($fields as $name => $f)
        @php $current = old($name, $values[$name] ?? ($f['default'] ?? '')); @endphp
        <div class="mb-3">
            @if($f['type'] === 'checkbox')
                <div class="form-check"><input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="s-{{ $name }}" @checked($current === '1' || $current === 1 || $current === true)><label class="form-check-label" for="s-{{ $name }}">{{ $f['label'] }}</label></div>
            @else
                <label class="form-label" for="s-{{ $name }}">{{ $f['label'] }}</label>
                @if($f['type'] === 'textarea')<textarea id="s-{{ $name }}" name="{{ $name }}" rows="3" class="form-control" maxlength="{{ $f['max'] ?? 500 }}">{{ $current }}</textarea>
                @else<input id="s-{{ $name }}" name="{{ $name }}" value="{{ $current }}" class="form-control" maxlength="{{ $f['max'] ?? 500 }}">@endif
            @endif
        </div>
    @endforeach
    </div></div>
@endforeach
<button class="btn btn-primary">Save settings</button>
</form>
@endsection

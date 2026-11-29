@extends('layouts.admin')
@section('title', $item->exists ? 'Edit '.$def['singular'] : 'New '.$def['singular'])
@section('content')
<a href="{{ route('admin.cms.index', $type) }}" class="small">&larr; {{ $def['label'] }}</a>
<h1 class="h4 my-2">{{ $item->exists ? 'Edit '.$def['singular'] : 'New '.$def['singular'] }}</h1>
<form method="POST" action="{{ $item->exists ? route('admin.cms.update', [$type, $item->id]) : route('admin.cms.store', $type) }}" enctype="multipart/form-data" class="card card-body shadow-sm" style="max-width:860px">
    @csrf
    @if($item->exists) @method('PUT') @endif
    @foreach($def['fields'] as $f)
        @php
            $name = $f['name'];
            $isImage = $f['type'] === 'image';
            $current = $isImage ? null : old($name, $item->exists ? $item->{$name} : ($f['default'] ?? null));
            if ($f['type'] === 'datetime') { $current = old($name, $item->exists && $item->{$name} ? $item->{$name}->timezone($tz)->format('Y-m-d\TH:i') : null); }
        @endphp
        <div class="mb-3">
            @if($f['type'] === 'checkbox')
                <div class="form-check"><input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="f-{{ $name }}" @checked($current)><label class="form-check-label" for="f-{{ $name }}">{{ $f['label'] }}</label></div>
            @else
                <label class="form-label" for="f-{{ $name }}">{{ $f['label'] }}@if(! empty($f['required'])) <span class="text-danger">*</span>@endif</label>
                @if($f['type'] === 'markdown')
                    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="12" class="form-control font-monospace">{{ $current }}</textarea>
                    <div class="form-text">Markdown: **bold**, *italic*, # Heading, - list, [link](https://example.com). HTML is not allowed.</div>
                @elseif($f['type'] === 'textarea')
                    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="3" class="form-control">{{ $current }}</textarea>
                @elseif($f['type'] === 'select')
                    <select id="f-{{ $name }}" name="{{ $name }}" class="form-select">@foreach($f['options'] as $value => $label)<option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $label }}</option>@endforeach</select>
                @elseif($f['type'] === 'number')
                    <input id="f-{{ $name }}" type="number" name="{{ $name }}" value="{{ $current }}" class="form-control" style="max-width:160px">
                @elseif($f['type'] === 'datetime')
                    <input id="f-{{ $name }}" type="datetime-local" name="{{ $name }}" value="{{ $current }}" class="form-control" style="max-width:260px">
                @elseif($isImage)
                    @if($item->exists && $item->{$f['column']})
                        <div class="mb-2"><img src="{{ \Illuminate\Support\Facades\Storage::disk('uploads')->url($item->{$f['column']}) }}" alt="" style="max-height:90px" class="rounded border">
                        @if(empty($f['required_on_create']))<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_{{ $name }}" value="1" id="rm-{{ $name }}"><label class="form-check-label small" for="rm-{{ $name }}">Remove this image</label></div>@endif</div>
                    @endif
                    <input id="f-{{ $name }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" class="form-control">
                    <div class="form-text">JPG, PNG or WebP up to 3 MB. It is resized and stripped of metadata.</div>
                @else
                    <input id="f-{{ $name }}" type="text" name="{{ $name }}" value="{{ $current }}" class="form-control" maxlength="{{ $f['max'] ?? 190 }}">
                @endif
                @if(! empty($f['help']))<div class="form-text">{{ $f['help'] }}</div>@endif
            @endif
        </div>
    @endforeach
    <div><button class="btn btn-primary">Save</button> <a class="btn btn-link" href="{{ route('admin.cms.index', $type) }}">Cancel</a></div>
</form>
@endsection

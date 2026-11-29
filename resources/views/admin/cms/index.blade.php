@extends('layouts.admin')
@section('title', $def['label'])
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $def['label'] }}</h1>
    <a href="{{ route('admin.cms.create', $type) }}" class="btn btn-primary btn-sm">New {{ $def['singular'] }}</a>
</div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr>@foreach($def['list'] as $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead><tbody>
    @forelse($items as $item)
        <tr>
            @foreach($def['list'] as $key => $label)
                @php $value = $item->{$key}; @endphp
                <td>
                    @if($key === 'status')<span class="badge text-bg-{{ $value === 'published' ? 'success' : 'secondary' }}">{{ $value }}</span>
                    @elseif($key === 'is_active')<span class="badge text-bg-{{ $value ? 'success' : 'secondary' }}">{{ $value ? 'Yes' : 'No' }}</span>
                    @elseif($value instanceof \Carbon\Carbon){{ $value->timezone(config('marketplace.timezone'))->format('d M Y H:i') }}
                    @elseif($key === 'slug')<code>{{ $def['url_prefix'] ?? '' }}{{ $value }}</code>
                    @else{{ $value ?? '—' }}@endif
                </td>
            @endforeach
            <td class="text-end text-nowrap">
                @if(! empty($def['url_prefix']) && ($item->status ?? null) === 'published')<a class="btn btn-sm btn-outline-secondary" href="{{ url($def['url_prefix'].$item->slug) }}" target="_blank">View</a>@endif
                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.cms.edit', [$type, $item->id]) }}">Edit</a>
                <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', [$type, $item->id]) }}" onsubmit="return confirm('Delete this {{ $def['singular'] }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ count($def['list']) + 1 }}" class="text-muted">Nothing here yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
@endsection

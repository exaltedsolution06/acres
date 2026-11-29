@extends('layouts.admin')
@section('title', 'Redirects')
@section('content')
<h1 class="h4 mb-3">Redirects</h1>
<div class="alert alert-info small">Redirects apply only to addresses that do not exist on the site. Renaming the URL of a page or post adds one automatically.</div>
<div class="card shadow-sm mb-4"><div class="card-body">
    <form method="POST" action="{{ route('admin.redirects.store') }}" class="row g-2">@csrf
        <div class="col-md-4"><input name="from_path" class="form-control form-control-sm" placeholder="/old-address" value="{{ old('from_path') }}" required></div>
        <div class="col-md-4"><input name="to_path" class="form-control form-control-sm" placeholder="/new-address or https://..." value="{{ old('to_path') }}" required></div>
        <div class="col-md-2"><select name="status" class="form-select form-select-sm"><option value="301">301 permanent</option><option value="302">302 temporary</option></select></div>
        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add</button></div>
    </form>
</div></div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>From</th><th>To</th><th>Type</th><th>Hits</th><th></th></tr></thead><tbody>
    @forelse($redirects as $r)
        <tr><td><code>{{ $r->from_path }}</code></td><td><code>{{ $r->to_path }}</code></td><td>{{ $r->status }}</td><td>{{ $r->hits }}</td>
            <td class="text-end"><form method="POST" action="{{ route('admin.redirects.destroy', $r) }}" onsubmit="return confirm('Remove this redirect?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
    @empty<tr><td colspan="5" class="text-muted">No redirects.</td></tr>@endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $redirects->links('pagination::bootstrap-5') }}</div>
@endsection

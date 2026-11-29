@extends('errors.layout')
@section('code', '404')
@section('heading', 'We could not find that page')
@section('message', 'It may have been moved, or the property may no longer be available. Try searching instead.')
@section('extra')
<form action="{{ url('/search') }}" method="GET" class="mx-auto mt-3" style="max-width:460px" role="search">
    <div class="input-group"><input name="q" class="form-control" placeholder="Locality, PIN code or keyword" aria-label="Search property"><button class="btn btn-accent">Search</button></div>
</form>
@endsection

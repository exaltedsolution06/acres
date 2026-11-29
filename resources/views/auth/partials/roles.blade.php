<div class="mb-3">
    <label class="form-label">I want to use this account as</label>
    <div class="d-flex flex-wrap gap-2">
        @foreach($roles as $r)
            <div>
                <input class="btn-check" type="checkbox" name="roles[]" value="{{ $r }}" id="{{ $idPrefix }}-{{ $r }}" autocomplete="off" @checked(in_array($r, old('roles', [])))>
                <label class="btn btn-outline-primary btn-sm rounded-pill px-3" for="{{ $idPrefix }}-{{ $r }}">{{ ucfirst($r) }}</label>
            </div>
        @endforeach
    </div>
    <div class="form-text">You can hold several roles and switch between them any time.</div>
</div>

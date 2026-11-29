<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\UrlRedirect;
use Illuminate\Http\Request;

class FallbackController extends Controller
{
    /** Runs only when no route matches: apply a saved redirect, else 404. */
    public function __invoke(Request $request)
    {
        $redirect = UrlRedirect::where('from_path', '/'.ltrim($request->path(), '/'))->first();

        abort_unless($redirect, 404);

        $redirect->increment('hits');

        return redirect()->away(str_starts_with($redirect->to_path, '/') ? url($redirect->to_path) : $redirect->to_path, $redirect->status);
    }
}

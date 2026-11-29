<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UrlRedirect;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RedirectController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index()
    {
        return view('admin.cms.redirects', ['redirects' => UrlRedirect::latest('id')->paginate(30)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_path' => ['required', 'max:190', 'regex:#^/[A-Za-z0-9\-._~/%]*$#', Rule::unique('url_redirects', 'from_path')],
            'to_path' => ['required', 'max:500', 'regex:#^(https://\S+|/(?!/)\S*)$#'],
            'status' => ['required', Rule::in([301, 302])],
        ]);

        if (rtrim($data['from_path'], '/') === rtrim($data['to_path'], '/')) {
            throw ValidationException::withMessages(['to_path' => 'A redirect cannot point to itself.']);
        }

        $redirect = UrlRedirect::create($data);
        $this->audit->log('redirect.created', $redirect, null, $data);

        return back()->with('success', 'Redirect added.');
    }

    public function destroy(UrlRedirect $redirect)
    {
        $this->audit->log('redirect.deleted', $redirect, $redirect->toArray());
        $redirect->delete();

        return back()->with('success', 'Redirect removed.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private SettingsService $settings, private AuditLogger $audit)
    {
    }

    public function index()
    {
        return view('admin.cms.settings', ['groups' => config('cms.settings'), 'values' => $this->settings->all()]);
    }

    public function update(Request $request)
    {
        $rules = [];
        $values = [];

        foreach ($this->settings->definitions() as $name => $def) {
            if ($def['type'] === 'checkbox') {
                $values[$name] = $request->boolean($name) ? '1' : '0';

                continue;
            }

            $rule = ['nullable', 'string', 'max:'.($def['max'] ?? 500)];

            if ($def['type'] === 'url') {
                $rule[] = 'regex:#^https://\S+$#';
            }

            if (! empty($def['regex'])) {
                $rule[] = 'regex:'.$def['regex'];
            }

            $rules[$name] = $rule;
        }

        $data = $request->validate($rules);

        foreach ($data as $name => $value) {
            $values[$name] = $value;
        }

        $this->settings->setMany($values);
        $this->audit->log('settings.updated', null, null, array_keys($values));

        return back()->with('success', 'Settings saved.');
    }
}

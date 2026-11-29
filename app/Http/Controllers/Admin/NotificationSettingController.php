<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class NotificationSettingController extends Controller
{
    public function index()
    {
        $settings = NotificationSetting::all()->keyBy('event');

        return view('admin.notifications.settings', ['events' => config('engagement.events'), 'settings' => $settings]);
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $before = NotificationSetting::pluck('in_app', 'event')->all() + [];

        // Event keys contain dots ("enquiry.received"), so read the arrays directly instead of using dot notation.
        $inApp = (array) $request->input('in_app', []);
        $email = (array) $request->input('email', []);

        foreach (array_keys(config('engagement.events')) as $event) {
            NotificationSetting::updateOrCreate(['event' => $event], [
                'in_app' => filter_var($inApp[$event] ?? false, FILTER_VALIDATE_BOOLEAN),
                'email' => filter_var($email[$event] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        $audit->log('notifications.settings_updated', null, $before, NotificationSetting::all()->mapWithKeys(fn ($s) => [$s->event => ['in_app' => $s->in_app, 'email' => $s->email]])->all());

        return back()->with('success', 'Notification settings saved.');
    }
}

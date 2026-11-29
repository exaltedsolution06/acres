<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->paginate(20)]);
    }

    /** Marks one notification read and opens its link (only links on this site are followed). */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return redirect($this->isOnThisSite($url) ? $url : route('notifications.index'));
    }

    /** A link is followed only when its host is exactly this site's host (a string prefix check can be fooled by example.com.evil.test). */
    private function isOnThisSite(?string $url): bool
    {
        if (! $url) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts) && isset($parts['host']) && strcasecmp($parts['host'], (string) parse_url(url('/'), PHP_URL_HOST)) === 0
            && in_array($parts['scheme'] ?? '', ['http', 'https'], true) && ! isset($parts['user']);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}

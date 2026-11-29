<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/** With ADMIN_IP_ALLOWLIST set, /admin simply does not exist for anyone else. */
class RestrictAdminIps
{
    public function handle(Request $request, Closure $next)
    {
        $allowed = config('security.admin_ip_allowlist');

        if ($allowed && $request->is('admin', 'admin/*') && ! IpUtils::checkIp((string) $request->ip(), $allowed)) {
            abort(404);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\AllowedDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceIsAllowed
{
    /**
     * Only devices on the allow list may reach the site.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(AllowedDevice::allows($request->ip()), 403, __('This device is not allowed to use this site.'));

        return $next($request);
    }
}

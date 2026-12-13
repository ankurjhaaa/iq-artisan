<?php

namespace Tymiqly\IqArtisan\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePackageEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('iq-artisan.enabled', true)) {
            abort(404);
        }

        $path = config('iq-artisan.path', 'iq-artisan');
        if (! is_string($path) || trim($path, '/') === '') {
            abort(404);
        }

        return $next($request);
    }
}


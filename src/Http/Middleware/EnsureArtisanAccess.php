<?php

namespace Tymiqly\IqArtisan\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymiqly\IqArtisan\Services\AuthenticationService;

class EnsureArtisanAccess
{
    public function __construct(
        private readonly AuthenticationService $auth,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '' || ! $this->auth->validateToken($token)) {
            return response()->json([
                'success' => false,
                'code' => 'AUTHENTICATION_EXPIRED',
                'message' => 'Enter your password again.',
            ], 401);
        }

        $request->attributes->set('iq_artisan_token', $token);

        return $next($request);
    }
}


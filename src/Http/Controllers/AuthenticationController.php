<?php

namespace Tymiqly\IqArtisan\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Tymiqly\IqArtisan\Services\AuditLogger;
use Tymiqly\IqArtisan\Services\AuthenticationService;
use Tymiqly\IqArtisan\Services\CommandPolicy;
use Tymiqly\IqArtisan\Services\StorageManager;

class AuthenticationController
{
    public function __construct(
        private readonly AuthenticationService $auth,
        private readonly CommandPolicy $policy,
        private readonly StorageManager $storage,
        private readonly AuditLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $isConfigured = $this->auth->isPasswordConfigured();

        return view('iq-artisan::index', [
            'isConfigured' => $isConfigured,
            'cspNonce' => (string) $request->attributes->get('iq_artisan_csp_nonce', ''),
            'ui' => [
                'title' => (string) config('iq-artisan.ui.title', 'IQ Artisan'),
                'description' => (string) config('iq-artisan.ui.description', 'Laravel Artisan & Recovery Console'),
                'show_quick_commands' => (bool) config('iq-artisan.ui.show_quick_commands', true),
                'show_environment' => (bool) config('iq-artisan.ui.show_environment', true),
                'show_laravel_version' => (bool) config('iq-artisan.ui.show_laravel_version', true),
                'show_php_version' => (bool) config('iq-artisan.ui.show_php_version', true),
                'show_recovery_status' => (bool) config('iq-artisan.ui.show_recovery_status', true),
                'history_limit' => max(1, (int) config('iq-artisan.ui.history_limit', 30)),
            ],
            'routes' => [
                'authenticate' => route('iq-artisan.authenticate', [], false),
                'logout' => route('iq-artisan.logout', [], false),
                'commands' => route('iq-artisan.commands', [], false),
                'execute' => route('iq-artisan.execute', [], false),
                'status' => route('iq-artisan.status', [], false),
            ],
        ]);
    }

    public function authenticate(Request $request): JsonResponse
    {
        if (! $this->auth->isPasswordConfigured()) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_CONFIGURED',
                'message' => 'IQ Artisan password is not configured.',
            ], 403);
        }

        $ip = (string) ($request->ip() ?? '0.0.0.0');

        try {
            $rate = $this->auth->checkAuthRateLimit($ip);
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'code' => 'STORAGE_UNAVAILABLE',
                'message' => 'Independent storage is unavailable.',
            ], 500);
        }

        if (! $rate['allowed']) {
            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => "Too many authentication attempts. Try again in {$rate['retry_after']} seconds.",
                'retry_after' => $rate['retry_after'],
            ], 429)->header('Retry-After', (string) $rate['retry_after']);
        }

        $password = $request->input('password');
        if (! is_string($password) || $password === '') {
            return response()->json([
                'success' => false,
                'code' => 'VALIDATION_ERROR',
                'message' => 'Password is required.',
            ], 422);
        }

        if (! $this->auth->verifyPassword($password)) {
            $this->logger->log('auth_failure', ['ip' => $ip]);

            return response()->json([
                'success' => false,
                'code' => 'INVALID_PASSWORD',
                'message' => 'The provided password is incorrect.',
            ], 401);
        }

        try {
            $token = $this->auth->issueToken();
            $this->auth->clearAuthRateLimit($ip);
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'code' => 'STORAGE_UNAVAILABLE',
                'message' => 'Unable to initialize secure token storage.',
            ], 500);
        }

        $this->logger->log('auth_success', ['ip' => $ip]);

        return response()->json([
            'success' => true,
            'token' => $token,
            'expires_in_minutes' => (int) config('iq-artisan.authentication.token_ttl_minutes', 60),
            'idle_timeout_minutes' => (int) config('iq-artisan.authentication.idle_timeout_minutes', 15),
            'meta' => [
                'environment' => app()->environment(),
                'is_production' => app()->isProduction(),
                'laravel_version' => app()->version(),
                'php_version' => PHP_VERSION,
                'storage_available' => $this->storage->isAvailable(),
            ],
            'commands' => $this->policy->allowedCommands(),
            'quick_commands' => config('iq-artisan.ui.show_quick_commands', true)
                ? $this->policy->authorizedQuickCommands()
                : [],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = (string) $request->attributes->get('iq_artisan_token', '');
        if ($token !== '') {
            $this->auth->revokeToken($token);
        }

        $this->logger->log('logout', ['ip' => (string) ($request->ip() ?? '0.0.0.0')]);

        return response()->json([
            'success' => true,
            'message' => 'Console locked.',
        ]);
    }
}


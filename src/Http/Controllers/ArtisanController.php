<?php

namespace Tymiqly\IqArtisan\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Tymiqly\IqArtisan\Services\CommandExecutor;
use Tymiqly\IqArtisan\Services\CommandPolicy;
use Tymiqly\IqArtisan\Services\DiagnosticsService;

class ArtisanController
{
    public function __construct(
        private readonly CommandPolicy $policy,
        private readonly CommandExecutor $executor,
        private readonly DiagnosticsService $diagnostics,
    ) {}

    public function commands(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'commands' => $this->policy->allowedCommands(),
            'quick_commands' => config('iq-artisan.ui.show_quick_commands', true)
                ? $this->policy->authorizedQuickCommands()
                : [],
        ]);
    }

    public function execute(Request $request): JsonResponse
    {
        $command = $request->input('command');
        if (! is_string($command) || trim($command) === '') {
            return response()->json([
                'success' => false,
                'code' => 'VALIDATION_ERROR',
                'message' => 'A command string is required.',
            ], 422);
        }

        $token = (string) $request->attributes->get('iq_artisan_token', '');
        $ip = (string) ($request->ip() ?? '0.0.0.0');

        try {
            $rate = $this->executor->checkRateLimit($token, $ip);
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
                'message' => "Execution rate limit exceeded. Try again in {$rate['retry_after']} seconds.",
                'retry_after' => $rate['retry_after'],
            ], 429)->header('Retry-After', (string) $rate['retry_after']);
        }

        $confirmationToken = $request->input('confirmation_token');
        $confirmationTokenStr = is_string($confirmationToken) ? $confirmationToken : null;

        try {
            $result = $this->executor->execute($command, $confirmationTokenStr, $ip);
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'code' => 'STORAGE_UNAVAILABLE',
                'message' => 'Unable to acquire execution lock or storage.',
            ], 500);
        }

        return response()->json($result['payload'], $result['status_code']);
    }

    public function status(Request $request): JsonResponse
    {
        $checkDb = $request->boolean('check_db', false);

        return response()->json([
            'success' => true,
            'diagnostics' => $this->diagnostics->inspect($checkDb),
        ]);
    }
}


<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tymiqly\IqArtisan\Services\StorageManager;
use Tymiqly\IqArtisan\Tests\TestCase;

class CommandExecutionTest extends TestCase
{
    public function test_executes_allowed_command_and_returns_structured_response(): void
    {
        $token = $this->authenticateAndGetToken();

        $response = $this->postJson('/iq-artisan/execute', [
            'command' => 'route:list',
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'command' => 'route:list',
                'exit_code' => 0,
                'truncated' => false,
            ])
            ->assertJsonStructure(['output', 'duration_ms', 'message']);
    }

    public function test_non_zero_exit_code_and_exceptions_are_handled_safely(): void
    {
        Artisan::command('app:fail-test', function () {
            $this->error('Something went wrong');

            return 2;
        });

        config()->set('iq-artisan.allowed_commands', [
            ...config('iq-artisan.allowed_commands'),
            'app:fail-test',
        ]);

        $token = $this->authenticateAndGetToken();

        $response = $this->postJson('/iq-artisan/execute', [
            'command' => 'app:fail-test',
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]));

        $response->assertOk()->assertJson([
            'success' => false,
            'exit_code' => 2,
        ]);
    }

    public function test_long_output_is_truncated(): void
    {
        Artisan::command('app:long-output', function () {
            $this->line(str_repeat('A', 2500));

            return 0;
        });

        config()->set('iq-artisan.allowed_commands', [
            ...config('iq-artisan.allowed_commands'),
            'app:long-output',
        ]);
        config()->set('iq-artisan.execution.max_output_length', 1000);

        $token = $this->authenticateAndGetToken();

        $response = $this->postJson('/iq-artisan/execute', [
            'command' => 'app:long-output',
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]));

        $response->assertOk()->assertJson([
            'success' => true,
            'truncated' => true,
        ]);

        $this->assertLessThanOrEqual(1000, mb_strlen((string) $response->json('output')));
    }

    public function test_confirmation_token_is_bound_to_specific_command_and_single_use(): void
    {
        $token = $this->authenticateAndGetToken();

        $confirmResp = $this->postJson('/iq-artisan/execute', [
            'command' => 'optimize:clear',
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]))->assertStatus(409)->assertJson(['code' => 'CONFIRMATION_REQUIRED']);

        $confirmToken = (string) $confirmResp->json('confirmation_token');

        // Using the confirmation token for a different command must fail
        $this->postJson('/iq-artisan/execute', [
            'command' => 'cache:clear',
            'confirmation_token' => $confirmToken,
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]))->assertStatus(409)->assertJson(['code' => 'CONFIRMATION_INVALID']);

        // Re-request confirmation for optimize:clear and execute
        $confirmResp2 = $this->postJson('/iq-artisan/execute', [
            'command' => 'optimize:clear',
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertStatus(409);

        $confirmToken2 = (string) $confirmResp2->json('confirmation_token');

        $this->postJson('/iq-artisan/execute', [
            'command' => 'optimize:clear',
            'confirmation_token' => $confirmToken2,
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertOk()->assertJson(['success' => true]);

        // Reusing the same confirmation token must fail
        $this->postJson('/iq-artisan/execute', [
            'command' => 'optimize:clear',
            'confirmation_token' => $confirmToken2,
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertStatus(409);
    }

    public function test_concurrent_execution_is_blocked_when_lock_is_held(): void
    {
        $token = $this->authenticateAndGetToken();
        $storage = $this->app->make(StorageManager::class);
        $lock = $storage->acquireExecutionLock();
        $this->assertNotNull($lock);

        try {
            $this->postJson('/iq-artisan/execute', [
                'command' => 'route:list',
            ], $this->sameOriginHeaders([
                'Authorization' => 'Bearer '.$token,
            ]))->assertStatus(409)->assertJson(['code' => 'COMMAND_IN_PROGRESS']);
        } finally {
            $storage->releaseExecutionLock($lock);
        }
    }

    public function test_execution_rate_limiting_enforces_limit(): void
    {
        config()->set('iq-artisan.execution.rate_limit', 2);
        $token = $this->authenticateAndGetToken();

        $this->postJson('/iq-artisan/execute', ['command' => 'route:list'], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertOk();
        $this->postJson('/iq-artisan/execute', ['command' => 'route:list'], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertOk();
        $this->postJson('/iq-artisan/execute', ['command' => 'route:list'], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }
}


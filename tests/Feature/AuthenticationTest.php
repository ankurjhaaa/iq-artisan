<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Tymiqly\IqArtisan\Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_initial_page_renders_authentication_screen_without_exposing_password(): void
    {
        $response = $this->get('/iq-artisan');

        $response->assertOk();
        $response->assertSee('Enter your access password');
        $response->assertDontSee('correct-horse-battery-staple-99');
        $response->assertDontSee('Forgot password');
        $response->assertDontSee('Remember me');
        $response->assertCookieMissing('laravel_session');
    }

    public function test_correct_password_returns_bearer_token_and_metadata(): void
    {
        $response = $this->postJson('/iq-artisan/authenticate', [
            'password' => 'correct-horse-battery-staple-99',
        ], $this->sameOriginHeaders());

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'token',
                'meta' => ['environment', 'laravel_version', 'php_version'],
                'commands',
                'quick_commands',
            ]);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $response->json('token'));
    }

    public function test_incorrect_password_is_rejected_and_rate_limited(): void
    {
        config()->set('iq-artisan.authentication.max_attempts', 3);
        config()->set('iq-artisan.authentication.decay_seconds', 60);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/iq-artisan/authenticate', [
                'password' => 'wrong-password-attempt',
            ], $this->sameOriginHeaders())->assertStatus(401);
        }

        $this->postJson('/iq-artisan/authenticate', [
            'password' => 'wrong-password-attempt',
        ], $this->sameOriginHeaders())
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_password_and_raw_token_are_not_stored_in_logs_or_token_files(): void
    {
        $token = $this->authenticateAndGetToken();

        $tokenFiles = glob($this->testStoragePath.'/tokens/*.json') ?: [];
        $this->assertCount(1, $tokenFiles);

        $tokenContents = (string) file_get_contents($tokenFiles[0]);
        $this->assertStringNotContainsString($token, $tokenContents);
        $this->assertStringNotContainsString('correct-horse-battery-staple-99', $tokenContents);

        $logFiles = glob($this->testStoragePath.'/logs/*.log') ?: [];
        $this->assertNotEmpty($logFiles);

        $logContents = (string) file_get_contents($logFiles[0]);
        $this->assertStringNotContainsString($token, $logContents);
        $this->assertStringNotContainsString('correct-horse-battery-staple-99', $logContents);
    }

    public function test_storage_failure_fails_closed(): void
    {
        config()->set('iq-artisan.storage.path', '/proc/iq-artisan-unwritable-path');

        // Re-resolve StorageManager with invalid path by forcing new instance
        $this->app->forgetInstance(\Tymiqly\IqArtisan\Services\StorageManager::class);
        $this->app->forgetInstance(\Tymiqly\IqArtisan\Services\AuthenticationService::class);

        $this->postJson('/iq-artisan/authenticate', [
            'password' => 'correct-horse-battery-staple-99',
        ], $this->sameOriginHeaders())->assertStatus(500);
    }
}


<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Tymiqly\IqArtisan\Tests\TestCase;

class AccessTokenTest extends TestCase
{
    public function test_protected_endpoints_require_valid_bearer_token(): void
    {
        $this->getJson('/iq-artisan/commands')->assertStatus(401)->assertJson(['code' => 'AUTHENTICATION_EXPIRED']);
        $this->getJson('/iq-artisan/status')->assertStatus(401);
        $this->postJson('/iq-artisan/execute', ['command' => 'about'], $this->sameOriginHeaders())->assertStatus(401);
        $this->postJson('/iq-artisan/logout', [], $this->sameOriginHeaders())->assertStatus(401);

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer invalid-token',
        ])->assertStatus(401);
    }

    public function test_logout_revokes_token_immediately(): void
    {
        $token = $this->authenticateAndGetToken();

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $this->postJson('/iq-artisan/logout', [], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]))->assertOk();

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(401);
    }

    public function test_password_change_invalidates_existing_tokens(): void
    {
        $token = $this->authenticateAndGetToken();

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        config()->set('iq-artisan.password', 'brand-new-rotated-password-2026');

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(401);
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = $this->authenticateAndGetToken();
        $tokenFile = $this->testStoragePath.'/tokens/'.hash('sha256', $token).'.json';

        $data = json_decode((string) file_get_contents($tokenFile), true);
        $data['expires_at'] = time() - 10;
        file_put_contents($tokenFile, json_encode($data));

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(401);

        $this->assertFileDoesNotExist($tokenFile);
    }

    public function test_idle_timed_out_token_is_rejected(): void
    {
        $token = $this->authenticateAndGetToken();
        $tokenFile = $this->testStoragePath.'/tokens/'.hash('sha256', $token).'.json';

        $data = json_decode((string) file_get_contents($tokenFile), true);
        $data['last_activity_at'] = time() - (16 * 60);
        file_put_contents($tokenFile, json_encode($data));

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(401);
    }
}


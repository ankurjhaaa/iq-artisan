<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tymiqly\IqArtisan\Tests\TestCase;

class CommandSecurityTest extends TestCase
{
    public function test_blocked_commands_cannot_be_executed_or_listed(): void
    {
        config()->set('iq-artisan.allowed_commands', [
            ...config('iq-artisan.allowed_commands'),
            'tinker',
            'down',
            'key:generate',
            'config:show',
        ]);

        $token = $this->authenticateAndGetToken();

        $commandsResp = $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $listed = $commandsResp->json('commands');
        $this->assertNotContains('tinker', $listed);
        $this->assertNotContains('down', $listed);
        $this->assertNotContains('key:generate', $listed);
        $this->assertNotContains('config:show', $listed);

        foreach (['tinker', 'down', 'key:generate', 'config:show'] as $blocked) {
            $this->postJson('/iq-artisan/execute', [
                'command' => $blocked,
            ], $this->sameOriginHeaders([
                'Authorization' => 'Bearer '.$token,
            ]))->assertStatus(403)->assertJson(['code' => 'COMMAND_REJECTED']);
        }
    }

    public function test_alias_and_abbreviation_bypass_attempts_are_rejected(): void
    {
        Artisan::command('app:secret-alias-test', function () {
            return 0;
        })->setAliases(['sat']);

        config()->set('iq-artisan.blocked_commands', ['app:secret-alias-test']);

        $token = $this->authenticateAndGetToken();

        // Alias bypass attempt
        $this->postJson('/iq-artisan/execute', [
            'command' => 'sat',
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertStatus(403);

        // Abbreviated blocked command bypass attempt
        $this->postJson('/iq-artisan/execute', [
            'command' => 'tink',
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertStatus(403);
    }

    public function test_list_command_output_filters_out_blocked_commands(): void
    {
        $token = $this->authenticateAndGetToken();

        $response = $this->postJson('/iq-artisan/execute', [
            'command' => 'list',
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]))->assertOk();

        $output = (string) $response->json('output');
        $this->assertStringContainsString('cache:clear', $output);
        $this->assertStringNotContainsString('db:wipe', $output);
        $this->assertStringNotContainsString('migrate:fresh', $output);
    }

    public function test_unknown_command_and_shell_chaining_are_rejected(): void
    {
        $token = $this->authenticateAndGetToken();

        foreach ([
            'does:not:exist',
            'about && rm -rf /',
            'about; cat .env',
            "about\nwhoami",
        ] as $cmd) {
            $this->postJson('/iq-artisan/execute', [
                'command' => $cmd,
            ], $this->sameOriginHeaders([
                'Authorization' => 'Bearer '.$token,
            ]))->assertStatus(403);
        }
    }
}

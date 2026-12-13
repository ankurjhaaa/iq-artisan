<?php

namespace Tymiqly\IqArtisan\Tests\Unit;

use InvalidArgumentException;
use Tymiqly\IqArtisan\Services\CommandPolicy;
use Tymiqly\IqArtisan\Support\DefaultCommands;
use Tymiqly\IqArtisan\Tests\TestCase;

class CommandPolicyTest extends TestCase
{
    public function test_permanent_blocked_commands_cannot_be_removed_by_config(): void
    {
        config()->set('iq-artisan.allowed_commands', ['tinker', 'down', 'key:generate', 'about']);
        config()->set('iq-artisan.blocked_commands', []);

        $policy = $this->app->make(CommandPolicy::class);

        $this->assertContains('tinker', $policy->blockedCommands());
        $this->assertNotContains('tinker', $policy->allowedCommands());
        $this->assertNotContains('down', $policy->allowedCommands());
        $this->assertNotContains('key:generate', $policy->allowedCommands());
        $this->assertContains('about', $policy->allowedCommands());
    }

    public function test_destructive_migration_and_seed_commands_are_blocked_by_default_but_opt_in_via_config(): void
    {
        $policy = $this->app->make(CommandPolicy::class);

        // Blocked by default (not in allowed_commands)
        $this->assertNotContains('migrate:fresh', $policy->allowedCommands());
        $this->assertNotContains('db:seed', $policy->allowedCommands());

        // Allowed when developer explicitly opts in via config
        config()->set('iq-artisan.allowed_commands', [
            ...config('iq-artisan.allowed_commands'),
            'migrate:fresh',
            'db:seed',
        ]);

        $fresh = $policy->authorize('migrate:fresh --force --seed');
        $this->assertSame('migrate:fresh', $fresh['canonical']);
        $this->assertTrue($fresh['requires_confirmation']);

        $seed = $policy->authorize('db:seed --class=DatabaseSeeder --force');
        $this->assertSame('db:seed', $seed['canonical']);
        $this->assertSame('DatabaseSeeder', $seed['parameters']['--class']);
        $this->assertTrue($seed['requires_confirmation']);
    }

    public function test_additional_blocked_commands_override_allowlist(): void
    {
        config()->set('iq-artisan.allowed_commands', ['about', 'route:list']);
        config()->set('iq-artisan.blocked_commands', ['route:list']);

        $policy = $this->app->make(CommandPolicy::class);

        $this->assertNotContains('route:list', $policy->allowedCommands());

        $this->expectException(InvalidArgumentException::class);
        $policy->authorize('route:list');
    }

    public function test_rejects_shell_operators_and_multiline_input(): void
    {
        $policy = $this->app->make(CommandPolicy::class);

        foreach ([
            'about; whoami',
            'about && id',
            'about || id',
            'about | cat',
            'about `id`',
            'about $(id)',
            "about\nwhoami",
            'about > /tmp/out',
        ] as $unsafe) {
            try {
                $policy->authorize($unsafe);
                $this->fail("Expected rejection for unsafe input: {$unsafe}");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_rejects_unauthorized_options_and_global_env_override(): void
    {
        $policy = $this->app->make(CommandPolicy::class);

        foreach ([
            'migrate --database=sqlite',
            'migrate --path=/tmp/migrations',
            'about --env=local',
            'optimize:clear --force',
            'route:list --json',
        ] as $disallowed) {
            try {
                $policy->authorize($disallowed);
                $this->fail("Expected rejection for disallowed option: {$disallowed}");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_allows_valid_command_with_approved_options(): void
    {
        $policy = $this->app->make(CommandPolicy::class);

        $result = $policy->authorize('migrate --force');

        $this->assertSame('migrate', $result['canonical']);
        $this->assertTrue($result['parameters']['--force']);
        $this->assertTrue($result['requires_confirmation']);
    }

    public function test_quick_commands_hide_blocked_and_invalid_entries(): void
    {
        config()->set('iq-artisan.quick_commands', [
            'optimize:clear',
            'tinker',
            'migrate --database=mysql',
            'nonexistent:cmd',
        ]);

        $policy = $this->app->make(CommandPolicy::class);
        $quick = $policy->authorizedQuickCommands();

        $this->assertSame(['optimize:clear'], $quick);
    }

    public function test_default_blocked_list_contains_critical_destructive_commands(): void
    {
        $blocked = DefaultCommands::blocked();

        foreach (['db', 'tinker', 'serve', 'down', 'key:generate', 'config:show', 'queue:work', 'reverb:start'] as $cmd) {
            $this->assertContains($cmd, $blocked);
        }
    }
}


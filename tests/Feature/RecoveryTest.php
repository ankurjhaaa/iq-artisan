<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tymiqly\IqArtisan\Tests\TestCase;

class RecoveryTest extends TestCase
{
    private string $sqlitePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sqlitePath = sys_get_temp_dir().'/iq-artisan-recovery-'.bin2hex(random_bytes(6)).'.sqlite';
        touch($this->sqlitePath);

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => $this->sqlitePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        config()->set('session.driver', 'database');
        config()->set('cache.default', 'database');
        config()->set('queue.default', 'database');

        DB::purge('sqlite');
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        if (isset($this->sqlitePath) && is_file($this->sqlitePath)) {
            @unlink($this->sqlitePath);
        }

        parent::tearDown();
    }

    public function test_package_works_without_sessions_cache_users_or_jobs_tables(): void
    {
        $this->assertFalse(Schema::hasTable('sessions'));
        $this->assertFalse(Schema::hasTable('cache'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('jobs'));

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/iq-artisan')->assertOk()->assertSee('Enter your access password');

        $token = $this->authenticateAndGetToken();

        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $this->postJson('/iq-artisan/execute', [
            'command' => 'route:list',
        ], $this->sameOriginHeaders([
            'Authorization' => 'Bearer '.$token,
        ]))->assertOk()->assertJson(['success' => true]);

        // Passive diagnostics must not query the database
        $this->getJson('/iq-artisan/status', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()->assertJsonPath('diagnostics.database_connection', 'Not checked');

        // Zero database queries were executed during the entire recovery lifecycle
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_cache_clear_does_not_invalidate_iq_artisan_tokens_or_rate_limits(): void
    {
        // Use array cache for app cache so cache:clear succeeds without cache table
        config()->set('cache.default', 'array');

        $token = $this->authenticateAndGetToken();

        // Trigger a rate-limit hit
        config()->set('iq-artisan.authentication.max_attempts', 2);
        $this->postJson('/iq-artisan/authenticate', ['password' => 'wrong'], $this->sameOriginHeaders())->assertStatus(401);

        // Run cache:clear (requires confirmation)
        $confirmResp = $this->postJson('/iq-artisan/execute', [
            'command' => 'cache:clear',
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertStatus(409);

        $confirmToken = (string) $confirmResp->json('confirmation_token');

        $this->postJson('/iq-artisan/execute', [
            'command' => 'cache:clear',
            'confirmation_token' => $confirmToken,
        ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertOk()->assertJson(['success' => true]);

        // Token is still valid after cache:clear
        $this->getJson('/iq-artisan/commands', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        // Rate limit counter is still intact after cache:clear
        $this->postJson('/iq-artisan/authenticate', ['password' => 'wrong'], $this->sameOriginHeaders())->assertStatus(401);
        $this->postJson('/iq-artisan/authenticate', ['password' => 'wrong'], $this->sameOriginHeaders())->assertStatus(429);
    }

    public function test_explicit_diagnostics_handle_database_failure_safely(): void
    {
        config()->set('database.connections.sqlite.database', '/nonexistent/dir/missing.sqlite');
        DB::purge('sqlite');

        $token = $this->authenticateAndGetToken();

        $response = $this->getJson('/iq-artisan/status?check_db=1', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('diagnostics.database_connection', 'Unavailable')
            ->assertJsonPath('diagnostics.package_storage', 'Available');
    }

    public function test_full_end_to_end_recovery_workflow_restores_broken_session_route(): void
    {
        config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // 1. Register a normal web route that uses database sessions
        Route::middleware('web')->get('/normal-app', function () {
            session(['recovered' => 'yes']);

            return response('App OK', 200);
        });

        // 2. Verify normal web route fails because sessions table does not exist
        $this->get('/normal-app')->assertStatus(500);

        // 3. Create a temporary migration directory with a sessions table migration
        $migrationDir = sys_get_temp_dir().'/iq-artisan-migrations-'.bin2hex(random_bytes(4));
        mkdir($migrationDir, 0755, true);
        file_put_contents($migrationDir.'/2026_01_01_000000_create_sessions_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }
};
PHP);
        $this->app['migrator']->path($migrationDir);

        try {
            // 4. Open IQ Artisan & authenticate even though normal-app is broken
            $this->get('/iq-artisan')->assertOk();
            $token = $this->authenticateAndGetToken();

            // 5. Explicit diagnostics detect missing sessions table
            $this->getJson('/iq-artisan/status?check_db=1', [
                'Authorization' => 'Bearer '.$token,
            ])->assertOk()
                ->assertJsonPath('diagnostics.database_connection', 'Available')
                ->assertJsonPath('diagnostics.sessions_table', 'Missing');

            // 6. Execute migrate --force via IQ Artisan (with confirmation)
            $confirmResp = $this->postJson('/iq-artisan/execute', [
                'command' => 'migrate --force',
            ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]))->assertStatus(409);

            $execResp = $this->postJson('/iq-artisan/execute', [
                'command' => 'migrate --force',
                'confirmation_token' => (string) $confirmResp->json('confirmation_token'),
            ], $this->sameOriginHeaders(['Authorization' => 'Bearer '.$token]));

            $execResp->assertOk()->assertJson(['success' => true, 'exit_code' => 0]);

            // 7. Verify sessions table was created and normal web route is restored
            $this->assertTrue(Schema::hasTable('sessions'));
            $this->get('/normal-app')->assertOk()->assertSee('App OK');
        } finally {
            @unlink($migrationDir.'/2026_01_01_000000_create_sessions_table.php');
            @rmdir($migrationDir);
        }
    }
}

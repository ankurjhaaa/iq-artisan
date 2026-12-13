<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Tymiqly\IqArtisan\IqArtisanServiceProvider;
use Tymiqly\IqArtisan\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_service_provider_is_registered_and_config_is_merged(): void
    {
        $this->assertArrayHasKey(
            IqArtisanServiceProvider::class,
            $this->app->getLoadedProviders()
        );

        $this->assertTrue((bool) config('iq-artisan.enabled'));
        $this->assertSame('iq-artisan', config('iq-artisan.path'));
    }

    public function test_disabled_package_returns_404_for_all_endpoints(): void
    {
        config()->set('iq-artisan.enabled', false);

        $this->get('/iq-artisan')->assertNotFound();
        $this->postJson('/iq-artisan/authenticate', ['password' => 'correct-horse-battery-staple-99'], $this->sameOriginHeaders())->assertNotFound();
        $this->getJson('/iq-artisan/commands')->assertNotFound();
        $this->postJson('/iq-artisan/execute', ['command' => 'about'], $this->sameOriginHeaders())->assertNotFound();
        $this->getJson('/iq-artisan/status')->assertNotFound();
    }

    public function test_missing_empty_or_weak_password_shows_setup_screen(): void
    {
        foreach ([null, '', 'short', 'your-long-random-password'] as $invalidPassword) {
            config()->set('iq-artisan.password', $invalidPassword);

            $response = $this->get('/iq-artisan');
            $response->assertOk();
            $response->assertSee('Configuration Required');
            $response->assertSee('IQ_ARTISAN_PASSWORD');
            $response->assertDontSee('Enter your access password');

            $this->postJson('/iq-artisan/authenticate', [
                'password' => (string) $invalidPassword,
            ], $this->sameOriginHeaders())->assertStatus(403);
        }
    }

    public function test_routes_have_names_and_no_closures_for_route_caching(): void
    {
        $routes = app('router')->getRoutes();

        foreach ([
            'iq-artisan.index',
            'iq-artisan.authenticate',
            'iq-artisan.logout',
            'iq-artisan.commands',
            'iq-artisan.execute',
            'iq-artisan.status',
        ] as $name) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, "Expected route [{$name}] to be registered.");
            $this->assertIsString($route->getAction('controller'));
        }
    }

    public function test_config_is_publishable_with_iq_artisan_config_tag(): void
    {
        $publishable = IqArtisanServiceProvider::pathsToPublish(
            IqArtisanServiceProvider::class,
            'iq-artisan-config'
        );

        $this->assertNotEmpty($publishable);
    }

    public function test_install_command_publishes_configuration_file(): void
    {
        $target = config_path('iq-artisan.php');
        if (is_file($target)) {
            @unlink($target);
        }

        try {
            $this->artisan('iq-artisan:install', ['--force' => true])
                ->assertSuccessful();

            $this->assertFileExists($target);
        } finally {
            if (is_file($target)) {
                @unlink($target);
            }
        }
    }
}


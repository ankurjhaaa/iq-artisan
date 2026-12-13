<?php

namespace Tymiqly\IqArtisan\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Tymiqly\IqArtisan\IqArtisanServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected string $testStoragePath;

    protected function setUp(): void
    {
        $this->testStoragePath = sys_get_temp_dir().'/iq-artisan-tests-'.bin2hex(random_bytes(6));

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->testStoragePath);

        parent::tearDown();
    }

    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            IqArtisanServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('iq-artisan.password', 'correct-horse-battery-staple-99');
        $app['config']->set('iq-artisan.storage.path', $this->testStoragePath);
    }

    protected function sameOriginHeaders(array $extra = []): array
    {
        return array_merge([
            'Origin' => 'http://localhost',
            'Accept' => 'application/json',
        ], $extra);
    }

    protected function authenticateAndGetToken(string $password = 'correct-horse-battery-staple-99'): string
    {
        $response = $this->postJson('/iq-artisan/authenticate', [
            'password' => $password,
        ], $this->sameOriginHeaders());

        $response->assertOk()->assertJson(['success' => true]);

        return (string) $response->json('token');
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir.DIRECTORY_SEPARATOR.$item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}


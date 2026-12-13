<?php

namespace Tymiqly\IqArtisan;

use Illuminate\Support\ServiceProvider;
use Tymiqly\IqArtisan\Console\InstallCommand;
use Tymiqly\IqArtisan\Services\AuditLogger;
use Tymiqly\IqArtisan\Services\AuthenticationService;
use Tymiqly\IqArtisan\Services\CommandExecutor;
use Tymiqly\IqArtisan\Services\CommandPolicy;
use Tymiqly\IqArtisan\Services\DiagnosticsService;
use Tymiqly\IqArtisan\Services\StorageManager;

class IqArtisanServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/iq-artisan.php', 'iq-artisan');

        $this->app->singleton(StorageManager::class, function ($app): StorageManager {
            $path = (string) $app['config']->get(
                'iq-artisan.storage.path',
                $app->storagePath('framework/iq-artisan')
            );

            return new StorageManager($path);
        });

        $this->app->singleton(AuditLogger::class, function ($app): AuditLogger {
            return new AuditLogger($app->make(StorageManager::class));
        });

        $this->app->singleton(AuthenticationService::class, function ($app): AuthenticationService {
            return new AuthenticationService(
                $app->make(StorageManager::class),
                $app->make(AuditLogger::class),
            );
        });

        $this->app->singleton(CommandPolicy::class, function (): CommandPolicy {
            return new CommandPolicy();
        });

        $this->app->singleton(CommandExecutor::class, function ($app): CommandExecutor {
            return new CommandExecutor(
                $app->make(CommandPolicy::class),
                $app->make(StorageManager::class),
                $app->make(AuditLogger::class),
            );
        });

        $this->app->singleton(DiagnosticsService::class, function ($app): DiagnosticsService {
            return new DiagnosticsService($app->make(StorageManager::class));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/iq-artisan.php' => $this->app->configPath('iq-artisan.php'),
            ], 'iq-artisan-config');

            $this->commands([
                InstallCommand::class,
            ]);
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'iq-artisan');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}


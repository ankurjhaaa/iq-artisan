<?php

use Illuminate\Support\Facades\Route;
use Tymiqly\IqArtisan\Http\Controllers\ArtisanController;
use Tymiqly\IqArtisan\Http\Controllers\AuthenticationController;
use Tymiqly\IqArtisan\Http\Middleware\EnsureArtisanAccess;
use Tymiqly\IqArtisan\Http\Middleware\EnsurePackageEnabled;
use Tymiqly\IqArtisan\Http\Middleware\EnsureSecureRequest;

$prefix = trim((string) config('iq-artisan.path', 'iq-artisan'), '/');
if ($prefix === '') {
    $prefix = 'iq-artisan';
}

Route::prefix($prefix)
    ->middleware([
        EnsurePackageEnabled::class,
        EnsureSecureRequest::class,
    ])
    ->group(function (): void {
        Route::get('/', [AuthenticationController::class, 'index'])
            ->name('iq-artisan.index');

        Route::post('/authenticate', [AuthenticationController::class, 'authenticate'])
            ->name('iq-artisan.authenticate');

        Route::middleware([EnsureArtisanAccess::class])->group(function (): void {
            Route::post('/logout', [AuthenticationController::class, 'logout'])
                ->name('iq-artisan.logout');

            Route::get('/commands', [ArtisanController::class, 'commands'])
                ->name('iq-artisan.commands');

            Route::post('/execute', [ArtisanController::class, 'execute'])
                ->name('iq-artisan.execute');

            Route::get('/status', [ArtisanController::class, 'status'])
                ->name('iq-artisan.status');
        });
    });


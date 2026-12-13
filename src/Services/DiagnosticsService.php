<?php

namespace Tymiqly\IqArtisan\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DiagnosticsService
{
    public function __construct(
        private readonly StorageManager $storage,
    ) {}

    /**
     * Gather lightweight recovery diagnostics.
     *
     * Database checks run ONLY when $checkDatabase is explicitly true.
     *
     * @return array<string, mixed>
     */
    public function inspect(bool $checkDatabase = false): array
    {
        $sessionDriver = (string) config('session.driver', 'file');
        $cacheDriver = (string) config('cache.default', 'file');
        $queueDriver = (string) config('queue.default', 'sync');

        $diagnostics = [
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'environment' => app()->environment(),
            'config_cached' => app()->configurationIsCached(),
            'routes_cached' => app()->routesAreCached(),
            'maintenance_mode' => app()->isDownForMaintenance(),
            'session_driver' => $sessionDriver,
            'cache_driver' => $cacheDriver,
            'queue_driver' => $queueDriver,
            'package_storage' => $this->storage->isAvailable() ? 'Available' : 'Unavailable',
            'database_checked' => $checkDatabase,
            'database_connection' => 'Not checked',
            'sessions_table' => $sessionDriver === 'database' ? 'Not checked' : 'Not required',
            'cache_table' => $cacheDriver === 'database' ? 'Not checked' : 'Not required',
            'jobs_table' => $queueDriver === 'database' ? 'Not checked' : 'Not required',
            'suggestions' => [],
        ];

        if (! $checkDatabase) {
            return $diagnostics;
        }

        $dbAvailable = false;

        try {
            DB::connection()->getPdo();
            $diagnostics['database_connection'] = 'Available';
            $dbAvailable = true;
        } catch (\Throwable) {
            $diagnostics['database_connection'] = 'Unavailable';
        }

        if (! $dbAvailable) {
            return $diagnostics;
        }

        if ($sessionDriver === 'database') {
            $diagnostics['sessions_table'] = $this->checkTable(
                (string) config('session.table', 'sessions')
            );
        }

        if ($cacheDriver === 'database') {
            $diagnostics['cache_table'] = $this->checkTable(
                (string) config('cache.stores.database.table', 'cache')
            );
        }

        if ($queueDriver === 'database') {
            $diagnostics['jobs_table'] = $this->checkTable(
                (string) config('queue.connections.database.table', 'jobs')
            );
        }

        if ($diagnostics['sessions_table'] === 'Missing'
            || $diagnostics['cache_table'] === 'Missing'
            || $diagnostics['jobs_table'] === 'Missing') {
            $diagnostics['suggestions'][] = 'migrate --force';
        }

        if ($diagnostics['maintenance_mode']) {
            $diagnostics['suggestions'][] = 'up';
        }

        return $diagnostics;
    }

    private function checkTable(string $tableName): string
    {
        try {
            return Schema::hasTable($tableName) ? 'Available' : 'Missing';
        } catch (\Throwable) {
            return 'Unavailable';
        }
    }
}


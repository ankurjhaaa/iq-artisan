<?php

namespace Tymiqly\IqArtisan\Services;

class AuditLogger
{
    public function __construct(
        private readonly StorageManager $storage,
    ) {}

    /**
     * Write a structured audit log entry without ever logging secrets.
     *
     * @param  array<string, mixed>  $context
     */
    public function log(string $event, array $context = []): void
    {
        if (! config('iq-artisan.logging.enabled', true)) {
            return;
        }

        try {
            $this->storage->ensureInitialized();

            $safeContext = array_filter([
                'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
                'event' => $event,
                'ip' => $context['ip'] ?? null,
                'command' => $context['command'] ?? null,
                'status' => $context['status'] ?? null,
                'exit_code' => $context['exit_code'] ?? null,
                'duration_ms' => $context['duration_ms'] ?? null,
                'reason' => $context['reason'] ?? null,
            ], static fn ($value) => $value !== null);

            $line = json_encode($safeContext, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
            $logFile = $this->resolveLogFile();

            $handle = @fopen($logFile, 'a');
            if ($handle === false) {
                return;
            }

            try {
                if (flock($handle, LOCK_EX)) {
                    fwrite($handle, $line);
                    fflush($handle);
                }
            } finally {
                @flock($handle, LOCK_UN);
                @fclose($handle);
            }

            @chmod($logFile, 0600);
            $this->pruneOldLogs();
        } catch (\Throwable) {
            // Logging failures must never crash responses or bypass security.
        }
    }

    private function resolveLogFile(): string
    {
        $base = $this->storage->path('logs/iq-artisan-'.gmdate('Y-m-d').'.log');
        $maxBytes = (int) config('iq-artisan.logging.max_file_bytes', 5242880);

        if (is_file($base) && filesize($base) >= $maxBytes) {
            $rotated = $this->storage->path('logs/iq-artisan-'.gmdate('Y-m-d-His').'.log');
            @rename($base, $rotated);
        }

        return $base;
    }

    private function pruneOldLogs(): void
    {
        $maxFiles = max(1, (int) config('iq-artisan.logging.max_files', 14));
        $files = glob($this->storage->path('logs/iq-artisan-*.log')) ?: [];

        if (count($files) <= $maxFiles) {
            return;
        }

        sort($files);
        $toDelete = array_slice($files, 0, count($files) - $maxFiles);

        foreach ($toDelete as $file) {
            @unlink($file);
        }
    }
}


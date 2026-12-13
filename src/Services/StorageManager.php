<?php

namespace Tymiqly\IqArtisan\Services;

use RuntimeException;

class StorageManager
{
    private const SUBDIRECTORIES = [
        'tokens',
        'rate-limits',
        'locks',
        'logs',
    ];

    public function __construct(
        private readonly string $basePath,
    ) {}

    public function basePath(): string
    {
        return rtrim($this->basePath, DIRECTORY_SEPARATOR);
    }

    public function path(string $subpath = ''): string
    {
        $base = $this->basePath();

        if ($subpath === '') {
            return $base;
        }

        return $base.DIRECTORY_SEPARATOR.ltrim($subpath, DIRECTORY_SEPARATOR);
    }

    /**
     * Ensure the base directory and all subdirectories exist and are writable.
     */
    public function ensureInitialized(): void
    {
        $base = $this->basePath();

        if ($base === '') {
            throw new RuntimeException('IQ Artisan storage path is not configured.');
        }

        $this->ensureDirectory($base);

        foreach (self::SUBDIRECTORIES as $sub) {
            $this->ensureDirectory($this->path($sub));
        }
    }

    /**
     * Check whether independent storage is usable without throwing.
     */
    public function isAvailable(): bool
    {
        try {
            $this->ensureInitialized();

            return is_writable($this->basePath())
                && is_writable($this->path('tokens'))
                && is_writable($this->path('rate-limits'))
                && is_writable($this->path('locks'));
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Retrieve or generate the local HMAC key used for password fingerprinting.
     */
    public function getSecretKey(): string
    {
        $this->ensureInitialized();
        $keyFile = $this->path('secret.key');

        if (is_file($keyFile)) {
            $contents = @file_get_contents($keyFile);

            if (is_string($contents) && strlen($contents) >= 32) {
                return $contents;
            }
        }

        $lockFile = $this->path('locks/secret.lock');
        $handle = @fopen($lockFile, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open IQ Artisan secret key lock.');
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock IQ Artisan secret key.');
            }

            if (is_file($keyFile)) {
                $contents = @file_get_contents($keyFile);

                if (is_string($contents) && strlen($contents) >= 32) {
                    return $contents;
                }
            }

            $key = random_bytes(32);
            $this->writeFileAtomic($keyFile, $key);

            return $key;
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }

    /**
     * Persist a hashed token record atomically.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function putToken(string $tokenHash, array $metadata): void
    {
        $this->ensureInitialized();
        $file = $this->tokenFile($tokenHash);
        $encoded = json_encode($metadata, JSON_THROW_ON_ERROR);
        $this->writeFileAtomic($file, $encoded);
        $this->maybePruneExpired();
    }

    /**
     * Atomically validate a token record and update its last activity timestamp.
     *
     * @return array<string, mixed>|null
     */
    public function validateAndTouchToken(
        string $tokenHash,
        int $now,
        int $idleTimeoutSeconds,
        string $expectedPasswordFingerprint,
    ): ?array {
        $this->ensureInitialized();
        $file = $this->tokenFile($tokenHash);

        if (! is_file($file)) {
            return null;
        }

        $handle = @fopen($file, 'r+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open token storage.');
        }

        $shouldDelete = false;

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock token storage.');
            }

            clearstatcache(true, $file);
            $raw = stream_get_contents($handle);

            if (! is_string($raw) || $raw === '') {
                $shouldDelete = true;

                return null;
            }

            $data = json_decode($raw, true);

            if (! is_array($data)) {
                $shouldDelete = true;

                return null;
            }

            $expiresAt = (int) ($data['expires_at'] ?? 0);
            $lastActivity = (int) ($data['last_activity_at'] ?? 0);
            $fingerprint = (string) ($data['password_fingerprint'] ?? '');

            if ($now > $expiresAt || ($now - $lastActivity) > $idleTimeoutSeconds) {
                $shouldDelete = true;

                return null;
            }

            if ($fingerprint === '' || ! hash_equals($expectedPasswordFingerprint, $fingerprint)) {
                $shouldDelete = true;

                return null;
            }

            $data['last_activity_at'] = $now;
            $encoded = json_encode($data, JSON_THROW_ON_ERROR);

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, $encoded);
            fflush($handle);

            return $data;
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);

            if ($shouldDelete) {
                @unlink($file);
            }
        }
    }

    public function deleteToken(string $tokenHash): void
    {
        $file = $this->tokenFile($tokenHash);

        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * Atomically record a rate-limit hit and return current status.
     *
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public function hitRateLimit(string $bucket, int $maxAttempts, int $decaySeconds): array
    {
        $this->ensureInitialized();
        $file = $this->path('rate-limits/'.hash('sha256', $bucket).'.json');
        $handle = @fopen($file, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open rate-limit storage.');
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock rate-limit storage.');
            }

            $now = time();
            $raw = stream_get_contents($handle);
            $data = (is_string($raw) && $raw !== '') ? json_decode($raw, true) : null;

            if (! is_array($data) || ($data['reset_at'] ?? 0) <= $now) {
                $data = [
                    'attempts' => 0,
                    'reset_at' => $now + $decaySeconds,
                ];
            }

            if ($data['attempts'] >= $maxAttempts) {
                return [
                    'allowed' => false,
                    'remaining' => 0,
                    'retry_after' => max(1, (int) $data['reset_at'] - $now),
                ];
            }

            $data['attempts']++;
            $encoded = json_encode($data, JSON_THROW_ON_ERROR);

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, $encoded);
            fflush($handle);

            return [
                'allowed' => true,
                'remaining' => max(0, $maxAttempts - (int) $data['attempts']),
                'retry_after' => max(1, (int) $data['reset_at'] - $now),
            ];
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }

    public function clearRateLimit(string $bucket): void
    {
        $file = $this->path('rate-limits/'.hash('sha256', $bucket).'.json');

        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * Acquire a non-blocking exclusive execution lock.
     *
     * @return resource|null
     */
    public function acquireExecutionLock()
    {
        $this->ensureInitialized();
        $file = $this->path('locks/execution.lock');
        $handle = @fopen($file, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open execution lock file.');
        }

        if (! @flock($handle, LOCK_EX | LOCK_NB)) {
            @fclose($handle);

            return null;
        }

        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, (string) time());
        fflush($handle);

        return $handle;
    }

    /**
     * Release a previously acquired execution lock handle.
     *
     * @param  resource  $handle
     */
    public function releaseExecutionLock($handle): void
    {
        if (is_resource($handle)) {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }

    /**
     * Create a short-lived, single-use confirmation token bound to a command signature.
     */
    public function createConfirmationToken(string $commandSignature, int $ttlSeconds = 120): string
    {
        $this->ensureInitialized();
        $token = bin2hex(random_bytes(24));
        $file = $this->confirmationFile($token);

        $payload = json_encode([
            'signature_hash' => hash('sha256', $commandSignature),
            'expires_at' => time() + $ttlSeconds,
        ], JSON_THROW_ON_ERROR);

        $this->writeFileAtomic($file, $payload);

        return $token;
    }

    /**
     * Validate and consume a confirmation token for the exact command signature.
     */
    public function consumeConfirmationToken(string $token, string $commandSignature): bool
    {
        if (! preg_match('/^[a-f0-9]{48}$/', $token)) {
            return false;
        }

        $this->ensureInitialized();
        $file = $this->confirmationFile($token);

        if (! is_file($file)) {
            return false;
        }

        $handle = @fopen($file, 'r+');

        if ($handle === false) {
            return false;
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                return false;
            }

            $raw = stream_get_contents($handle);
            $data = (is_string($raw) && $raw !== '') ? json_decode($raw, true) : null;

            if (! is_array($data)) {
                return false;
            }

            if (time() > (int) ($data['expires_at'] ?? 0)) {
                return false;
            }

            $expectedHash = (string) ($data['signature_hash'] ?? '');

            return $expectedHash !== '' && hash_equals($expectedHash, hash('sha256', $commandSignature));
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
            @unlink($file);
        }
    }

    public function pruneExpired(): void
    {
        $now = time();

        foreach (glob($this->path('tokens/*.json')) ?: [] as $file) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (! is_array($data) || $now > (int) ($data['expires_at'] ?? 0)) {
                @unlink($file);
            }
        }

        foreach (glob($this->path('rate-limits/*.json')) ?: [] as $file) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (! is_array($data) || $now > (int) ($data['reset_at'] ?? 0)) {
                @unlink($file);
            }
        }

        foreach (glob($this->path('locks/confirm-*.json')) ?: [] as $file) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (! is_array($data) || $now > (int) ($data['expires_at'] ?? 0)) {
                @unlink($file);
            }
        }
    }

    private function maybePruneExpired(): void
    {
        if (random_int(1, 20) === 1) {
            $this->pruneExpired();
        }
    }

    private function tokenFile(string $tokenHash): string
    {
        return $this->path('tokens/'.$tokenHash.'.json');
    }

    private function confirmationFile(string $token): string
    {
        return $this->path('locks/confirm-'.hash('sha256', $token).'.json');
    }

    private function ensureDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            if (! is_writable($directory)) {
                throw new RuntimeException("IQ Artisan directory is not writable: {$directory}");
            }

            return;
        }

        if (! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create IQ Artisan directory: {$directory}");
        }
    }

    private function writeFileAtomic(string $path, string $contents): void
    {
        $dir = dirname($path);
        $temp = @tempnam($dir, 'iqa_');

        if ($temp === false) {
            throw new RuntimeException('Unable to create temporary file in IQ Artisan storage.');
        }

        $bytes = @file_put_contents($temp, $contents, LOCK_EX);

        if ($bytes === false || ! @chmod($temp, 0600) || ! @rename($temp, $path)) {
            @unlink($temp);
            throw new RuntimeException('Unable to write IQ Artisan storage file.');
        }
    }
}


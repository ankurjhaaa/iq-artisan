<?php

namespace Tymiqly\IqArtisan\Services;

use Tymiqly\IqArtisan\Support\DefaultCommands;

class AuthenticationService
{
    public function __construct(
        private readonly StorageManager $storage,
        private readonly AuditLogger $logger,
    ) {}

    public function isPasswordConfigured(): bool
    {
        $password = config('iq-artisan.password');

        if (! is_string($password) || $password === '') {
            return false;
        }

        $minLength = max(8, (int) config('iq-artisan.authentication.minimum_password_length', 16));

        if (mb_strlen($password) < $minLength) {
            return false;
        }

        $normalized = strtolower(trim($password));

        foreach (DefaultCommands::placeholderPasswords() as $placeholder) {
            if ($normalized === $placeholder) {
                return false;
            }
        }

        return true;
    }

    public function verifyPassword(string $submittedPassword): bool
    {
        if (! $this->isPasswordConfigured()) {
            return false;
        }

        $configuredPassword = config('iq-artisan.password');

        if (! is_string($configuredPassword) || $submittedPassword === '') {
            return false;
        }

        return hash_equals($configuredPassword, $submittedPassword);
    }

    /**
     * Issue a new cryptographically secure temporary bearer token.
     */
    public function issueToken(): string
    {
        $configuredPassword = (string) config('iq-artisan.password');
        $secretKey = $this->storage->getSecretKey();

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $now = time();
        $ttlSeconds = max(60, (int) config('iq-artisan.authentication.token_ttl_minutes', 60) * 60);

        $metadata = [
            'id' => $tokenHash,
            'created_at' => $now,
            'last_activity_at' => $now,
            'expires_at' => $now + $ttlSeconds,
            'password_fingerprint' => $this->passwordFingerprint($configuredPassword, $secretKey),
        ];

        $this->storage->putToken($tokenHash, $metadata);

        return $token;
    }

    /**
     * Validate a bearer token against independent storage and password fingerprint.
     */
    public function validateToken(string $token): bool
    {
        if (! $this->isPasswordConfigured()) {
            return false;
        }

        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        try {
            $configuredPassword = (string) config('iq-artisan.password');
            $secretKey = $this->storage->getSecretKey();
            $expectedFingerprint = $this->passwordFingerprint($configuredPassword, $secretKey);
            $idleSeconds = max(60, (int) config('iq-artisan.authentication.idle_timeout_minutes', 15) * 60);

            $record = $this->storage->validateAndTouchToken(
                tokenHash: hash('sha256', $token),
                now: time(),
                idleTimeoutSeconds: $idleSeconds,
                expectedPasswordFingerprint: $expectedFingerprint,
            );

            return $record !== null;
        } catch (\Throwable) {
            // Fail closed when independent storage is unavailable.
            return false;
        }
    }

    public function revokeToken(string $token): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->storage->deleteToken(hash('sha256', $token));
        }
    }

    /**
     * Check per-IP and global authentication rate limits.
     *
     * @return array{allowed: bool, retry_after: int}
     */
    public function checkAuthRateLimit(string $ip): array
    {
        $maxAttempts = max(1, (int) config('iq-artisan.authentication.max_attempts', 5));
        $decaySeconds = max(1, (int) config('iq-artisan.authentication.decay_seconds', 60));

        $globalCheck = $this->storage->hitRateLimit('auth:global', $maxAttempts * 4, $decaySeconds);
        if (! $globalCheck['allowed']) {
            $this->logger->log('rate_limited', ['ip' => $ip, 'reason' => 'auth_global']);

            return ['allowed' => false, 'retry_after' => $globalCheck['retry_after']];
        }

        $ipCheck = $this->storage->hitRateLimit('auth:ip:'.$ip, $maxAttempts, $decaySeconds);
        if (! $ipCheck['allowed']) {
            $this->logger->log('rate_limited', ['ip' => $ip, 'reason' => 'auth_ip']);

            return ['allowed' => false, 'retry_after' => $ipCheck['retry_after']];
        }

        return ['allowed' => true, 'retry_after' => 0];
    }

    public function clearAuthRateLimit(string $ip): void
    {
        $this->storage->clearRateLimit('auth:ip:'.$ip);
    }

    private function passwordFingerprint(string $password, string $secretKey): string
    {
        return hash_hmac('sha256', $password, $secretKey);
    }
}


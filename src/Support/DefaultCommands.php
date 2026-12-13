<?php

namespace Tymiqly\IqArtisan\Support;

final class DefaultCommands
{
    /**
     * Commands permanently blocked by IQ Artisan.
     *
     * Restricted to interactive shells, infinite daemons, secret-exposing
     * commands, and maintenance lock-out (`down`). Destructive migration/seed
     * commands are NOT in `allowed_commands` by default, but can be opted into
     * explicitly by the developer in `config/iq-artisan.php`.
     *
     * @return list<string>
     */
    public static function blocked(): array
    {
        return [
            'db',
            'tinker',
            'serve',
            'down',
            'key:generate',
            'env:encrypt',
            'env:decrypt',
            'config:show',
            'queue:work',
            'queue:listen',
            'schedule:work',
            'horizon',
            'reverb:start',
            'octane:start',
            'pail',
        ];
    }

    /**
     * Known weak or placeholder passwords that must be rejected.
     *
     * @return list<string>
     */
    public static function placeholderPasswords(): array
    {
        return [
            'your-long-random-password',
            'changeme',
            'change-me',
            'password',
            'password123',
            '1234567890123456',
            'iq-artisan',
            'iq-artisan-password',
            'secret',
            'admin',
            'test-password',
        ];
    }
}


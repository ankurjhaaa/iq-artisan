<?php

namespace Tymiqly\IqArtisan\Support;

final class DefaultCommands
{
    /**
     * Commands permanently blocked by IQ Artisan.
     *
     * These cannot be removed via published configuration.
     *
     * @return list<string>
     */
    public static function blocked(): array
    {
        return [
            'migrate:fresh',
            'migrate:refresh',
            'migrate:reset',
            'migrate:rollback',
            'db:wipe',
            'db:seed',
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
            'queue:clear',
            'queue:flush',
            'schedule:work',
            'schedule:run',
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


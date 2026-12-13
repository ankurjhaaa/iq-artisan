<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Package Settings
    |--------------------------------------------------------------------------
    */

    'enabled' => env('IQ_ARTISAN_ENABLED', true),

    'path' => env('IQ_ARTISAN_PATH', 'iq-artisan'),

    'password' => env('IQ_ARTISAN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    'authentication' => [

        'minimum_password_length' => 16,

        'token_ttl_minutes' => 60,

        'idle_timeout_minutes' => 15,

        'max_attempts' => 5,

        'decay_seconds' => 60,

    ],

    /*
    |--------------------------------------------------------------------------
    | Independent Storage
    |--------------------------------------------------------------------------
    */

    'storage' => [

        'path' => storage_path(
            'framework/iq-artisan'
        ),

    ],

    /*
    |--------------------------------------------------------------------------
    | Command Security
    |--------------------------------------------------------------------------
    */

    'allowed_commands' => [
        'about',
        'list',
        'help',
        'optimize',
        'optimize:clear',
        'cache:clear',
        'config:clear',
        'config:cache',
        'route:clear',
        'route:cache',
        'route:list',
        'view:clear',
        'view:cache',
        'event:clear',
        'event:cache',
        'event:list',
        'migrate',
        'migrate:status',
        'storage:link',
        'queue:restart',
        'schedule:list',
        'up',
    ],

    'blocked_commands' => [
        // Additional blocked commands.
    ],

    'confirmation_commands' => [
        'migrate',
        'migrate:fresh',
        'migrate:refresh',
        'migrate:reset',
        'migrate:rollback',
        'db:wipe',
        'db:seed',
        'storage:link',
        'queue:restart',
        'queue:clear',
        'queue:flush',
        'optimize',
        'config:cache',
        'route:cache',
        'event:cache',
        'cache:clear',
        'optimize:clear',
        'up',
    ],

    /*
    |--------------------------------------------------------------------------
    | Command Argument & Option Policies
    |--------------------------------------------------------------------------
    |
    | Define allowed positional arguments and options per command.
    | Custom commands without an explicit policy accept no arguments
    | or options by default.
    |
    */

    'command_policies' => [
        'about' => [
            'allow_arguments' => false,
            'allowed_options' => ['only'],
        ],
        'list' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'help' => [
            'allow_arguments' => true,
            'max_arguments' => 1,
            'allowed_options' => [],
        ],
        'optimize' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'optimize:clear' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'cache:clear' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'config:clear' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'config:cache' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'route:clear' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'route:cache' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'route:list' => [
            'allow_arguments' => false,
            'allowed_options' => ['name', 'path', 'method', 'except-vendor', 'only-vendor', 'sort', 'reverse'],
        ],
        'view:clear' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'view:cache' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'event:clear' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'event:cache' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'event:list' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'migrate' => [
            'allow_arguments' => false,
            'allowed_options' => ['force', 'pretend', 'step', 'isolated'],
        ],
        'migrate:fresh' => [
            'allow_arguments' => false,
            'allowed_options' => ['force', 'seed', 'seeder', 'step'],
        ],
        'migrate:refresh' => [
            'allow_arguments' => false,
            'allowed_options' => ['force', 'seed', 'seeder', 'step'],
        ],
        'migrate:reset' => [
            'allow_arguments' => false,
            'allowed_options' => ['force', 'pretend'],
        ],
        'migrate:rollback' => [
            'allow_arguments' => false,
            'allowed_options' => ['force', 'pretend', 'step', 'batch'],
        ],
        'db:wipe' => [
            'allow_arguments' => false,
            'allowed_options' => ['force', 'drop-views', 'drop-types'],
        ],
        'db:seed' => [
            'allow_arguments' => false,
            'allowed_options' => ['class', 'force'],
        ],
        'migrate:status' => [
            'allow_arguments' => false,
            'allowed_options' => ['pending'],
        ],
        'storage:link' => [
            'allow_arguments' => false,
            'allowed_options' => ['relative', 'force'],
        ],
        'queue:restart' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'schedule:list' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
        'up' => [
            'allow_arguments' => false,
            'allowed_options' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Quick Commands
    |--------------------------------------------------------------------------
    */

    'quick_commands' => [
        'optimize:clear',
        'cache:clear',
        'config:clear',
        'route:clear',
        'view:clear',
        'migrate --force',
        'migrate:status',
        'storage:link',
        'queue:restart',
        'route:list',
        'about',
        'optimize',
        'up',
    ],

    /*
    |--------------------------------------------------------------------------
    | Execution
    |--------------------------------------------------------------------------
    */

    'execution' => [

        'rate_limit' => 15,

        'max_command_length' => 1000,

        'max_output_length' => 100000,

        'prevent_concurrent_execution' => true,

        'lock_timeout_seconds' => 300,

    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */

    'security' => [

        'require_https_in_production' => true,

        'allowed_ips' => [],

        'max_request_bytes' => 16384,

    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    */

    'logging' => [

        'enabled' => true,

        'max_files' => 14,

        'max_file_bytes' => 5242880,

    ],

    /*
    |--------------------------------------------------------------------------
    | User Interface
    |--------------------------------------------------------------------------
    */

    'ui' => [

        'title' => 'IQ Artisan',

        'description' => 'Laravel Artisan & Recovery Console',

        'show_quick_commands' => true,

        'show_environment' => true,

        'show_laravel_version' => true,

        'show_php_version' => true,

        'show_recovery_status' => true,

        'history_limit' => 30,

    ],

];


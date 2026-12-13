<?php

namespace Tymiqly\IqArtisan\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'iq-artisan:install {--force : Overwrite any existing configuration file}';

    protected $description = 'Publish the optional IQ Artisan configuration file';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'iq-artisan-config',
            '--force' => (bool) $this->option('force'),
        ]);

        $this->newLine();
        $this->info('IQ Artisan configuration published.');
        $this->line('Next: set IQ_ARTISAN_PASSWORD in your .env file (minimum 16 characters).');
        $this->line('If your configuration is cached, run: php artisan config:clear');

        return self::SUCCESS;
    }
}


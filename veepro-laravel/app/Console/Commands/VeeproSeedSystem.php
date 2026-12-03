<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class VeeproSeedSystem extends Command
{
    protected $signature = 'veepro:seed-system';
    protected $description = 'Idempotently initialize VEEPRO roles, permissions, settings, and packages.';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\VeeproSystemSeeder', '--force' => true]);
        $this->info('VEEPRO system records verified without resetting existing data.');
        return self::SUCCESS;
    }
}

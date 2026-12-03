<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class VeeproQueue extends Command
{
    protected $signature = 'veepro:queue';

    protected $description = 'Process queued VEEPRO jobs for one bounded Hostinger cron run.';

    public function handle(): int
    {
        return $this->call('queue:work', [
            'connection' => 'database',
            '--queue' => 'default',
            '--stop-when-empty' => true,
            '--max-time' => 50,
            '--timeout' => 45,
            '--tries' => 3,
        ]);
    }
}

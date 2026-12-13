<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class Install extends Command
{
    protected $signature = 'sys:install';
    protected $description = 'Legacy installation command';

    public function handle(): int
    {
        $this->error('This command is disabled.');

        return self::FAILURE;
    }
}

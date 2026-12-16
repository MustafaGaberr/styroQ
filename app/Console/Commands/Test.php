<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class Test extends Command
{
    protected $signature = 'test:code';
    protected $description = 'Legacy diagnostic command';

    public function handle(): int
    {
        $this->error('This command is disabled.');

        return self::FAILURE;
    }
}

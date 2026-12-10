<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('demo:reset')]
#[Description('Resets the public demo: fresh database with demo data, uploaded files removed')]
class ResetDemo extends Command
{
    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('Only available when APP_DEMO=true.');

            return self::FAILURE;
        }

        Storage::disk('local')->deleteDirectory('tickets');

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

        $this->info('Demo reset.');

        return self::SUCCESS;
    }
}

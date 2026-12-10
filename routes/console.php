<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The public demo starts every day with fresh demo data.
Schedule::command('demo:reset')
    ->dailyAt('03:00')
    ->timezone('Europe/Berlin')
    ->when(fn () => (bool) config('app.demo'));

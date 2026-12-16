<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('atlas:notify-subscriptions')->dailyAt('08:30');

// Imports from the control panel run on the queue. Shared hosting has no supervisor, so the scheduler
// starts a worker each minute that stops when the queue is empty (one at a time).
Schedule::command('queue:work --stop-when-empty --timeout=3600 --max-time=3500 --tries=1')
    ->everyMinute()->withoutOverlapping(60)->runInBackground();

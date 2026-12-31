<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('links:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('analytics:prune')->dailyAt('02:15')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->weekly()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily()->withoutOverlapping();
Schedule::command('queue:monitor '.config('queue.default').':analytics --max=1000')->everyMinute()->withoutOverlapping();

// Runs twice so a morning delivery failure is retried the same day; each reminder is only ever sent once.
Schedule::command('billing:send-renewal-reminders')->twiceDailyAt(9, 15)->timezone('Asia/Dhaka')->withoutOverlapping();
// Asks each follow-up rule who is due. A message stays due for 48 hours, so a missed run loses nothing.
Schedule::command('followups:run')->hourly()->withoutOverlapping();
Schedule::command('bio:prune')->dailyAt('02:45')->timezone('Asia/Dhaka')->withoutOverlapping();

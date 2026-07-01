<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Check for unacknowledged SOS alerts every minute
Schedule::command('app:check-stale-sos')->everyMinute();

// Check upcoming and overdue payments daily
Schedule::command('app:process-daily-payments')->dailyAt('09:00');

// Generate AI Monthly Summary report at the end of the month
Schedule::command('app:generate-monthly-report')->monthlyOn(28, '23:00');

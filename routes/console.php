<?php

use Illuminate\Support\Facades\Schedule;

// Charges the night that has just ended. 03:00 is after the last late arrivals.
Schedule::command('pms:night-audit')->dailyAt('03:00')->withoutOverlapping();

Schedule::command('pms:check-subscriptions')->hourly()->withoutOverlapping();

Schedule::command('pms:check-domains')->hourly()->withoutOverlapping();

// Changes are sent as they happen; this repairs anything that was missed.
Schedule::command('pms:push-availability')->hourly()->withoutOverlapping();

Schedule::command('pms:backup')->dailyAt('02:30')->withoutOverlapping();

Schedule::command('pms:prune')->dailyAt('04:00')->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('04:10');
Schedule::command('queue:prune-failed --hours=720')->dailyAt('04:20');

// Works the queue from cron on servers without a permanent worker.
Schedule::command('queue:work --stop-when-empty --max-time=55')->everyMinute()->withoutOverlapping(5)->runInBackground();

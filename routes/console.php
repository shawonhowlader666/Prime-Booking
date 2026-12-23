<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// ─── Artisan Commands ─────────────────────────────────────────────────────────
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─── Scheduled Tasks ──────────────────────────────────────────────────────────

/**
 * Cache warming — runs every 2 hours to keep Redis hot
 * This ensures homepage stays fast even after cache expiry
 */
Schedule::command('cache:warm')->everyTwoHours()->withoutOverlapping();

/**
 * Process queued jobs — runs every minute (only if using sync queue)
 * For production: use supervisor to run 'php artisan queue:work' as a daemon
 */
// Schedule::command('queue:work --stop-when-empty --max-jobs=100')->everyMinute();

/**
 * Release unpaid online bookings after their payment window and prune expired checkout holds.
 * Availability already ignores expired rows; this keeps statuses, coupons and points in step.
 */
Schedule::command('bookings:expire-pending')->everyFiveMinutes()->withoutOverlapping();

/**
 * Clean up failed jobs older than 7 days
 */
Schedule::command('queue:prune-failed --hours=168')->weekly();

/**
 * Clear expired password reset tokens
 */
Schedule::command('auth:clear-resets')->daily();

/**
 * Prune old activity logs older than 180 days to keep table lean
 */
Schedule::call(function () {
    \App\Models\ActivityLog::where('created_at', '<', now()->subDays(180))->delete();
})->monthly()->name('prune-old-activity-logs');

/**
 * Automated nightly database backup at 02:00 AM
 */
Schedule::command('db:backup')->dailyAt('02:00')->withoutOverlapping();

/**
 * Scan active price drop alerts and notify subscribers
 */
Schedule::command('alerts:check-price-drops')->dailyAt('09:00')->withoutOverlapping();

/*
 * "How was your stay" e-mail, once per booking, after check-out
 */
Schedule::command('bookings:request-reviews')->dailyAt('10:00')->withoutOverlapping();


/*
 * Channel sync: re-import every saved external calendar so nights sold elsewhere close here
 */
Schedule::command('ical:sync')->everyThirtyMinutes()->withoutOverlapping();

/*
 * Nightly money checks: trial balance + ledger integrity, then the anomaly watchdog.
 * A failure is written to the log as an emergency/critical entry.
 */
Schedule::command('finance:reconcile-daily')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('finance:watchdog')->hourly()->withoutOverlapping();

/*
 * Keep each property's stored rating and review count equal to its published reviews
 */
Schedule::command('reviews:sync-ratings')->dailyAt('03:30')->withoutOverlapping();

/*
 * Reward points: release points from finished stays, warn before expiry, expire due points,
 * then check every wallet against its point lots (a mismatch is logged as critical).
 */
Schedule::command('rewards:process')->dailyAt('04:00')->withoutOverlapping();

/*
 * Queued e-mails and notifications on hosts without a permanent worker (shared hosting):
 * drain the queue once a minute. A supervisor-run worker makes this a harmless no-op.
 */
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(2);

/*
 * Hotels that use the PMS: send what it has not confirmed yet, and read each hotel's live status
 */
Schedule::command('pms:deliver')->everyMinute()->withoutOverlapping(5);
Schedule::command('pms:check')->everyTenMinutes()->withoutOverlapping(10);

/**
 * Heartbeat: Admin > System Health reads this to tell whether the cron job really runs.
 */
Schedule::call(function () {
    \Illuminate\Support\Facades\Cache::store('durable')->forever(\App\Services\System\LaunchReadiness::HEARTBEAT_KEY, time());
})->everyMinute()->name('scheduler-heartbeat');

/*
 * Trip Board: free seats that were not paid or answered in time, close departed trips
 */
Schedule::command('trips:process')->everyFiveMinutes()->withoutOverlapping();

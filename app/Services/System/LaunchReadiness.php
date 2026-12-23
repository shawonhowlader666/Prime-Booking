<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\PaymentGateway;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Payment\BkashPaymentService;
use App\Services\Payment\SSLCommerzPaymentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * What has to be true before real guests book and pay, checked against the running system.
 *
 * Every check reads the live configuration or database: nothing here is assumed. A check is
 * "fail" when guests or money are affected, "warn" when the site works but something is at risk.
 */
class LaunchReadiness
{
    public const HEARTBEAT_KEY = 'pb_scheduler_heartbeat';

    /** @return list<array{group:string,label:string,status:string,detail:string,fix:string}> */
    public function checks(): array
    {
        $out = [];
        foreach (['application', 'database', 'scheduler', 'queue', 'mail', 'payments', 'sms', 'backups', 'storage', 'inventory', 'accounts', 'switches'] as $part) {
            try {
                foreach ($this->{$part}() as $row) {
                    $out[] = $row;
                }
            } catch (\Throwable $e) {
                $out[] = $this->row(ucfirst($part), 'Check could not run', 'warn', class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 160), 'See storage/logs/laravel.log.');
            }
        }

        return $out;
    }

    /** @return array{fail:int,warn:int,ok:int} */
    public function summary(array $checks): array
    {
        $count = ['fail' => 0, 'warn' => 0, 'ok' => 0];
        foreach ($checks as $c) {
            $count[$c['status']] = ($count[$c['status']] ?? 0) + 1;
        }

        return $count;
    }

    private function row(string $group, string $label, string $status, string $detail, string $fix = ''): array
    {
        return compact('group', 'label', 'status', 'detail', 'fix');
    }

    private function live(): bool
    {
        return app()->environment('production');
    }

    private function application(): array
    {
        $rows  = [];
        $debug = (bool) config('app.debug');
        $rows[] = $this->row('Application', 'Environment', 'ok', 'APP_ENV = ' . app()->environment() . ', PHP ' . PHP_VERSION . ', Laravel ' . app()->version());
        $rows[] = $debug
            ? $this->row('Application', 'Debug mode', $this->live() ? 'fail' : 'warn', 'APP_DEBUG is on: an error page shows code, queries and settings to the visitor.', 'Set APP_DEBUG=false in .env, then php artisan config:cache.')
            : $this->row('Application', 'Debug mode', 'ok', 'Off.');

        $url = (string) config('app.url');
        $rows[] = ($this->live() && ! str_starts_with($url, 'https://'))
            ? $this->row('Application', 'Site address', 'fail', "APP_URL is {$url}. Payment return links and e-mail links are built from it.", 'Set APP_URL to the https:// address of the site.')
            : $this->row('Application', 'Site address', 'ok', $url);

        $slug = (string) config('app.admin_login_slug');
        $rows[] = $slug === 'pb-control-gate-99'
            ? $this->row('Application', 'Admin sign-in address', $this->live() ? 'fail' : 'warn', 'The admin sign-in page uses the default address that is written in the source code.', 'Set ADMIN_LOGIN_SLUG in .env to a private value.')
            : $this->row('Application', 'Admin sign-in address', 'ok', 'Private address is set.');

        return $rows;
    }

    private function database(): array
    {
        $t0 = microtime(true);
        DB::select('SELECT 1');
        $ms   = round((microtime(true) - $t0) * 1000, 1);
        $rows = [$this->row('Database', 'Connection', $ms > 500 ? 'warn' : 'ok', config('database.default') . ", answered in {$ms} ms.", $ms > 500 ? 'The database server is slow; ask the host.' : '')];

        $migrator = app('migrator');
        $files    = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
        $ran      = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
        $pending  = array_values(array_diff($files, $ran));
        $rows[] = $pending === []
            ? $this->row('Database', 'Migrations', 'ok', 'All ' . count($files) . ' migrations have run.')
            : $this->row('Database', 'Migrations', 'fail', count($pending) . ' migration(s) have not run: ' . implode(', ', array_slice($pending, 0, 3)) . (count($pending) > 3 ? ' …' : ''), 'Back up, then run php artisan migrate --force.');

        return $rows;
    }

    private function scheduler(): array
    {
        $last = (int) Cache::store('durable')->get(self::HEARTBEAT_KEY, 0);
        if ($last === 0) {
            return [$this->row('Scheduler', 'Cron job', 'fail', 'The scheduler has never run here. Unpaid bookings are not released, queued e-mails are not sent, calendars are not synced, backups are not made.', 'Add the cron job: * * * * * php /path/to/artisan schedule:run')];
        }

        $age = max(0, time() - $last);

        return [$age <= 300
            ? $this->row('Scheduler', 'Cron job', 'ok', "Last run {$age} seconds ago.")
            : $this->row('Scheduler', 'Cron job', 'fail', 'Last run ' . $this->ago($age) . ' ago. It must run every minute.', 'Check the cron job: * * * * * php /path/to/artisan schedule:run')];
    }

    private function queue(): array
    {
        $rows       = [];
        $connection = (string) config('queue.default');

        if ($connection === 'sync') {
            return [$this->row('Queue', 'Background jobs', 'ok', 'Jobs run at once (sync).')];
        }

        if ($connection === 'database' && Schema::hasTable('jobs')) {
            $waiting = DB::table('jobs')->count();
            $oldest  = (int) DB::table('jobs')->min('created_at');
            $age     = $oldest > 0 ? time() - $oldest : 0;
            $rows[]  = ($waiting > 0 && $age > 900)
                ? $this->row('Queue', 'Background jobs', 'fail', "{$waiting} job(s) waiting, the oldest for " . $this->ago($age) . '. E-mails and notifications are stuck.', 'The scheduler runs the queue every minute: fix the cron job, or run php artisan queue:work.')
                : $this->row('Queue', 'Background jobs', 'ok', "{$waiting} waiting.");
        } else {
            $rows[] = $this->row('Queue', 'Background jobs', 'ok', "Connection: {$connection}.");
        }

        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->count();
            $rows[] = $failed > 0
                ? $this->row('Queue', 'Failed jobs', 'warn', "{$failed} job(s) failed (an e-mail or notification that was never delivered).", 'php artisan queue:failed shows them; php artisan queue:retry all sends them again.')
                : $this->row('Queue', 'Failed jobs', 'ok', 'None.');
        }

        return $rows;
    }

    private function mail(): array
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            return [$this->row('E-mail', 'Outgoing mail', $this->live() ? 'fail' : 'warn', "MAIL_MAILER = {$mailer}: no e-mail leaves the server. Guests get no booking confirmation, vouchers or password resets.", 'Set MAIL_MAILER=smtp with MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM_ADDRESS in .env.')];
        }

        $from = (string) config('mail.from.address');
        $rows = [$this->row('E-mail', 'Outgoing mail', 'ok', "Sent through {$mailer}.")];
        $rows[] = ($from === '' || str_contains($from, 'example.'))
            ? $this->row('E-mail', 'Sender address', 'fail', 'MAIL_FROM_ADDRESS is ' . ($from === '' ? 'empty' : $from) . '. Mail servers reject or spam-file such mail.', 'Set MAIL_FROM_ADDRESS to an address on your own domain.')
            : $this->row('E-mail', 'Sender address', 'ok', $from);

        return $rows;
    }

    private function payments(): array
    {
        $rows   = [];
        $ssl    = app(SSLCommerzPaymentService::class)->isConfigured();
        $bkash  = app(BkashPaymentService::class)->isConfigured();
        $atDesk = (string) SiteSetting::get('allow_pay_at_hotel', '1') !== '0';

        $rows[] = $ssl
            ? $this->row('Payments', 'SSLCommerz (cards, Nagad, Rocket)', 'ok', 'Credentials are set.')
            : $this->row('Payments', 'SSLCommerz (cards, Nagad, Rocket)', 'fail', 'Not configured. Checkout offers card and wallet payment, and a guest who picks it cannot pay.', 'Admin > Payment Gateways: enter the store ID and store password, and switch it on.');
        // Without direct bKash credentials a bKash payment goes to SSLCommerz's hosted page, which offers bKash.
        $rows[] = match (true) {
            $bkash  => $this->row('Payments', 'bKash', 'ok', 'Direct bKash credentials are set.'),
            $ssl    => $this->row('Payments', 'bKash', 'ok', 'No direct bKash account: a guest who picks bKash pays on the SSLCommerz page.'),
            default => $this->row('Payments', 'bKash', 'fail', 'Not configured, and SSLCommerz is not either. A guest who picks bKash cannot pay.', 'Admin > Payment Gateways: set up SSLCommerz, or bKash with app key, app secret, username and password.'),
        };

        foreach (PaymentGateway::query()->where('is_active', true)->get() as $gateway) {
            if ($gateway->is_sandbox && $this->live()) {
                $rows[] = $this->row('Payments', $gateway->name . ' mode', 'fail', 'Sandbox (test) mode is on: no real money is collected.', 'Admin > Payment Gateways: switch Sandbox Mode off once live credentials are saved.');
            }
            if ($gateway->credentialUnreadable('api_key') || $gateway->credentialUnreadable('api_secret')) {
                $rows[] = $this->row('Payments', $gateway->name . ' saved keys', 'fail', 'The saved credentials cannot be read (the application key changed since they were saved).', 'Admin > Payment Gateways: enter them again.');
            }
        }

        $rows[] = $this->row('Payments', 'Pay at hotel', 'ok', $atDesk ? 'Offered to guests.' : 'Switched off: guests must pay online.');

        return $rows;
    }

    private function sms(): array
    {
        $key = (string) SiteSetting::get('sms_api_key', (string) config('services.sms.api_key', ''));

        return [$key !== ''
            ? $this->row('SMS', 'SMS gateway', 'ok', 'An API key is saved. Use "Send test SMS" in Settings to confirm delivery.')
            : $this->row('SMS', 'SMS gateway', 'warn', 'No API key: booking and cancellation text messages are not sent.', 'Admin > Settings > SMS.')];
    }

    private function backups(): array
    {
        $dir   = storage_path('app/backups');
        $files = File::isDirectory($dir) ? File::glob($dir . DIRECTORY_SEPARATOR . '*.sql.gz') : [];
        if ($files === []) {
            return [$this->row('Backups', 'Database backup', $this->live() ? 'fail' : 'warn', 'No backup file exists on this server.', 'The scheduler makes one every night at 02:00 (php artisan db:backup). Fix the cron job, and copy backups off the server.')];
        }

        $newest = max(array_map('filemtime', $files));
        $age    = time() - $newest;

        return [$age > 2 * 86400
            ? $this->row('Backups', 'Database backup', 'fail', 'The newest backup is ' . $this->ago($age) . ' old.', 'A backup should be made every night: check the cron job.')
            : $this->row('Backups', 'Database backup', 'ok', count($files) . ' file(s); newest ' . $this->ago($age) . ' ago. They are on the same server: keep a copy elsewhere too.')];
    }

    private function storage(): array
    {
        $rows = [];
        $rows[] = is_writable(storage_path('logs')) && is_writable(storage_path('framework'))
            ? $this->row('Storage', 'Writable folders', 'ok', 'storage/ can be written.')
            : $this->row('Storage', 'Writable folders', 'fail', 'storage/ cannot be written: sessions, cache and logs fail.', 'chmod -R 775 storage bootstrap/cache');
        $rows[] = file_exists(public_path('storage'))
            ? $this->row('Storage', 'Uploaded pictures', 'ok', 'public/storage link exists.')
            : $this->row('Storage', 'Uploaded pictures', 'fail', 'public/storage is missing: uploaded hotel photos do not show.', 'php artisan storage:link');

        $free = @disk_free_space(storage_path());
        if ($free !== false) {
            $gb     = round($free / 1073741824, 1);
            $rows[] = $gb < 1
                ? $this->row('Storage', 'Free disk space', 'fail', "{$gb} GB left.", 'Free space or enlarge the disk: uploads and backups will fail.')
                : $this->row('Storage', 'Free disk space', 'ok', "{$gb} GB free.");
        }

        return $rows;
    }

    private function inventory(): array
    {
        $live     = Property::active()->count();
        $sellable = Property::active()->whereHas('rooms', fn ($q) => $q->where('status', 'active')->where('price_per_night', '>', 0)->where('total_rooms', '>', 0))->count();

        if ($live === 0) {
            return [$this->row('Listings', 'Hotels on sale', 'fail', 'No hotel is live. The site has nothing to book.', 'Admin > Hotels & Rooms: add and approve hotels.')];
        }

        return [$sellable < $live
            ? $this->row('Listings', 'Hotels on sale', 'warn', "{$live} hotels are live; " . ($live - $sellable) . ' of them have no room with a price and stock, so they cannot be booked.', 'Open those hotels and add a priced, active room (php artisan listing:readiness lists them).')
            : $this->row('Listings', 'Hotels on sale', 'ok', "{$live} hotels are live and each has a bookable room.")];
    }

    private function accounts(): array
    {
        $supers  = User::where('role', 'super_admin')->where('status', 'active')->count();
        $with2fa = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->whereNotNull('two_factor_confirmed_at')->count();
        $admins  = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->count();

        return [
            $supers === 0
                ? $this->row('Accounts', 'Super admin', 'fail', 'No active super admin exists.', 'Create one with php artisan tinker, then sign in.')
                : $this->row('Accounts', 'Super admin', 'ok', "{$supers} active."),
            $with2fa < $admins
                ? $this->row('Accounts', 'Two-step sign-in', 'warn', ($admins - $with2fa) . " of {$admins} admin account(s) sign in with a password only.", 'Each admin: click your name in the top bar > Two-step sign-in.')
                : $this->row('Accounts', 'Two-step sign-in', 'ok', "All {$admins} admin accounts use it."),
        ];
    }

    private function switches(): array
    {
        $rows = [];
        if ((string) SiteSetting::get('maintenance_mode', '0') === '1') {
            $rows[] = $this->row('Switches', 'Maintenance mode', 'warn', 'ON: visitors and vendors see the maintenance page.', 'Admin > Settings > Company.');
        }
        if ((string) SiteSetting::get('new_registrations', '1') === '0') {
            $rows[] = $this->row('Switches', 'New registrations', 'warn', 'Closed: nobody can create an account.', 'Admin > Settings > Company.');
        }

        return $rows;
    }

    private function ago(int $seconds): string
    {
        return match (true) {
            $seconds < 120   => $seconds . ' seconds',
            $seconds < 7200  => intdiv($seconds, 60) . ' minutes',
            $seconds < 172800 => intdiv($seconds, 3600) . ' hours',
            default          => intdiv($seconds, 86400) . ' days',
        };
    }
}

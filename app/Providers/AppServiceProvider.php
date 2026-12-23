<?php

namespace App\Providers;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Observers\ReservationObserver;
use App\Observers\RoomObserver;
use App\Support\AccessControl;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request or job: hotel context and role cache must never leak into the next one.
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(AccessControl::class);
    }

    public function boot(): void
    {
        foreach (array_keys(config('pms.permissions')) as $permission) {
            Gate::define($permission, fn (User $user) => app(AccessControl::class)->allows($user, $permission));
        }

        Blade::directive('taka', fn (string $amount) => "<?php echo e(\\App\\Support\\Money::format({$amount})); ?>");

        Reservation::observe(ReservationObserver::class);
        Room::observe(RoomObserver::class);

        // "exists" for rows that must belong to the current hotel, e.g. tenant_exists:rooms
        Validator::extend('tenant_exists', function ($attribute, $value, $parameters) {
            return is_scalar($value) && DB::table($parameters[0])
                ->where('id', $value)
                ->where('hotel_id', app(TenantContext::class)->requireId())
                ->exists();
        }, 'The selected :attribute is invalid.');

        // Read from config, not env(): env() is empty once the configuration is cached.
        if ($proxies = config('pms.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Sent in the hotel's name, with a link that is never built from the visitor's request.
        ResetPassword::toMailUsing(fn (User $user, string $token) => (new MailMessage)
            ->from(config('mail.from.address'), $user->hotel->name)
            ->subject(__('Choose a new password').' - '.$user->hotel->name)
            ->view('emails.reset', ['name' => $user->name, 'hotel' => $user->hotel->name, 'minutes' => config('auth.passwords.users.expire'),
                'url' => $user->hotel->link('password.reset', ['token' => $token, 'email' => $user->email])]));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('platform', fn (Request $request) => Limit::perMinute(1200)->by($request->ip()));

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}

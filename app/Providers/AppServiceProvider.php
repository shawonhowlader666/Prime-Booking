<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;
use App\Models\Property;
use App\Observers\PropertyObserver;
use App\Repositories\PropertyRepository;
use App\Services\Search\SearchService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register services — bind interfaces, repos, and services into IoC container.
     */
    public function register(): void
    {
        // Bind PropertyRepository as singleton (one instance per request lifecycle)
        $this->app->singleton(PropertyRepository::class);

        // Bind SearchService to use PropertyRepository (DI injection)
        $this->app->singleton(SearchService::class, function ($app) {
            return new SearchService($app->make(PropertyRepository::class));
        });

        // Option lists are read once per request (or queued job) and shared by every form and view.
        $this->app->scoped(\App\Services\Catalog\CatalogService::class);

        // Read when the first e-mail is about to be sent, so pages without mail pay nothing for it.
        $this->app->beforeResolving('mail.manager', fn () => rescue(fn () => \App\Services\System\MailSettings::apply()));

        // Every page link keeps the current filters and search (?status=…&search=…&page=2).
        // Query builders create paginators through the container, so this covers all lists,
        // including ones that forgot ->withQueryString().
        $keepFilters = fn (\Illuminate\Pagination\AbstractPaginator $paginator) => $paginator->withQueryString();
        $this->app->resolving(\Illuminate\Pagination\LengthAwarePaginator::class, $keepFilters);
        $this->app->resolving(\Illuminate\Pagination\Paginator::class, $keepFilters);
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        // ── Register Model Observers ────────────────────────────────────
        Property::observe(PropertyObserver::class);
        \App\Models\Booking::observe(\App\Observers\BookingObserver::class);
        \App\Models\Room::observe(\App\Observers\PmsRoomObserver::class);
        \App\Models\Payout::observe(\App\Observers\PayoutObserver::class);

        // ── Configure Rate Limiters ─────────────────────────────────────
        \Illuminate\Support\Facades\RateLimiter::for('api', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('auth', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by($request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('search', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(120)->by($request->ip());
        });

        // ── Strict Mode in Development (catch N+1, lazy loading, etc.) ─
        if ($this->app->environment('local', 'testing')) {
            Model::preventLazyLoading();          // Throw on N+1
            Model::preventSilentlyDiscardingAttributes(); // Throw on mass-assign miss
        }

        // ── Slow Query Logging (production monitoring) ──────────────────
        if ($this->app->environment('production')) {
            DB::listen(function ($query) {
                if ($query->time > 1000) { // Log queries taking > 1 second
                    Log::warning("SLOW QUERY [{$query->time}ms]: {$query->sql}");
                }
            });
        }

        // ── Pagination — use Stockifly truncated SaaS style ─────────────────────────
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.stockifly');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.stockifly');
    }
}

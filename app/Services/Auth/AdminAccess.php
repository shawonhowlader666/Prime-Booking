<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Who may open and do what in the admin panel.
 *
 *  - Super Admin: everything.
 *  - Admin with a staff record (Staff & HR): exactly the ticks of their role, plus or minus
 *    their personal ticks. No role, or no longer employed: nothing but their own workspace.
 *  - Admin without a staff record: the older rule, the whole panel or the sections in
 *    users.admin_sections, and never the "sensitive" items (roles, login access).
 *
 * The permission list is config/admin-permissions.php; a permission is "item.ability".
 */
class AdminAccess
{
    /** URL segments every administrator may open (the dashboard and its live counters). */
    private const ALWAYS_OPEN = ['dashboard', 'api', 'my'];

    /** Route names every staff member may open: their own workspace and the live counters. */
    private const OPEN_ROUTES = ['admin.my.*', 'admin.api.live-alerts'];

    /** Finance API routes and the tick of the panel page that does the same thing. Unlisted = refused. */
    private const FINANCE_API = [
        'api.v1.accounts.overview'                       => 'accounts.view',
        'api.v1.accounts.pnl'                            => 'accounts.view',
        'api.v1.accounts.audit-trial-balance'            => 'accounts.view',
        'api.v1.accounts.analytics.yield'                => 'accounts.view',
        'api.v1.accounts.ledger'                         => 'ledger.view',
        'api.v1.accounts.expense'                        => 'ledger.create',
        'api.v1.accounts.vendor.statement'               => 'settlements.view',
        'api.v1.accounts.vendor.tax-certificate'         => 'settlements.view',
        'api.v1.accounts.vendor.payout-request'          => 'payouts.approve',
        'api.v1.accounts.admin.commission-settings.get'  => 'settings.view',
        'api.v1.accounts.admin.commission-settings.post' => 'settings.edit',
    ];

    // ── The permission list ──────────────────────────────────────────────────

    /**
     * Sidebar groups with the items whose pages exist in this installation.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function groups(): array
    {
        $groups = [];
        foreach ((array) config('admin-permissions', []) as $key => $group) {
            $group['items'] = array_filter($group['items'], fn ($item) => Route::has($item['entry']));
            if ($group['items'] !== []) {
                $groups[$key] = $group;
            }
        }

        return $groups;
    }

    /** @return array<string,array<string,mixed>> item key => item, with its "section" */
    public static function items(): array
    {
        $items = [];
        foreach ((array) config('admin-permissions', []) as $group) {
            foreach ($group['items'] as $key => $item) {
                $items[$key] = $item + ['section' => $group['section'], 'group' => $group['label']];
            }
        }

        return $items;
    }

    /** @return list<string> every "item.ability" that exists */
    public static function all(): array
    {
        $all = [];
        foreach (self::items() as $key => $item) {
            foreach (array_keys($item['abilities']) as $ability) {
                $all[] = "{$key}.{$ability}";
            }
        }

        return $all;
    }

    /**
     * Only permissions that exist, and an ability only together with its "view":
     * someone who cannot open a page cannot act on it either.
     *
     * @param  iterable<mixed> $permissions
     * @return list<string>
     */
    public static function clean(iterable $permissions): array
    {
        $wanted = [];
        foreach ($permissions as $permission) {
            if (is_string($permission)) {
                $wanted[$permission] = true;
            }
        }

        return array_values(array_filter(
            self::all(),
            fn (string $p) => isset($wanted[$p], $wanted[Str::before($p, '.') . '.view'])
        ));
    }

    /** The permission a route needs, or null when no item lists it. */
    public static function permissionFor(?string $routeName, string $method = 'GET'): ?string
    {
        if (! $routeName) {
            return null;
        }

        $best = null;
        $length = 0;
        foreach (self::items() as $key => $item) {
            foreach ($item['routes'] as $pattern) {
                if (strlen($pattern) > $length && Str::is($pattern, $routeName)) {
                    [$best, $length] = [$key, strlen($pattern)];
                }
            }
        }
        if ($best === null) {
            return null;
        }

        $item = self::items()[$best];
        foreach ($item['rules'] ?? [] as $pattern => $ability) {
            if (Str::is($pattern, $routeName)) {
                return "{$best}.{$ability}";
            }
        }

        $last = Str::afterLast($routeName, '.');
        $method = strtoupper($method);
        $ability = match (true) {
            $method === 'DELETE' => 'delete',
            in_array($method, ['GET', 'HEAD'], true) => match (true) {
                $last === 'create' => 'create',
                $last === 'edit'   => 'edit',
                isset($item['abilities']['export']) && (str_starts_with($last, 'export') || $last === 'print') => 'export',
                default => 'view',
            },
            $last === 'store' => 'create',
            default           => 'edit',
        };

        return "{$best}.{$ability}";
    }

    // ── What an account may do ───────────────────────────────────────────────

    /** The staff record that decides this account's access, if there is one. */
    public static function staffOf(?User $user): ?StaffMember
    {
        return $user && $user->role === 'admin' ? $user->staffMember : null;
    }

    /** May this account use a permission such as "bookings.edit"? */
    public static function can(?User $user, string $permission): bool
    {
        if (! $user || ! in_array($user->role, ['admin', 'super_admin'], true)) {
            return false;
        }
        if ($user->role === 'super_admin') {
            return true;
        }
        if ($staff = self::staffOf($user)) {
            return in_array($permission, $staff->permissions(), true);
        }

        $item = self::items()[Str::before($permission, '.')] ?? null;
        if ($item === null || ! empty($item['sensitive'])) {
            return false;
        }
        $limit = self::limitOf($user);

        return $limit === null || $item['section'] === null
            || array_intersect([$item['section'], ...($item['also'] ?? [])], $limit) !== [];
    }

    /** @param list<string> $permissions */
    public static function canAny(?User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::can($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /** May this account open or submit a named admin route? For menu links and buttons. */
    public static function canRoute(?User $user, string $routeName, string $method = 'GET'): bool
    {
        if ($user?->role === 'super_admin' || Str::is(self::OPEN_ROUTES, $routeName)) {
            return $user !== null && $user->isAdmin();
        }
        $permission = self::permissionFor($routeName, $method);

        return $permission !== null && self::can($user, $permission);
    }

    /** The server-side check of one admin request. */
    public static function allows(Request $request): bool
    {
        $user = $request->user();
        if (! $user || $user->role === 'super_admin') {
            return $user !== null;
        }

        $routeName  = $request->route()?->getName();
        $permission = self::permissionFor($routeName, $request->method());

        if (self::staffOf($user) === null) {
            $segment = (string) $request->segment(2);
            $sensitive = $permission !== null && ! empty(self::items()[Str::before($permission, '.')]['sensitive']);

            return ($segment === '' || self::canOpenPath($user, $segment)) && (! $sensitive || self::can($user, $permission));
        }

        if ($routeName && Str::is(self::OPEN_ROUTES, $routeName)) {
            return true;
        }
        if ($permission === null || ! self::can($user, $permission)) {
            return false;
        }

        // One "bulk action" address does several things; each needs its own tick.
        if (str_ends_with((string) $routeName, '.bulk-action')) {
            $item   = Str::before($permission, '.');
            $action = $request->input('bulk_action', $request->input('action'));
            $needed = match ($action) {
                'delete'                => 'delete',
                'approve', 'deactivate' => isset(self::items()[$item]['abilities']['approve']) ? 'approve' : 'edit',
                default                 => 'edit',
            };

            return self::can($user, "{$item}.{$needed}");
        }

        return true;
    }

    /**
     * May $actor hand these permissions to somebody, or manage a person who holds them?
     * Nobody gives away more than they hold themselves.
     *
     * @param list<string> $permissions
     */
    public static function covers(?User $actor, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! self::can($actor, $permission)) {
                return false;
            }
        }

        return $actor !== null;
    }

    // ── Section keys (config/admin-sections.php) ─────────────────────────────

    /** @return list<string>|null null = no limit */
    public static function limitOf(?User $user): ?array
    {
        if (! $user || $user->role !== 'admin') {
            return null;
        }

        $raw = $user->getAttributes()['admin_sections'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }

        $sections = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (! is_array($sections)) {
            return null;
        }

        return array_values(array_intersect(array_keys(self::sections()), array_map('strval', $sections)));
    }

    /** @return array<string,array{label:string,hint:string,paths:list<string>}> */
    public static function sections(): array
    {
        return (array) config('admin-sections', []);
    }

    /**
     * Is this an administrator who holds the given section (config/admin-sections.php key)?
     * For admin powers used outside /admin/... URLs (the finance API, vendor-side tools).
     */
    public static function holds(?User $user, string $section): bool
    {
        if (! $user || ! in_array($user->role, ['admin', 'super_admin'], true)) {
            return false;
        }

        if (self::staffOf($user) !== null) {
            // Those tools change things, so a view tick alone is not enough there.
            return match ($section) {
                'properties' => self::can($user, 'properties.edit'),
                'finance'    => self::can($user, self::FINANCE_API[(string) request()->route()?->getName()] ?? ''),
                default      => self::canAny($user, array_map(
                    fn ($key) => "{$key}.view",
                    array_keys(array_filter(self::items(), fn ($item) => $item['section'] === $section))
                )),
            };
        }

        $limit = self::limitOf($user);

        return $limit === null || in_array($section, $limit, true);
    }

    /** May an account limited by sections open /admin/{segment}/... ? */
    public static function canOpenPath(?User $user, string $segment): bool
    {
        $limit = self::limitOf($user);
        if ($limit === null || in_array($segment, self::ALWAYS_OPEN, true)) {
            return true;
        }

        foreach ($limit as $key) {
            if (in_array($segment, self::sections()[$key]['paths'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Admin addresses this account is refused, as [method, regex] pairs. The layout hides the
     * buttons and forms that lead there; the server check above is what protects them.
     *
     * @return list<array{0:string,1:string}>
     */
    public static function refusedActions(?User $user): array
    {
        if (! $user || self::staffOf($user) === null) {
            return [];
        }

        $refused = [];
        foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
            if (! str_starts_with($name, 'admin.') || str_starts_with($name, 'admin.login')) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                if (! self::canRoute($user, $name, $method)) {
                    $refused[] = [$method, '^/' . preg_replace('#\\\\\{[^}]+\\\\\}#', '[^/]+', preg_quote($route->uri(), '#')) . '/?$'];
                }
            }
        }

        return $refused;
    }
}

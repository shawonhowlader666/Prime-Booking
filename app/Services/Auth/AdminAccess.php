<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;

/**
 * Which admin panel sections an account may open.
 *
 * Super admins and admins without a limit hold every section. The limit is stored
 * on the user as a list of section keys from config/admin-sections.php.
 */
class AdminAccess
{
    /** URL segments every administrator may open (the dashboard and its live counters). */
    private const ALWAYS_OPEN = ['dashboard', 'api'];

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

        $limit = self::limitOf($user);

        return $limit === null || in_array($section, $limit, true);
    }

    /** May this account open /admin/{segment}/... ? */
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
     * Admin URL segments this account may NOT open, for hiding their menu entries.
     *
     * @return list<string>
     */
    public static function closedPaths(?User $user): array
    {
        if (self::limitOf($user) === null) {
            return [];
        }

        $all = array_unique(array_merge(...array_values(array_map(fn ($s) => $s['paths'], self::sections())) ?: [[]]));

        return array_values(array_filter($all, fn ($segment) => ! self::canOpenPath($user, $segment)));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * SiteSetting — Key-value store for all platform configuration.
 *
 * Usage:
 *   SiteSetting::get('vip_silver_threshold', 2)
 *   SiteSetting::set('vip_silver_threshold', 3)
 *   SiteSetting::group('vip')  → all VIP settings
 */
class SiteSetting extends Model
{
    protected $fillable = ['key', 'group', 'value', 'type', 'label', 'description', 'is_public'];

    protected $casts = ['is_public' => 'boolean'];

    /** Per-application memo. Keyed by the app instance so long-lived processes (queue workers, tests) never serve stale values. */
    private static array $cache = [];
    private static ?int $cacheOwner = null;

    private static function memo(): array
    {
        $owner = spl_object_id(app());
        if (self::$cacheOwner !== $owner) {
            self::$cache = [];
            self::$cacheOwner = $owner;
        }
        return self::$cache;
    }

    // ─── Static Helpers ───────────────────────────────────────────────────

    public static function get(string $key, mixed $default = null): mixed
    {
        $memo = self::memo();
        if (array_key_exists($key, $memo)) {
            return $memo[$key] ?? $default;
        }

        // One cached row per key (value + type) — 30 min.
        $row = Cache::remember("site_setting:v2:{$key}", 1800, function () use ($key) {
            $setting = static::where('key', $key)->first(['value', 'type']);
            return $setting ? ['value' => $setting->value, 'type' => $setting->type] : ['value' => null, 'type' => null];
        });

        $result = $row['value'] === null ? null : match ($row['type'] ?? 'text') {
            'number'  => (float) $row['value'],
            'boolean' => (bool)  (int) $row['value'],
            'json'    => json_decode($row['value'], true),
            default   => $row['value'],
        };

        self::$cache[$key] = $result;
        return $result ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $strVal = is_array($value) ? json_encode($value) : (string) $value;
        // Prevent MySQL text column truncation error (TEXT max 65,535 bytes)
        if (strlen($strVal) > 65000) {
            $strVal = substr($strVal, 0, 64000);
        }

        $setting = static::where('key', $key)->first();
        if ($setting) {
            $setting->update(['value' => $strVal]);
        } else {
            static::create(['key' => $key, 'value' => $strVal, 'label' => ucwords(str_replace('_', ' ', $key))]);
        }
        // Invalidate cache
        Cache::forget("site_setting:{$key}");
        Cache::forget("site_setting:v2:{$key}");
        self::memo();
        unset(self::$cache[$key]);
    }

    public static function group(string $group): \Illuminate\Support\Collection
    {
        return static::where('group', $group)->orderBy('key')->get();
    }

    // ─── VIP Helpers ──────────────────────────────────────────────────────

    public static function vipTierForBookings(int $bookingCount): string
    {
        return match(true) {
            $bookingCount >= static::get('vip_diamond_threshold', 15) => 'Diamond',
            $bookingCount >= static::get('vip_platinum_threshold', 10) => 'Platinum',
            $bookingCount >= static::get('vip_gold_threshold', 5)     => 'Gold',
            $bookingCount >= static::get('vip_silver_threshold', 2)   => 'Silver',
            default => 'Bronze',
        };
    }
}

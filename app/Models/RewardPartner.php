<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A loyalty programme (airline, bank, mobile wallet, telco) guests can link to
 * their Prime Booking account. Managed in Admin → VIP & Loyalty → Reward partners.
 */
class RewardPartner extends Model
{
    /** The built-in Prime Booking programme; always offered and never stored here. */
    public const PRIME_CODE = 'prime_rewards';

    public const CATEGORIES = [
        'airline' => 'Airlines',
        'mfs'     => 'MFS & Mobile',
        'bank'    => 'Banks & Cards',
        'telecom' => 'Telco Clubs',
        'other'   => 'Other',
    ];

    protected $fillable = [
        'name', 'code', 'category', 'subtitle', 'rate_text', 'id_label',
        'id_placeholder', 'logo_path', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    private const CACHE_KEY = 'reward_partners:active';

    protected static function booted(): void
    {
        // The modal is on every page; it reads a cached list that any change clears.
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Active partners for the guest modal. */
    public static function forModal(): Collection
    {
        try {
            return Cache::remember(self::CACHE_KEY, 3600, fn () => static::query()->active()->get());
        } catch (\Throwable) {
            return new Collection();   // before the migration has run
        }
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    /** Codes a guest may link: Prime plus every active partner. */
    public static function linkableCodes(): array
    {
        return array_merge([self::PRIME_CODE], static::query()->where('is_active', true)->pluck('code')->all());
    }
}

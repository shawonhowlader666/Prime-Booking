<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    protected $fillable = [
        'title', 'subtitle', 'badge_text', 'cta_text', 'cta_link',
        'image_url', 'icon', 'bg_color', 'bg_color_end', 'text_color',
        'badge_bg', 'type', 'target_type', 'target_city',
        'layout', 'highlight', 'fine_print', 'icon_secondary', 'extra',
        'vendor_id', 'property_id',
        'is_active', 'is_featured', 'sort_order', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'is_featured' => 'boolean',
        'starts_at'   => 'datetime',
        'ends_at'     => 'datetime',
        'extra'       => 'array',
    ];

    /** Card designs available on the home page. */
    public const LAYOUTS = ['split' => 'Image + gradient panel', 'brand' => 'Image + brand panel', 'cover' => 'Full background image', 'deal' => 'Image + deal panel'];

    // ─── Relationships ────────────────────────────────────────────────────

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────

    /** Only currently active promotions (active flag + date range check) */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('vendor_id');
    }

    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('is_featured');
    }

    // ─── Accessors ────────────────────────────────────────────────────────

    /** CSS gradient string for background */
    public function getGradientCssAttribute(): string
    {
        if ($this->bg_color_end) {
            return "linear-gradient(135deg, {$this->bg_color}, {$this->bg_color_end})";
        }
        return $this->bg_color;
    }

    /** Full CTA URL — route or absolute URL */
    public function getCtaUrlAttribute(): string
    {
        if (!$this->cta_link) {
            return url('/hotels');
        }
        if (str_starts_with($this->cta_link, 'http')) {
            return $this->cta_link;
        }
        // Named route
        try {
            return route($this->cta_link);
        } catch (\Throwable $e) {
            return url($this->cta_link);
        }
    }

    /** One styling option from the "extra" JSON column. */
    public function extra(string $key, mixed $default = null): mixed
    {
        return is_array($this->extra) && array_key_exists($key, $this->extra) ? $this->extra[$key] : $default;
    }

    /**
     * The offer line split around its emphasised part: "Up to [26%] off" → ['Up to ', '26%', ' off'].
     * Live tokens are filled from listings and packages. Returns null when a token has no real value,
     * so the card can show its fallback text instead of an invented number.
     *
     * @return array{0:string,1:string,2:string}|null
     */
    public function highlightParts(): ?array
    {
        $text = trim((string) $this->highlight);
        if ($text === '') {
            return null;
        }

        $missing = false;
        $text = preg_replace_callback('/\{(min_price|max_discount|package_count)\}/', function ($m) use (&$missing) {
            $value = self::liveValue($m[1], $this->target_city);
            if ($value === null) {
                $missing = true;
                return '';
            }
            return $value;
        }, $text);
        if ($missing) {
            return null;
        }

        if (preg_match('/^(.*?)\[(.+?)\](.*)$/s', $text, $m)) {
            return [$m[1], $m[2], $m[3]];
        }
        return [$text, '', ''];
    }

    /** Live numbers behind the offer tokens (cached 10 minutes). Null when there is nothing real to show. */
    public static function liveValue(string $token, ?string $city = null): ?string
    {
        $key = 'promotion_token:' . $token . ':' . md5((string) $city);

        return \Illuminate\Support\Facades\Cache::remember($key, 600, function () use ($token, $city) {
            $live = Property::query()->whereIn('status', ['active', 'published']);
            if ($city) {
                $live->where('city', $city);
            }

            return match ($token) {
                'min_price' => ($p = (clone $live)->where('price_per_night', '>', 0)->min('price_per_night')) ? '৳ ' . number_format((float) $p) : null,
                'max_discount' => ($d = (int) (clone $live)->whereColumn('original_price', '>', 'price_per_night')->where('original_price', '>', 0)
                    ->selectRaw('MAX(ROUND((original_price - price_per_night) * 100.0 / original_price)) as d')->value('d')) > 0 ? $d . '%' : null,
                'package_count' => ($n = TourPackage::active()->count()) > 0 ? (string) $n : null,
                default => null,
            };
        });
    }

    public function getIsLiveAttribute(): bool
    {
        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->isPast())
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    public function getStatusLabelAttribute(): string
    {
        if (!$this->is_active) return 'Inactive';
        if ($this->starts_at && $this->starts_at->isFuture()) return 'Scheduled';
        if ($this->ends_at && $this->ends_at->isPast()) return 'Expired';
        return 'Live';
    }
}

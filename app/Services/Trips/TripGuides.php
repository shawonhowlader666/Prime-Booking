<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\TripPost;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pages about one boat destination, in English and in Bangla, each at its own address so that
 * search engines can list both. Text: resources/data/trip-guides.php.
 */
class TripGuides
{
    /** @return array<string, array{match:list<string>, en:array<string,string>, bn:array<string,string>}> */
    public static function all(): array
    {
        static $guides = null;

        return $guides ??= require resource_path('data/trip-guides.php');
    }

    public static function url(string $slug, string $locale): string
    {
        return route($locale === 'bn' ? 'trip-board.bn.to' : 'trip-board.to', $slug);
    }

    public static function boardUrl(string $locale): string
    {
        return route($locale === 'bn' ? 'trip-board.bn.index' : 'trip-board.index');
    }

    /** Open trips to this place, by destination or title. */
    public static function trips(string $slug): Builder
    {
        return TripPost::open()->where(function ($q) use ($slug) {
            foreach (self::all()[$slug]['match'] as $word) {
                $q->orWhere('destination', 'like', "%{$word}%")->orWhere('title', 'like', "%{$word}%");
            }
        });
    }
}

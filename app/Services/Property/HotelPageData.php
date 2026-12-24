<?php

namespace App\Services\Property;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Review;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Everything the hotel detail page shows about a property, computed from the database.
 *
 * Nothing here is invented: a listing without reviews has no score, a listing without
 * nearby places entered by admin/vendor shows none, and counts are live counts.
 */
class HotelPageData
{
    /** Review category columns (1-5 stars per review) and the label each one shows. */
    public const REVIEW_CATEGORIES = [
        'cleanliness_score' => 'Cleanliness',
        'location_score'    => 'Location',
        'service_score'     => 'Service',
        'facilities_score'  => 'Facilities',
        'comfort_score'     => 'Room comfort and quality',
        'value_score'       => 'Value for money',
    ];

    /**
     * Score label on the 10-point scale used across the site.
     */
    public static function scoreLabel(float $score): string
    {
        return match (true) {
            $score >= 9.0 => 'Exceptional',
            $score >= 8.5 => 'Excellent',
            $score >= 8.0 => 'Very good',
            $score >= 7.0 => 'Good',
            $score > 0    => 'Fair',
            default       => 'No reviews yet',
        };
    }

    /**
     * Approved-review summary for a property.
     *
     * @return array{count:int, score:float, label:string, categories:list<array{key:string,name:string,score:float,label:string,count:int}>}
     */
    public function reviewSummary(Property $property): array
    {
        $approved = Review::where('property_id', $property->id)->where('status', 'approved');
        $count = (clone $approved)->count();

        if ($count === 0) {
            return ['count' => 0, 'score' => 0.0, 'label' => self::scoreLabel(0), 'categories' => []];
        }

        $score = round(min(10.0, (float) (clone $approved)->avg('rating') * 2), 1);

        $categories = [];
        foreach (self::REVIEW_CATEGORIES as $column => $name) {
            $rated = (clone $approved)->whereNotNull($column);
            $n = (clone $rated)->count();
            if ($n === 0) {
                continue;
            }
            $catScore = round(min(10.0, (float) $rated->avg($column) * 2), 1);
            $categories[] = [
                'key'   => $column,
                'name'  => $name,
                'score' => $catScore,
                'label' => self::scoreLabel($catScore),
                'count' => $n,
            ];
        }

        return ['count' => $count, 'score' => $score, 'label' => self::scoreLabel($score), 'categories' => $categories];
    }

    /**
     * Live listing counts for the breadcrumb: all of Bangladesh and the property's city.
     *
     * @return array{country:int, city:int}
     */
    public function listingCounts(Property $property): array
    {
        $city = trim((string) $property->city);

        return Cache::remember('hotel_page_counts_' . md5(strtolower($city)), 600, function () use ($city) {
            $live = fn () => Property::active();

            return [
                'country' => $live()->count(),
                'city'    => $city === '' ? 0 : $live()->where('city', $city)->count(),
            ];
        });
    }

    /**
     * Gallery image URLs from the listing's own photos only (never stock photos).
     *
     * The page layout has $slots tiles. When the listing has fewer photos, its own photos
     * repeat to fill the grid; a listing with no photos shows the site placeholder image.
     *
     * @return array{urls:list<string>, real:int}
     */
    public function gallery(Property $property, int $slots = 7): array
    {
        $paths = collect();
        if (!empty($property->primary_image)) {
            $paths->push($property->primary_image);
        }
        // Gallery entries are either a plain path or {url, category, title} from the photo manager.
        $own = array_map(
            fn ($img) => is_array($img) ? ($img['url'] ?? null) : $img,
            is_array($property->images) ? $property->images : []
        );
        $paths = $paths->merge($own)
            ->filter(fn ($p) => is_string($p) && trim($p) !== '' && !self::isStockPhoto($p))
            ->unique()
            ->values();

        $urls = $paths->map(fn ($p) => media_url($p, ''))->filter()->values();
        $real = $urls->count();

        if ($real === 0) {
            $urls = collect([asset('images/placeholder-hotel.svg')]);
        }

        $filled = [];
        for ($i = 0; $i < max($slots, $real); $i++) {
            $filled[] = $urls[$i % $urls->count()];
        }

        return ['urls' => $filled, 'real' => $real];
    }

    /** Stock-photo hosts that must never be presented as a hotel's own photos. */
    public static function isStockPhoto(string $url): bool
    {
        return (bool) preg_match('~(images\.unsplash\.com|source\.unsplash\.com|picsum\.photos|images\.pexels\.com|bstatic\.com)~i', $url);
    }

    /**
     * Badges on the hotel header card.
     *
     * - The admin-set ribbon badge (properties.ribbon_badge), when there is one.
     * - "Best seller" when the listing is one of the 3 most-booked in its city over
     *   the last 30 days with at least 3 bookings.
     *
     * @return list<array{label:string, kind:string}>
     */
    public function badges(Property $property): array
    {
        $badges = [];

        $ribbon = trim((string) $property->ribbon_badge);
        if ($ribbon !== '') {
            $badges[] = ['label' => $ribbon, 'kind' => 'ribbon'];
        }

        if ($this->isBestSeller($property) && strcasecmp($ribbon, 'Best seller') !== 0) {
            $badges[] = ['label' => 'Best seller', 'kind' => 'best_seller'];
        }

        return $badges;
    }

    public function isBestSeller(Property $property): bool
    {
        $city = trim((string) $property->city);
        if ($city === '') {
            return false;
        }

        $top = Cache::remember('best_sellers_' . md5(strtolower($city)), 3600, function () use ($city) {
            return Booking::query()
                ->join('properties', 'properties.id', '=', 'bookings.property_id')
                ->where('properties.city', $city)
                ->where('bookings.created_at', '>=', now()->subDays(30))
                ->whereIn('bookings.status', ['confirmed', 'completed', 'checked_in', 'checked_out'])
                ->groupBy('bookings.property_id')
                ->havingRaw('COUNT(*) >= 3')
                ->orderByRaw('COUNT(*) DESC')
                ->limit(3)
                ->pluck('bookings.property_id')
                ->all();
        });

        return in_array($property->id, $top, false);
    }

    /** Amenity groups on the "Staycation offers" card, matched by keyword against the listing's own amenities. */
    public const AMENITY_GROUPS = [
        'food'       => ['label' => 'Food and Drinks', 'icon' => 'images/staycation-icons/food-drinks.png',
                         'match' => ['restaurant', 'bar', 'coffee', 'cafe', 'café', 'room service', 'breakfast', 'dining', 'kitchen', 'minibar', 'buffet', 'lounge']],
        'wellness'   => ['label' => 'Wellness', 'icon' => 'images/staycation-icons/wellness.png',
                         'match' => ['spa', 'massage', 'sauna', 'steam', 'gym', 'fitness', 'yoga', 'jacuzzi', 'hot tub', 'wellness']],
        'activities' => ['label' => 'Activities', 'icon' => 'images/staycation-icons/activities.png',
                         'match' => ['pool', 'swimming', 'beach', 'garden', 'terrace', 'bbq', 'barbecue', 'tour', 'bicycle', 'cycling', 'kids club', 'playground', 'hiking']],
        'sports'     => ['label' => 'Sports & Entertainment', 'icon' => 'images/staycation-icons/sports.png',
                         'match' => ['game', 'tennis', 'billiard', 'golf', 'karaoke', 'entertainment', 'water sport', 'badminton', 'football', 'snooker']],
    ];

    /** Amenity names as plain strings. */
    public static function amenityNames(Property $property): array
    {
        $names = [];
        foreach ((array) $property->amenities as $a) {
            $name = trim(is_array($a) ? (string) ($a['name'] ?? $a['label'] ?? '') : (string) $a);
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The "Amenities and facilities" card: the listing's own amenities sorted into guest-facing groups,
     * plus the languages spoken and the room facilities every room on sale has. Empty groups are left out.
     *
     * @return list<array{title:string, items:list<array{label:string, icon:string}>}>
     */
    public function facilityColumns(Property $property): array
    {
        // Names whose group the keyword match below would get wrong.
        $fixed = [
            'contactless' => 'Services and conveniences', 'smoke-free' => 'Services and conveniences', 'smoking area' => 'Services and conveniences',
            'elevator' => 'Services and conveniences', 'disabled' => 'Services and conveniences', 'food delivery' => 'Services and conveniences',
            'kids meal' => 'For the kids', 'poolside bar' => 'Dining, drinking, and snacking', 'ticket' => 'Things to do, ways to relax',
            'wheelchair' => 'Accessibility',
        ];
        $groups = [
            'Internet access'                => ['wi-fi', 'wifi', 'internet', 'lan'],
            'Things to do, ways to relax'    => ['game', 'pool', 'spa', 'massage', 'sauna', 'steam', 'hot tub', 'fitness', 'gym', 'garden', 'beach', 'tennis', 'badminton', 'billiard', 'games', 'water', 'canoe', 'fishing', 'hiking', 'tour', 'body', 'entertainment', 'golf', 'bicycle rental', 'library', 'boat', 'golf'],
            'Dining, drinking, and snacking' => ['restaurant', 'bar', 'coffee', 'breakfast', 'room service', 'bbq', 'snack', 'vending', 'happy hour', 'food', 'grocery', 'dining', 'cafe', 'meal'],
            'For the kids'                   => ['kids', 'child', 'family', 'babysit', 'playground'],
            'Access'                         => ['front desk', 'check-in', 'check-out', 'security', 'cctv', 'fire', 'smoke', 'smoking', 'wheelchair', 'disabled', 'pets', 'soundproof', 'first aid', 'elevator'],
            'Getting around'                 => ['airport', 'shuttle', 'car ', 'car hire', 'parking', 'taxi', 'bicycle parking', 'ev charging', 'valet'],
        ];
        $catalog = app(\App\Services\Catalog\CatalogService::class);
        $icon = fn (string $group, string $name) => $catalog->find($group, $name)?->icon ?: 'fa-check';

        $sorted = array_fill_keys(array_keys($groups), []);
        $sorted['Services and conveniences'] = [];
        $sorted['Accessibility'] = [];
        foreach (self::amenityNames($property) as $name) {
            $lower = mb_strtolower($name) . ' ';
            $home = null;
            foreach ($fixed as $w => $title) {
                if (str_contains($lower, $w)) {
                    $home = $title;
                    break;
                }
            }
            foreach ($home ? [] : $groups as $title => $words) {
                if (array_filter($words, fn ($w) => str_contains($lower, $w))) {
                    $home = $title;
                    break;
                }
            }
            $home ??= 'Services and conveniences';
            $sorted[$home][] = ['label' => $name, 'icon' => $icon(\App\Models\CatalogOption::PROPERTY_AMENITY, $name)];
        }

        // A pet ban is shown as a struck-through "Pets allowed", the way guests scan for it.
        if ($property->pets_policy && preg_match('/not allowed|no pets/i', (string) $property->pets_policy)) {
            $sorted['Access'][] = ['label' => 'Pets allowed', 'icon' => 'fa-paw', 'strike' => true];
        }
        foreach ($sorted as &$items) {
            usort($items, fn ($a, $b) => strcasecmp($a['label'], $b['label']));
        }
        unset($items);

        $out = [];
        $languages = array_values(array_filter((array) $property->languages_spoken, 'is_string'));
        if ($languages) {
            $out[] = ['title' => 'Languages spoken', 'items' => array_map(fn ($l) => ['label' => $l, 'icon' => 'fa-language'], $languages)];
        }
        foreach (['Accessibility', 'Internet access', 'Things to do, ways to relax', 'Dining, drinking, and snacking', 'Services and conveniences', 'For the kids', 'Access', 'Getting around'] as $title) {
            if ($sorted[$title]) {
                $out[] = ['title' => $title, 'items' => $sorted[$title]];
            }
        }

        // Room facilities that every room on sale has.
        $rooms = $property->rooms->where('status', 'active');
        if ($rooms->isNotEmpty()) {
            $common = null;
            foreach ($rooms as $room) {
                $list = array_merge((array) $room->facilities, (array) $room->bathroom_features);
                $common = $common === null ? $list : array_values(array_intersect($common, $list));
            }
            if ($common) {
                $out[] = ['title' => 'Available in all rooms', 'items' => array_map(fn ($f) => ['label' => $f, 'icon' => $icon(\App\Models\CatalogOption::ROOM_FACILITY, $f)], array_values(array_unique($common)))];
            }
        }

        return $out;
    }

    /**
     * The listing's amenities grouped for the "Staycation offers" card. Empty groups are left out.
     *
     * @return list<array{key:string,label:string,icon:string,items:list<string>}>
     */
    public function amenityGroups(Property $property, int $perGroup = 3): array
    {
        $names = self::amenityNames($property);
        $groups = [];

        foreach (self::AMENITY_GROUPS as $key => $group) {
            $items = array_values(array_filter($names, function ($n) use ($group) {
                $l = mb_strtolower($n);
                foreach ($group['match'] as $word) {
                    if (str_contains($l, $word)) {
                        return true;
                    }
                }
                return false;
            }));

            if ($items !== []) {
                $groups[] = ['key' => $key, 'label' => $group['label'], 'icon' => $group['icon'], 'items' => array_slice($items, 0, $perGroup)];
            }
        }

        return $groups;
    }

    /**
     * Highlights card: earned from approved reviews (a category scored 8.0+ by at least 3 guests,
     * quoted from a real review) and from the listing's amenities. Empty when nothing qualifies.
     *
     * @return list<array{title:string, text:?string, quote:?string, icon:string}>
     */
    public function highlights(Property $property, array $reviewSummary, int $max = 5): array
    {
        $out = [];
        $names = array_map('mb_strtolower', self::amenityNames($property));
        $has = fn (array $words) => (bool) array_filter($names, fn ($n) => (bool) array_filter($words, fn ($w) => str_contains($n, $w)));


        $byCategory = [
            'facilities_score'  => ['Top property facilities', 'images/pb-highlights/highlight-4.png', ['facilit', 'pool', 'gym', 'spa']],
            'service_score'     => ['Professional guest services', 'images/pb-highlights/highlight-5.png', ['staff', 'service', 'friendly', 'helpful']],
            'location_score'    => ['Great location', 'images/pb-highlights/highlight-3.png', ['location', 'beach', 'near', 'view']],
            'cleanliness_score' => ['Spotlessly clean', 'images/pb-highlights/highlight-2.png', ['clean', 'tidy', 'hygien']],
            'value_score'       => ['Great value for money', 'images/pb-highlights/highlight-2.png', ['value', 'price', 'worth', 'cheap']],
        ];

        foreach ($reviewSummary['categories'] ?? [] as $cat) {
            if (!isset($byCategory[$cat['key']]) || $cat['score'] < 8.0 || $cat['count'] < 3) {
                continue;
            }
            [$title, $icon, $words] = $byCategory[$cat['key']];
            $out[] = [
                'title' => $title,
                'text'  => $cat['name'] . ' rated ' . number_format($cat['score'], 1) . ' by ' . $cat['count'] . ' guests',
                'quote' => $this->reviewQuote($property, $words),
                'icon'  => $icon,
            ];
        }

        // Then the listing's own stand-out facilities, so a new hotel without reviews still has highlights.
        $byName = [];
        foreach (self::amenityNames($property) as $n) {
            $byName[mb_strtolower($n)] = $n;
        }
        $activityWords = ['pool', 'spa', 'massage', 'fitness', 'tennis', 'badminton', 'tour', 'water', 'hiking', 'fishing', 'canoe', 'games', 'billiard', 'sauna', 'beach'];
        $activities = array_values(array_filter($byName, fn ($n) => !preg_match('/\b(bar|parking|desk)\b/i', $n)
            && (bool) array_filter($activityWords, fn ($w) => str_contains(mb_strtolower($n), $w))));
        if (count($activities) >= 3) {
            $out[] = ['title' => 'Great for activities', 'text' => 'Things to do: ' . implode(', ', array_slice($activities, 0, 3)) . ' and more.', 'quote' => null, 'fa' => 'fa-thumbs-up'];
        }
        $transfer = ['free' => 'Free airport transfer for guests.', 'paid' => 'Available on request; extra charges apply.'][$property->airport_transfer ?? ''] ?? null;
        $facts = [
            'private beach'            => ['Private beach', null, 'fa-umbrella-beach'],
            'airport transfer'         => ['Airport transfer', $transfer, 'fa-van-shuttle'],
            'front desk (24-hour)'     => ['Front desk (24-hour)', null, 'fa-door-open'],
            'free wi-fi in all rooms'  => ['Free Wi-Fi in all rooms', null, 'fa-wifi'],
            'daily housekeeping'       => ['Daily housekeeping', null, 'fa-broom'],
        ];
        foreach ($facts as $key => [$title, $text, $fa]) {
            if (isset($byName[$key])) {
                $out[] = ['title' => $title, 'text' => $text, 'quote' => null, 'fa' => $fa];
            }
        }
        if ($property->parking === 'free') {
            $out[] = ['title' => 'Free parking', 'text' => null, 'quote' => null, 'fa' => 'fa-square-parking'];
        }
        // Family facilities come last: a hotel with fewer stand-out facilities still shows them.
        if ($has(['family', 'kids', 'children', 'playground', 'baby'])) {
            $out[] = ['title' => 'Great for children', 'text' => null, 'quote' => null, 'fa' => 'fa-children'];
        }

        return array_slice($out, 0, $max);
    }

    /** First sentence of the most recent approved 4-5 star review that mentions one of $words. */
    private function reviewQuote(Property $property, array $words): ?string
    {
        $reviews = Review::where('property_id', $property->id)
            ->where('status', 'approved')
            ->where('rating', '>=', 4)
            ->whereNotNull('comment')
            ->latest()
            ->limit(30)
            ->pluck('comment');

        foreach ($reviews as $comment) {
            $plain = trim(strip_tags((string) $comment));
            $lower = mb_strtolower($plain);
            foreach ($words as $w) {
                if (str_contains($lower, $w)) {
                    $sentence = preg_split('/(?<=[.!?])\s+/', $plain)[0] ?? $plain;
                    return Str::limit($sentence, 90);
                }
            }
        }

        return null;
    }

    /**
     * Destinations managed by admin (Featured Destinations), with live listing counts.
     *
     * @return list<array{name:string, tag:string, img:string, division:string, count:int}>
     */
    public function destinations(int $limit = 12): array
    {
        return Cache::remember('hotel_page_destinations_' . $limit, 600, function () use ($limit) {
            $live = Property::active()
                ->selectRaw('city, COUNT(*) as n')
                ->groupBy('city')
                ->pluck('n', 'city');

            return \App\Models\FeaturedDestination::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->limit($limit)
                ->get()
                ->map(fn ($d) => [
                    'name'     => (string) $d->city,
                    'tag'      => (string) ($d->description ?? ''),
                    'img'      => media_url($d->image_url, asset('images/placeholder-hotel.svg')),
                    'division' => (string) ($d->country ?? ''),
                    'count'    => (int) ($live[$d->city] ?? 0),
                ])
                ->all();
        });
    }

    /**
     * Parking line for the location card, derived from the listing's amenities.
     *
     * @return array{available:bool, free:bool}|null null when the listing does not mention parking
     */
    public function parking(Property $property): ?array
    {
        // The parking fact the listing states wins; amenity names are read only when it is blank.
        if (in_array($property->parking, ['free', 'paid', 'none'], true)) {
            return ['available' => $property->parking !== 'none', 'free' => $property->parking === 'free', 'paid' => $property->parking === 'paid'];
        }

        $amenities = array_map(fn ($a) => strtolower(is_array($a) ? (string) ($a['name'] ?? '') : (string) $a), (array) $property->amenities);
        $mentions = array_values(array_filter($amenities, fn ($a) => str_contains($a, 'parking')));

        if ($mentions === []) {
            return null;
        }

        $free = (bool) array_filter($mentions, fn ($a) => str_contains($a, 'free'));

        return ['available' => true, 'free' => $free, 'paid' => false];
    }

    /**
     * The "Some helpful facts" and policy lines of the hotel page, built only from what the
     * listing states. A fact not stated is null, and the page prints "—" for it.
     *
     * @return array<string, mixed>
     */
    public function facts(Property $property): array
    {
        $money = fn ($v) => $v === null ? null : \App\Services\CurrencyService::format((float) $v);
        $time  = fn (?string $t) => $t ? Property::clock($t) : null;
        $join  = function (array $parts, string $sep = ' · '): ?string {
            $parts = array_values(array_filter($parts, fn ($x) => $x !== null && $x !== ''));
            return $parts === [] ? null : implode($sep, $parts);
        };
        $km = fn ($v) => $v === null ? null : rtrim(rtrim(number_format((float) $v, 1), '0'), '.') . ' km';

        // Check-in / check-out windows.
        $checkIn  = ($t = $property->checkInText()) ? ucfirst($t) : null;
        $checkOut = ($t = $property->checkOutText()) ? ucfirst($t) : null;

        // Getting around.
        $airportTransfer = match ($property->airport_transfer) {
            'free'  => 'Free airport transfer',
            'paid'  => $property->airport_transfer_fee ? 'Airport transfer ' . $money($property->airport_transfer_fee) . ' one way' : 'Airport transfer for a fee',
            'none'  => 'No airport transfer',
            default => null,
        };
        $airport = $join([
            $property->nearest_airport,
            $km($property->airport_distance_km),
            $property->airport_travel_minutes ? $property->airport_travel_minutes . ' min drive' : null,
        ]);

        // Food.
        $breakfastKinds = $join((array) ($property->breakfast_types ?? []), ', ');
        $breakfastHours = $property->breakfast_from && $property->breakfast_until
            ? $time($property->breakfast_from) . '–' . $time($property->breakfast_until)
            : ($property->breakfast_from ? 'from ' . $time($property->breakfast_from) : null);
        $breakfast = match ($property->breakfast) {
            'free'  => $join(['Free breakfast', $breakfastKinds, $breakfastHours]),
            'paid'  => $join([$property->breakfast_charge ? 'Breakfast ' . $money($property->breakfast_charge) . ' per guest' : 'Breakfast for a fee', $breakfastKinds, $breakfastHours]),
            'none'  => 'No breakfast',
            default => null,
        };
        $dining = $join([
            $property->restaurants_count !== null ? $property->restaurants_count . ' ' . Str::plural('restaurant', (int) $property->restaurants_count) : null,
            $property->bars_count !== null ? $property->bars_count . ' ' . Str::plural('bar', (int) $property->bars_count) : null,
        ]);

        // Parking.
        $where = $property->parking_location ? strtolower((string) (Property::FACT_CHOICES['parking_location'][$property->parking_location] ?? '')) : null;
        $parking = match ($property->parking) {
            'free'  => $join(['Free parking', $where], ' '),
            'paid'  => $join(['Paid parking', $where, $property->parking_fee ? '(' . $money($property->parking_fee) . ' per day)' : null], ' '),
            'none'  => 'No parking',
            default => null,
        };

        // Children and extra beds.
        $kids = match (true) {
            $property->children_allowed === false => 'Adults only' . ($property->min_guest_age ? ' (' . $property->min_guest_age . '+)' : ''),
            $property->children_allowed === true  => 'Children welcome' . ($property->child_age_until ? ' (up to ' . $property->child_age_until . ' years)' : ''),
            default => null,
        };
        $infants = match (true) {
            $property->infants_allowed === false => 'No infants',
            $property->infants_allowed === true  => 'Infants welcome' . ($property->infant_age_until !== null ? ' (0–' . $property->infant_age_until . ' years)' : ''),
            default => null,
        };
        $childPrices = array_map(fn ($r) => [
            'ages'  => $r['from'] === $r['to'] ? $r['from'] . ' years' : $r['from'] . '–' . $r['to'] . ' years',
            'price' => $r['price'] === null ? 'Free' : $money($r['price']) . ' per night',
            'note'  => $r['note'],
        ], $property->child_price_list);
        $beds = $join([
            $property->extra_bed_price !== null ? 'Extra bed ' . $money($property->extra_bed_price) . ' per night' : null,
            $property->baby_cot_price !== null
                ? ((float) $property->baby_cot_price > 0 ? 'Baby cot ' . $money($property->baby_cot_price) . ' per night' : 'Free baby cot')
                : null,
        ]);

        return [
            'check_in'         => $checkIn,
            'check_out'        => $checkOut,
            'city_centre'      => $km($property->city_center_distance_km),
            'airport'          => $airport,
            'airport_transfer' => $airportTransfer,
            'rooms_floors'     => $join([
                $property->total_rooms_count ? $property->total_rooms_count . ' rooms' : null,
                $property->total_floors ? $property->total_floors . ' ' . Str::plural('floor', (int) $property->total_floors) : null,
            ]),
            'building'         => $join([
                $property->year_built ? 'Opened ' . $property->year_built : null,
                $property->year_renovated ? 'Renovated ' . $property->year_renovated : null,
                $property->room_voltage ? $property->room_voltage . 'V' : null,
            ]),
            'breakfast'        => $breakfast,
            'dining'           => $dining,
            'parking'          => $parking,
            'internet'         => $property->factLabel('internet'),
            'pets'             => $property->pets_policy ?: null,
            'smoking'          => $property->smoking_policy ?: null,
            'languages'        => $join((array) ($property->languages_spoken ?? []), ', '),
            'payment_methods'  => $join((array) ($property->payment_methods ?? []), ', '),
            'deposit'          => $property->deposit_policy ?: null,
            'children'         => $kids,
            'infants'          => $infants,
            'child_prices'     => $childPrices,
            'beds'             => $beds,
            'area'             => $property->area ?: null,
            'couples'          => $property->factLabel('couple_policy'),
            'photo_id'         => match ($property->id_required) {
                true    => 'Every adult shows NID or passport at check-in',
                false   => 'Not required',
                default => null,
            },
            'accessibility'    => $join((array) ($property->accessibility ?? []), ', '),
            'taxes'            => $this->taxText($property),
        ];
    }

    /** "Prices exclude 10% service charge and 15% VAT", from the hotel's own rates or the platform VAT. */
    private function taxText(Property $property): string
    {
        $rates = app(\App\Services\Booking\BookingPriceCalculator::class)->propertyTaxRates($property);
        $pct = fn (float $v) => rtrim(rtrim(number_format($v, 2), '0'), '.') . '%';
        $parts = array_values(array_filter([
            $rates['service'] > 0 ? $pct($rates['service']) . ' service charge' : null,
            $rates['vat'] > 0 ? $pct($rates['vat']) . ' VAT' : null,
        ]));

        return $parts === [] ? 'Prices include all taxes' : 'Room prices exclude ' . implode(' and ', $parts) . ', added at checkout';
    }
}

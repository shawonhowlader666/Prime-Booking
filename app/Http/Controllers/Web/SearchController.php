<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\SearchRequest;
use App\Models\Property;
use App\Services\Search\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * SearchController — Thin Controller (Industry Standard)
 *
 * Responsibility: Accept a validated request → delegate to service → return view.
 * Zero business logic. Zero DB calls. Zero string manipulation.
 *
 * The controller is the "traffic cop" — it routes requests, not processes them.
 */
class SearchController extends Controller
{
    public function __construct(
        private readonly SearchService $searchService
    ) {
    }

    /** Largest number of hotels drawn on the map for one search. */
    private const MAP_LIMIT = 300;

    /**
     * GET /search?map=1&<same filters>: the hotels of this search for the map view.
     * Uses the same query as the list, so every filter and the sort order apply.
     */
    private function mapResults(array $params): JsonResponse
    {
        $results = $this->searchService->searchHotels(array_merge($params, ['page' => 1, 'per_page' => self::MAP_LIMIT]));
        $carry   = array_filter(request()->only(['check_in', 'check_out', 'guests', 'rooms', 'children']), fn ($v) => $v !== null && $v !== '');

        $hotels = [];
        $withoutLocation = 0;
        $catalog  = app(\App\Services\Catalog\CatalogService::class);
        $savedIds = auth()->check()
            ? \App\Models\Wishlist::where('user_id', auth()->id())->pluck('property_id')->flip()->all()
            : [];

        foreach ($results['merged_results'] ?? [] as $item) {
            $lat = (float) ($item->latitude ?? 0);
            $lng = (float) ($item->longitude ?? 0);
            if (!$lat || !$lng) {
                $withoutLocation++;
                continue;
            }

            $price      = (float) ($item->price_per_night ?? 0);
            $original   = (float) ($item->original_price ?? 0);
            $reviews    = (int) ($item->total_reviews ?? 0);
            $score      = $reviews > 0 ? (float) ($item->rating_score ?? 0) : 0.0;
            $hasReviews = $reviews > 0 && $score > 0;
            $roomsLeft  = $item->available_rooms_for_dates ?? null;
            $locScore   = (float) ($item->location_score ?? 0);

            // Gallery for the card: the hotel's own photos only (no stock pictures), at most 10.
            $photos = collect(array_merge([$item->primary_image], is_array($item->images) ? $item->images : []))
                ->map(fn ($p) => is_array($p) ? ($p['url'] ?? $p['path'] ?? null) : $p) // gallery rows may be {url, category, title}
                ->filter(fn ($p) => is_string($p) && trim($p) !== '' && !\App\Services\Property\HotelPageData::isStockPhoto($p))
                ->unique()->take(10)
                ->map(fn ($p) => media_url($p, ''))->filter()->values()->all();

            $hotels[] = [
                'id'        => (int) $item->id,
                'name'      => (string) $item->name,
                'lat'       => $lat,
                'lng'       => $lng,
                'city'      => (string) ($item->city ?? ''),
                'stars'     => min(5, max(0, (int) ($item->star_rating ?? 0))),
                'price_raw' => $price,
                'price'     => $price > 0 ? \App\Services\CurrencyService::format($price) : null,
                'original'  => $original > $price && $price > 0 ? \App\Services\CurrencyService::format($original) : null,
                'score'     => $hasReviews ? number_format($score, 1) : null,
                'score_raw' => $hasReviews ? $score : 0,
                'label'     => $hasReviews ? \App\Services\Property\HotelPageData::scoreLabel($score) : null,
                'reviews'   => $reviews,
                'sold_out'  => $roomsLeft !== null && (int) $roomsLeft === 0,
                'image'     => media_url($item->primary_image, asset('images/placeholder-hotel.svg')),
                'images'    => $photos,
                'area'      => trim((string) ($item->area ?? '')),
                'type'      => $item->type ? $catalog->propertyTypeLabel($item->type) : '',
                'loc_score' => $locScore > 0 ? number_format($locScore, 1) : null,
                'free_cancel' => (bool) ($item->free_cancellation ?? false),
                'no_card'   => (bool) ($item->no_credit_card_required ?? false),
                'rooms_left' => $roomsLeft !== null && (int) $roomsLeft > 0 && (int) $roomsLeft <= 5 ? (int) $roomsLeft : null,
                'discount'  => $original > $price && $price > 0 ? (int) round((1 - $price / $original) * 100) : 0,
                'landmark'  => trim((string) ($item->nearest_landmark ?? '')),
                'snippet'   => trim((string) ($item->feature_snippet ?? '')),
                'saved'     => isset($savedIds[(int) $item->id]),
                'url'       => $item->slug
                    ? route('hotel.show', ['slug' => $item->slug] + $carry)
                    : route('hotels.show', ['id' => $item->id] + $carry),
            ];
        }

        return response()->json([
            'success'          => true,
            'total'            => (int) ($results['total_count'] ?? count($hotels)),
            'shown'            => count($hotels),
            'without_location' => $withoutLocation,
            'limit'            => self::MAP_LIMIT,
            'hotels'           => $hotels,
        ]);
    }

    /**
     * Show hotel/property search results page.
     * GET /search
     */
    public function index(SearchRequest $request): View|JsonResponse
    {
        // All params are validated + sanitized via SearchRequest
        $params = $request->toSearchParams();

        // Map view: every hotel matching the same filters (not only this page), as JSON.
        if ($request->boolean('map')) {
            return $this->mapResults($params);
        }

        // Delegate ALL work to the service — controller stays thin
        $searchResults = $this->searchService->searchHotels($params);

        // ─── Pb-Style Infinite Scroll AJAX Endpoint ───────────────────────
        if ($request->boolean('ajax_scroll') || $request->wantsJson() || $request->header('X-Infinite-Scroll') === 'true') {
            $merged = $searchResults['merged_results'] ?? [];
            $paginator = $searchResults['paginator'] ?? null;
            $hasMore = $paginator ? $paginator->hasMorePages() : false;
            $nextPage = $paginator ? ($paginator->currentPage() + 1) : null;

            $html = '';
            foreach ($merged as $item) {
                $html .= view('components.search.property-card', [
                    'item' => $item,
                    'isFirst' => false,
                ])->render();
            }

            return response()->json([
                'success'      => true,
                'html'         => $html,
                'has_more'     => $hasMore,
                'next_page'    => $nextPage,
                'current_page' => $paginator ? $paginator->currentPage() : 1,
                'total'        => $paginator ? $paginator->total() : count($merged),
            ]);
        }
        $availableCities = $this->searchService->getAvailableCities();
        $priceRange = $this->searchService->getPriceRange();
        $filterCounts = $this->searchService->getFilterCounts($params['destination']);

        // ─── Dynamic Popular Neighborhoods for the searched destination ────
        // Queries distinct address parts / nearest_landmark values from real
        // properties in the DB that match the destination.
        // Zero hardcoded strings — 100% database-driven.
        $popularAreas = $this->getPopularAreasForDestination($params['destination']);

        // Log search activity for analytics & trending destinations
        if (!empty($params['destination'])) {
            try {
                \App\Models\SearchLog::create([
                    'query' => mb_substr($params['destination'], 0, 255),
                    'resolved_city' => mb_substr($params['destination'], 0, 100),
                    'check_in' => $params['check_in'] ?? null,
                    'check_out' => $params['check_out'] ?? null,
                    'guests' => (int) ($params['guests'] ?? 2),
                    'rooms' => (int) request('rooms', 1),
                    'result_count' => count($searchResults['merged_results'] ?? []),
                    'user_id' => auth()->id(),
                    'ip' => request()->ip() ?? '127.0.0.1',
                    'session_id' => session()->getId() ?? 'anonymous',
                    'search_type' => $params['search_type'] ?? 'hotel',
                ]);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        // Top-tier Edge & Browser Caching for Guest Search & Destination Pages
        if (!headers_sent() && !auth()->check()) {
            header('Cache-Control: private, max-age=0, must-revalidate');
        }

        return view('pages.search-results', [
            // Search results data
            'searchResults' => $searchResults,
            // Current filter values (for UI state restoration)
            'destination' => $params['destination'],
            'searchType' => $params['search_type'],
            'checkIn' => $params['check_in'],
            'checkOut' => $params['check_out'],
            'guests' => $params['guests'],
            'minPrice' => $params['min_price'],
            'maxPrice' => $params['max_price'],
            'guestRating' => $params['guest_rating'],
            'starRating' => $params['star_rating'],
            'sortBy' => $params['sort_by'],
            'amenities' => $params['amenities'],
            'lat' => $params['lat'] ?? null,
            'lng' => $params['lng'] ?? null,
            // Filter sidebar data
            'availableCities' => $availableCities,
            'priceRange' => $priceRange,
            'filterCounts' => $filterCounts,
            // Dynamic neighborhood pills — from DB, not hardcoded
            'popularAreas' => $popularAreas,
        ]);
    }

    /**
     * Get distinct popular neighborhoods/landmarks for a destination
     * by querying real property data from the database.
     *
     * Strategy:
     *  1. Find distinct nearest_landmark values for properties in this city
     *  2. Also extract unique sub-areas from city field (e.g. "Kolatoli, Cox's Bazar" → "Kolatoli")
     *  3. Cache 10 min per destination to avoid repeated queries
     *
     * @return list<string>  Up to 6 area names, all from real DB data
     */
    private function getPopularAreasForDestination(string $destination): array
    {
        if (empty(trim($destination))) {
            return [];
        }

        $cacheKey = 'popular_areas:' . md5(strtolower(trim($destination)));

        return Cache::remember($cacheKey, 600, function () use ($destination): array {
            // 0. The area the listing itself states (Kolatoli, Gulshan ...), most-listed first.
            $areas = Property::active()
                ->where(function ($q) use ($destination) {
                    $q->where('city', 'LIKE', "%{$destination}%")
                        ->orWhere('area', 'LIKE', "%{$destination}%");
                })
                ->whereNotNull('area')
                ->where('area', '!=', '')
                ->selectRaw('area, COUNT(*) as n')
                ->groupBy('area')
                ->orderByDesc('n')
                ->limit(6)
                ->pluck('area')
                ->all();

            // 1. Distinct nearest_landmark values (most precise neighborhood labels)
            $landmarks = Property::active()
                ->where(function ($q) use ($destination) {
                    $q->where('city', 'LIKE', "%{$destination}%")
                        ->orWhere('address', 'LIKE', "%{$destination}%");
                })
                ->whereNotNull('nearest_landmark')
                ->where('nearest_landmark', '!=', '')
                ->distinct()
                ->limit(8)
                ->pluck('nearest_landmark')
                ->toArray();

            foreach ($landmarks as $lm) {
                // Strip distance annotations like "(150m)" or "1.2 km"
                $clean = trim(preg_replace('/\(.*?\)|\d+\.?\d*\s*(km|m)\b/i', '', $lm));
                if (strlen($clean) > 2 && !in_array($clean, $areas)) {
                    $areas[] = $clean;
                }
            }

            // 2. Distinct city sub-field (properties often store "Kolatoli, Cox's Bazar")
            if (count($areas) < 5) {
                $cities = Property::active()
                    ->where('city', 'LIKE', "%{$destination}%")
                    ->whereNotNull('city')
                    ->distinct()
                    ->limit(6)
                    ->pluck('city')
                    ->toArray();

                foreach ($cities as $c) {
                    // If city contains a comma, take the first part as the sub-area
                    $sub = str_contains($c, ',') ? trim(explode(',', $c)[0]) : trim($c);
                    if ($sub !== '' && !in_array($sub, $areas) && stripos($sub, $destination) === false) {
                        $areas[] = $sub;
                    }
                }
            }

            return array_slice(array_unique($areas), 0, 6);
        });
    }
}

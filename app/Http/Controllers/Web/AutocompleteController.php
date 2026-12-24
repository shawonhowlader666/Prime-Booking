<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Search\AutoCompleteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * AutocompleteController — Thin HTTP adapter over AutoCompleteService.
 *
 * Responsibilities:
 *  - Validate/sanitize input
 *  - Delegate ALL business logic to AutoCompleteService
 *  - Return consistent JSON response shape
 *  - Log search asynchronously (fire-and-forget via queue)
 *
 * Routes:
 *  GET /api/search/autocomplete?q=khulna&search_type=hotel
 *  POST /api/search/log-query   (selection logging)
 */
class AutocompleteController extends Controller
{
    public function __construct(
        private readonly AutoCompleteService $service
    ) {}

    /**
     * Main autocomplete endpoint.
     * Called on every debounced keystroke (180ms) from the search card.
     */
    public function search(Request $request): JsonResponse
    {
        $q          = trim((string) $request->input('q', ''));
        $searchType = $request->input('search_type', 'hotel');
        $limit      = min((int) $request->input('limit', 8), 20);

        if (strlen($q) < 1) {
            // Default payload: trending + BD grid + personalized (if logged in)
            $payload = $this->service->getDefaultPayload($searchType);
        } else {
            // Live typing: scored locations + properties + city insight
            $payload = $this->service->getSuggestions($q, $searchType, $limit);

            // Log asynchronously — zero latency impact
            $this->service->logSearch(
                query:       $q,
                resolvedCity: $payload['locations'][0]['city'] ?? null,
                params:      $request->only(['check_in', 'check_out', 'guests', 'rooms', 'search_type']),
                resultCount: count($payload['locations']) + count($payload['properties']),
            );
        }

        return response()->json([
            'success' => true,
            'data'    => $payload,
            // Backward-compat keys for the existing JS that reads data.locations / data.properties
            'locations'  => $payload['locations']  ?? [],
            'properties' => $payload['properties'] ?? [],
        ]);
    }

    /**
     * Log when user selects a destination (clicked on a suggestion pill).
     * Called via POST from JS — fire-and-forget from client side.
     */
    public function logSelection(Request $request): JsonResponse
    {
        $this->service->logSearch(
            query:        trim((string) $request->input('query', '')),
            resolvedCity: $request->input('city'),
            params:       $request->only(['check_in', 'check_out', 'guests', 'rooms', 'search_type']),
            resultCount:  (int) $request->input('result_count', 1),
        );

        return response()->json(['success' => true]);
    }

    /**
     * Complete Bangladesh Geo Locations API.
     * GET /api/geo/locations?q=sajek
     * Returns 100% of Bangladesh 64 Districts, 280+ Upazilas, and Tourist Hotspots.
     */
    public function geoLocations(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $limit = min((int) $request->input('limit', 20), 100);
        $geoService = app(\App\Services\Geo\BangladeshLocationService::class);
        $results = $geoService->search($q, $limit);

        return response()->json([
            'success' => true,
            'count'   => count($results),
            'data'    => $results,
        ]);
    }

    /** Every place of Bangladesh down to the village, for a box where people type an address. GET /api/geo/places?q=tahirpur */
    public function places(Request $request, \App\Services\Geo\BangladeshPlaceSearch $places): JsonResponse
    {
        $text   = is_string($request->query('q')) ? mb_scrub(mb_substr($request->query('q'), 0, 80)) : '';
        $labels = [
            'district' => __('District'), 'upazila' => __('Upazila'), 'union' => __('Union'), 'village' => __('Village'), 'ghat' => __('Ghat'),
            'island' => __('Island'), 'haor' => __('Haor / lake'), 'bazar' => __('Bazar'), 'spot' => __('Tourist spot'),
        ];

        // Nothing typed yet: places that have a trip now, then the popular ones.
        $side = $request->query('popular');
        if ($text === '' && in_array($side, ['to', 'from'], true)) {
            $rows = array_map(fn (array $p) => $p + ['label' => $labels[$p['kind']]], $places->popular($side));

            return response()->json(['data' => $this->withOpenTrips($rows, $side === 'to' ? 'destination' : 'from_place')])
                ->header('Cache-Control', 'private, max-age=300');
        }

        return response()->json(['data' => array_map(fn (array $p) => $p + ['label' => $labels[$p['kind']]], $places->search($text))])
            ->header('Cache-Control', 'private, max-age=3600');
    }

    /** @param list<array<string, string>> $rows */
    private function withOpenTrips(array $rows, string $column): array
    {
        if (! \App\Services\Trips\TripSettings::enabled()) {
            return $rows;
        }
        $key   = fn (string $name) => \App\Services\Geo\BangladeshPlaceSearch::key(explode(',', $name)[0]);
        $known = collect($rows)->keyBy(fn (array $row) => $key($row['name']));

        $trips = \App\Models\TripPost::open()->orderBy('departs_at')->limit(40)->pluck($column)->filter()->unique($key)->take(5)
            ->map(function (string $place) use ($known, $key) {
                [$name, $rest] = array_map('trim', explode(',', $place, 2)) + [1 => ''];

                return ['name' => $name, 'bn_name' => $known[$key($place)]['bn_name'] ?? '', 'kind' => 'trip', 'union' => '', 'upazila' => '', 'district' => $rest, 'division' => '', 'value' => $place, 'label' => __('Trip open')];
            });

        return $trips->concat($known->except($trips->pluck('value')->map($key)->all()))->take(8)->values()->all();
    }
}

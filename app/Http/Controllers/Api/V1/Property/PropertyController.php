<?php

namespace App\Http\Controllers\Api\V1\Property;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PropertyResource;
use App\Repositories\PropertyRepository;
use App\Traits\ApiResponse;
use App\Models\Property;
use Illuminate\Http\Request;

/**
 * API V1 Property Controller — 100% Resource-based responses
 * Public: index, show (with caching via repository)
 * Protected: store, update, destroy (vendor auth required)
 */
class PropertyController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PropertyRepository $repository
    ) {}

    // ─── Public: List Properties ──────────────────────────────────────────

    /** GET /api/v1/properties — Full search with filters + Redis cache */
    public function index(Request $request)
    {
        $params = $request->only([
            'destination','search_type','min_price','max_price',
            'star_rating','sort_by','amenities','page','per_page',
            // Legacy param support
            'city','type','q','stars','featured',
        ]);

        // Map legacy params to repository format
        if ($request->city && !isset($params['destination'])) {
            $params['destination'] = $request->city;
        }
        if ($request->type && !isset($params['search_type'])) {
            $params['search_type'] = $request->type;
        }
        if ($request->q && !isset($params['destination'])) {
            $params['destination'] = $request->q;
        }
        if ($request->stars && !isset($params['star_rating'])) {
            $params['star_rating'] = $request->stars;
        }
        if ($request->featured) {
            $params['featured'] = true;
        }

        $result     = $this->repository->search($params);
        $paginator  = $result['paginator'];
        $properties = PropertyResource::collection(collect($result['results']));

        return $this->success($paginator, 'Properties retrieved.', 200, [
            'data' => $properties,
        ]);
    }

    /** GET /api/v1/properties/{id} — Single property with rooms (Redis cached 15min) */
    public function show(int $id)
    {
        $property = $this->repository->findWithRooms($id);

        if (!$property) {
            return $this->notFound('Property not found.');
        }

        return $this->success(new PropertyResource($property));
    }

    /** GET /api/v1/properties/featured — Homepage featured list */
    public function featured()
    {
        $properties = $this->repository->getFeatured(8);
        return $this->success(PropertyResource::collection($properties), 'Featured properties.');
    }

    /** GET /api/v1/destinations — Grouped destinations for homepage */
    public function destinations()
    {
        $destinations = $this->repository->getDestinations(10);
        return $this->success($destinations, 'Popular destinations.');
    }

    /** GET /api/v1/properties/cities — Available cities for filter */
    public function cities()
    {
        return $this->success($this->repository->getAvailableCities(), 'Available cities.');
    }
}

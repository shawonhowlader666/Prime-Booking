<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * PropertyResource — Standard API representation of a Property.
 * 100% Null-safe for stdClass objects & Eloquent models.
 */
class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $res = $this->resource;

        $id            = is_array($res) ? ($res['id'] ?? null) : ($res->id ?? null);
        $name          = is_array($res) ? ($res['name'] ?? '') : ($res->name ?? '');
        $slug          = is_array($res) ? ($res['slug'] ?? '') : ($res->slug ?? '');
        $type          = is_array($res) ? ($res['type'] ?? 'hotel') : ($res->type ?? 'hotel');
        $city          = is_array($res) ? ($res['city'] ?? '') : ($res->city ?? '');
        $address       = is_array($res) ? ($res['address'] ?? '') : ($res->address ?? '');
        $starRating    = is_array($res) ? ($res['star_rating'] ?? 0) : ($res->star_rating ?? 0);
        $ratingScore   = is_array($res) ? ($res['rating_score'] ?? 0) : ($res->rating_score ?? 0);
        $totalReviews  = is_array($res) ? ($res['total_reviews'] ?? 0) : ($res->total_reviews ?? 0);
        $pricePerNight = is_array($res) ? ($res['price_per_night'] ?? 0) : ($res->price_per_night ?? 0);
        $originalPrice = is_array($res) ? ($res['original_price'] ?? null) : ($res->original_price ?? null);
        $primaryImage  = is_array($res) ? ($res['primary_image'] ?? null) : ($res->primary_image ?? null);
        $images        = is_array($res) ? ($res['images'] ?? []) : ($res->images ?? []);
        $amenities     = is_array($res) ? ($res['amenities'] ?? []) : ($res->amenities ?? []);
        $isFeatured    = is_array($res) ? ($res['is_featured'] ?? false) : ($res->is_featured ?? false);
        $isPreferred   = is_array($res) ? ($res['is_preferred'] ?? false) : ($res->is_preferred ?? false);
        $status        = is_array($res) ? ($res['status'] ?? 'active') : ($res->status ?? 'active');

        $discountPct = 0;
        if ($originalPrice > $pricePerNight && $originalPrice > 0) {
            $discountPct = round((($originalPrice - $pricePerNight) / $originalPrice) * 100);
        }

        $roomsData = [];
        if ($res instanceof \Illuminate\Database\Eloquent\Model && $res->relationLoaded('rooms')) {
            $roomsData = RoomResource::collection($res->rooms);
        }

        return [
            'id'              => $id,
            'name'            => $name,
            'slug'            => $slug,
            'type'            => $type,
            'city'            => $city,
            'address'         => $address,

            // Ratings
            'star_rating'     => (int) $starRating,
            'rating_score'    => (float) $ratingScore,
            'total_reviews'   => (int) $totalReviews,

            // Pricing
            'price_per_night' => (float) $pricePerNight,
            'original_price'  => $originalPrice ? (float) $originalPrice : null,
            'discount_pct'    => (int) $discountPct,
            'currency'        => 'BDT',

            // Media — Smart URL normalization (mobile-safe absolute URLs)
            'primary_image'   => $this->resolveImageUrl($primaryImage),
            'images'          => is_array($images) ? array_map([$this, 'resolveImageUrl'], array_values($images)) : [],


            // Features
            'amenities'       => is_array($amenities) ? array_values($amenities) : [],
            'is_featured'     => (bool) $isFeatured,
            'is_preferred'    => (bool) $isPreferred,
            'status'          => $status,
            'rejection_reason'=> is_array($res) ? ($res['rejection_reason'] ?? null) : ($res->rejection_reason ?? null),

            // Guest facts (check-in window, children, getting around, food, parking ...); null = not stated.
            'facts'           => $res instanceof \App\Models\Property ? \App\Http\Resources\PropertyResource::facts($res) : null,

            // Rooms (safe loaded)
            'rooms'           => $roomsData,

            // Computed
            'stars_display'   => str_repeat('★', max(0, (int) $starRating)),
            'booking_url'     => url("/book/{$id}"),
        ];
    }

    /**
     * Normalize any image path to a fully-qualified absolute URL.
     * Mobile apps need absolute URLs — they can't resolve relative paths.
     *
     * Rules:
     *  - Already http/https → return as-is
     *  - Relative path (e.g. "properties/img.jpg") → asset('storage/...')
     *  - Empty/null → return the site placeholder image
     */
    private function resolveImageUrl(mixed $path): string
    {
        if (is_array($path)) {
            $path = $path['url'] ?? $path['path'] ?? null;
        }
        $path = is_string($path) ? trim($path) : null;

        // Our own neutral placeholder, never a stock photo of some other hotel.
        $fallback = asset('images/placeholder-hotel.svg');

        if (empty($path)) {
            return $fallback;
        }

        // Already absolute
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Relative → storage URL
        return media_url($path);
    }
}

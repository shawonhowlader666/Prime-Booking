<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                      => $this->id,
            'name'                    => $this->name,
            'slug'                    => $this->slug,
            'type'                    => $this->type,
            'city'                    => $this->city,
            'star_rating'             => $this->star_rating,
            'rating_score'            => (float)$this->rating_score,
            'sub_scores'              => $this->sub_scores,
            'total_reviews'           => $this->total_reviews,
            'address'                 => $this->address,
            'description'             => $this->description,
            'price_per_night'         => (float)$this->price_per_night,
            'original_price'          => (float)$this->original_price,
            'primary_image'           => $this->primary_image,
            'video_url'               => $this->video_url,
            'images'                  => (array)($this->images ?? []),
            'amenities'               => (array)($this->amenities ?? []),
            'is_featured'             => (bool)$this->is_featured,
            'free_cancellation'       => (bool)$this->free_cancellation,
            'no_credit_card_required' => (bool)$this->no_credit_card_required,
            'latitude'                => $this->latitude,
            'longitude'               => $this->longitude,
            'nearest_landmark'        => $this->nearest_landmark,
            'nearby_landmarks'        => $this->nearby_landmarks_list,
            // Facts the listing states; null = not stated (never filled in for it).
            ...self::facts($this->resource),
            'rooms'                   => RoomResource::collection($this->whenLoaded('rooms')),
        ];
    }

    /**
     * The guest facts of a listing (check-in window, building, house rules, children and extra beds,
     * getting around, food, parking, internet). Shared by the web and v1 API resources.
     * A fact the listing has not stated is null; nothing is filled in for it.
     *
     * @return array<string, mixed>
     */
    public static function facts(\App\Models\Property $p): array
    {
        return [
            'checkin_time'            => $p->checkin_time,
            'checkin_until'           => $p->checkin_until,
            'checkout_from'           => $p->checkout_from,
            'checkout_time'           => $p->checkout_time,
            'total_floors'            => $p->total_floors,
            'total_rooms_count'       => $p->total_rooms_count,
            'year_built'              => $p->year_built,
            'year_renovated'          => $p->year_renovated,
            'room_voltage'            => $p->room_voltage,
            'area'                    => $p->area,
            'couple_policy'           => $p->couple_policy,
            'id_required'             => $p->id_required,
            'vat_percent'             => $p->vat_percent !== null ? (float) $p->vat_percent : null,
            'service_charge_percent'  => $p->service_charge_percent !== null ? (float) $p->service_charge_percent : null,
            'accessibility'           => $p->accessibility ?? [],
            'languages_spoken'        => (array)($p->languages_spoken ?? []),
            'pets_policy'             => $p->pets_policy,
            'smoking_policy'          => $p->smoking_policy,
            'payment_methods'         => (array)($p->payment_methods ?? []),
            'deposit_policy'          => $p->deposit_policy,
            'is_preferred'            => (bool)$p->is_preferred,
            'age_policy'              => [
                'children_allowed' => $p->children_allowed,
                'infants_allowed'  => $p->infants_allowed,
                'min_guest_age'    => $p->min_guest_age,
                'infant_age_until' => $p->infant_age_until,
                'child_age_until'  => $p->child_age_until,
                'child_prices'     => $p->child_price_list,
                'extra_bed_price'  => $p->extra_bed_price !== null ? (float)$p->extra_bed_price : null,
                'baby_cot_price'   => $p->baby_cot_price !== null ? (float)$p->baby_cot_price : null,
            ],
            'getting_around'          => [
                'city_center_distance_km' => $p->city_center_distance_km !== null ? (float)$p->city_center_distance_km : null,
                'nearest_airport'         => $p->nearest_airport,
                'airport_distance_km'     => $p->airport_distance_km !== null ? (float)$p->airport_distance_km : null,
                'airport_travel_minutes'  => $p->airport_travel_minutes,
                'airport_transfer'        => $p->airport_transfer,
                'airport_transfer_fee'    => $p->airport_transfer_fee !== null ? (float)$p->airport_transfer_fee : null,
            ],
            'services'                => [
                'breakfast'         => $p->breakfast,
                'breakfast_charge'  => $p->breakfast_charge !== null ? (float)$p->breakfast_charge : null,
                'breakfast_types'   => (array)($p->breakfast_types ?? []),
                'breakfast_from'    => $p->breakfast_from,
                'breakfast_until'   => $p->breakfast_until,
                'restaurants_count' => $p->restaurants_count,
                'bars_count'        => $p->bars_count,
                'parking'           => $p->parking,
                'parking_location'  => $p->parking_location,
                'parking_fee'       => $p->parking_fee !== null ? (float)$p->parking_fee : null,
                'internet'          => $p->internet,
            ],
        ];
    }
}

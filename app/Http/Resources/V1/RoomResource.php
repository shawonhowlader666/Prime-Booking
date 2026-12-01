<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'bed_type'            => $this->bed_type,
            'max_adults'          => (int)  $this->max_adults,
            'max_children'        => (int)  ($this->max_children ?? 0),
            'room_size_sqm'       => $this->room_size_sqm !== null ? (float) $this->room_size_sqm : null,
            'price_per_night'     => (float) $this->price_per_night,
            'total_rooms'         => (int)  ($this->total_rooms ?? 1),
            'breakfast_included'  => (bool) ($this->breakfast_included ?? false),
            'free_cancellation'   => (bool) ($this->free_cancellation ?? false),
            'facilities'          => $this->facilities ?? [],
            'view_type'           => $this->view_type,
            'bathroom_count'      => $this->bathroom_count,
            'smoking_policy'      => $this->smoking_policy,
            'max_extra_beds'      => $this->max_extra_beds,
            'max_baby_cots'       => $this->max_baby_cots,
            'description'        => $this->description,
            'rate_plans'         => $this->whenLoaded('activeRatePlans', fn () => $this->activeRatePlans->map(fn ($p) => [
                'id'              => $p->id,
                'name'            => $p->name,
                'meal_plan'       => $p->meal_plan,
                'refundable'      => (bool) $p->refundable,
                'price_per_night' => $p->nightlyPrice((float) $this->price_per_night),
                'cancellation_policy' => $p->cancellation_policy,
            ])->values()),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An extra offer of one room type, next to the room's own ("standard") rate:
 * "Breakfast included", "Non-refundable saver", "Half board" ...
 *
 * A plan stores no price of its own. It is an adjustment on the room's nightly rate,
 * so the availability calendar, weekend and date prices keep driving every offer and
 * a hotel never has to maintain two calendars for one room.
 */
class RoomRatePlan extends Model
{
    public const MEAL_PLANS = [
        'room_only'  => 'Room only',
        'breakfast'  => 'Breakfast included',
        'half_board' => 'Breakfast and dinner included',
        'full_board' => 'All meals included',
    ];

    public const ADJUSTMENT_TYPES = [
        'fixed'   => '৳ per room per night',
        'percent' => '% of the room price',
    ];

    public const MAX_PER_ROOM = 6;

    protected $fillable = [
        'room_id', 'name', 'meal_plan', 'inclusions', 'refundable', 'cancellation_policy',
        'adjustment_type', 'adjustment', 'status', 'sort_order',
    ];

    protected $casts = [
        'refundable' => 'boolean',
        'inclusions' => 'array',
        'adjustment' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function includesBreakfast(): bool
    {
        return $this->meal_plan !== null && $this->meal_plan !== 'room_only';
    }

    public function mealLabel(): string
    {
        return self::MEAL_PLANS[$this->meal_plan] ?? self::MEAL_PLANS['room_only'];
    }

    /**
     * This plan's price for a stay whose room-rate total is $roomTotal over $roomNights
     * (nights x rooms). Never below ৳1 per room-night.
     */
    public function applyTo(float $roomTotal, int $roomNights): float
    {
        $roomNights = max(1, $roomNights);
        $adjusted = $this->adjustment_type === 'percent'
            ? $roomTotal * (1 + (float) $this->adjustment / 100)
            : $roomTotal + (float) $this->adjustment * $roomNights;

        return round(max($roomNights, $adjusted), 2);
    }

    /** The plan's nightly price on a room priced $nightly (for room cards). */
    public function nightlyPrice(float $nightly): float
    {
        return $this->applyTo($nightly, 1);
    }
}

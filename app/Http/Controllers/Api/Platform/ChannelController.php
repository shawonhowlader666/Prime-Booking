<?php

namespace App\Http\Controllers\Api\Platform;

use App\Exceptions\NoRoomAvailable;
use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Services\PrimeBooking\AvailabilitySync;
use App\Services\PrimeBooking\OtaBookingService;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rooms and bookings exchanged with Prime Booking. */
class ChannelController extends Controller
{
    public function __construct(
        private readonly OtaBookingService $bookings,
        private readonly TenantContext $tenant,
    ) {}

    public function availability(Hotel $hotel, AvailabilitySync $sync): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->tenant->runFor($hotel, fn () => $sync->payload($hotel))]);
    }

    public function hold(Request $request, Hotel $hotel): JsonResponse
    {
        $data = $request->validate([
            'token' => 'required|string|max:64',
            'room_id' => 'required|integer',
            'check_in' => 'required|date_format:Y-m-d',
            'check_out' => 'required|date_format:Y-m-d|after:check_in',
            'units' => 'required|integer|min:1|max:50',
        ]);

        try {
            $hold = $this->tenant->runFor($hotel, fn () => $this->bookings->hold($hotel, $data));
        } catch (NoRoomAvailable $e) {
            // A room type without rooms was not set up here yet: Prime Booking then sells by its own number.
            $isSetUp = $this->tenant->runFor($hotel, fn () => RoomType::where('hotel_id', $hotel->id)->where('prime_booking_room_id', $data['room_id'])
                ->whereHas('rooms', fn ($q) => $q->where('is_active', true))->exists());

            return response()->json(['success' => false, 'reason' => $isSetUp ? 'sold_out' : 'not_set_up', 'message' => $e->getMessage()], 409);
        }

        return response()->json(['success' => true, 'expires_at' => $hold->expires_at->toIso8601String()], 201);
    }

    public function releaseHold(Hotel $hotel, string $token): JsonResponse
    {
        $this->bookings->releaseHold($hotel, $token);

        return response()->json(['success' => true]);
    }

    public function booking(Request $request, Hotel $hotel, string $reference): JsonResponse
    {
        abort_if(strlen($reference) > 60, 404);

        $data = $request->validate([
            'version' => 'required|integer|min:1',
            'status' => 'required|in:confirmed,cancelled,no_show',
            'room_id' => 'required|integer',
            'units' => 'required|integer|min:1|max:50',
            'check_in' => 'required|date_format:Y-m-d',
            'check_out' => 'required|date_format:Y-m-d|after:check_in',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'guest' => 'required|array',
            'guest.name' => 'required|string|max:255',
            'guest.email' => 'nullable|string|max:255',
            'guest.phone' => 'nullable|string|max:30',
            'total' => 'required|numeric|min:0',
            'paid' => 'required|numeric|min:0',
            'fee' => 'nullable|numeric|min:0',
            'special_requests' => 'nullable|string|max:5000',
            'hold_token' => 'nullable|string|max:64',
        ]);

        $outcome = $this->tenant->runFor($hotel, fn () => $this->bookings->apply($hotel, $reference, $data));

        return response()->json([
            'success' => true,
            'result' => $outcome['result'],
            'reservations' => $outcome['reservations']->map(fn (Reservation $r) => [
                'code' => $r->reservation_code,
                'unit' => $r->ota_unit,
                'status' => $r->status,
                'room_number' => $r->room?->room_number,
                'overbooked' => $r->is_overbooked,
            ]),
        ]);
    }
}

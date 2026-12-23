<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\FolioBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosBillingController extends Controller
{
    public function __construct(private readonly FolioBillingService $billing) {}

    /**
     * Post a direct Point-of-Sale (POS) outlet charge to an in-house guest room folio.
     */
    public function chargeRoom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_number' => 'nullable|string',
            'reservation_code' => 'nullable|string',
            'outlet' => 'required|string|max:100', // e.g. "Restaurant", "Spa", "Lounge", "Laundry"
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'tax_amount' => 'nullable|numeric|min:0',
            'service_charge' => 'nullable|numeric|min:0',
            'pos_reference' => 'nullable|string|max:100',
        ]);

        $hotelId = $this->hotelId();

        // Locate active reservation
        $reservationQuery = Reservation::with(['guest', 'room', 'folio'])
            ->where('hotel_id', $hotelId)
            ->where('status', 'CHECKED_IN');

        if (!empty($validated['reservation_code'])) {
            $reservationQuery->where('reservation_code', $validated['reservation_code']);
        } elseif (!empty($validated['room_number'])) {
            $room = Room::where('hotel_id', $hotelId)
                ->where('room_number', $validated['room_number'])
                ->first();

            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => "Room {$validated['room_number']} does not exist in this property.",
                ], 404);
            }

            $reservationQuery->where('room_id', $room->id);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Either room_number or reservation_code must be provided.',
            ], 422);
        }

        $reservation = $reservationQuery->latest('id')->first();

        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => 'No active in-house guest found for the specified room or reservation code.',
            ], 404);
        }

        $total = round((float) $validated['amount'] + (float) ($validated['tax_amount'] ?? 0) + (float) ($validated['service_charge'] ?? 0), 2);
        $folio = $this->billing->openFolio($reservation);
        $reference = $validated['pos_reference'] ?? null;

        $item = $this->billing->addItem($folio, [
            'item_type' => 'POS_OUTLET_CHARGE',
            'description' => "[{$validated['outlet']}] {$validated['description']}".($reference ? " (#{$reference})" : ''),
            'unit_price' => $total,
        ], $request->user());

        $result = [
            'folio_item_id' => $item->id,
            'total_charged' => $total,
            'new_folio_balance' => $folio->fresh()->balance,
            'folio_number' => $folio->folio_number,
        ];

        return response()->json([
            'success' => true,
            'message' => "Successfully charged ৳" . number_format($result['total_charged'], 2) . " to Room {$reservation->room?->room_number}",
            'data' => [
                'receipt_id' => 'POS-' . $result['folio_item_id'],
                'guest_name' => $reservation->guest ? ($reservation->guest->first_name . ' ' . $reservation->guest->last_name) : null,
                'room_number' => $reservation->room?->room_number,
                'reservation_code' => $reservation->reservation_code,
                'outlet' => $validated['outlet'],
                'description' => $validated['description'],
                'amount_charged' => $result['total_charged'],
                'current_folio_balance' => $result['new_folio_balance'],
                'timestamp' => now()->toIso8601String(),
            ],
        ], 200);
    }
}

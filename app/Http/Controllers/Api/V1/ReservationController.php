<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\FrontDeskService;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        protected ReservationService $reservationService,
        protected FrontDeskService $desk
    ) {}

    public function index(Request $request): JsonResponse
    {
        $hotelId = $this->hotelId();

        $query = Reservation::with(['guest', 'room', 'roomType', 'folio'])
            ->where('hotel_id', $hotelId);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reservation_code', 'like', "%{$search}%")
                  ->orWhereHas('guest', function ($g) use ($search) {
                      $g->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $reservations = $query->latest()->paginate(min(100, max(1, $request->integer('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $reservations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id' => 'nullable|tenant_exists:rooms',
            'room_type_id' => 'required|tenant_exists:room_types',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'guest_first_name' => 'required|string|max:100',
            'guest_last_name' => 'nullable|string|max:100',
            'guest_email' => 'nullable|email',
            'guest_phone' => 'nullable|string|max:30',
            'guest_id_number' => 'nullable|string|max:50',
            'guest_id_type' => 'nullable|string|in:NID,PASSPORT,DRIVING_LICENSE',
            'adults' => 'integer|min:1',
            'children' => 'integer|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'special_requests' => 'nullable|string',
            'source' => 'nullable|string|in:DIRECT_WALKIN,PHONE,CORPORATE,AGENT',
            'idempotency_key' => 'nullable|string|max:64',
        ]);

        $data['hotel_id'] = $this->hotelId();

        $reservation = $this->reservationService->createReservation($data, $request->user());

        return response()->json([
            'success' => true,
            'status_code' => 201,
            'message' => 'Reservation created successfully',
            'data' => $reservation,
        ], 201);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $hotelId = $this->hotelId();

        $reservation = Reservation::with(['guest', 'room', 'roomType', 'folio.items', 'folio.payments'])
            ->where('hotel_id', $hotelId)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $reservation,
        ]);
    }

    public function checkIn(int $id, Request $request): JsonResponse
    {
        $hotelId = $this->hotelId();

        $reservation = Reservation::where('hotel_id', $hotelId)->where('id', $id)->firstOrFail();
        $reservation = $this->reservationService->checkIn($reservation, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Guest checked in successfully',
            'data' => $reservation,
        ]);
    }

    public function checkOut(int $id, Request $request): JsonResponse
    {
        $hotelId = $this->hotelId();

        $reservation = Reservation::where('hotel_id', $hotelId)->where('id', $id)->firstOrFail();
        $reservation = $this->reservationService->checkOut($reservation, $request->user(), $request->boolean('allow_due') && $request->user()->can('reports.view'));

        return response()->json([
            'success' => true,
            'message' => 'Guest checked out successfully',
            'data' => $reservation,
        ]);
    }

    public function assignRoom(int $id, Request $request): JsonResponse
    {
        $data = $request->validate(['room_id' => 'required|tenant_exists:rooms']);

        return $this->changed($this->reservationService->assignRoom($this->find($id), (int) $data['room_id'], $request->user()));
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $data = $request->validate([
            'check_in_date' => 'sometimes|date',
            'check_out_date' => 'sometimes|date',
            'room_type_id' => 'sometimes|tenant_exists:room_types',
            'adults' => 'sometimes|integer|min:1',
            'children' => 'sometimes|integer|min:0',
            'total_amount' => 'sometimes|numeric|min:0',
            'special_requests' => 'nullable|string|max:2000',
        ]);

        return $this->changed($this->reservationService->changeStay($this->ownBooking($id), $data, $request->user()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:255', 'fee' => 'nullable|numeric|min:0']);

        return $this->changed($this->reservationService->cancel($this->ownBooking($id), $data['reason'], (float) ($data['fee'] ?? 0), $request->user()));
    }

    public function noShow(int $id, Request $request): JsonResponse
    {
        $data = $request->validate(['fee' => 'nullable|numeric|min:0']);

        return $this->changed($this->reservationService->markNoShow($this->find($id), (float) ($data['fee'] ?? 0), $request->user()));
    }

    /** Room by night board. */
    public function matrix(Request $request): JsonResponse
    {
        $data = $request->validate(['start_date' => 'nullable|date', 'days' => 'nullable|integer|min:1|max:60', 'room_type_id' => 'nullable|tenant_exists:room_types']);
        $board = $this->desk->board($this->hotelId(), $data['start_date'] ?? null, (int) ($data['days'] ?? 14), isset($data['room_type_id']) ? (int) $data['room_type_id'] : null);
        $slot = fn (array $s) => [
            'reservation_id' => $s['booking']->id,
            'reservation_code' => $s['booking']->reservation_code,
            'guest_name' => $s['booking']->guest?->full_name,
            'is_check_in' => $s['first'],
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'dates' => $board['dates'],
                'total_rooms' => $board['total_rooms'],
                'occupied_by_night' => $board['daily'],
                'unassigned' => $board['unassigned']->pluck('reservation_code'),
                'matrix' => array_map(fn (array $row) => [
                    'room_id' => $row['room']->id,
                    'room_number' => $row['room']->room_number,
                    'room_type' => $row['room']->roomType?->name,
                    'status' => $row['room']->status,
                    'days' => collect($board['dates'])->mapWithKeys(fn (string $date) => [$date => isset($row['nights'][$date])
                        ? ['status' => $row['nights'][$date]['booking']->status] + $slot($row['nights'][$date])
                        : ['status' => in_array($row['room']->status, \App\Services\AvailabilityService::NOT_SELLABLE, true) ? $row['room']->status : 'AVAILABLE']])->all(),
                ], $board['rows']),
            ],
        ]);
    }

    private function find(int $id): Reservation
    {
        return Reservation::findOrFail($id);
    }

    private function ownBooking(int $id): Reservation
    {
        $reservation = $this->find($id);
        if ($reservation->ota_reference) {
            throw new \App\Exceptions\ActionNotAllowed('This booking was made on Prime Booking. Change or cancel it there.');
        }

        return $reservation;
    }

    private function changed(Reservation $reservation): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $reservation]);
    }
}

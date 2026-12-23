<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\FolioBillingService;
use App\Services\FrontDeskService;
use App\Services\PricingService;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public const CHARGES = [
        'FOOD_BEVERAGE' => 'Food & drinks', 'LAUNDRY' => 'Laundry', 'MINIBAR' => 'Minibar', 'EXTRA_BED' => 'Extra bed',
        'OTHER' => 'Other', 'DISCOUNT' => 'Discount',
    ];

    public const PAYMENTS = ['CASH' => 'Cash', 'BKASH' => 'bKash', 'NAGAD' => 'Nagad', 'CARD_POS' => 'Card', 'BANK_TRANSFER' => 'Bank transfer'];

    public const SOURCES = ['DIRECT_WALKIN' => 'Walk-in', 'PHONE' => 'Phone', 'CORPORATE' => 'Company', 'AGENT' => 'Agent', 'PRIME_BOOKING_OTA' => 'Prime Booking'];

    public function __construct(
        private readonly ReservationService $reservations,
        private readonly FolioBillingService $billing,
        private readonly AvailabilityService $availability,
        private readonly PricingService $pricing,
        private readonly FrontDeskService $desk,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:CONFIRMED,CHECKED_IN,CHECKED_OUT,CANCELLED,NO_SHOW',
            'source' => ['nullable', Rule::in(array_keys(self::SOURCES))],
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);
        $like = '%'.($filters['search'] ?? '').'%';

        return view('pages.reservations', [
            'filters' => $filters,
            'reservations' => Reservation::with(['guest', 'room', 'roomType'])
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($filters['source'] ?? null, fn ($q, $v) => $q->where('source', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('check_in_date', '>=', $v))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('check_in_date', '<=', $v))
                ->when($filters['search'] ?? null, fn ($q) => $q->where(fn ($any) => $any
                    ->where('reservation_code', 'like', $like)->orWhere('ota_reference', 'like', $like)
                    ->orWhereHas('guest', fn ($g) => $g->where(fn ($n) => $n->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)->orWhere('phone', 'like', $like)))))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function desk(): View
    {
        $with = ['guest', 'room', 'roomType', 'folio'];

        return view('pages.checkin-out', [
            'arrivals' => $this->desk->arrivals($this->hotelId())->with($with)->orderBy('check_in_date')->get(),
            'departures' => $this->desk->departures($this->hotelId())->with($with)->orderBy('check_out_date')->get(),
            'inHouse' => Reservation::with($with)->where('status', 'CHECKED_IN')->where('check_out_date', '>', today()->toDateString())
                ->orderBy('check_out_date')->get(),
        ]);
    }

    public function board(Request $request): View
    {
        $data = $request->validate(['start_date' => 'nullable|date', 'days' => 'nullable|integer|min:7|max:31', 'room_type_id' => 'nullable|tenant_exists:room_types']);
        $days = (int) ($data['days'] ?? 14);

        return view('pages.matrix', [
            'board' => $this->desk->board($this->hotelId(), $data['start_date'] ?? null, $days, isset($data['room_type_id']) ? (int) $data['room_type_id'] : null),
            'days' => $days,
            'roomTypes' => RoomType::orderBy('name')->get(),
            'roomTypeId' => $data['room_type_id'] ?? null,
        ]);
    }

    public function create(Request $request): View
    {
        return view('pages.reservation-create', [
            'roomTypes' => RoomType::where('is_active', true)->orderBy('name')->get(),
            'agents' => Commission::where('is_active', true)->orderBy('agent_name')->get(),
            'key' => (string) Str::uuid(),
            'preset' => $request->only(['room_type_id', 'room_id', 'check_in_date', 'check_out_date']),
        ]);
    }

    /** Price and free rooms for the dates being typed in. */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_type_id' => 'required|tenant_exists:room_types',
            'check_in_date' => 'required|date_format:Y-m-d',
            'check_out_date' => 'required|date_format:Y-m-d|after:check_in_date',
            'promo_code' => 'nullable|string|max:50',
            'rooms_count' => 'nullable|integer|min:1|max:30',
        ]);
        $type = RoomType::findOrFail($data['room_type_id']);
        $quote = $this->pricing->calculateStayPrice($this->hotel(), $type, $data['check_in_date'], $data['check_out_date'], (int) ($data['rooms_count'] ?? 1));
        $discount = filled($data['promo_code'] ?? null)
            ? $this->pricing->promoDiscount($this->hotelId(), $data['promo_code'], $type->id, $quote['grand_total']) : 0;

        return response()->json([
            ...$quote,
            'discount' => $discount,
            'payable' => round($quote['grand_total'] - $discount, 2),
            'free' => max(0, min($this->availability->freeByNight($type, $data['check_in_date'], $data['check_out_date']))),
            'rooms' => $this->availability->freeRooms($type, $data['check_in_date'], $data['check_out_date'])
                ->map(fn ($room) => ['id' => $room->id, 'number' => $room->room_number, 'status' => $room->status])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => 'required|uuid',
            'room_type_id' => 'required|tenant_exists:room_types',
            'room_id' => 'nullable|tenant_exists:rooms',
            'check_in_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'check_out_date' => 'required|date_format:Y-m-d|after:check_in_date',
            'guest_id' => 'nullable|tenant_exists:guests',
            'guest_first_name' => 'required_without:guest_id|nullable|string|max:100',
            'guest_last_name' => 'nullable|string|max:100',
            'guest_email' => 'nullable|email|max:255',
            'guest_phone' => 'required_without:guest_id|nullable|string|max:30',
            'guest_id_type' => 'nullable|in:NID,PASSPORT,DRIVING_LICENSE',
            'guest_id_number' => 'nullable|string|max:50',
            'guest_address' => 'nullable|string|max:500',
            'adults' => 'required|integer|min:1|max:20',
            'children' => 'nullable|integer|min:0|max:20',
            'source' => ['required', Rule::in(array_diff(array_keys(self::SOURCES), ['PRIME_BOOKING_OTA']))],
            'agent_id' => 'nullable|tenant_exists:commissions',
            'promo_code' => 'nullable|string|max:50',
            'total_amount' => 'nullable|numeric|min:0|max:99999999',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => ['nullable', Rule::in(array_keys(self::PAYMENTS))],
            'payment_reference' => 'nullable|string|max:100',
            'special_requests' => 'nullable|string|max:2000',
            'check_in_now' => 'nullable|boolean',
            'rooms_count' => 'nullable|integer|min:1|max:30',
        ], ['guest_first_name.required_without' => 'Enter the guest name.', 'guest_phone.required_without' => 'Enter the guest phone number.']);

        $type = RoomType::findOrFail($data['room_type_id']);
        $rooms = (int) ($data['rooms_count'] ?? 1);
        $price = $data['total_amount'] ?? $this->pricing->calculateStayPrice($this->hotel(), $type, $data['check_in_date'], $data['check_out_date'], $rooms)['grand_total'];
        $discount = filled($data['promo_code'] ?? null) ? $this->pricing->promoDiscount($this->hotelId(), $data['promo_code'], $type->id, (float) $price) : 0;

        $reservation = DB::transaction(function () use ($request, $data, $price, $discount, $rooms) {
            $booking = [
                ...$data,
                'hotel_id' => $this->hotelId(),
                'total_amount' => round((float) $price - $discount, 2),
                'discount_amount' => $discount,
            ];
            $made = $rooms > 1
                ? $this->reservations->createGroup($booking, $rooms, $request->user())
                : collect([$this->reservations->createReservation($booking, $request->user())]);

            if ($request->boolean('check_in_now')) {
                $made = $made->map(fn (Reservation $r) => $r->status === 'CONFIRMED' ? $this->reservations->checkIn($r, $request->user()) : $r);
            }

            return $made->first();
        });

        return redirect()->route('reservations.show', $reservation)->with('success', __('Booking :reservation_code saved.', ['reservation_code' => $reservation->reservation_code]));
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load(['guest', 'room', 'roomType', 'agent', 'folio.items.postedBy', 'folio.payments.processedBy']);
        $rooms = in_array($reservation->status, Reservation::HOLDS_ROOM, true)
            ? RoomType::where('is_active', true)->get()->flatMap(fn (RoomType $type) => $this->availability->freeRooms(
                $type, max(today()->toDateString(), $reservation->check_in_date->toDateString()), $reservation->check_out_date->toDateString(), $reservation->id,
            )->each->setRelation('roomType', $type)) : collect();

        return view('pages.reservation-show', [
            'reservation' => $reservation,
            'group' => $reservation->group_code ? Reservation::with('room')->where('group_code', $reservation->group_code)->orderBy('id')->get() : collect(),
            'refundable' => $reservation->folio ? $this->billing->refundable($reservation->folio) : 0.0,
            'rooms' => $rooms->sortBy(fn ($room) => [$room->room_type_id !== $reservation->room_type_id, $room->room_number])->values(),
            'roomTypes' => RoomType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ownBookingOnly($reservation);
        $data = $request->validate([
            'check_in_date' => 'required|date_format:Y-m-d',
            'check_out_date' => 'required|date_format:Y-m-d|after:check_in_date',
            'room_type_id' => 'required|tenant_exists:room_types',
            'adults' => 'required|integer|min:1|max:20',
            'children' => 'nullable|integer|min:0|max:20',
            'total_amount' => 'nullable|numeric|min:0|max:99999999',
            'special_requests' => 'nullable|string|max:2000',
        ]);
        $this->reservations->changeStay($reservation, $data, $request->user());

        return back()->with('success', 'Booking changed.');
    }

    public function assignRoom(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate(['room_id' => 'required|tenant_exists:rooms']);
        $reservation = $this->reservations->assignRoom($reservation, (int) $data['room_id'], $request->user());

        return back()->with('success', __('Room :room_number given.', ['room_number' => $reservation->room->room_number]));
    }

    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        $reservation = $this->reservations->checkIn($reservation, $request->user());

        return back()->with('success', __(':full_name checked in to room :room_number.', ['full_name' => $reservation->guest->full_name, 'room_number' => $reservation->room->room_number]));
    }

    public function checkOut(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->reservations->checkOut($reservation, $request->user(), $request->boolean('allow_due') && $request->user()->can('reports.view'));

        return back()->with('success', 'Guest checked out. The room is now on the cleaning list.');
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ownBookingOnly($reservation);
        $data = $request->validate(['reason' => 'required|string|max:255', 'fee' => 'nullable|numeric|min:0']);
        $this->reservations->cancel($reservation, $data['reason'], (float) ($data['fee'] ?? 0), $request->user());

        return back()->with('success', 'Booking cancelled.');
    }

    public function noShow(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate(['fee' => 'nullable|numeric|min:0']);
        $this->reservations->markNoShow($reservation, (float) ($data['fee'] ?? 0), $request->user());

        return back()->with('success', 'Marked as no-show.');
    }

    public function charge(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'item_type' => ['required', Rule::in(array_keys(self::CHARGES))],
            'description' => 'required|string|max:255',
            'unit_price' => 'required|numeric|min:0.01|max:9999999',
            'quantity' => 'required|integer|min:1|max:1000',
        ]);
        $this->billing->addItem($this->billing->openFolio($reservation), $data, $request->user());

        return back()->with('success', 'Added to the bill.');
    }

    public function pay(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(self::PAYMENTS))],
            'amount' => 'required|numeric|min:0.01',
            'transaction_reference' => 'nullable|string|max:100',
            'idempotency_key' => 'required|uuid',
        ]);
        $this->billing->recordPayment($this->billing->openFolio($reservation), $data, $request->user());

        return back()->with('success', 'Payment saved.');
    }

    public function refund(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(self::PAYMENTS))],
            'amount' => 'required|numeric|min:0.01',
            'transaction_reference' => 'nullable|string|max:100',
            'idempotency_key' => 'required|uuid',
        ]);
        $this->billing->refund($this->billing->openFolio($reservation), $data, $request->user());

        return back()->with('success', 'Refund saved.');
    }

    /** Dates and cancellation of an online booking are changed on Prime Booking, which holds the money. */
    private function ownBookingOnly(Reservation $reservation): void
    {
        if ($reservation->ota_reference) {
            throw new \App\Exceptions\ActionNotAllowed('This booking was made on Prime Booking. Change or cancel it there; it updates here by itself.');
        }
    }
}

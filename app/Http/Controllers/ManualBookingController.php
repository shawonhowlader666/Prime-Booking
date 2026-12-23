<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Room;
use App\Services\Booking\BookingPriceCalculator;
use App\Services\Booking\ManualBookingService;
use Illuminate\Http\Request;

/**
 * Staff-entered reservations (front desk / phone), shared by the admin and vendor panels.
 * A vendor reaches only their own properties; an administrator reaches every property.
 */
class ManualBookingController extends Controller
{
    public function __construct(private readonly ManualBookingService $bookings)
    {
    }

    public function create(Request $request)
    {
        $panel      = $this->panel($request);
        $properties = $this->properties($panel)->orderBy('name')->get(['id', 'name', 'city']);
        $property   = $request->filled('property_id') ? $properties->firstWhere('id', (int) $request->property_id) : null;

        if (! $property && $properties->count() === 1) {
            $property = $properties->first();
        }

        $rooms = $property
            ? Room::where('property_id', $property->id)->orderBy('price_per_night')->get(['id', 'name', 'price_per_night', 'max_guests', 'total_rooms'])
            : collect();

        return view($panel . '.bookings.create', compact('panel', 'properties', 'property', 'rooms'));
    }

    /** Live price and availability for the form. */
    public function quote(Request $request)
    {
        $data = $request->validate($this->stayRules());
        [$property, $room] = $this->resolve($request, $data);

        $result = $this->bookings->quote($property, $room, $data['check_in'], $data['check_out'], (int) ($data['rooms'] ?? 1), (int) $data['guests']);

        if (! $result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']], 422);
        }

        $quote = $result['quote'];

        return response()->json([
            'ok'              => true,
            'nights'          => $quote['nights'],
            'price_per_night' => $quote['price_per_night'],
            'subtotal'        => $quote['subtotal'],
            'tax_amount'      => $quote['tax_amount'],
            'service_charge'  => $quote['service_charge_amount'],
            'total'           => $quote['total'],
        ]);
    }

    public function store(Request $request)
    {
        $panel = $this->panel($request);

        $data = $request->validate($this->stayRules() + [
            'guest_name'       => 'required|string|min:2|max:100',
            'guest_phone'      => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'guest_email'      => 'nullable|email|max:150',
            'payment_received' => 'nullable|boolean',
            'special_requests' => 'nullable|string|max:500',
        ], [
            'guest_phone.regex'       => 'Please enter a valid phone number.',
            'check_in.after_or_equal' => 'Check-in date cannot be in the past.',
            'check_out.after'         => 'Check-out date must be at least 1 night after the check-in date.',
        ]);

        [$property, $room] = $this->resolve($request, $data);

        try {
            $booking = $this->bookings->create($property, $room, $data, $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $target = $panel === 'admin'
            ? route('admin.bookings.show', $booking->id)
            : route('vendor.bookings.show', $booking->booking_reference);

        return redirect($target)->with('success', "Booking #{$booking->booking_reference} created for {$booking->guest_name}.");
    }

    private function stayRules(): array
    {
        return [
            'property_id' => 'required|integer',
            'room_id'     => 'required|integer',
            'check_in'    => 'required|date|after_or_equal:' . site_today(),
            'check_out'   => 'required|date|after:check_in',
            'guests'      => 'required|integer|min:1|max:40',
            'rooms'       => 'nullable|integer|min:1|max:' . BookingPriceCalculator::MAX_ROOMS_PER_BOOKING,
        ];
    }

    /** @return array{0:Property,1:Room} */
    private function resolve(Request $request, array $data): array
    {
        $property = $this->properties($this->panel($request))->findOrFail((int) $data['property_id']);
        $room     = Room::where('property_id', $property->id)->findOrFail((int) $data['room_id']);

        return [$property, $room];
    }

    private function panel(Request $request): string
    {
        return $request->routeIs('admin.*') ? 'admin' : 'vendor';
    }

    private function properties(string $panel)
    {
        return $panel === 'admin'
            ? Property::query()
            : Property::where('vendor_id', (int) auth()->id());
    }
}

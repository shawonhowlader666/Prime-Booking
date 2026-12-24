<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AmenityOrder;
use App\Models\AmenityService as AmenityServiceModel;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Services\AmenityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AmenityController extends Controller
{
    public function __construct(
        protected AmenityService $amenityService
    ) {}

    public const CATEGORIES = [
        'SPA' => 'Spa', 'SWIMMING_POOL' => 'Swimming pool', 'JACUZZI' => 'Jacuzzi', 'PEDICURE' => 'Pedicure', 'THEATER' => 'Theatre', 'BANQUET' => 'Banquet hall',
    ];

    public function index(Request $request): View
    {
        $category = array_key_exists($request->query('category'), self::CATEGORIES) ? $request->query('category') : 'SPA';
        $stats = $this->amenityService->getCategoryStats($this->hotelId(), $category);

        return view('pages.amenities', [
            'category' => $category,
            'stats' => $stats,
            'services' => $stats['services'],
            'guests' => Reservation::with(['guest', 'room'])->where('status', 'CHECKED_IN')->get(),
            'orders' => AmenityOrder::with(['service', 'guest', 'room'])
                ->whereHas('service', fn ($q) => $q->where('category', $category))->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function settings(Request $request): View
    {
        $hotel = $this->hotel();
        $services = AmenityServiceModel::where('hotel_id', $hotel->id)->latest()->get();

        return view('pages.personalised-settings', compact('hotel', 'services'));
    }

    public function bookService(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'service_id' => 'required|tenant_exists:amenity_services',
            'reservation_id' => 'nullable|required_if:payment_method,ROOM_CHARGE|tenant_exists:reservations',
            'booked_for_date' => 'required|date|after_or_equal:today',
            'time_slot' => 'nullable|string|max:100',
            'quantity' => 'required|integer|min:1',
            'payment_method' => 'required|in:ROOM_CHARGE,CASH,CARD',
            'notes' => 'nullable|string',
        ], ['reservation_id.required_if' => __('Choose the booking whose room bill this goes on.')]);

        $reservation = null;
        $guestId = null;
        $roomId = null;

        if (!empty($validated['reservation_id'])) {
            $reservation = Reservation::find($validated['reservation_id']);
            $guestId = $reservation?->guest_id;
            $roomId = $reservation?->room_id;
        }

        $order = $this->amenityService->bookAmenity(
            $hotel->id,
            $validated['service_id'],
            $reservation?->id,
            $guestId,
            $roomId,
            $validated['booked_for_date'],
            $validated['time_slot'] ?? null,
            (int) $validated['quantity'],
            $validated['payment_method'],
            $validated['notes'] ?? null
        );

        return back()->with('success', $order->payment_method === 'ROOM_CHARGE' ? 'Sold and added to the room bill.' : 'Sold.');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'category' => 'required|in:JACUZZI,SPA,SWIMMING_POOL,PEDICURE,THEATER,BANQUET',
            'name' => 'required|string|max:150',
            'duration_minutes' => 'required|integer|min:15',
            'price' => 'required|numeric|min:0',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'capacity' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
        ]);

        $service = AmenityServiceModel::create([
            'hotel_id' => $hotel->id,
            'category' => $validated['category'],
            'name' => $validated['name'],
            'duration_minutes' => $validated['duration_minutes'],
            'price' => $validated['price'],
            'tax_percentage' => $validated['tax_percentage'] ?? $hotel->tax_percentage,
            'capacity' => $validated['capacity'] ?? 1,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', __(':name added.', ['name' => $service->name]));
    }

    public function toggleService(int $id): RedirectResponse
    {
        $service = AmenityServiceModel::findOrFail($id);
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('success', $service->is_active ? 'The service is on sale.' : 'The service is off.');
    }
}

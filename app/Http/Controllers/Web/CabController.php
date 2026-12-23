<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cab;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Services\CabService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CabController extends Controller
{
    public function __construct(
        protected CabService $cabService
    ) {}

    public function index(Request $request): View
    {
        $hotelId = $this->hotelId();
        $cabs = $this->cabService->getCabs($hotelId, $request->get('search'), 20);

        return view('pages.cab-list', compact('cabs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $hotelId = $this->hotelId();

        $validated = $request->validate([
            'car_name' => 'required|string|max:100',
            'car_number' => 'required|string|max:50',
            'car_type' => 'required|string|max:50',
            'fuel_type' => 'required|string|max:50',
            'seat_capacity' => 'required|integer|min:1|max:50',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:30',
            'base_fare' => 'nullable|numeric|min:0',
        ]);

        $this->cabService->createCab($hotelId, $validated);

        return redirect()->back()->with('success', 'Saved.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $hotelId = $this->hotelId();

        $validated = $request->validate([
            'car_name' => 'required|string|max:100',
            'car_number' => 'required|string|max:50',
            'car_type' => 'required|string|max:50',
            'fuel_type' => 'required|string|max:50',
            'seat_capacity' => 'required|integer|min:1|max:50',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:30',
            'base_fare' => 'nullable|numeric|min:0',
            'status' => 'nullable|string|in:AVAILABLE,ON_TRIP,MAINTENANCE',
        ]);

        $this->cabService->updateCab($hotelId, $id, $validated);

        return redirect()->back()->with('success', 'Saved.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $hotelId = $this->hotelId();
        $this->cabService->deleteCab($hotelId, $id);

        return redirect()->back()->with('success', 'Removed.');
    }

    public function bookings(Request $request): View
    {
        $hotelId = $this->hotelId();
        $bookings = $this->cabService->getBookings($hotelId, $request->get('search'), 20);
        $cabs = Cab::where('hotel_id', $hotelId)->where('is_active', true)->get();
        $reservations = Reservation::with(['guest', 'room'])->where('hotel_id', $hotelId)->where('status', 'CHECKED_IN')->get();

        return view('pages.cab-booking', compact('bookings', 'cabs', 'reservations'));
    }

    public function storeBooking(Request $request): RedirectResponse
    {
        $hotelId = $this->hotelId();

        $validated = $request->validate([
            'cab_id' => 'required|tenant_exists:cabs',
            'customer_name' => 'required|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'driver_name' => 'nullable|string|max:100',
            'transport_type' => 'required|in:PICKUP,DROP,SIGHTSEEING,FULL_DAY',
            'pickup_location' => 'nullable|string|max:255',
            'drop_location' => 'nullable|string|max:255',
            'booking_time' => 'nullable|date_format:H:i',
            'booking_date' => 'required|date|after_or_equal:today',
            'payment_status' => 'nullable|in:PENDING,PAID',
            'fare_amount' => 'nullable|numeric|min:0',
            'reservation_id' => 'nullable|tenant_exists:reservations',
            'post_to_room' => 'nullable|boolean',
        ]);

        $this->cabService->bookCab($hotelId, $validated);

        return redirect()->back()->with('success', 'Trip saved.');
    }
}

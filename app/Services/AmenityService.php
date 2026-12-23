<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\AmenityOrder;
use App\Models\AmenityService as AmenityServiceModel;
use App\Models\Folio;
use Illuminate\Support\Facades\DB;

class AmenityService
{
    public function __construct(private readonly FolioBillingService $billing) {}

    /**
     * Book an amenity service for a guest or room, optionally posting charges to the Room Folio.
     */
    public function bookAmenity(
        int $hotelId,
        int $serviceId,
        ?int $reservationId,
        ?int $guestId,
        ?int $roomId,
        string $bookedDate,
        ?string $timeSlot,
        int $quantity = 1,
        string $paymentMethod = 'ROOM_CHARGE', // ROOM_CHARGE, CASH, CARD
        ?string $notes = null
    ): AmenityOrder {
        return DB::transaction(function () use (
            $hotelId, $serviceId, $reservationId, $guestId, $roomId,
            $bookedDate, $timeSlot, $quantity, $paymentMethod, $notes
        ) {
            $service = AmenityServiceModel::where('hotel_id', $hotelId)->findOrFail($serviceId);

            $subtotal = $service->price * $quantity;
            $taxAmount = round(($subtotal * $service->tax_percentage) / 100, 2);
            $totalAmount = $subtotal + $taxAmount;

            $paymentStatus = ($paymentMethod === 'ROOM_CHARGE') ? 'CHARGED_TO_ROOM' : 'PAID';

            // 1. Create the Amenity Booking Order
            $order = AmenityOrder::create([
                'hotel_id' => $hotelId,
                'service_id' => $serviceId,
                'guest_id' => $guestId,
                'reservation_id' => $reservationId,
                'room_id' => $roomId,
                'booked_for_date' => $bookedDate,
                'time_slot' => $timeSlot,
                'quantity' => $quantity,
                'unit_price' => $service->price,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_status' => $paymentStatus,
                'status' => 'CONFIRMED',
                'notes' => $notes,
            ]);

            // 2. If charged to room, post it to the guest's bill
            if ($paymentMethod === 'ROOM_CHARGE') {
                $folio = Folio::where('hotel_id', $hotelId)->where('reservation_id', $reservationId)->where('status', 'OPEN')->first()
                    ?? throw new ActionNotAllowed('This guest has no open bill to charge.');

                $this->billing->addItem($folio, [
                    'item_type' => 'AMENITY_SERVICE',
                    'description' => "Amenity Service: {$service->name} ({$quantity}x)",
                    'unit_price' => $service->price,
                    'quantity' => $quantity,
                ], auth()->user());

                if ($taxAmount > 0) {
                    $this->billing->addItem($folio, [
                        'item_type' => 'TAX',
                        'description' => "VAT on {$service->name} ({$service->tax_percentage}%)",
                        'unit_price' => $taxAmount,
                    ], auth()->user());
                }
            }

            return $order;
        });
    }

    /**
     * Get aggregate booking stats for a specific category.
     */
    public function getCategoryStats(int $hotelId, string $category): array
    {
        $services = AmenityServiceModel::where('hotel_id', $hotelId)
            ->where('category', $category)
            ->where('is_active', true)
            ->get();

        $serviceIds = $services->pluck('id');

        $totalBookings = AmenityOrder::where('hotel_id', $hotelId)
            ->whereIn('service_id', $serviceIds)
            ->count();

        $todayBookings = AmenityOrder::where('hotel_id', $hotelId)
            ->whereIn('service_id', $serviceIds)
            ->whereDate('booked_for_date', now()->toDateString())
            ->count();

        $totalRevenue = AmenityOrder::where('hotel_id', $hotelId)
            ->whereIn('service_id', $serviceIds)
            ->where('status', '!=', 'CANCELLED')
            ->sum('total_amount');

        return [
            'services' => $services,
            'total_bookings' => $totalBookings,
            'today_bookings' => $todayBookings,
            'total_revenue' => (float) $totalRevenue,
        ];
    }
}

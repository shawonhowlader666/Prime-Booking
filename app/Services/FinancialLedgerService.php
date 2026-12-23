<?php

namespace App\Services;

use App\Models\Folio;
use App\Models\FolioItem;
use App\Models\HotelPaymentGateway;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinancialLedgerService
{
    /**
     * Get paginated transactions / payments stream for hotel.
     */
    public function getTransactions(int $hotelId, ?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return Payment::with(['reservation.guest', 'reservation.room', 'folio', 'processedBy'])
            ->where('hotel_id', $hotelId)
            ->when($search, fn ($q) => $q->where(fn ($any) => $any
                ->where('transaction_reference', 'like', "%{$search}%")
                ->orWhereHas('reservation', fn ($r) => $r->where('reservation_code', 'like', "%{$search}%"))
                ->orWhereHas('reservation.guest', fn ($g) => $g->where(fn ($n) => $n->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")))))
            ->latest()
            ->paginate($perPage);
    }

    /** This month: money received by method, and what was charged by kind. */
    public function getTransactionKpis(int $hotelId): array
    {
        $from = now()->startOfMonth();
        $received = Payment::where('hotel_id', $hotelId)->where('status', 'SUCCESS')->where('created_at', '>=', $from)
            ->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method')->map(fn ($v) => (float) $v);
        $charged = FolioItem::where('hotel_id', $hotelId)->where('posted_at', '>=', $from)
            ->selectRaw('item_type, SUM(total_amount) as total')->groupBy('item_type')->orderByDesc('total')->pluck('total', 'item_type')->map(fn ($v) => (float) $v);

        return ['received_total' => round($received->sum(), 2), 'received' => $received, 'charged' => $charged];
    }

    /**
     * Get all payment gateway records indexed by gateway code.
     */
    public function getGatewaySettings(int $hotelId): Collection
    {
        return HotelPaymentGateway::where('hotel_id', $hotelId)->get()->keyBy('gateway');
    }

    /**
     * Update or create a payment gateway configuration.
     */
    public function saveGateway(int $hotelId, string $gateway, array $data): HotelPaymentGateway
    {
        // A secret left empty in the form keeps the saved one: it is never sent back to the browser.
        $secrets = array_filter(['secret_key' => $data['secret_key'] ?? null, 'webhook_secret' => $data['webhook_secret'] ?? null], filled(...));

        return HotelPaymentGateway::updateOrCreate(
            ['hotel_id' => $hotelId, 'gateway' => strtoupper($gateway)],
            [
                'is_enabled' => $data['is_enabled'] ?? false,
                'environment' => $data['environment'] ?? 'sandbox',
                'currency_code' => $data['currency_code'] ?? 'BDT',
                'endpoint_url' => $data['endpoint_url'] ?? null,
                'publishable_key' => $data['publishable_key'] ?? null,
                ...$secrets,
            ]
        );
    }

    /**
     * Get booking reports with filters on date range and statuses.
     */
    public function getBookingReports(
        int $hotelId,
        ?string $from = null,
        ?string $to = null,
        ?string $bookingStatus = null,
        ?string $paymentStatus = null,
        int $perPage = 20
    ): LengthAwarePaginator {
        return Reservation::with(['guest', 'room.roomType', 'agent'])
            ->where('hotel_id', $hotelId)
            ->when($from, fn($q) => $q->where('check_in_date', '>=', $from))
            ->when($to, fn($q) => $q->where('check_out_date', '<=', $to))
            ->when($paymentStatus === 'PAID', fn ($q) => $q->where('balance_amount', '<=', 0))
            ->when($paymentStatus === 'DUE', fn ($q) => $q->where('balance_amount', '>', 0))
            ->when($bookingStatus, fn($q) => $q->where('status', $bookingStatus))
            ->latest()
            ->paginate($perPage);
    }
}

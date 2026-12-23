<?php

namespace App\Services;

use App\Models\Folio;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PrimeBooking\OtaBookingService;
use Carbon\CarbonImmutable;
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
     * Money each person took on one day, by method, less what they gave back: the sheet a shift is closed with.
     *
     * @return Collection<string, Collection<string, float>>
     */
    public function collectedOn(int $hotelId, CarbonImmutable $day): Collection
    {
        return Payment::with('processedBy')->where('hotel_id', $hotelId)->where('status', 'SUCCESS')
            ->where('payment_method', '!=', OtaBookingService::PAYMENT_METHOD)
            ->where('created_at', '>=', $day->startOfDay())->where('created_at', '<', $day->addDay()->startOfDay())
            ->selectRaw('processed_by_user_id, payment_method, SUM(amount) as total')->groupBy('processed_by_user_id', 'payment_method')->get()
            ->groupBy(fn (Payment $p) => $p->processedBy?->name ?? '—')
            ->map(fn (Collection $rows) => $rows->groupBy('payment_method')->map(fn (Collection $r) => round((float) $r->sum('total'), 2)));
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

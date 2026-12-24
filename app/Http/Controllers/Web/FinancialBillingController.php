<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Folio;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Services\FinancialLedgerService;
use App\Support\Csv;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialBillingController extends Controller
{
    public function __construct(
        protected FinancialLedgerService $ledgerService
    ) {}

    public function transactions(Request $request): View
    {
        $hotelId = $this->hotelId();
        $transactions = $this->ledgerService->getTransactions($hotelId, $request->get('search'), 20);
        $kpis = $this->ledgerService->getTransactionKpis($hotelId);
        $day = CarbonImmutable::parse($request->validate(['day' => 'nullable|date_format:Y-m-d'])['day'] ?? 'today');
        $collected = $this->ledgerService->collectedOn($hotelId, $day);

        return view('pages.transaction', compact('transactions', 'kpis', 'day', 'collected'));
    }

    public function bookingReport(Request $request)
    {
        $hotelId = $this->hotelId();

        if ($request->get('export') === 'csv') {
            return Csv::download('booking-report',
                ['Reservation Code', 'Guest Name', 'Room', 'Check In', 'Check Out', 'Total Amount', 'Paid Amount', 'Balance', 'Source', 'Agent', 'Commission', 'Status'],
                fn () => $this->ledgerService->bookingReport($hotelId, $request->get('from'), $request->get('to'), $request->get('booking_status'), $request->get('payment_status'))->lazyByIdDesc(500),
                fn (Reservation $r) => [
                    $r->reservation_code,
                    $r->guest?->full_name ?? '',
                    $r->room?->room_number ?? '',
                    $r->check_in_date?->format('Y-m-d'),
                    $r->check_out_date?->format('Y-m-d'),
                    $r->total_amount,
                    $r->paid_amount,
                    $r->balance_amount,
                    $r->source,
                    $r->agent?->agent_name,
                    $r->agent ? round($r->total_amount * $r->agent->rate_percentage / 100, 2) : '',
                    $r->status,
                ]);
        }

        $reports = $this->ledgerService->getBookingReports(
            $hotelId,
            $request->get('from'),
            $request->get('to'),
            $request->get('booking_status'),
            $request->get('payment_status'),
            20
        );

        return view('pages.booking-report', compact('reports'));
    }

    public function folioInvoice(int $id): View
    {
        $hotelId = $this->hotelId();
        $folio = Folio::with(['reservation.guest', 'reservation.room', 'reservation.roomType', 'items', 'payments'])
            ->where('hotel_id', $hotelId)
            ->findOrFail($id);

        $hotel = $this->hotel();

        return view('pages.folio-invoice', compact('folio', 'hotel'));
    }
}

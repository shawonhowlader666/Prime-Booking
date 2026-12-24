<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /** A pending or confirmed stay that has not ended yet: its rooms are off sale for those nights. */
    private function stillHoldsRooms(Booking $booking): bool
    {
        return in_array($booking->status, ['pending', 'confirmed'], true)
            && $booking->check_out !== null
            && $booking->check_out->toDateString() > site_today();
    }

    /**
     * The guest gets the whole payment back, so a stay that still holds rooms is cancelled with
     * it: otherwise the guest would have the money and the booking, and the nights would stay
     * off sale. Returns true when the cancellation wrote the refund's ledger entry.
     */
    private function cancelWithRefund(Booking $booking, string $reason): bool
    {
        if (! $this->stillHoldsRooms($booking)) {
            return false;
        }

        $wasPaid = $booking->payment_status === 'paid' || $booking->holdsDeposit();
        $done = app(\App\Services\Booking\BookingLifecycleService::class)->cancel($booking, $reason, true);

        return $done && $wasPaid;
    }

    /**
     * The list as the filter bar shows it. The page, the CSV and the printable report all
     * read it from here, so a download holds exactly the rows that are on the screen.
     */
    private function filtered(Request $request, $query)
    {
        // `status` is the reservation's state (availability, cancellation and accounting read it).
        // Matching the old twin column as well listed a cancelled booking under "confirmed" too.
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', strtolower($request->status));
        }

        // ── Payment Status Filter
        if ($request->filled('payment_status') && $request->payment_status !== 'all') {
            $paymentStatus = strtolower($request->payment_status);
            $query->where('payment_status', $paymentStatus);
        }

        // ── Date Range Filters
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', filter_date('start_date') ?? '0001-01-01');
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', filter_date('end_date') ?? '9999-12-31');
        }

        // ── Deep Omni-Search (Reference, Guest, Phone, Email, Property, User)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('booking_reference', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('guest_phone', 'like', "%{$search}%")
                  ->orWhere('guest_email', 'like', "%{$search}%")
                  ->orWhereHas('property', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->filtered($request, Booking::with(['property', 'user', 'room'])->latest());

        $perPage = per_page(20);
        $bookings = $query->paginate($perPage)->withQueryString();

        // ── Fail-Safe Real Time Financial & Booking KPI Statistics
        $stats = [
            'total'     => Booking::count(),
            'confirmed' => Booking::where('status', 'confirmed')->count(),
            'pending'   => Booking::where('status', 'pending')->count(),
            'cancelled' => Booking::where('status', 'cancelled')->count(),
            'revenue'   => (float) Booking::whereIn('payment_status', ['paid', 'completed'])
                ->sum(DB::raw('COALESCE(total_price, total_amount, 0)')),
        ];

        return view('admin.bookings.index', compact('bookings', 'stats'));
    }

    public function show($id)
    {
        $booking = Booking::with(['property', 'user', 'room', 'addons'])->findOrFail($id);
        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,confirmed,cancelled,completed,refunded',
        ]);

        $booking = Booking::with('property')->findOrFail($id);
        $oldStatus = $booking->status;

        if ($request->status === $oldStatus) {
            return back()->with('success', 'Reservation is already ' . ucfirst($oldStatus) . '.');
        }
        // A cancellation already released the rooms, coupon, points and refund; reopening it
        // would sell the same nights twice. The guest books again instead.
        if (in_array($oldStatus, ['cancelled', 'refunded', 'failed'], true)) {
            return back()->with('error', 'A cancelled reservation cannot be changed. Ask the guest to make a new booking.');
        }
        // A reservation only moves forward. Going back (completed → pending, confirmed → pending)
        // would leave payments and ledger entries that no longer match the booking.
        $nextSteps = match ($oldStatus) {
            'pending'   => ['confirmed', 'cancelled', 'refunded'],
            'confirmed' => ['completed', 'cancelled', 'refunded'],
            default     => [],
        };
        if (! in_array($request->status, $nextSteps, true)) {
            return back()->with('error', $oldStatus === 'completed'
                ? 'A completed stay stays completed. To give money back, set the payment to Refunded with the refund reference.'
                : 'A ' . str_replace('_', ' ', (string) $oldStatus) . ' reservation cannot be changed to ' . $request->status . '.');
        }
        if ($request->status === 'confirmed' && $booking->isAwaitingPayment()) {
            return back()->with('error', 'This booking is waiting for the guest\'s online payment. Record the payment first.');
        }
        // Only reservations that are pending or confirmed hold their rooms. Completing a stay before
        // its last night would put the remaining nights back on sale while the guest is still in the room.
        if ($request->status === 'completed' && $booking->check_out && $booking->check_out->toDateString() > site_today()) {
            return back()->with('error', 'A stay can be marked completed on or after its check-out date (' . $booking->check_out->format('d M Y') . '). Until then use "Check Guest In".');
        }

        $cancelling = in_array($request->status, ['cancelled', 'refunded'], true);
        // "Refunded" needs money that was received; an unpaid reservation is simply cancelled.
        $newStatus = $request->status === 'refunded' && $booking->payment_status !== 'paid' ? 'cancelled' : $request->status;

        if ($cancelling) {
            // "refunded" always returns the guest's money; "cancelled" follows the booking's cancellation policy.
            $cancelled = app(\App\Services\Booking\BookingLifecycleService::class)
                ->cancel($booking, 'Cancelled by administrator', $request->status === 'refunded' ? true : null);
            if (! $cancelled) {
                return back()->with('error', 'This reservation was changed by someone else a moment ago. Reload the page and check its status.');
            }
            $booking->refresh();
        }

        $changed = DB::transaction(function () use ($booking, $request, $oldStatus, $cancelling, $newStatus) {
            // Re-read under a lock: two admins acting together must not overwrite each other.
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== ($cancelling ? 'cancelled' : $oldStatus)) {
                return false;
            }

            // Synchronize both column aliases to prevent legacy view mismatches
            $booking->update([
                'booking_status' => $newStatus,
                'status'         => $newStatus,
            ]);

            if ($cancelling) {
                // Inventory, coupon, points and the refund ledger were handled above.
            } elseif (in_array($newStatus, ['confirmed', 'completed']) && in_array($booking->payment_status, ['paid', 'completed'])) {
                \App\Services\AccountingService::recordBookingLedger($booking, $booking->payment_method ?? 'bkash');
            }

            // Activity audit log
            try {
                ActivityLog::create([
                    'user_id'     => auth()->id(),
                    'user_name'   => auth()->user()?->name ?? 'Admin',
                    'action'      => 'booking_status_changed',
                    'model_type'  => 'Booking',
                    'model_id'    => $booking->id,
                    'description' => "Booking #{$booking->booking_reference} status changed: {$oldStatus} → {$newStatus}",
                    'ip_address'  => request()->ip(),
                ]);
            } catch (\Exception $e) {}

            return true;
        });

        if (! $changed) {
            return back()->with('error', 'This reservation was changed by someone else a moment ago. Reload the page and check its status.');
        }

        return back()->with('success', 'Reservation status updated to ' . ucfirst($newStatus) . ' and ledger synced successfully.');
    }

    public function updatePayment(Request $request, $id)
    {
        $request->validate([
            'payment_status'   => 'required|string|in:pending,paid,refunded,failed,unpaid',
            'refund_reference' => 'nullable|string|max:100|required_if:payment_status,refunded',
        ], [
            'refund_reference.required_if' => 'Enter the gateway or bank reference of the refund you sent.',
        ]);

        $new = $request->payment_status;

        // Lock the booking so a double click cannot write the ledger twice.
        $result = DB::transaction(function () use ($id, $new, $request) {
            $booking = Booking::with('property')->lockForUpdate()->findOrFail($id);
            $old = $booking->payment_status;

            if ($old === $new) {
                return ['error' => 'The payment is already ' . str_replace('_', ' ', $new) . '.'];
            }

            // Money that was received or returned is in the ledger. Moving it back to
            // pending/unpaid/failed would leave the books wrong, so only forward steps are allowed.
            $allowed = match ($old) {
                'paid'           => ['refunded'],
                'refund_pending' => ['refunded'],
                'refunded'       => [],
                default          => ['paid', 'pending', 'unpaid', 'failed'],
            };
            if (! in_array($new, $allowed, true)) {
                return ['error' => 'A ' . str_replace('_', ' ', $old) . ' payment cannot be changed to ' . $new . '.'];
            }

            $update = ['payment_status' => $new];
            $refundAlreadyInLedger = false;
            if ($new === 'refunded') {
                $update['refund_reference'] = trim((string) $request->refund_reference);
                $update['refunded_at'] = now();
                $refundAlreadyInLedger = $this->cancelWithRefund($booking, 'Refunded by administrator');
                $booking->refresh();
            }
            $booking->update($update);

            if ($new === 'paid') {
                \App\Services\AccountingService::recordBookingLedger($booking, $booking->payment_method ?? 'cash');
            } elseif ($new === 'refunded' && $old === 'paid' && ! $refundAlreadyInLedger) {
                // A refund_pending booking already had its refund entry written when it was cancelled.
                \App\Services\AccountingService::recordRefundLedger($booking, null, 'Refund sent: ' . $update['refund_reference']);
            }

            return ['booking' => $booking, 'old' => $old];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $booking = $result['booking'];
        $oldPayment = $result['old'];

        // Activity audit log
        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'user_name'   => auth()->user()?->name ?? 'Admin',
                'action'      => 'payment_status_changed',
                'model_type'  => 'Booking',
                'model_id'    => $booking->id,
                'description' => "Booking #{$booking->booking_reference} payment: {$oldPayment} → {$request->payment_status}",
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Exception $e) {}

        return back()->with('success', 'Payment status updated to ' . ucfirst($request->payment_status) . ' and ledger synced successfully.');
    }

    public function exportCsv(Request $request)
    {
        $bookings = $this->filtered($request, Booking::with(['property', 'user']))->orderByDesc('id')->lazyById(500, 'id');

        $filename = "prime_booking_reservations_" . date('Y_m_d_H_i_s') . ".csv";
        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($bookings) {
            $file = fopen('php://output', 'w');
            // BOM for UTF-8 Excel support
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, ['Booking Reference', 'Guest Name', 'Phone', 'Email', 'Property Name', 'Check-In', 'Check-Out', 'Nights', 'Guests', 'Amount (BDT)', 'Booking Status', 'Payment Status', 'Date Booked']);

            foreach ($bookings as $b) {
                fputcsv($file, csv_row([
                    $b->booking_reference ?? 'PRM-'.$b->id,
                    $b->guest_name ?? optional($b->user)->name ?? 'Guest User',
                    $b->guest_phone ?? optional($b->user)->phone ?? 'N/A',
                    $b->guest_email ?? optional($b->user)->email ?? 'N/A',
                    $b->property?->name ?? $b->property_name ?? 'Hotel Stay',
                    $b->check_in,
                    $b->check_out,
                    $b->nights_count ?? 1,
                    $b->guests ?? 1,
                    $b->amount ?? 0,
                    ucfirst($b->effective_status),
                    ucfirst($b->payment_status ?? 'pending'),
                    $b->created_at?->timezone(site_tz())->format('Y-m-d H:i:s') ?? '',
                ]));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        // A printable report is capped; use the CSV export for the full history.
        $bookings = $this->filtered($request, Booking::with(['property', 'user']))->latest()->limit(1000)->get();
        return view('admin.bookings.pdf-report', compact('bookings'));
    }

    /**
     * Send the guest's money back through the gateway that took it (SSLCommerz Refund API),
     * then record it exactly as a manual refund would be: payment "refunded", the gateway's
     * refund reference, and the refund ledger entry.
     */
    public function gatewayRefund(Request $request, $id)
    {
        // One refund request per booking at a time: a double click must not ask the gateway twice.
        $lock = \Illuminate\Support\Facades\Cache::lock('booking_gateway_refund_' . (int) $id, 60);
        if (! $lock->get()) {
            return back()->with('error', 'A refund for this booking is already being sent. Please wait a moment.');
        }

        try {
            $booking = Booking::with('property')->findOrFail($id);

            if ($booking->payment_method !== 'sslcommerz' && ! $booking->deposit_paid_at) {
                return back()->with('error', 'Automatic refunds are available for SSLCommerz payments. Refund this payment in its own gateway or bank, then record the reference below.');
            }
            if (! in_array($booking->payment_status, ['paid', 'refund_pending'], true)) {
                return back()->with('error', 'Only a paid payment, or one waiting for its refund, can be refunded.');
            }

            $transaction = \App\Models\PaymentTransaction::where('booking_id', $booking->id)
                ->where('gateway_code', 'sslcommerz')->where('status', 'verified')->latest('id')->first();
            $bankTranId = (string) (((array) ($transaction?->gateway_response ?? []))['bank_tran_id'] ?? '');

            if ($bankTranId === '') {
                return back()->with('error', 'This payment has no bank transaction id on record, so it cannot be refunded automatically. Refund it in the SSLCommerz merchant panel, then record the reference below.');
            }

            // Of a pay-at-hotel booking the gateway holds only the deposit.
            $amount = round($booking->onlineAmount(), 2);
            $result = app(\App\Services\Payment\SSLCommerzPaymentService::class)->refund(
                $bankTranId,
                $amount,
                'Booking ' . $booking->booking_reference . ' refunded',
                'RF' . $booking->id . 'T' . now()->format('ymdHis'),
            );

            try {
                ActivityLog::create([
                    'user_id'     => auth()->id(),
                    'user_name'   => auth()->user()?->name ?? 'Admin',
                    'action'      => 'gateway_refund_' . $result['state'],
                    'model_type'  => 'Booking',
                    'model_id'    => $booking->id,
                    'description' => "Booking #{$booking->booking_reference} SSLCommerz refund of {$amount}: {$result['message']}" . ($result['reference'] ? " (ref {$result['reference']})" : ''),
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Exception $e) {}

            if (! $result['ok']) {
                return back()->with('error', $result['message']);
            }

            DB::transaction(function () use ($booking, $result) {
                $locked = Booking::with('property')->lockForUpdate()->findOrFail($booking->id);
                $old    = $locked->payment_status;
                // The gateway has sent the money back: an active stay ends here and frees its rooms.
                $refundAlreadyInLedger = $this->cancelWithRefund($locked, 'Refunded through SSLCommerz by administrator');
                $locked->refresh();

                $locked->update([
                    'payment_status'   => 'refunded',
                    'refund_reference' => $result['reference'],
                    'refunded_at'      => now(),
                ]);

                // A refund_pending booking already had its refund entry written when it was cancelled.
                if ($old === 'paid' && ! $refundAlreadyInLedger) {
                    \App\Services\AccountingService::recordRefundLedger($locked, null, 'Refund sent via SSLCommerz: ' . $result['reference']);
                }
            });

            return back()->with('success', "Refund of ৳" . number_format($amount, 2) . " sent through SSLCommerz. Reference: {$result['reference']}.");
        } finally {
            $lock->release();
        }
    }

    /** Front desk on behalf of the property: check the guest in, or record a no-show. */
    public function frontDesk(Request $request, $id)
    {
        $validated = $request->validate(['action' => 'required|string|in:check_in,no_show']);
        $booking = Booking::with('property')->findOrFail($id);

        $lifecycle = app(\App\Services\Booking\BookingLifecycleService::class);
        $result = $validated['action'] === 'check_in'
            ? $lifecycle->markCheckedIn($booking)
            : $lifecycle->markNoShow($booking);

        if ($result['ok']) {
            try {
                ActivityLog::create([
                    'user_id'     => auth()->id(),
                    'user_name'   => auth()->user()?->name ?? 'Admin',
                    'action'      => $validated['action'] === 'check_in' ? 'booking_checked_in' : 'booking_no_show',
                    'model_type'  => 'Booking',
                    'model_id'    => $booking->id,
                    'description' => $result['message'],
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Exception $e) {}
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function destroy($id)
    {
        $booking = Booking::findOrFail($id);

        // Money records must stay traceable. A booking that was paid, has ledger entries or is
        // still active is cancelled, not deleted.
        $hasMoney = in_array($booking->payment_status, ['paid', 'refunded', 'refund_pending'], true)
            || \App\Models\AccountingLedger::where('booking_id', $booking->id)->exists()
            || \App\Models\PaymentTransaction::where('booking_id', $booking->id)->where('status', 'verified')->exists();

        if ($hasMoney || in_array($booking->status, ['pending', 'confirmed'], true)) {
            return back()->with('error', "Booking #{$booking->booking_reference} has payment records or is still active. Cancel it instead of deleting it.");
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($booking) {
            \App\Models\BookingAddon::where('booking_id', $booking->id)->delete();
            $booking->delete();
        });
        return redirect()->route('admin.bookings.index')->with('success', 'Booking record deleted permanently.');
    }
}


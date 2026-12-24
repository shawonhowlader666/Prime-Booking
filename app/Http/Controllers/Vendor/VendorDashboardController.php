<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Booking;
use App\Models\ActivityLog;
use App\Services\AccountingService;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class VendorDashboardController extends Controller
{
    private function vendorId(): int
    {
        $id = auth()->id();
        if (! $id) {
            abort(401, 'Unauthorized vendor session.');
        }
        return (int) $id;
    }

    // ─── Dashboard ────────────────────────────────────────────────────────

    public function index()
    {
        $vendorId = $this->vendorId();

        // KPI cards. Money figures follow the vendor statement exactly (AccountingService), so the
        // dashboard, earnings page and statement can never show different numbers.
        $vendorStats = Cache::remember("vendor:stats:{$vendorId}", 300, function () use ($vendorId) {
            $accounting = app(AccountingService::class);
            $earned     = $accounting->vendorEarnings($vendorId);
            $statement  = $accounting->getSingleVendorAccounting($vendorId);

            return [
                // Earned after the platform's commission; unpaid, pending and cancelled bookings excluded.
                'total_earnings'   => $earned['net'],
                // Still owed by the platform: collected net earnings, less commission owed on
                // pay-at-hotel stays, less what was already paid out.
                'pending_payout'   => max(0, round($statement['net_earnings'] - $statement['commission_due_at_hotel'] - $statement['payouts_paid'], 2)),
                'active_bookings'  => Booking::whereHas('property', fn ($q) => $q->where('vendor_id', $vendorId))
                    ->where('status', 'confirmed')
                    ->whereDate('check_out', '>=', site_today())
                    ->count(),
                'total_properties' => Property::where('vendor_id', $vendorId)->count(),
            ];
        });

        $propertyIds = Property::where('vendor_id', $vendorId)->pluck('id');

        // Recent bookings for this vendor
        $recentBookings = Booking::whereIn('property_id', $propertyIds)
            ->with('property:id,name,city,primary_image')
            ->latest()
            ->take(8)
            ->get();

        // Properties list
        $properties = Property::where('vendor_id', $vendorId)
            ->withCount('bookings')
            ->orderByDesc('bookings_count')
            ->get();

        return view('vendor.dashboard', compact('vendorStats', 'recentBookings', 'properties'));
    }

    // ─── Vendor Bookings ──────────────────────────────────────────────────

    public function bookings(Request $request)
    {
        $vendorId    = $this->vendorId();
        $propertyIds = Property::where('vendor_id', $vendorId)->pluck('id');

        $query = Booking::whereIn('property_id', $propertyIds)
            ->with(['property', 'room']);

        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);

        if ($status = $request->status) {
            $query->where(fn($q) => $q->where('status', $status)->orWhere('booking_status', $status));
        }
        // Booking date (when it was made), like the admin booking filter.
        if ($from = filter_date('start_date')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = filter_date('end_date')) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($search = $request->search) {
            $query->where(fn($q) => $q
                ->where('guest_name',  'like', "%{$search}%")
                ->orWhere('guest_email', 'like', "%{$search}%")
                ->orWhere('guest_phone', 'like', "%{$search}%")
                ->orWhere('booking_reference', 'like', "%{$search}%")
            );
        }

        $bookings = $query->latest()->paginate(per_page())->withQueryString();

        return view('vendor.bookings', compact('bookings'));
    }

    // ─── Single Booking Detail ─────────────────────────────────────────────

    public function bookingDetail($reference)
    {
        $vendorId    = $this->vendorId();
        $propertyIds = Property::where('vendor_id', $vendorId)->pluck('id');

        $booking = Booking::where(function($q) use ($reference) {
                $q->where('booking_reference', $reference)
                  ->orWhere('id', $reference);
            })
            ->whereIn('property_id', $propertyIds)
            ->with(['property', 'room'])
            ->firstOrFail();

        return view('vendor.booking-detail', compact('booking'));
    }

    public function updateBookingStatus(Request $request, $reference)
    {
        $vendorId = $this->vendorId();
        $propertyIds = Property::where('vendor_id', $vendorId)->pluck('id');
        $booking = Booking::where(function($q) use ($reference) {
                $q->where('booking_reference', $reference)
                  ->orWhere('id', $reference);
            })
            ->whereIn('property_id', $propertyIds)
            ->firstOrFail();

        $validated = $request->validate([
            'status' => 'required|string|in:confirmed,completed,cancelled',
        ]);

        $new = $validated['status'];
        $old = $booking->status;

        if (in_array($old, ['cancelled', 'refunded', 'failed'], true)) {
            return back()->with('error', 'A cancelled reservation cannot be changed. Ask the guest to make a new booking.');
        }

        if ($new === 'cancelled') {
            // A cancellation by the property always refunds whatever the guest paid.
            app(\App\Services\Booking\BookingLifecycleService::class)->cancel($booking, 'Cancelled by property', true);
            return back()->with('success', "Booking #{$booking->booking_reference} cancelled. The guest has been notified.");
        }

        if ($new === 'confirmed' && $booking->isAwaitingPayment()) {
            return back()->with('error', 'This booking is waiting for the guest\'s online payment and confirms automatically once it is paid.');
        }

        if ($new === 'completed' && $booking->check_in && $booking->check_in->isFuture()) {
            return back()->with('error', 'A stay can only be marked completed on or after its check-in date.');
        }

        $booking->update(['status' => $new]);

        if (in_array($booking->payment_status, ['paid', 'completed'], true)) {
            AccountingService::recordBookingLedger($booking, $booking->payment_method ?? 'cash');
        }

        return back()->with('success', "Booking #{$booking->booking_reference} status updated to {$new}.");
    }
    /** Front desk: check the guest in, or record that the guest never arrived. */
    public function frontDesk(Request $request, $reference)
    {
        $propertyIds = Property::where('vendor_id', $this->vendorId())->pluck('id');
        $booking = Booking::where(function ($q) use ($reference) {
                $q->where('booking_reference', $reference)->orWhere('id', $reference);
            })
            ->whereIn('property_id', $propertyIds)
            ->firstOrFail();

        $validated = $request->validate(['action' => 'required|string|in:check_in,no_show']);

        $lifecycle = app(\App\Services\Booking\BookingLifecycleService::class);
        $result = $validated['action'] === 'check_in'
            ? $lifecycle->markCheckedIn($booking)
            : $lifecycle->markNoShow($booking);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function updatePaymentStatus(Request $request, $id)
    {
        $vendorId = $this->vendorId();
        $propertyIds = Property::where('vendor_id', $vendorId)->pluck('id');
        $booking = Booking::where('id', $id)
            ->whereIn('property_id', $propertyIds)
            ->firstOrFail();

        $validated = $request->validate([
            'payment_status' => 'required|string|in:paid,unpaid',
        ]);

        // Online payments are settled only by the payment gateway. A property can record
        // only the money it collects itself at the front desk.
        if (!$booking->isOfflinePayment()) {
            return back()->with('error', 'Online payments are confirmed automatically by the payment gateway and cannot be changed here.');
        }

        if (!in_array($booking->status, ['confirmed', 'completed'], true)) {
            return back()->with('error', 'Payment can only be recorded for an active reservation.');
        }

        $oldPayment = $booking->payment_status;
        $booking->update(['payment_status' => $validated['payment_status']]);

        if ($validated['payment_status'] === 'paid' && $oldPayment !== 'paid') {
            AccountingService::recordBookingLedger($booking, $booking->payment_method ?? 'cash');
        }

        return back()->with('success', "Booking #{$booking->booking_reference} payment marked as " . strtoupper($validated['payment_status']) . ".");
    }
    // ─── Earnings Report ──────────────────────────────────────────────────

    public function earnings(Request $request, AccountingService $accounting)
    {
        $vendorId = $this->vendorId();

        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);
        $from = $request->filled('start_date') ? $request->date('start_date')->toDateString() : null;
        $to   = $request->filled('end_date') ? $request->date('end_date')->toDateString() : null;

        // Twelve monthly rows ending at the chosen end date; every figure uses the real commission rates.
        $earnings = $accounting->vendorEarnings($vendorId, $from, $to, 12);

        $bestProperty = Property::where('vendor_id', $vendorId)
            ->withCount(['bookings' => fn ($q) => $q->whereIn('status', ['confirmed', 'completed'])
                ->when($from, fn ($w) => $w->whereDate('created_at', '>=', $from))
                ->when($to, fn ($w) => $w->whereDate('created_at', '<=', $to))])
            ->orderByDesc('bookings_count')
            ->first();

        return view('vendor.earnings', compact('earnings', 'bestProperty'));
    }
}

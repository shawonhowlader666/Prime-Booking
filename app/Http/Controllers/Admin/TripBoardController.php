<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Trips\SavesTripPosts;
use App\Models\ActivityLog;
use App\Models\SiteSetting;
use App\Models\TripBooking;
use App\Models\TripOrganizer;
use App\Models\TripPayment;
use App\Models\TripPayout;
use App\Models\TripPost;
use App\Models\TripReport;
use App\Models\TripReview;
use App\Models\User;
use App\Services\Media\MediaService;
use App\Notifications\TripBoardUpdate;
use App\Services\Payment\SSLCommerzPaymentService;
use App\Services\Trips\TripSms;
use App\Services\Trips\TripActionException;
use App\Services\Trips\TripBookingService;
use App\Services\Trips\TripSettings;
use App\Services\Trips\TripWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin → Trip Board: check trips, seats, money, organizers and the rules. */
class TripBoardController extends Controller
{
    use SavesTripPosts;

    /** Bookings that count as a sale. */
    private const SOLD = [TripBooking::CONFIRMED, TripBooking::COMPLETED];

    /** Tabs of the trip list. "Open", "sold out" and "boosted" follow from an approved trip's seats and dates. */
    private const TABS = [
        'all'       => 'All Trips',
        'waiting'   => 'Waiting for approval',
        'open'      => 'Open on board',
        'sold_out'  => 'Sold out',
        'boosted'   => 'Boosted',
        'hidden'    => 'Hidden',
        'completed' => 'Completed',
        'rejected'  => 'Rejected',
        'cancelled' => 'Cancelled / expired',
    ];

    private const PERIODS = [
        'today'      => 'Today',
        'last_7'     => 'Last 7 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year'  => 'This Year',
        'all'        => 'All Time',
    ];

    /** Rows per page the lists offer; the first is the default. */
    public const ROWS = [12, 20, 50, 100, 200];

    /** GET /admin/trip-board: what needs doing, how sales go, what leaves next. The period moves the money figures only. */
    public function dashboard(Request $request): View
    {
        $period = $this->period($request);

        return view('admin.trips.dashboard', [
            'money'   => $this->money($period),
            'period'  => $period, 'periods' => self::PERIODS,
            'counts'  => $this->counts(),
            'tabs'    => self::TABS,
            'days'    => $this->dailySales(30),
            'seats'   => TripPost::where('status', TripPost::APPROVED)->where('departs_at', '>', now())
                ->selectRaw('COALESCE(SUM(seats_booked),0) AS booked, COALESCE(SUM(seats_total),0) AS total')->toBase()->first(),
            'waiting' => $this->tab('waiting')->with(['user', 'media'])->orderBy('departs_at')->limit(6)->get(),
            'leaving' => TripPost::with('user')->where('status', TripPost::APPROVED)->where('departs_at', '>', now())->orderBy('departs_at')->limit(6)->get(),
            'recent'  => TripBooking::with(['trip', 'user'])->latest('id')->limit(8)->get(),
            'top_organizers' => $this->within(TripBooking::whereIn('status', self::SOLD), 'confirmed_at', $period)->groupBy('organizer_id')
                ->selectRaw('organizer_id, SUM(total_amount) AS sales, SUM(commission_amount) AS commission, SUM(seats) AS seats')
                ->orderByDesc('sales')->limit(5)->with('organizer')->get(),
        ]);
    }

    /** Trips as cards or as a table; the period is the time of departure. */
    public function trips(Request $request): View
    {
        $tab    = $request->query('tab');
        $tab    = is_string($tab) && isset(self::TABS[$tab]) ? $tab : 'all';
        $search = $this->search($request);
        $period = $this->period($request);

        if (in_array($request->query('view'), ['cards', 'table'], true)) {
            $request->session()->put('admin_trips_view', $request->query('view'));
        }
        $sold = fn ($q) => $q->whereIn('status', self::SOLD);

        $trips = $this->within($this->tab($tab), 'departs_at', $period)->with(['user', 'organizer', 'media'])->withCount('bookings')
            ->withSum(['bookings as sold_total' => $sold], 'total_amount')->withSum(['bookings as sold_commission' => $sold], 'commission_amount')
            ->withSum(['bookings as sold_organizer' => $sold], 'organizer_amount')
            ->when($search !== '', function ($q) use ($search) {
                $like = $this->like($search);
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('code', 'like', $like)->orWhere('destination', 'like', $like)
                    ->orWhere('contact_phone', 'like', $like)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->when($tab === 'open', fn ($q) => $q->boardOrder(), fn ($q) => $q->latest('id'))
            ->paginate($this->rows($request))->withQueryString();

        return view('admin.trips.list', [
            'trips'   => $trips, 'tab' => $tab, 'tabs' => self::TABS, 'search' => $search,
            'period'  => $period, 'periods' => self::PERIODS,
            // An export reads the table, whichever view is on screen.
            'mode'    => $request->boolean('rows') ? 'table' : $request->session()->get('admin_trips_view', 'cards'),
            'counts'  => $this->counts($period),
            // Sales figures are for those who may open the dashboard, not for every trip checker.
            'summary' => $this->seesSales() ? $this->tripSummary($period) : null,
        ]);
    }

    public function show(int $id): View
    {
        $trip = TripPost::with(['user', 'organizer', 'media', 'bookings.user'])->findOrFail($id);

        return view('admin.trips.show', ['trip' => $trip, 'payments' => TripPayment::where('trip_post_id', $id)->with('user')->latest('id')->limit(100)->get()]);
    }

    /** Any trip, with the same form its organizer uses. */
    public function edit(int $id): View|RedirectResponse
    {
        $trip = TripPost::with(['media', 'user'])->findOrFail($id);
        if (! $trip->isEditable()) {
            return redirect()->route('admin.trips.show', $id)->with('error', 'A departed, completed or cancelled trip can no longer be edited.');
        }

        return view('admin.trips.edit', ['trip' => $trip, 'limits' => self::limits()]);
    }

    /** The status stays as it is. Passengers are told when their route or time moves. */
    public function update(Request $request, int $id): RedirectResponse
    {
        $trip = TripPost::with('user')->findOrFail($id);
        if (! $trip->isEditable()) {
            return redirect()->route('admin.trips.show', $id)->with('error', 'A departed, completed or cancelled trip can no longer be edited.');
        }

        $trip->fill($this->validated($request, $trip, asAdmin: true));
        $moved   = $trip->isDirty(['departs_at', 'from_place', 'destination']);
        $changed = array_keys($trip->getDirty());
        $this->saveWithMedia($request, $trip);
        $this->log('updated', $trip, "Trip {$trip->code} edited by admin" . ($changed ? ': ' . implode(', ', $changed) : ''));

        TripBoardUpdate::send($trip->user, 'Your trip was edited', "An admin changed \"{$trip->title}\". Please check it.", route('trip-board.show', $trip->slug));
        if ($moved) {
            $line = "\"{$trip->title}\" now leaves {$trip->from_place} for {$trip->destination} on " . $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') . '.';
            $trip->bookings()->whereIn('status', TripBooking::HOLDS_SEATS)->with('user')->get()
                ->each(function (TripBooking $b) use ($line, $trip) {
                    TripBoardUpdate::send($b->user, 'Your trip has changed', $line, route('trip-board.booking', $b->reference));
                    if ($b->isConfirmed()) {
                        TripSms::moved($b->setRelation('trip', $trip));
                    }
                });
        }

        return redirect()->route('admin.trips.show', $id)->with('success', $moved ? 'Trip saved. Passengers were told about the new route or time.' : 'Trip saved.');
    }

    public function approve(int $id): RedirectResponse
    {
        return $this->change($id, $this->approveTrip(...), 'approved', 'Trip approved and live.');
    }

    /** One decision for many trips. A trip it does not fit is skipped and counted. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['do' => 'required|in:approve,hide,show', 'ids' => 'required|array|min:1|max:200', 'ids.*' => 'integer']);
        $done = $skipped = 0;

        foreach (array_unique($data['ids']) as $id) {
            try {
                $this->apply((int) $id, fn (TripPost $trip) => match ($data['do']) {
                    'approve' => $this->approveTrip($trip),
                    'hide'    => $trip->status === TripPost::APPROVED ? $this->toggleTrip($trip) : throw new TripActionException('Not live.'),
                    'show'    => $trip->status === TripPost::HIDDEN ? $this->toggleTrip($trip) : throw new TripActionException('Not hidden.'),
                }, 'bulk ' . $data['do']);
                $done++;
            } catch (TripActionException|\Illuminate\Database\Eloquent\ModelNotFoundException) {
                $skipped++;
            }
        }

        return back()->with($done ? 'success' : 'error', "{$done} trip(s) changed." . ($skipped ? " {$skipped} skipped: not in the right state for this." : ''));
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:3|max:400']);

        return $this->change($id, function (TripPost $trip) use ($data) {
            if ($trip->status !== TripPost::PENDING) {
                throw new TripActionException('Only a waiting trip can be rejected. Hide or cancel a live one.');
            }
            if ($trip->seats_booked > 0) {
                throw new TripActionException('People have already booked this trip. Cancel it instead, so they are told and refunded.');
            }
            $trip->update(['status' => TripPost::REJECTED, 'admin_note' => $data['reason']]);
            TripBoardUpdate::send($trip->user, 'Your trip needs a change', "\"{$trip->title}\" was not approved. Reason: {$data['reason']}. You can edit it and send it again.", route('trip-board.edit', $trip->id));
        }, 'rejected', 'Trip rejected and the organizer was told.');
    }

    public function visibility(int $id): RedirectResponse
    {
        return $this->change($id, $this->toggleTrip(...), 'visibility', 'Trip visibility changed.');
    }

    /** Position, commission, platform discount and free boost of one trip. */
    public function controls(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'admin_priority'            => 'required|integer|min:0|max:999',
            'commission_rate'           => 'nullable|numeric|min:0|max:100',
            'platform_discount_percent' => 'required|numeric|min:0|max:100',
            'boosted_until'             => 'nullable|date',
        ]);
        $data['commission_rate'] ??= null;
        $data['boosted_until'] = ! empty($data['boosted_until']) ? \Illuminate\Support\Carbon::parse($data['boosted_until'], site_tz())->endOfDay()->utc() : null;

        return $this->change($id, fn (TripPost $trip) => $trip->update($data), 'controls', 'Trip controls saved. New bookings use them.');
    }

    public function cancel(Request $request, TripBookingService $bookings, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:3|max:250']);

        return $this->attempt(function () use ($bookings, $id, $data) {
            $trip = TripPost::findOrFail($id);
            $bookings->cancelTrip($trip, $data['reason']);
            $this->log('cancelled', $trip, $data['reason']);
        }, 'Trip cancelled. Paid seats are in the refund list.');
    }

    /** For good, with its files. A trip that people booked or paid for is a record: it can only be cancelled. */
    public function destroy(int $id): RedirectResponse
    {
        try {
            $files = DB::transaction(function () use ($id) {
                $trip = TripPost::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($trip->bookings()->exists() || TripPayment::where('trip_post_id', $id)->exists()) {
                    throw new TripActionException('This trip has bookings or payments, so it stays in the records. Hide or cancel it instead.');
                }
                $files = $trip->media()->pluck('path')->push($trip->banner)->filter()->all();
                $this->log('deleted', $trip, "Trip {$trip->code}: {$trip->title}");
                $trip->delete();

                return $files;
            });
        } catch (TripActionException $e) {
            return back()->with('error', $e->getMessage());
        }
        array_map(MediaService::delete(...), $files);

        return redirect()->route('admin.trips.list', ['tab' => 'all'])->with('success', 'Trip deleted.');
    }

    // ─── Bookings and money ───────────────────────────────────────────────

    public function bookings(Request $request): View
    {
        $status = $this->oneOf($request, 'status', [TripBooking::AWAITING_PAYMENT, TripBooking::REQUESTED, TripBooking::CONFIRMED, TripBooking::COMPLETED, TripBooking::CANCELLED, TripBooking::EXPIRED]);
        $pay    = $this->oneOf($request, 'pay', ['online', 'organizer']);
        $search = $this->search($request);

        return view('admin.trips.bookings', [
            'bookings' => TripBooking::with(['trip', 'user', 'organizer'])
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->when($pay !== '', fn ($q) => $q->where('payment_method', $pay === 'online' ? '=' : '!=', 'online'))
                ->when($search !== '', function ($q) use ($search) {
                    $like = $this->like($search);
                    $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('passenger_name', 'like', $like)->orWhere('passenger_phone', 'like', $like));
                })
                ->latest('id')->paginate($this->rows($request))->withQueryString(),
            'status' => $status, 'search' => $search, 'pay' => $pay,
            'counts' => TripBooking::groupBy('status')->selectRaw('status, COUNT(*) AS n')->pluck('n', 'status'),
            'sold'   => $this->seesSales() ? TripBooking::whereIn('status', self::SOLD)
                ->selectRaw('COALESCE(SUM(total_amount),0) AS sales, COALESCE(SUM(commission_amount),0) AS commission, COALESCE(SUM(seats),0) AS seats')->toBase()->first() : null,
        ]);
    }

    public function cancelBooking(Request $request, TripBookingService $bookings, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:3|max:200']);

        return $this->attempt(function () use ($bookings, $id, $data) {
            $booking = TripBooking::with('trip')->findOrFail($id);
            $bookings->cancel($booking, 'Admin: ' . $data['reason']);
            $this->log('cancelled', $booking, $booking->reference);
        }, 'Booking cancelled.');
    }

    public function payments(Request $request): View
    {
        $status  = $this->oneOf($request, 'status', [TripPayment::REFUND_DUE, TripPayment::REVIEW, TripPayment::PAID, TripPayment::REFUNDED, TripPayment::FAILED, TripPayment::INITIATED]);
        $purpose = $this->oneOf($request, 'purpose', ['booking', 'boost', 'commission']);
        $search  = $this->search($request);
        $for     = fn () => TripPayment::when($purpose !== '', fn ($q) => $q->where('purpose', $purpose));

        return view('admin.trips.payments', [
            'payments' => $for()->with(['user', 'trip', 'booking'])->when($status !== '', fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($q) use ($search) {
                    $like = $this->like($search);
                    $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('txn_id', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('phone', 'like', $like))
                        ->orWhereHas('booking', fn ($b) => $b->where('reference', 'like', $like)->orWhere('passenger_phone', 'like', $like)));
                })
                ->latest('id')->paginate($this->rows($request))->withQueryString(),
            'status'   => $status, 'purpose' => $purpose, 'search' => $search,
            'sums'     => $for()->groupBy('status')->selectRaw('status, COUNT(*) AS n, SUM(amount) AS total')->toBase()->get()->keyBy('status'),
            'todo'     => TripPayment::whereIn('status', [TripPayment::REFUND_DUE, TripPayment::REVIEW])->count(),
        ]);
    }

    /** The money was sent back in the gateway's merchant panel; record its reference here. */
    public function refunded(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['refund_reference' => 'required|string|min:4|max:100']);

        return $this->attempt(fn () => $this->markRefunded($id, $data['refund_reference']), 'Refund recorded.');
    }

    /** Send the money back through SSLCommerz, which took it, and record its reference. */
    public function gatewayRefund(SSLCommerzPaymentService $ssl, int $id): RedirectResponse
    {
        // A double click must not ask the gateway twice.
        $lock = Cache::lock("trip_gateway_refund_{$id}", 60);
        if (! $lock->get()) {
            return back()->with('error', 'This refund is already being sent. Please wait a moment.');
        }

        try {
            return $this->attempt(function () use ($ssl, $id) {
                $payment = TripPayment::findOrFail($id);
                if ($payment->status !== TripPayment::REFUND_DUE || $payment->gateway !== 'sslcommerz') {
                    throw new TripActionException('Only an SSLCommerz payment that waits for its refund can be sent back here.');
                }
                $bankId = (string) (($payment->gateway_response ?? [])['bank_tran_id'] ?? '');
                if ($bankId === '') {
                    throw new TripActionException('This payment has no bank transaction id on record. Refund it in the SSLCommerz panel, then write the reference here.');
                }

                // The same id on every try, so the gateway can see a repeat.
                $result = $ssl->refund($bankId, $payment->amount, "Trip payment {$payment->reference}", 'RF' . $payment->reference);
                $this->log('gateway_refund_' . $result['state'], $payment, "{$payment->reference} ৳{$payment->amount}: {$result['message']}");
                if (! $result['ok']) {
                    $payment->update(['note' => \Illuminate\Support\Str::limit($result['message'], 290)]);
                    throw new TripActionException($result['message']);
                }
                $this->markRefunded($id, (string) $result['reference']);
            }, 'Refund sent through SSLCommerz.');
        } finally {
            $lock->release();
        }
    }

    private function markRefunded(int $id, string $reference): void
    {
        $payment = DB::transaction(function () use ($id, $reference) {
            $payment = TripPayment::whereKey($id)->lockForUpdate()->firstOrFail();
            if (! in_array($payment->status, [TripPayment::REFUND_DUE, TripPayment::REVIEW], true)) {
                throw new TripActionException('This payment is not waiting for a refund.');
            }
            $payment->update(['status' => TripPayment::REFUNDED, 'refund_reference' => $reference, 'refunded_at' => now()]);
            $payment->booking()->where('payment_status', 'refund_due')->update(['payment_status' => 'refunded']);
            $this->log('refunded', $payment, "{$payment->reference} ৳{$payment->amount}, ref {$reference}");

            return $payment;
        });

        TripBoardUpdate::send($payment->user, 'Refund sent', "৳" . number_format($payment->amount, 2) . " for {$payment->reference} was refunded. Reference: {$reference}.", route('trip-board.mine', ['tab' => 'bookings']));
        if ($payment->booking) {
            TripSms::refunded($payment->booking, $payment->amount);
        }
    }

    public function payouts(Request $request): View
    {
        $status  = $this->oneOf($request, 'status', ['pending', 'paid', 'rejected']);
        $search  = $this->search($request);
        $payouts = TripPayout::with('user')->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $like = $this->like($search);
                $q->where(fn ($w) => $w->where('reference_number', 'like', $like)->orWhere('account_details', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)));
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate($this->rows($request))->withQueryString();

        return view('admin.trips.payouts', [
            'payouts' => $payouts, 'status' => $status, 'search' => $search,
            'sums'    => TripPayout::groupBy('status')->selectRaw('status, COUNT(*) AS n, SUM(amount) AS total')->toBase()->get()->keyBy('status'),
            'wallets' => $payouts->pluck('user_id')->unique()->mapWithKeys(fn ($id) => [$id => TripWallet::of($id)]),
        ]);
    }

    public function settlePayout(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status'           => 'required|in:paid,rejected',
            'reference_number' => 'required_if:status,paid|nullable|string|min:4|max:100',
            'note'             => 'required_if:status,rejected|nullable|string|max:300',
        ]);

        return $this->attempt(fn () => DB::transaction(function () use ($id, $data) {
            $userId = TripPayout::whereKey($id)->value('user_id') ?? abort(404);
            User::withTrashed()->whereKey($userId)->lockForUpdate()->first();
            $payout = TripPayout::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($payout->status !== 'pending') {
                throw new TripActionException('This withdrawal was already settled.');
            }
            if ($data['status'] === 'paid') {
                // Same four-eyes limit as hotel payouts.
                if ($payout->amount > (float) config('app.payout_super_admin_threshold', 100000) && ! auth()->user()->isSuperAdmin()) {
                    throw new TripActionException('A payout this large needs a super admin.');
                }
                if ($payout->user->trashed() || $payout->user->isBlocked()) {
                    throw new TripActionException('This member is archived, banned or suspended.');
                }
                // Commission can fall due after the request was made.
                if (TripWallet::of($userId)['balance'] < 0) {
                    throw new TripActionException('The organizer\'s balance no longer covers this withdrawal. Reject it.');
                }
                if (TripPayout::where('reference_number', $data['reference_number'])->where('status', 'paid')->exists()) {
                    throw new TripActionException('This transfer reference is already used.');
                }
            }

            $payout->update(['status' => $data['status'], 'reference_number' => $data['reference_number'] ?? null, 'note' => $data['note'] ?? null, 'processed_by' => auth()->id(), 'processed_at' => now()]);
            $this->log('payout ' . $data['status'], $payout, "Trip withdrawal #{$payout->id} ৳{$payout->amount}");
            TripBoardUpdate::send($payout->user, 'Withdrawal ' . $data['status'], 'Your withdrawal of ৳' . number_format($payout->amount, 2) . " is {$data['status']}." . ($data['status'] === 'paid' ? " Reference: {$data['reference_number']}." : " Note: {$data['note']}."), route('trip-board.mine', ['tab' => 'wallet']));
        }), 'Withdrawal updated.');
    }

    /** Reports from members, and the reviews passengers wrote. */
    public function feedback(Request $request): View
    {
        return view('admin.trips.feedback', [
            'open'    => TripReport::where('status', 'open')->count(),
            'hidden'  => TripReview::where('is_hidden', true)->count(),
            'average' => (float) TripReview::where('is_hidden', false)->avg('rating'),
            'reports' => TripReport::with(['trip.user', 'user'])->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")->latest('id')->paginate($this->rows($request), ['*'], 'page')->withQueryString(),
            'reviews' => TripReview::with(['trip', 'user', 'organizer'])->latest('id')->paginate($this->rows($request), ['*'], 'reviews_page')->withQueryString(),
        ]);
    }

    public function closeReport(int $id): RedirectResponse
    {
        TripReport::findOrFail($id)->update(['status' => 'closed']);

        return back()->with('success', 'Report closed.');
    }

    public function toggleReview(int $id): RedirectResponse
    {
        $review = TripReview::findOrFail($id);
        $review->update(['is_hidden' => ! $review->is_hidden]);
        $this->log($review->is_hidden ? 'hidden' : 'shown', $review, "Trip review #{$review->id}");

        return back()->with('success', $review->is_hidden ? 'Review hidden.' : 'Review shown.');
    }

    // ─── Organizers and rules ─────────────────────────────────────────────

    public function organizers(Request $request): View
    {
        $flags      = ['verified' => 'is_verified', 'auto' => 'auto_approve', 'blocked' => 'is_blocked'];
        $show       = $this->oneOf($request, 'show', array_keys($flags));
        $search     = $this->search($request);
        $organizers = TripOrganizer::with('user')->when($show !== '', fn ($q) => $q->where($flags[$show], true))->whereHas('user', function ($q) use ($search) {
            if ($search !== '') {
                $like = $this->like($search);
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            }
        })->latest('id')->paginate($this->rows($request))->withQueryString();

        return view('admin.trips.organizers', [
            'organizers' => $organizers, 'search' => $search, 'show' => $show,
            'counts'     => ['' => TripOrganizer::has('user')->count()] + array_map(fn ($column) => TripOrganizer::has('user')->where($column, true)->count(), $flags),
            'wallets'    => $organizers->pluck('user_id')->mapWithKeys(fn ($id) => [$id => TripWallet::of($id)]),
            'tripCounts' => TripPost::whereIn('user_id', $organizers->pluck('user_id'))->groupBy('user_id')->selectRaw('user_id, COUNT(*) as n')->pluck('n', 'user_id'),
        ]);
    }

    public function updateOrganizer(Request $request, int $id): RedirectResponse
    {
        $data      = $request->validate(['commission_rate' => 'nullable|numeric|min:0|max:100']);
        $organizer = TripOrganizer::findOrFail($id);
        $organizer->update([
            'commission_rate' => $data['commission_rate'] ?? null, 'is_verified' => $request->boolean('is_verified'),
            'auto_approve'    => $request->boolean('auto_approve'), 'is_blocked' => $request->boolean('is_blocked'),
        ]);
        $this->log('updated', $organizer, 'Trip organizer #' . $organizer->user_id . ': commission ' . ($organizer->commission_rate ?? 'default') . ($organizer->is_blocked ? ', blocked' : ''));

        return back()->with('success', 'Organizer saved. New bookings use the new commission.');
    }

    public function settings(): View
    {
        return view('admin.trips.settings', ['s' => TripSettings::all(), 'smsReady' => app(\App\Services\Sms\SmsGateway::class)->isConfigured(), 'messages' => \App\Models\SmsMessage::latest('id')->limit(15)->get()]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'trips_commission'        => 'required|numeric|min:0|max:100',
            'trips_order'             => ['required', Rule::in(array_keys(TripSettings::ORDERS))],
            'trips_beam'              => ['required', Rule::in(array_keys(TripSettings::BEAMS))],
            'trips_hold_minutes'      => 'required|integer|min:5|max:1440',
            'trips_free_cancel_hours' => 'required|integer|min:0|max:720',
            'trips_max_due'           => 'required|numeric|min:0|max:1000000',
            'trips_min_payout'        => 'required|numeric|min:1|max:100000',
            'trips_boost_price'       => 'required|numeric|min:0|max:100000',
            'trips_boost_max_days'    => 'required|integer|min:1|max:365',
        ]);
        foreach (['trips_enabled', 'trips_require_approval', 'trips_allow_pay_organizer', 'trips_boost_enabled', 'trips_sms', 'trips_reminder'] as $switch) {
            $data[$switch] = $request->boolean($switch) ? '1' : '0';
        }
        foreach ($data as $key => $value) {
            SiteSetting::set($key, (string) $value);
        }
        ActivityLog::create(['user_id' => auth()->id(), 'user_name' => auth()->user()->name, 'action' => 'updated', 'model_type' => 'TripSettings', 'description' => "Trip Board settings saved (commission {$data['trips_commission']}%)", 'ip_address' => $request->ip()]);

        return back()->with('success', 'Trip Board settings saved.');
    }

    // ─── Internals ────────────────────────────────────────────────────────

    private function tab(string $tab)
    {
        $live = fn () => TripPost::where('status', TripPost::APPROVED)->where('departs_at', '>', now());

        return match ($tab) {
            'waiting'   => TripPost::where('status', TripPost::PENDING)->where('departs_at', '>', now()),
            'open'      => TripPost::open(),
            'sold_out'  => $live()->whereColumn('seats_booked', '>=', 'seats_total'),
            'boosted'   => $live()->where('boosted_until', '>', now()),
            'hidden'    => TripPost::where('status', TripPost::HIDDEN),
            'completed' => TripPost::where('status', TripPost::COMPLETED),
            'rejected'  => TripPost::where('status', TripPost::REJECTED),
            'cancelled' => TripPost::whereIn('status', [TripPost::CANCELLED, TripPost::EXPIRED]),
            default     => TripPost::query(),
        };
    }

    /** @return array<string, int> Trips per tab, for all time or for departures in the period. */
    private function counts(?array $period = null): array
    {
        return collect(self::TABS)->map(fn ($label, $key) => $this->within($this->tab($key), 'departs_at', $period)->count())->all();
    }

    /** The chosen preset, or the dates typed in (?from, ?to). @return array{key:string, label:string, from:?\Illuminate\Support\Carbon, to:?\Illuminate\Support\Carbon} Local days as UTC times. */
    private function period(Request $request): array
    {
        $today = now(site_tz())->startOfDay();
        $first = filter_date('from');
        $last  = filter_date('to');

        if ($first || $last) {
            $key         = 'custom';
            [$from, $to] = [$first ? \Illuminate\Support\Carbon::parse($first, site_tz()) : null, $last ? \Illuminate\Support\Carbon::parse($last, site_tz()) : null];
        } else {
            $key         = $this->oneOf($request, 'period', array_keys(self::PERIODS)) ?: 'all';
            [$from, $to] = match ($key) {
                'today'      => [$today->copy(), $today->copy()],
                'last_7'     => [$today->copy()->subDays(6), $today->copy()],
                'this_month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
                'last_month' => [$today->copy()->startOfMonth()->subMonth(), $today->copy()->startOfMonth()->subDay()],
                'this_year'  => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
                default      => [null, null],
            };
        }

        return ['key' => $key, 'label' => self::PERIODS[$key] ?? 'Custom dates', 'from' => $from?->startOfDay()->utc(), 'to' => $to?->endOfDay()->utc()];
    }

    private function within($query, string $column, ?array $period)
    {
        return $query->when($period['from'] ?? null, fn ($q, $from) => $q->where($column, '>=', $from))
            ->when($period['to'] ?? null, fn ($q, $to) => $q->where($column, '<=', $to));
    }

    /** What the trips leaving in the period brought in. @return array{sales:float, commission:float, organizer:float, seats:int, boosts:float} */
    private function tripSummary(array $period): array
    {
        $trips = fn () => $this->within(TripPost::query(), 'departs_at', $period)->select('id');
        $sold  = TripBooking::whereIn('status', self::SOLD)->whereIn('trip_post_id', $trips())
            ->selectRaw('COALESCE(SUM(total_amount),0) AS sales, COALESCE(SUM(commission_amount),0) AS commission, COALESCE(SUM(organizer_amount),0) AS organizer, COALESCE(SUM(seats),0) AS seats')->toBase()->first();

        return [
            'sales'     => (float) $sold->sales, 'commission' => (float) $sold->commission, 'organizer' => (float) $sold->organizer, 'seats' => (int) $sold->seats,
            'boosts'    => (float) TripPayment::where('purpose', 'boost')->where('status', TripPayment::PAID)->whereIn('trip_post_id', $trips())->sum('amount'),
        ];
    }

    private function seesSales(): bool
    {
        return \App\Services\Auth\AdminAccess::canRoute(auth()->user(), 'admin.trips.index');
    }

    /** Rows per page. The choice is remembered for every Trip Board list; an export asks for full pages without changing it. */
    private function rows(Request $request): int
    {
        $asked = (int) $request->query('per_page');
        if (in_array($asked, self::ROWS, true)) {
            if (! $request->boolean('rows')) {
                $request->session()->put('admin_trips_rows', $asked);
            }

            return $asked;
        }

        return (int) $request->session()->get('admin_trips_rows', self::ROWS[0]);
    }

    private function search(Request $request): string
    {
        $search = $request->query('search', '');

        return is_string($search) ? trim($search) : '';
    }

    private function like(string $search): string
    {
        return '%' . addcslashes($search, '%_\\') . '%';
    }

    /** A filter value from the address, or '' when it is not one we offer. */
    private function oneOf(Request $request, string $key, array $allowed): string
    {
        return in_array($request->query($key), $allowed, true) ? $request->query($key) : '';
    }

    /** Confirmed seat sales per local day, empty days included. @return list<array{day:\Illuminate\Support\Carbon, sales:float, commission:float, seats:int}> */
    private function dailySales(int $days): array
    {
        $first = now(site_tz())->startOfDay()->subDays($days - 1);
        // Grouped by UTC minute in the database, then put on the local day here: right for every time zone and database.
        $rows  = TripBooking::whereIn('status', self::SOLD)->where('confirmed_at', '>=', $first->copy()->utc())
            ->selectRaw('SUBSTR(confirmed_at, 1, 16) AS minute, SUM(total_amount) AS sales, SUM(commission_amount) AS commission, SUM(seats) AS seats')
            ->groupByRaw('SUBSTR(confirmed_at, 1, 16)')->toBase()->get()
            ->groupBy(fn ($r) => \Illuminate\Support\Carbon::parse($r->minute, 'UTC')->timezone(site_tz())->toDateString());

        return array_map(function (int $i) use ($first, $rows) {
            $day = $first->copy()->addDays($i);
            $of  = $rows->get($day->toDateString(), collect());

            return ['day' => $day, 'sales' => (float) $of->sum('sales'), 'commission' => (float) $of->sum('commission'), 'seats' => (int) $of->sum('seats')];
        }, range(0, $days - 1));
    }

    /** @return array{sales:float, commission:float, boosts:float, seats:int, refunds:int, payouts:int, reports:int} */
    private function money(array $period): array
    {
        $sold = $this->within(TripBooking::whereIn('status', self::SOLD), 'confirmed_at', $period)
            ->selectRaw('COALESCE(SUM(total_amount),0) AS sales, COALESCE(SUM(commission_amount),0) AS commission, COALESCE(SUM(seats),0) AS seats')->toBase()->first();

        return [
            'sales'      => (float) $sold->sales,
            'commission' => (float) $sold->commission,
            'seats'      => (int) $sold->seats,
            'boosts'     => (float) $this->within(TripPayment::where('purpose', 'boost')->where('status', TripPayment::PAID), 'paid_at', $period)->sum('amount'),
            'refunds'    => TripPayment::whereIn('status', [TripPayment::REFUND_DUE, TripPayment::REVIEW])->count(),
            'payouts'    => TripPayout::where('status', 'pending')->count(),
            'reports'    => TripReport::where('status', 'open')->count(),
        ];
    }

    private function approveTrip(TripPost $trip): void
    {
        if (! in_array($trip->status, [TripPost::PENDING, TripPost::REJECTED], true) || $trip->hasDeparted()) {
            throw new TripActionException('Only a waiting or rejected trip that has not departed can be approved.');
        }
        $trip->update(['status' => TripPost::APPROVED, 'approved_at' => $trip->approved_at ?? now(), 'admin_note' => null, 'hidden_by_admin' => false]);
        TripBoardUpdate::send($trip->user, 'Your trip is live', "\"{$trip->title}\" was approved and is on the Trip Board now.", route('trip-board.show', $trip->slug));
    }

    private function toggleTrip(TripPost $trip): void
    {
        $trip->update(match ($trip->status) {
            TripPost::APPROVED => ['status' => TripPost::HIDDEN, 'hidden_by_admin' => true],
            TripPost::HIDDEN   => ['status' => TripPost::APPROVED, 'hidden_by_admin' => false, 'approved_at' => $trip->approved_at ?? now()],
            default            => throw new TripActionException('Only an approved trip can be hidden or shown.'),
        });
    }

    private function change(int $id, \Closure $change, string $action, string $done): RedirectResponse
    {
        return $this->attempt(fn () => $this->apply($id, $change, $action), $done);
    }

    private function apply(int $id, \Closure $change, string $action): void
    {
        DB::transaction(function () use ($id, $change, $action) {
            $trip = TripPost::whereKey($id)->lockForUpdate()->firstOrFail();
            $change($trip);
            $this->log($action, $trip, "Trip {$trip->code}: {$trip->title}");
        });
    }

    private function attempt(\Closure $action, string $done): RedirectResponse
    {
        try {
            $action();
        } catch (TripActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $done);
    }

    private function log(string $action, \Illuminate\Database\Eloquent\Model $model, string $description): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'user_name' => auth()->user()->name, 'action' => $action, 'model_type' => class_basename($model),
            'model_id' => $model->getKey(), 'description' => mb_substr($description, 0, 250), 'ip_address' => request()->ip(), 'user_agent' => mb_substr((string) request()->userAgent(), 0, 250),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\TripBooking;
use App\Models\TripPayment;
use App\Models\TripPost;
use App\Models\User;
use App\Notifications\TripBoardUpdate;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Every change of seats goes through here. The trip row is locked first, then the booking,
 * then the payment, so two people can never get the last seat and nothing deadlocks.
 */
class TripBookingService
{
    /** Hours an organizer has to answer a "pay the organizer" request. */
    private const REQUEST_HOURS = 24;

    /** @param array{seats:int, passenger_name:string, passenger_phone:string, note:?string, payment_method:string} $data */
    public function book(TripPost $trip, User $user, array $data): TripBooking
    {
        $booking = DB::transaction(function () use ($trip, $user, $data) {
            $trip = TripPost::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $this->releaseExpiredHolds($trip);

            if (! $trip->acceptsBookings()) {
                throw new TripActionException(__('This trip is not taking bookings now.'));
            }
            if ($trip->user_id === $user->id) {
                throw new TripActionException(__('This is your own trip.'));
            }
            if ($trip->bookings()->where('user_id', $user->id)->whereIn('status', [TripBooking::AWAITING_PAYMENT, TripBooking::REQUESTED])->exists()) {
                throw new TripActionException(__('You already have an unfinished booking on this trip. Finish or cancel it first.'));
            }
            if ($data['seats'] > $trip->seatsLeft()) {
                throw new TripActionException($trip->isSoldOut()
                    ? __('Sorry, the last seat was just taken.')
                    : __('Only :count seats are left.', ['count' => $trip->seatsLeft()]));
            }

            $online = $data['payment_method'] === TripBooking::ONLINE;
            if (! $online && ! TripSettings::allowPayOrganizer()) {
                throw new TripActionException(__('Please pay online for this trip.'));
            }

            $quote   = TripPricing::quote($trip, $data['seats']);
            $expires = $online ? now()->addMinutes(TripSettings::holdMinutes()) : now()->addHours(self::REQUEST_HOURS);

            $booking = TripBooking::create([
                'reference'       => $this->reference('TRB'),
                'trip_post_id'    => $trip->id,
                'user_id'         => $user->id,
                'organizer_id'    => $trip->user_id,
                'passenger_name'  => $data['passenger_name'],
                'passenger_phone' => $data['passenger_phone'],
                'note'            => $data['note'] ?? null,
                'payment_method'  => $data['payment_method'],
                'payment_status'  => 'unpaid',
                'status'          => $online ? TripBooking::AWAITING_PAYMENT : TripBooking::REQUESTED,
                'hold_expires_at' => $expires->min($trip->departs_at),
            ] + collect($quote)->except('list_total')->all());

            $trip->increment('seats_booked', $booking->seats);

            return $booking;
        }, 3);

        if ($booking->status === TripBooking::REQUESTED) {
            $this->tell($booking->organizer, 'New seat request', "{$booking->passenger_name} asked for {$booking->seats} seat(s) on \"{$booking->trip->title}\". Please accept or decline within " . self::REQUEST_HOURS . ' hours.', route('trip-board.mine', ['tab' => 'passengers']));
            TripSms::requested($booking, self::REQUEST_HOURS);
        }

        return $booking;
    }

    /** The organizer says yes to a "pay the organizer" request. */
    public function accept(TripBooking $booking): void
    {
        $this->locked($booking, function (TripPost $trip, TripBooking $booking) {
            if ($booking->status !== TripBooking::REQUESTED || $trip->hasDeparted()) {
                throw new TripActionException(__('This request is no longer open.'));
            }
            $booking->update(['status' => TripBooking::CONFIRMED, 'confirmed_at' => now(), 'hold_expires_at' => null]);
        });

        $this->tell($booking->user, 'Your seats are confirmed', "\"{$booking->trip->title}\": {$booking->seats} seat(s) confirmed. Pay ৳" . number_format($booking->total_amount, 2) . ' to the organizer. Phone: ' . $booking->trip->contact_phone . '. Your ticket: ' . $booking->ticketUrl(), route('trip-board.booking', $booking->reference));
        TripSms::confirmed($booking);
    }

    /** Cancel by the passenger, the organizer or an admin. Money already paid is queued for refund. */
    public function cancel(TripBooking $booking, string $reason, bool $byPassenger = false): void
    {
        $this->locked($booking, function (TripPost $trip, TripBooking $booking) use ($reason, $byPassenger) {
            $booking->setRelation('trip', $trip);
            if (! $booking->isCancellable()) {
                throw new TripActionException(__('This booking can no longer be cancelled.'));
            }
            if ($byPassenger && $booking->checked_in_at) {
                throw new TripActionException(__('You are already checked in. Please talk to the organizer.'));
            }
            if ($byPassenger && $booking->payment_status === 'paid' && now()->addHours(TripSettings::freeCancelHours())->gt($trip->departs_at)) {
                throw new TripActionException(__('A paid seat can be cancelled up to :hours hours before departure. Please contact support.', ['hours' => TripSettings::freeCancelHours()]));
            }
            $this->release($trip, $booking, TripBooking::CANCELLED, $reason);
        });

        $booking->refresh();
        $refund = $booking->payment_status === 'refund_due' ? ' The payment will be refunded.' : '';
        $this->tell($byPassenger ? $booking->organizer : $booking->user, 'Trip booking cancelled', "Booking {$booking->reference} on \"{$booking->trip->title}\" was cancelled. Reason: {$reason}." . $refund, route('trip-board.mine', ['tab' => $byPassenger ? 'passengers' : 'bookings']));
        TripSms::cancelled($booking, $byPassenger);
    }

    /** The organizer or an admin calls the whole trip off. */
    public function cancelTrip(TripPost $trip, string $reason): void
    {
        $cancelled = DB::transaction(function () use ($trip, $reason) {
            $trip = TripPost::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if (in_array($trip->status, [TripPost::CANCELLED, TripPost::COMPLETED, TripPost::EXPIRED], true) || $trip->hasDeparted()) {
                throw new TripActionException(__('This trip can no longer be cancelled.'));
            }

            $bookings = $trip->bookings()->whereIn('status', TripBooking::HOLDS_SEATS)->lockForUpdate()->get();
            $bookings->each(fn (TripBooking $b) => $this->release($trip, $b, TripBooking::CANCELLED, $reason));
            $trip->update(['status' => TripPost::CANCELLED, 'admin_note' => Str::limit($reason, 480)]);

            return $bookings;
        }, 3);

        $cancelled->each(fn (TripBooking $b) => $this->tell($b->user, 'Trip cancelled', "\"{$trip->title}\" was cancelled. Reason: {$reason}." . ($b->payment_status === 'refund_due' ? ' Your payment will be refunded.' : ''), route('trip-board.booking', $b->reference)));
        $cancelled->each(fn (TripBooking $b) => TripSms::cancelled($b));
    }

    /**
     * At the ghat: the ticket is used once. Undo is for a wrong tap.
     * Open from a day before departure until a day after the trip.
     */
    public function checkIn(TripBooking $booking, User $by, bool $undo = false): void
    {
        $this->locked($booking, function (TripPost $trip, TripBooking $booking) use ($by, $undo) {
            if (! $booking->isConfirmed()) {
                throw new TripActionException(__('This ticket is not valid: the booking is not confirmed.'));
            }
            if (now()->lt($trip->departs_at->copy()->subDay()) || now()->gt(($trip->returns_at ?? $trip->departs_at)->copy()->addDay())) {
                throw new TripActionException(__('Tickets can be checked from 24 hours before departure.'));
            }
            if (! $undo && $booking->checked_in_at) {
                throw new TripActionException(__('Already used: :name was checked in at :time.', ['name' => $booking->passenger_name, 'time' => $booking->checked_in_at->timezone(site_tz())->format('d M, h:i A')]));
            }
            $booking->update($undo ? ['checked_in_at' => null, 'checked_in_by' => null] : ['checked_in_at' => now(), 'checked_in_by' => $by->id]);
        });
    }

    /**
     * Apply verified money to a booking. Money that arrives when the seats are gone, or a second
     * payment for the same booking, is marked for refund instead of being lost.
     */
    public function settlePayment(TripPayment $payment, string $txnId, array $raw): void
    {
        $confirmed = false;
        $booking   = $payment->booking;

        $this->locked($booking, function (TripPost $trip, TripBooking $booking) use ($payment, $txnId, $raw, &$confirmed) {
            $payment = TripPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isSettled()) {
                return;
            }

            $live = $booking->status === TripBooking::AWAITING_PAYMENT;
            // Paid just after the hold ran out: the seats are taken back if they are still free.
            if ($booking->status === TripBooking::EXPIRED && $trip->acceptsBookings() && $trip->seatsLeft() >= $booking->seats) {
                $trip->increment('seats_booked', $booking->seats);
                $live = true;
            }

            $payment->update([
                'status' => $live ? TripPayment::PAID : TripPayment::REFUND_DUE, 'txn_id' => $txnId, 'gateway_response' => $raw, 'paid_at' => now(),
                'note'   => $live ? null : 'Paid after the booking was already closed or paid.',
            ]);
            if ($live) {
                $booking->update(['status' => TripBooking::CONFIRMED, 'payment_status' => 'paid', 'confirmed_at' => now(), 'hold_expires_at' => null, 'cancel_reason' => null]);
                $confirmed = true;
            }
        });

        if ($confirmed) {
            $this->tell($booking->user, 'Your seats are confirmed', "\"{$booking->trip->title}\": {$booking->seats} seat(s) paid and confirmed. Organizer phone: {$booking->trip->contact_phone}. Your ticket: {$booking->ticketUrl()}", route('trip-board.booking', $booking->reference));
            $this->tell($booking->organizer, 'New paid booking', "{$booking->passenger_name} ({$booking->passenger_phone}) booked and paid for {$booking->seats} seat(s) on \"{$booking->trip->title}\".", route('trip-board.mine', ['tab' => 'passengers']));
            TripSms::confirmed($booking);
            TripSms::paid($booking);
        }
    }

    /** Scheduled: free unpaid seats, close departed trips, remind travellers. @return array{released:int, closed:int, reminded:int} */
    public function process(): array
    {
        $released = 0;
        TripPost::whereHas('bookings', fn ($q) => $this->expired($q))->pluck('id')->each(function ($id) use (&$released) {
            $released += DB::transaction(fn () => $this->releaseExpiredHolds(TripPost::whereKey($id)->lockForUpdate()->firstOrFail()), 3);
        });

        $closed = TripPost::whereIn('status', [TripPost::PENDING, TripPost::REJECTED])->where('departs_at', '<=', now())->update(['status' => TripPost::EXPIRED]);

        TripPost::whereIn('status', [TripPost::APPROVED, TripPost::HIDDEN])
            ->whereRaw('COALESCE(returns_at, departs_at) <= ?', [now()->toDateTimeString()])
            ->pluck('id')->each(function ($id) use (&$closed) {
                DB::transaction(function () use ($id) {
                    $trip = TripPost::whereKey($id)->lockForUpdate()->firstOrFail();
                    $trip->bookings()->where('status', TripBooking::CONFIRMED)->update(['status' => TripBooking::COMPLETED]);
                    $trip->update(['status' => $trip->approved_at && ! $trip->is_demo ? TripPost::COMPLETED : TripPost::EXPIRED]);
                }, 3);
                $closed++;
            });

        return ['released' => $released, 'closed' => $closed, 'reminded' => TripSettings::reminder() ? $this->remind() : 0];
    }

    /** Once per booking, in the last 24 hours before departure and only between 9 in the morning and 9 at night. */
    private function remind(): int
    {
        $hour = now()->timezone(site_tz())->hour;
        if ($hour < 9 || $hour >= 21) {
            return 0;
        }

        $sent = 0;
        TripPost::whereIn('status', [TripPost::APPROVED, TripPost::HIDDEN])->where('departs_at', '>', now())->where('departs_at', '<=', now()->addDay())
            ->whereHas('bookings', fn ($q) => $q->where('status', TripBooking::CONFIRMED))->with('user')->get()
            ->each(function (TripPost $trip) use (&$sent) {
                $bookings = $trip->bookings()->where('status', TripBooking::CONFIRMED)->with('user')->get();
                $when     = $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A');

                foreach ($bookings->whereNull('reminded_at') as $booking) {
                    // Marked first: a second run at the same moment finds nothing to send.
                    if (! TripBooking::whereKey($booking->id)->whereNull('reminded_at')->update(['reminded_at' => now()])) {
                        continue;
                    }
                    // Someone who booked in the last hours has just been told all this.
                    if ($booking->confirmed_at?->gt(now()->subHours(6))) {
                        continue;
                    }
                    $booking->setRelation('trip', $trip);
                    $this->tell($booking->user, 'Your trip is coming up', "\"{$trip->title}\" leaves on {$when}." . ($trip->meeting_point ? " Meet at: {$trip->meeting_point}." : '') . " Organizer phone: {$trip->contact_phone}. Show this ticket: {$booking->ticketUrl()}", route('trip-board.booking', $booking->reference));
                    TripSms::reminder($booking);
                    $sent++;
                }

                if (TripPost::whereKey($trip->id)->whereNull('reminded_at')->toBase()->update(['reminded_at' => now()])) {
                    $seats = (int) $bookings->sum('seats');
                    $this->tell($trip->user, 'Your trip leaves soon', "\"{$trip->title}\" leaves on {$when} with {$bookings->count()} booking(s), {$seats} seat(s). Check the tickets here: " . route('trip-board.checkin', $trip->id), route('trip-board.checkin', $trip->id));
                    TripSms::organizerReminder($trip, $seats);
                }
            });

        return $sent;
    }

    public function reference(string $prefix): string
    {
        return $prefix . Str::upper(Str::random(10));
    }

    private function expired($query)
    {
        return $query->whereIn('status', [TripBooking::AWAITING_PAYMENT, TripBooking::REQUESTED])->where('hold_expires_at', '<=', now());
    }

    /** The caller holds the lock on the trip. */
    private function releaseExpiredHolds(TripPost $trip): int
    {
        $bookings = $this->expired($trip->bookings())->lockForUpdate()->get();
        $bookings->each(fn (TripBooking $b) => $this->release($trip, $b, TripBooking::EXPIRED, 'Not paid or answered in time'));

        return $bookings->count();
    }

    /** The caller holds the locks on the trip and the booking. */
    private function release(TripPost $trip, TripBooking $booking, string $status, string $reason): void
    {
        $trip->update(['seats_booked' => max(0, $trip->seats_booked - $booking->seats)]);

        $paid = $booking->payment_status === 'paid';
        $booking->update(['status' => $status, 'cancel_reason' => Str::limit($reason, 290), 'payment_status' => $paid ? 'refund_due' : $booking->payment_status, 'hold_expires_at' => null]);
        if ($paid) {
            $booking->payments()->where('status', TripPayment::PAID)->update(['status' => TripPayment::REFUND_DUE, 'note' => Str::limit("Booking cancelled: {$reason}", 290)]);
        }
    }

    /** @param Closure(TripPost, TripBooking): void $change */
    private function locked(TripBooking $booking, Closure $change): void
    {
        DB::transaction(function () use ($booking, $change) {
            $trip = TripPost::whereKey($booking->trip_post_id)->lockForUpdate()->firstOrFail();
            $change($trip, TripBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail());
        }, 3);
    }

    private function tell(?User $user, string $subject, string $line, string $url): void
    {
        TripBoardUpdate::send($user, $subject, $line, $url);
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PackageBooking;
use App\Models\TransferBooking;
use App\Services\Booking\BookingLifecycleService;
use Illuminate\Http\Request;

class UserDashboardController extends Controller
{
    public function __construct(private readonly BookingLifecycleService $lifecycle) {}

    public function bookings(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            if (session()->has('last_booking_ref')) {
                $bookings = Booking::with(['property', 'room', 'addons'])
                    ->where('booking_reference', session('last_booking_ref'))
                    ->latest()
                    ->paginate(10);

                return view('pages.user-bookings', compact('bookings'));
            }

            return redirect()->route('login')->with('info', 'Please sign in to view your reservations.');
        }

        $owned = $this->ownedBy($user);

        $query = Booking::with(['property', 'room', 'addons'])
            ->where(fn ($q) => $owned($q, 'guest_email'));

        $searchRef = trim((string) $request->input('reference'));
        if ($searchRef !== '') {
            // Escape LIKE wildcards so "%" cannot be used to list everything slowly.
            $query->where('booking_reference', 'like', '%' . addcslashes($searchRef, '%_\\') . '%');
        }

        $bookings = $query->latest()->paginate(10)->withQueryString();

        $packageBookings = PackageBooking::with('package')
            ->where(fn ($q) => $owned($q, 'guest_email'))
            ->latest()->take(10)->get();

        $transferBookings = TransferBooking::where(fn ($q) => $owned($q, 'passenger_email'))
            ->latest()->take(10)->get();

        return view('pages.user-bookings', compact('bookings', 'packageBookings', 'transferBookings'));
    }

    public function cancelBooking(Request $request, string $reference)
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Please sign in to cancel your booking.');
        }

        $request->validate(['cancellation_reason' => 'nullable|string|max:500']);

        $booking = Booking::where('booking_reference', $reference)->with(['property', 'room'])->firstOrFail();

        if (! $this->owns($user, $booking) && ! \App\Services\Auth\AdminAccess::can($user, 'bookings.edit')) {
            abort(403, 'Unauthorized booking cancellation request.');
        }

        // One cancellation path for the whole site: terms, refund, ledger and inventory
        // are all handled by the lifecycle service.
        $terms = $this->lifecycle->cancellationTerms($booking);
        if (! $terms['allowed']) {
            return back()->with('error', $terms['reason']);
        }

        $wasPaid = $booking->payment_status === 'paid' || $booking->holdsDeposit();
        $reason  = trim(strip_tags((string) $request->input('cancellation_reason')));

        if (! $this->lifecycle->cancel($booking, $reason !== '' ? "Cancelled by guest: {$reason}" : 'Cancelled by guest')) {
            return back()->with('error', 'This reservation cannot be cancelled in its current state.');
        }

        $message = "Booking #{$reference} has been cancelled.";
        if ($wasPaid) {
            $message .= $terms['refundable']
                ? ' Your refund has been initiated and will reach your original payment method within 7-10 working days.'
                : ' This rate is non-refundable, so no refund is due under the booking terms.';
        }

        return back()->with('success', $message);
    }

    /**
     * Bookings a user may see: their own, plus guest bookings made with their e-mail
     * address once that address is verified (an unverified address proves nothing).
     */
    private function ownedBy($user): \Closure
    {
        $email = $user->email_verified_at ? strtolower(trim((string) $user->email)) : '';

        return function ($q, string $emailColumn) use ($user, $email) {
            $q->where('user_id', $user->id);
            if ($email !== '') {
                $q->orWhere($emailColumn, $email);
            }
        };
    }

    private function owns($user, Booking $booking): bool
    {
        if ((int) $booking->user_id === (int) $user->id) {
            return true;
        }

        return $user->email_verified_at
            && $booking->guest_email
            && strtolower(trim((string) $booking->guest_email)) === strtolower(trim((string) $user->email));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use App\Models\TripPost;
use App\Models\TripReview;
use App\Services\Trips\TripActionException;
use App\Services\Trips\TripBookingService;
use App\Services\Trips\TripPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Booking seats on a trip, and answering the requests. */
class TripBookingController extends Controller
{
    public function __construct(private readonly TripBookingService $bookings, private readonly TripPaymentService $payments) {}

    public function store(Request $request, string $slug): RedirectResponse
    {
        $trip = TripPost::where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'seats'           => 'required|integer|min:1|max:20',
            'passenger_name'  => 'required|string|min:2|max:100',
            'passenger_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'note'            => 'nullable|string|max:500',
            'pay'             => 'required|in:sslcommerz,bkash,pay_organizer',
        ]);
        $online = $data['pay'] !== 'pay_organizer';

        try {
            if ($online && ! isset($this->payments->gateways()[$data['pay']])) {
                throw new TripActionException(__('Online payment is not available right now.'));
            }
            $booking = $this->bookings->book($trip, $request->user(), ['seats' => (int) $data['seats'], 'payment_method' => $online ? TripBooking::ONLINE : TripBooking::PAY_ORGANIZER] + $data);
        } catch (TripActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $online
            ? $this->sendToGateway($booking, $data['pay'])
            : redirect()->route('trip-board.booking', $booking->reference)->with('success', __('Request sent. The organizer will confirm your seats.'));
    }

    /** GET /trip-board/booking/{reference} */
    public function show(Request $request, string $reference): View
    {
        $booking = TripBooking::where('reference', $reference)->with(['trip.media', 'trip.user', 'user', 'organizer', 'review'])->firstOrFail();
        abort_unless(in_array($request->user()->id, [$booking->user_id, $booking->organizer_id], true) || $request->user()->isAdmin(), 404);

        return view('trips.booking', ['booking' => $booking, 'gateways' => $this->payments->gateways()]);
    }

    public function pay(Request $request, string $reference): RedirectResponse
    {
        $data = $request->validate(['gateway' => 'required|string|max:20']);

        return $this->sendToGateway($this->passengers($request, $reference), $data['gateway']);
    }

    public function cancel(Request $request, string $reference): RedirectResponse
    {
        return $this->attempt(fn () => $this->bookings->cancel($this->passengers($request, $reference), 'Cancelled by the passenger', true), __('Booking cancelled.'));
    }

    public function accept(Request $request, string $reference): RedirectResponse
    {
        return $this->attempt(fn () => $this->bookings->accept($this->organizers($request, $reference)), __('Seats confirmed.'));
    }

    public function decline(Request $request, string $reference): RedirectResponse
    {
        $data = $request->validate(['reason' => 'nullable|string|max:200']);

        return $this->attempt(fn () => $this->bookings->cancel($this->organizers($request, $reference), 'Organizer: ' . (($data['reason'] ?? '') ?: 'seats not available')), __('Booking cancelled.'));
    }

    /** A passenger rates the organizer after the trip. Sending again changes the same review. */
    public function review(Request $request, string $reference): RedirectResponse
    {
        $data    = $request->validate(['rating' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:1000']);
        $booking = $this->passengers($request, $reference);
        if ($booking->status !== TripBooking::COMPLETED) {
            return back()->with('error', __('You can review a trip after it is completed.'));
        }

        TripReview::updateOrCreate(['trip_booking_id' => $booking->id], $data + ['trip_post_id' => $booking->trip_post_id, 'organizer_id' => $booking->organizer_id, 'user_id' => $booking->user_id]);

        return back()->with('success', __('Thank you for your review.'));
    }

    private function sendToGateway(TripBooking $booking, string $gateway): RedirectResponse
    {
        try {
            return redirect()->away($this->payments->start($this->payments->forBooking($booking, $gateway)));
        } catch (TripActionException $e) {
            return redirect()->route('trip-board.booking', $booking->reference)->with('error', $e->getMessage());
        }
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

    private function passengers(Request $request, string $reference): TripBooking
    {
        return TripBooking::where('user_id', $request->user()->id)->where('reference', $reference)->with('trip')->firstOrFail();
    }

    private function organizers(Request $request, string $reference): TripBooking
    {
        return TripBooking::where('organizer_id', $request->user()->id)->where('reference', $reference)->with('trip')->firstOrFail();
    }
}

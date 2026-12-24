<?php

declare(strict_types=1);

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use App\Models\TripPost;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Trips\TripActionException;
use App\Services\Trips\TripBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The passenger's ticket, and checking it at the ghat. */
class TripTicketController extends Controller
{
    /** Opens for whoever holds the link, so a ticket can be sent to the person who travels. */
    public function show(Request $request, string $code): View
    {
        $booking = TripBooking::where('ticket_code', $code)->with('trip.user')->firstOrFail();

        return view('trips.ticket', ['booking' => $booking, 'trip' => $booking->trip, 'mayCheck' => self::mayCheck($request->user(), $booking->trip)]);
    }

    /** The organizer's list on the day of the trip. */
    public function list(Request $request, int $id): View
    {
        $trip = TripPost::findOrFail($id);
        abort_unless(self::mayCheck($request->user(), $trip), 404);

        return view('trips.checkin', [
            'trip' => $trip,
            'rows' => $trip->bookings()->whereIn('status', [TripBooking::CONFIRMED, TripBooking::COMPLETED])->orderBy('passenger_name')->orderBy('id')->get(),
        ]);
    }

    /** A scanned ticket link, a typed booking number, or a tap in the list. */
    public function check(Request $request, TripBookingService $bookings, int $id): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['code' => 'required|string|max:300', 'undo' => 'nullable|boolean']);
        $trip = TripPost::findOrFail($id);
        abort_unless(self::mayCheck($request->user(), $trip), 404);

        $code = trim($data['code']);
        $code = preg_match('#/ticket/([A-Za-z0-9]+)#', $code, $m) ? $m[1] : $code;

        try {
            $booking = TripBooking::where('ticket_code', $code)->orWhere('reference', strtoupper($code))->first();
            if (! $booking || $booking->trip_post_id !== $trip->id) {
                throw new TripActionException($booking ? __('This ticket is for another trip.') : __('No ticket found with this code.'));
            }
            $bookings->checkIn($booking, $request->user(), $request->boolean('undo'));
            $booking->refresh();
            $result = ['ok' => true, 'message' => $booking->checked_in_at
                ? __(':name is on board, :count seat(s).', ['name' => $booking->passenger_name, 'count' => $booking->seats])
                : __('Check-in of :name was undone.', ['name' => $booking->passenger_name])];
        } catch (TripActionException $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }

        return $request->expectsJson()
            ? response()->json($result + ['id' => $booking?->id, 'time' => $booking?->checked_in_at?->timezone(site_tz())->format('h:i A')])
            : back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private static function mayCheck(?User $user, TripPost $trip): bool
    {
        return $user && ($user->id === $trip->user_id || AdminAccess::canRoute($user, 'admin.trips.bookings.cancel', 'POST'));
    }
}

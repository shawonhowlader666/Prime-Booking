<?php

declare(strict_types=1);

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use App\Models\TripOrganizer;
use App\Models\TripPayout;
use App\Models\TripPost;
use App\Services\Media\MediaService;
use App\Services\Trips\TripActionException;
use App\Services\Trips\TripBookingService;
use App\Services\Trips\TripPaymentService;
use App\Services\Auth\AdminAccess;
use App\Services\Trips\TripSettings;
use App\Services\Trips\TripWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A member's own side of the Trip Board: post, edit, seats, visibility, boost, wallet. */
class TripPostController extends Controller
{
    use SavesTripPosts;

    /** GET /trip-board/my */
    public function mine(Request $request, TripPaymentService $payments): View
    {
        $user = $request->user();
        $tab  = in_array($request->query('tab'), ['trips', 'passengers', 'bookings', 'wallet', 'profile'], true) ? $request->query('tab') : 'trips';

        return view('trips.mine', [
            'tab'       => $tab,
            'counts'    => [
                'trips'      => TripPost::where('user_id', $user->id)->count(),
                'passengers' => TripBooking::where('organizer_id', $user->id)->where('status', TripBooking::REQUESTED)->count(),
                'bookings'   => TripBooking::where('user_id', $user->id)->count(),
            ],
            'rows'      => match ($tab) {
                'trips'      => TripPost::where('user_id', $user->id)->with(['media', 'user', 'organizer'])->latest('id')->paginate(10)->withQueryString(),
                'passengers' => TripBooking::where('organizer_id', $user->id)->whereNotIn('status', [TripBooking::EXPIRED, TripBooking::AWAITING_PAYMENT])->with(['trip', 'review'])->latest('id')->paginate(15)->withQueryString(),
                'bookings'   => TripBooking::where('user_id', $user->id)->with('trip')->latest('id')->paginate(15)->withQueryString(),
                'wallet'     => TripPayout::where('user_id', $user->id)->latest('id')->paginate(15)->withQueryString(),
                default      => null,
            },
            'wallet'    => TripWallet::of($user->id),
            'gateways'  => $payments->gateways(),
            'organizer' => TripOrganizer::where('user_id', $user->id)->first(),
        ]);
    }

    /** GET /trip-board/post */
    public function create(Request $request): View|RedirectResponse
    {
        if ($error = $this->postingBlocked($request)) {
            return redirect()->route('trip-board.mine', ['tab' => 'wallet'])->with('error', $error);
        }

        // ?copy=ID starts from one of the member's earlier trips; dates and files are given again.
        $copy = $request->integer('copy') ? TripPost::where('user_id', $request->user()->id)->find($request->integer('copy')) : null;
        $trip = new TripPost($copy
            ? $copy->only(['type', 'title', 'from_place', 'destination', 'meeting_point', 'description', 'inclusions', 'contact_phone', 'seats_total', 'price_per_seat', 'discount_percent', 'video_url'])
            : ['type' => 'nouka', 'contact_phone' => $request->user()->phone, 'discount_percent' => 0]);

        return view('trips.form', ['trip' => $trip, 'limits' => self::limits()]);
    }

    /** POST /trip-board/post */
    public function store(Request $request): RedirectResponse
    {
        if ($error = $this->postingBlocked($request)) {
            return redirect()->route('trip-board.mine', ['tab' => 'wallet'])->with('error', $error);
        }

        $data = $this->validated($request, new TripPost());
        $live = $this->liveAtOnce($request);

        $trip = new TripPost($data + ['user_id' => $request->user()->id, 'status' => $live ? TripPost::APPROVED : TripPost::PENDING, 'approved_at' => $live ? now() : null]);
        $this->saveWithMedia($request, $trip);

        return redirect()->route('trip-board.mine')->with('success', $live ? __('Your trip is live on the board.') : __('Your trip was sent. It goes live after an admin approves it.'));
    }

    /** No waiting for a trusted organizer, or for an admin who could approve the trip anyway. */
    private function liveAtOnce(Request $request): bool
    {
        $user = $request->user();

        return TripOrganizer::for($user)->auto_approve || ! TripSettings::requireApproval()
            || ($user->isAdmin() && AdminAccess::canRoute($user, 'admin.trips.approve'));
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        $trip = $this->own($request, $id);
        if (! $trip->isEditable()) {
            return redirect()->route('trip-board.mine')->with('error', __('This trip can no longer be edited.'));
        }

        return view('trips.form', ['trip' => $trip->load('media'), 'limits' => self::limits()]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $trip = $this->own($request, $id);
        if (! $trip->isEditable()) {
            return redirect()->route('trip-board.mine')->with('error', __('This trip can no longer be edited.'));
        }

        $trip->fill($this->validated($request, $trip));

        // Changed content is checked again, unless this organizer is trusted. An admin's "hidden" stays.
        $live = $this->liveAtOnce($request);
        if (! $trip->hidden_by_admin) {
            if (! $live) {
                $trip->status = TripPost::PENDING;
            } elseif ($trip->status !== TripPost::HIDDEN) {
                $trip->fill(['status' => TripPost::APPROVED, 'approved_at' => $trip->approved_at ?? now(), 'admin_note' => null]);
            }
        }
        $this->saveWithMedia($request, $trip);

        return redirect()->route('trip-board.mine')->with('success', $trip->status === TripPost::PENDING ? __('Changes saved. An admin will check the trip again.') : __('Changes saved.'));
    }

    /** Seats sold outside the site: the organizer lowers or raises the total without a new check. */
    public function seats(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['seats_total' => 'required|integer|min:1|max:500']);

        return $this->change($request, $id, function (TripPost $trip) use ($data) {
            if (! $trip->isEditable()) {
                throw new TripActionException(__('This trip can no longer be edited.'));
            }
            if ($data['seats_total'] < $trip->seats_booked) {
                throw new TripActionException(__(':count seats are already booked here.', ['count' => $trip->seats_booked]));
            }
            $trip->update(['seats_total' => $data['seats_total']]);
        }, __('Seats updated.'));
    }

    /** GET /trip-board/post/{id}/passengers.csv — the list to carry on the trip. */
    public function passengers(Request $request, int $id): StreamedResponse
    {
        $trip = $this->own($request, $id);
        $rows = $trip->bookings()->whereIn('status', [TripBooking::CONFIRMED, TripBooking::COMPLETED])->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Bangla names
            fputcsv($out, ['Booking', 'Passenger', 'Phone', 'Seats', 'Total BDT', 'Payment', 'On board', 'Note']);
            foreach ($rows as $b) {
                fputcsv($out, csv_row([$b->reference, $b->passenger_name, $b->passenger_phone, $b->seats, $b->total_amount, $b->payment_method === TripBooking::ONLINE ? 'Paid online' : 'Collect from passenger', $b->checked_in_at ? 'Yes' : '', (string) $b->note]));
            }
            fclose($out);
        }, "passengers-{$trip->code}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function visibility(Request $request, int $id): RedirectResponse
    {
        return $this->change($request, $id, function (TripPost $trip) {
            if ($trip->hidden_by_admin) {
                throw new TripActionException(__('An admin has hidden this trip. Please contact support.'));
            }
            $trip->update(['status' => match ($trip->status) {
                TripPost::APPROVED => TripPost::HIDDEN,
                TripPost::HIDDEN   => TripPost::APPROVED,
                default            => throw new TripActionException(__('Only an approved trip can be shown or hidden.')),
            }]);
        }, __('Changes saved.'));
    }

    public function cancel(Request $request, TripBookingService $bookings, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:3|max:250']);
        try {
            $bookings->cancelTrip($this->own($request, $id), $data['reason']);
        } catch (TripActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Trip cancelled. Everyone who booked was told.'));
    }

    public function boost(Request $request, TripPaymentService $payments, int $id): RedirectResponse
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:' . TripSettings::boostMaxDays(), 'gateway' => 'required|string|max:20']);
        try {
            return redirect()->away($payments->start($payments->forBoost($this->own($request, $id), (int) $data['days'], $data['gateway'])));
        } catch (TripActionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function payout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount'          => 'required|numeric|min:' . TripSettings::minPayout() . '|max:9999999',
            'method'          => ['required', Rule::in(array_keys(TripPayout::METHODS))],
            'account_details' => 'required|string|min:6|max:200',
        ]);
        try {
            TripWallet::requestPayout($request->user(), (float) $data['amount'], $data['method'], $data['account_details']);
        } catch (TripActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Withdrawal request sent.'));
    }

    public function payCommission(Request $request, TripPaymentService $payments): RedirectResponse
    {
        $data = $request->validate(['gateway' => 'required|string|max:20']);
        try {
            return redirect()->away($payments->start($payments->forCommission($request->user(), $data['gateway'])));
        } catch (TripActionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function profile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'about'  => 'nullable|string|max:1500',
            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . self::limits()['image'] * 1024,
        ]);

        $organizer = TripOrganizer::for($request->user());
        $old       = $organizer->banner;
        $organizer->about = $data['about'] ?? null;
        if ($request->hasFile('banner')) {
            $organizer->banner = MediaService::uploadImage($request->file('banner'), 'trips/profiles');
        }
        $organizer->save();
        if ($old && $old !== $organizer->banner) {
            MediaService::delete($old);
        }

        return back()->with('success', __('Profile saved.'));
    }

    // ─── Internals ────────────────────────────────────────────────────────

    private function own(Request $request, int $id): TripPost
    {
        return TripPost::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function change(Request $request, int $id, \Closure $change, string $done): RedirectResponse
    {
        try {
            DB::transaction(fn () => $change(TripPost::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($id)));
        } catch (TripActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $done);
    }

    private function postingBlocked(Request $request): ?string
    {
        if (TripOrganizer::where('user_id', $request->user()->id)->where('is_blocked', true)->exists()) {
            return __('Your account cannot post trips now. Please contact support.');
        }
        $owes = TripWallet::of($request->user()->id)['owes'];

        return $owes > TripSettings::maxDue()
            ? __('Please pay the commission you owe (৳:amount) before posting a new trip.', ['amount' => number_format($owes, 2)])
            : null;
    }
}

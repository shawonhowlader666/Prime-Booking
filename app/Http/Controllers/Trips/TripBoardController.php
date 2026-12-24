<?php

declare(strict_types=1);

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use App\Models\TripOrganizer;
use App\Models\TripPost;
use App\Models\TripReport;
use App\Models\TripReview;
use App\Models\TripSlide;
use App\Models\User;
use App\Services\Geo\BangladeshPlaceSearch;
use App\Services\Trips\TripGuides;
use App\Services\Trips\TripPaymentService;
use App\Services\Trips\TripPricing;
use App\Services\Trips\TripSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The public side of the Trip Board: the board, one trip, an organizer's profile. */
class TripBoardController extends Controller
{
    private const SORTS = ['departure', 'price_low', 'price_high', 'newest'];

    /** GET /trip-board */
    public function index(Request $request): View
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim(mb_substr($request->query($key), 0, 100)) : '';
        $filters = ['q' => $text('q'), 'from' => $text('from'), 'type' => $text('type'), 'date' => filter_date('date'), 'seats' => max(0, min(50, (int) $text('seats'))), 'sort' => $text('sort')];
        $like = fn (string $value) => '%' . addcslashes($value, '%_\\') . '%';
        // "Durgapur, Netrokona" also finds a trip that only says "Durgapur"; a name typed in Bangla finds its English one.
        $place = function ($query, string $column, string $value) use ($like) {
            if (preg_match('/[\x{0980}-\x{09FF}]/u', $value)) {
                $query->where($column, 'like', $like($value));
                $value = app(BangladeshPlaceSearch::class)->search($value, 1)[0]['name'] ?? $value;
            }
            $first = trim(explode(',', $value)[0]);

            return $query->orWhere($column, 'like', $like($value))
                ->when($first !== $value && $first !== '', fn ($q) => $q->orWhere(fn ($w) => $w->where($column, 'like', $like($first))->where($column, 'not like', '%,%')));
        };

        $query = TripPost::open()->with(['user', 'organizer', 'media'])
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $place($w, 'destination', $filters['q'])->orWhere('title', 'like', $like($filters['q']))->orWhere('code', $filters['q'])))
            ->when($filters['from'] !== '', fn ($q) => $q->where(fn ($w) => $place($w, 'from_place', $filters['from'])))
            ->when(isset(TripPost::TYPES[$filters['type']]), fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['date'], fn ($q, $date) => $q->whereBetween('departs_at', [
                \Illuminate\Support\Carbon::parse($date, site_tz())->startOfDay()->utc(), \Illuminate\Support\Carbon::parse($date, site_tz())->endOfDay()->utc(),
            ]))
            ->when($filters['seats'] > 1, fn ($q) => $q->whereRaw('seats_total - seats_booked >= ?', [$filters['seats']]));

        match (in_array($filters['sort'], self::SORTS, true) ? $filters['sort'] : '') {
            'departure'  => $query->orderBy('departs_at'),
            'price_low'  => $query->orderByRaw('price_per_seat * (100 - discount_percent) * (100 - platform_discount_percent)'),
            'price_high' => $query->orderByRaw('price_per_seat * (100 - discount_percent) * (100 - platform_discount_percent) DESC'),
            'newest'     => $query->orderByDesc('approved_at')->orderByDesc('id'),
            default      => $query->boardOrder(),
        };

        return view('trips.index', ['trips' => $query->paginate(10)->withQueryString(), 'filters' => $filters, 'slides' => TripSlide::where('is_active', true)->inOrder()->get()]);
    }

    /** GET /trip-board/to/{place} and /bn/trip-board/to/{place} — one destination: its open trips and what to know. */
    public function guide(string $place): View
    {
        $guide = TripGuides::all()[$place] ?? abort(404);
        $trips = TripGuides::trips($place)->with(['user', 'organizer', 'media'])->boardOrder()->limit(20)->get();

        return view('trips.guide', [
            'slug'  => $place,
            'guide' => $guide[app()->getLocale() === 'bn' ? 'bn' : 'en'],
            'other' => $guide[app()->getLocale() === 'bn' ? 'en' : 'bn'],
            'trips' => $trips,
        ]);
    }

    /** GET /trip-board/{slug} — sold-out and past trips stay readable by link; unapproved ones only for their owner and admins. */
    public function show(Request $request, TripPaymentService $payments, string $slug): View
    {
        $trip = TripPost::where('slug', $slug)->with(['user', 'organizer', 'media'])->firstOrFail();
        $user = $request->user();
        $own  = $user && ($user->id === $trip->user_id || $user->isAdmin());

        abort_unless($own || (in_array($trip->status, [TripPost::APPROVED, TripPost::COMPLETED], true) && ! $trip->organizer?->is_blocked), 404);

        if (! $own && ! $request->session()->has("trip_seen_{$trip->id}")) {
            $request->session()->put("trip_seen_{$trip->id}", 1);
            TripPost::whereKey($trip->id)->toBase()->increment('views');
        }

        return view('trips.show', [
            'trip'     => $trip,
            'rating'   => TripReview::summary($trip->user_id),
            'quote'    => TripPricing::quote($trip),
            'gateways' => $payments->gateways(),
            'payLater' => TripSettings::allowPayOrganizer(),
            'more'     => TripPost::open()->whereKeyNot($trip->id)->where('destination', $trip->destination)->with(['user', 'organizer', 'media'])->boardOrder()->limit(3)->get(),
        ]);
    }

    /** GET /trip-board/organizer/{id} */
    public function organizer(int $id): View
    {
        $user      = User::findOrFail($id);
        $organizer = TripOrganizer::where('user_id', $id)->where('is_blocked', false)->firstOrFail();
        abort_if($user->isBlocked(), 404);

        return view('trips.organizer', [
            'member'    => $user,
            'organizer' => $organizer,
            'trips'     => TripPost::open()->where('user_id', $id)->with(['user', 'organizer', 'media'])->boardOrder()->paginate(10),
            'past'      => TripPost::where('user_id', $id)->where('status', TripPost::COMPLETED)->with('media')->orderByDesc('departs_at')->limit(6)->get(),
            'stats'     => self::stats($id),
            'reviews'   => TripReview::where('organizer_id', $id)->where('is_hidden', false)->with(['user', 'trip'])->latest('id')->limit(20)->get(),
        ]);
    }

    /** Real numbers only: nothing on a profile is invented. @return array{completed:int, passengers:int, open:int, reviews:int, rating:float} */
    public static function stats(int $userId): array
    {
        return [
            'completed'  => TripPost::where('user_id', $userId)->where('status', TripPost::COMPLETED)->count(),
            'passengers' => (int) TripBooking::where('organizer_id', $userId)->whereIn('status', [TripBooking::CONFIRMED, TripBooking::COMPLETED])->sum('seats'),
            'open'       => TripPost::open()->where('user_id', $userId)->count(),
        ] + TripReview::summary($userId);
    }

    /** POST /trip-board/{slug}/report — one report per member and trip. */
    public function report(Request $request, string $slug): RedirectResponse
    {
        $trip = TripPost::where('slug', $slug)->where('status', TripPost::APPROVED)->firstOrFail();
        $data = $request->validate(['reason' => ['required', Rule::in(array_keys(TripReport::REASONS))], 'details' => 'nullable|string|max:500']);
        abort_if($trip->user_id === $request->user()->id, 403);

        TripReport::updateOrCreate(['trip_post_id' => $trip->id, 'user_id' => $request->user()->id], $data + ['status' => 'open']);

        return back()->with('success', __('Thank you. An admin will check this trip.'));
    }
}

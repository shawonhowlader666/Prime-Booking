<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\SyncEvent;
use App\Models\User;
use App\Services\HotelUsage;
use App\Services\PrimeBooking\HotelProvisioner;
use App\Support\HotelDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Hotel control for Prime Booking's super admin. */
class HotelController extends Controller
{
    public function __construct(private readonly HotelProvisioner $provisioner) {}

    public function index(Request $request): JsonResponse
    {
        $hotels = Hotel::query()->orderBy('id')->paginate(min(100, max(1, $request->integer('per_page', 50))));

        return response()->json([
            'success' => true,
            'data' => $this->describe($hotels->getCollection()->all()),
            'meta' => ['page' => $hotels->currentPage(), 'last_page' => $hotels->lastPage(), 'total' => $hotels->total()],
        ]);
    }

    public function show(Hotel $hotel): JsonResponse
    {
        if (! $hotel->domain_ready_at) {
            HotelDomain::check($hotel);
        }

        return $this->answer($hotel);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', 'unique:hotels,code'],
            ...$this->profileRules(required: true),
            'owner' => 'required|array',
            'owner.name' => 'required|string|max:255',
            'owner.email' => 'required|email|max:255|unique:users,email',
            'owner.phone' => 'nullable|string|max:30',
        ], ['owner.email.unique' => 'This email already has a PMS account at another hotel. Use a different owner email.']);

        ['hotel' => $hotel, 'owner' => $owner] = $this->provisioner->create($data);
        HotelDomain::check($hotel);

        return $this->answer($hotel->refresh(), ['password_link' => $this->provisioner->passwordLink($owner)], 201);
    }

    public function update(Request $request, Hotel $hotel): JsonResponse
    {
        $hotel = $this->provisioner->update($hotel, $request->validate($this->profileRules(hotel: $hotel)));
        if ($hotel->wasChanged('domain')) {
            HotelDomain::check($hotel);
        }

        return $this->answer($hotel);
    }

    public function archive(Hotel $hotel): JsonResponse
    {
        return $this->answer($this->provisioner->archive($hotel));
    }

    public function restore(Hotel $hotel): JsonResponse
    {
        return $this->answer($this->provisioner->restore($hotel));
    }

    public function roomTypes(Request $request, Hotel $hotel): JsonResponse
    {
        $data = $request->validate([
            'rooms' => 'present|array|max:500',
            'rooms.*.room_id' => 'required|integer|min:1|distinct',
            'rooms.*.name' => 'required|string|max:255',
            'rooms.*.base_price' => 'required|numeric|min:0',
            'rooms.*.max_adults' => 'nullable|integer|min:1|max:50',
            'rooms.*.max_children' => 'nullable|integer|min:0|max:50',
        ]);
        $this->provisioner->syncRoomTypes($hotel, $data['rooms']);

        return $this->answer($hotel);
    }

    public function supportLogin(Request $request, Hotel $hotel): JsonResponse
    {
        $data = $request->validate(['actor' => 'required|string|max:255', 'reason' => 'nullable|string|max:255']);

        return response()->json([
            'success' => true,
            'url' => $this->provisioner->supportLink($hotel, $data['actor'], $data['reason'] ?? null),
        ]);
    }

    public function ownerPasswordLink(Hotel $hotel): JsonResponse
    {
        $owner = User::withoutGlobalScopes()->where('hotel_id', $hotel->id)->where('role', 'HOTEL_OWNER')
            ->where('is_active', true)->oldest('id')->firstOrFail();

        return response()->json(['success' => true, 'email' => $owner->email, 'password_link' => $this->provisioner->passwordLink($owner)]);
    }

    private function profileRules(bool $required = false, ?Hotel $hotel = null): array
    {
        $must = $required ? 'required' : 'sometimes|required';

        return [
            'name' => "{$must}|string|max:255",
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'sometimes|required|string|max:100',
            'currency' => 'sometimes|required|string|size:3',
            'tax_percentage' => 'sometimes|required|numeric|min:0|max:100',
            'service_charge_percentage' => 'sometimes|required|numeric|min:0|max:100',
            'check_in_time' => 'sometimes|required|date_format:H:i',
            'check_out_time' => 'sometimes|required|date_format:H:i',
            'star_rating' => 'sometimes|integer|min:0|max:7',
            'modules' => 'nullable|array',
            'modules.*' => ['string', Rule::in(array_keys(config('pms.modules')))],
            'menus_off' => 'nullable|array',
            'menus_off.*' => ['string', Rule::in(array_keys(config('pms.menus')))],
            'subscription_plan' => "{$must}|string|max:50",
            'subscription_status' => [...explode('|', $must), Rule::in(['ACTIVE', 'TRIAL', 'EXPIRED', 'SUSPENDED'])],
            'subscription_expires_at' => 'nullable|date',
            'monthly_fee' => "{$must}|numeric|min:0",
            'prime_booking_property_id' => ['nullable', 'string', 'max:50', Rule::unique('hotels')->ignore($hotel)],
            'domain' => ['nullable', 'string', Rule::unique('hotels')->ignore($hotel), function ($attribute, $value, $fail) {
                if (! HotelDomain::isValid($value) || HotelDomain::isOurs($value)) {
                    $fail('This web address cannot be used. Example: hotelname.com');
                }
            }],
            'payment' => 'nullable|array',
            'payment.amount' => 'required_with:payment|numeric|min:0',
            'payment.method' => 'nullable|string|max:50',
            'payment.reference' => 'nullable|string|max:100',
        ];
    }

    private function answer(Hotel $hotel, array $extra = [], int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->describe([$hotel])[0], ...$extra], $status);
    }

    /**
     * Status and live numbers, with a fixed number of queries however many hotels there are.
     *
     * @param  list<Hotel>  $hotels
     */
    private function describe(array $hotels): array
    {
        $ids = array_map(fn (Hotel $h) => $h->id, $hotels);
        $rooms = Room::withoutGlobalScopes()->whereIn('hotel_id', $ids)->where('is_active', true)
            ->selectRaw('hotel_id, status, COUNT(*) as total')->groupBy('hotel_id', 'status')->get()->groupBy('hotel_id');
        $bookings = Reservation::withoutGlobalScopes()->whereIn('hotel_id', $ids)->whereIn('status', Reservation::HOLDS_ROOM)
            ->selectRaw('hotel_id, COUNT(*) as total, SUM(CASE WHEN is_overbooked = 1 THEN 1 ELSE 0 END) as overbooked')
            ->groupBy('hotel_id')->get()->keyBy('hotel_id');
        $failed = SyncEvent::withoutGlobalScopes()->whereIn('hotel_id', $ids)->where('status', 'FAILED')
            ->where('created_at', '>=', now()->subDay())->selectRaw('hotel_id, COUNT(*) as total')->groupBy('hotel_id')->pluck('total', 'hotel_id');

        $usage = app(HotelUsage::class)->of($ids);

        return array_map(function (Hotel $hotel) use ($rooms, $bookings, $failed, $usage) {
            $byStatus = ($rooms->get($hotel->id) ?? collect())->pluck('total', 'status')->map(fn ($n) => (int) $n);

            return [
                'code' => $hotel->code,
                'name' => $hotel->name,
                'prime_booking_property_id' => $hotel->prime_booking_property_id,
                'subscription_plan' => $hotel->subscription_plan,
                'subscription_status' => $hotel->subscription_status,
                'subscription_expires_at' => $hotel->subscription_expires_at?->toIso8601String(),
                'monthly_fee' => (float) $hotel->monthly_fee,
                'can_work' => $hotel->isSubscriptionActive(),
                'archived_at' => $hotel->archived_at?->toIso8601String(),
                'domain' => $hotel->domain,
                'domain_ready' => $hotel->domain_ready_at !== null,
                'star_rating' => $hotel->star_rating,
                'modules' => $hotel->modules ?? array_keys(config('pms.modules')),
                'menus_off' => $hotel->menus_off ?? [],
                'rooms' => ['total' => $byStatus->sum(), 'occupied' => $byStatus->get('OCCUPIED', 0), 'available' => $byStatus->get('AVAILABLE', 0)],
                'active_bookings' => (int) ($bookings->get($hotel->id)->total ?? 0),
                'overbooked' => (int) ($bookings->get($hotel->id)->overbooked ?? 0),
                'availability_synced_at' => $hotel->availability_synced_at?->toIso8601String(),
                'failed_messages_24h' => (int) ($failed[$hotel->id] ?? 0),
                'usage' => $usage[$hotel->id],
            ];
        }, $hotels);
    }
}

<?php

namespace App\Services\PrimeBooking;

use App\Exceptions\ActionNotAllowed;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\SupportLogin;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\AuditService;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Everything Prime Booking's super admin can do to a hotel: open it, change its plan and
 * modules, suspend it, close it, and open it for support.
 */
class HotelProvisioner
{
    private const PROFILE = [
        'name', 'email', 'phone', 'address', 'city', 'country', 'currency', 'tax_percentage', 'service_charge_percentage',
        'check_in_time', 'check_out_time', 'modules', 'menus_off', 'monthly_fee', 'subscription_plan', 'subscription_status',
        'subscription_expires_at', 'prime_booking_property_id', 'star_rating', 'domain',
    ];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly AvailabilitySync $sync,
    ) {}

    /** @return array{hotel: Hotel, owner: User} */
    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $data['modules'] ??= $this->modulesFor((int) ($data['star_rating'] ?? 0));
            $hotel = Hotel::create([
                ...array_intersect_key($data, array_flip(self::PROFILE)),
                'code' => $data['code'],
                'slug' => Str::slug($data['name']).'-'.Str::lower($data['code']),
                'is_active' => true,
                'is_subscription_locked' => ($data['subscription_status'] ?? '') === 'SUSPENDED',
            ]);

            $owner = User::create([
                'hotel_id' => $hotel->id,
                'name' => $data['owner']['name'],
                'email' => $data['owner']['email'],
                'phone' => $data['owner']['phone'] ?? null,
                'role' => 'HOTEL_OWNER',
                'is_active' => true,
                // Nobody knows this password. The owner sets one with the link from passwordLink().
                'password' => Str::random(64),
            ]);

            $this->recordSubscription($hotel, $data['payment'] ?? null);
            AuditService::log($hotel->id, 'HOTEL_OPENED', $hotel);

            return ['hotel' => $hotel, 'owner' => $owner];
        });
    }

    public function update(Hotel $hotel, array $data): Hotel
    {
        return DB::transaction(function () use ($hotel, $data) {
            $old = $hotel->only(array_keys($data));
            $hotel->fill(array_intersect_key($data, array_flip(self::PROFILE)));
            if (isset($data['subscription_status'])) {
                $hotel->is_subscription_locked = $data['subscription_status'] === 'SUSPENDED';
            }
            $hotel->save();

            if (! empty($data['payment'])) {
                $this->recordSubscription($hotel, $data['payment']);
            }
            AuditService::log($hotel->id, 'HOTEL_UPDATED_BY_PLATFORM', $hotel, $old);
            $this->sync->queue($hotel->id);

            return $hotel;
        });
    }

    /** Close a hotel. Bills and history stay; staff cannot sign in and nothing is sold. */
    public function archive(Hotel $hotel): Hotel
    {
        return DB::transaction(function () use ($hotel) {
            $hotel->update(['archived_at' => $hotel->archived_at ?? now(), 'is_active' => false]);
            DB::table('personal_access_tokens')->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', User::withoutGlobalScopes()->where('hotel_id', $hotel->id)->select('id'))->delete();
            AuditService::log($hotel->id, 'HOTEL_CLOSED', $hotel);

            return $hotel;
        });
    }

    public function restore(Hotel $hotel): Hotel
    {
        $hotel->update(['archived_at' => null, 'is_active' => true]);
        AuditService::log($hotel->id, 'HOTEL_REOPENED', $hotel);
        $this->sync->queue($hotel->id);

        return $hotel;
    }

    /**
     * Make the hotel's room types match the rooms sold on Prime Booking. Room types the hotel
     * made itself are left alone; a room removed on Prime Booking is only unlinked.
     *
     * @param  list<array{room_id: int, name: string, base_price: float, max_adults?: int, max_children?: int}>  $rooms
     */
    public function syncRoomTypes(Hotel $hotel, array $rooms): void
    {
        $this->tenant->runFor($hotel, fn () => DB::transaction(function () use ($hotel, $rooms) {
            $linked = RoomType::whereNotNull('prime_booking_room_id')->lockForUpdate()->get()->keyBy('prime_booking_room_id');

            foreach ($rooms as $room) {
                // Same name and not linked yet: the hotel set it up before the connection was made.
                $type = $linked->get($room['room_id'])
                    ?? RoomType::whereNull('prime_booking_room_id')->where('name', $room['name'])->first()
                    ?? new RoomType(['hotel_id' => $hotel->id, 'code' => 'PB-'.$room['room_id'], 'base_price' => $room['base_price']]);

                $type->fill([
                    'prime_booking_room_id' => $room['room_id'],
                    'name' => $room['name'],
                    'max_adults' => $room['max_adults'] ?? $type->max_adults ?? 2,
                    'max_children' => $room['max_children'] ?? $type->max_children ?? 0,
                    'is_active' => true,
                ])->save();
            }

            RoomType::whereNotNull('prime_booking_room_id')
                ->whereNotIn('prime_booking_room_id', array_column($rooms, 'room_id'))
                ->update(['prime_booking_room_id' => null]);
        }));

        $this->sync->queue($hotel->id);
    }

    /** One-time link for the owner to choose a password (valid as long as a normal reset link). */
    public function passwordLink(User $owner): string
    {
        return $owner->hotel->link('password.reset', ['token' => Password::broker()->createToken($owner), 'email' => $owner->email]);
    }

    /** One-time link that opens the hotel's PMS for a named person. Expires in two minutes. */
    public function supportLink(Hotel $hotel, string $actor, ?string $reason): string
    {
        if ($hotel->archived_at) {
            throw new ActionNotAllowed('This hotel is closed.');
        }

        $token = Str::random(64);
        SupportLogin::create([
            'hotel_id' => $hotel->id,
            'token_hash' => hash('sha256', $token),
            'actor' => $actor,
            'reason' => $reason,
            'expires_at' => now()->addMinutes(2),
        ]);

        return $hotel->link('support.enter', ['token' => $token]);
    }

    /** @return list<string> */
    private function modulesFor(int $stars): array
    {
        $presets = array_filter(config('pms.modules_by_stars'), fn (int $from) => $from <= $stars, ARRAY_FILTER_USE_KEY);

        return $presets[max(array_keys($presets))];
    }

    private function recordSubscription(Hotel $hotel, ?array $payment): void
    {
        TenantSubscription::create([
            'hotel_id' => $hotel->id,
            'plan_name' => $hotel->subscription_plan,
            'amount' => $payment['amount'] ?? 0,
            'currency' => $hotel->currency ?? 'BDT',
            'payment_method' => $payment['method'] ?? 'PRIME_BOOKING',
            'transaction_reference' => $payment['reference'] ?? null,
            'status' => ($payment['amount'] ?? 0) > 0 ? 'PAID' : 'FREE',
            'starts_at' => now(),
            'expires_at' => $hotel->subscription_expires_at,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Pms;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Jobs\SyncPmsRooms;
use App\Models\PmsHotel;
use App\Models\PmsPayment;
use App\Models\Room;
use App\Models\User;
use App\Notifications\PmsAccountOpened;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Everything a super admin can do to a hotel's PMS account. The PMS is told first; Prime
 * Booking saves the change only when the PMS accepted it, so both always show the same.
 *
 * Every method may throw PmsUnreachable or PmsRefused, whose messages are safe to show.
 */
class HotelAccounts
{
    /** Characters that cannot be mistaken for each other when read over the phone. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly PmsClient $client,
        private readonly AvailabilityInbox $availability,
        private readonly BookingSync $bookings,
    ) {
    }

    /** Save the hotel here first, so its papers and details survive when the PMS is down. */
    public function draft(array $data, User $by): PmsHotel
    {
        return PmsHotel::create($data + ['code' => $this->newCode(), 'state' => PmsHotel::DRAFT, 'created_by' => $by->id]);
    }

    /** @return string one-time link for the owner to choose a password */
    public function open(PmsHotel $hotel): string
    {
        try {
            $answer = $this->createRemote($hotel);
        } catch (PmsRefused | PmsUnreachable $e) {
            $hotel->update(['last_error' => $e->getMessage()]);
            throw $e;
        }

        $hotel->update([
            'state' => PmsHotel::OPEN, 'opened_at' => now(), 'last_error' => null,
            'remote' => $answer['data'] ?? null, 'remote_checked_at' => now(),
        ]);
        $this->mailOwner($hotel, (string) $answer['password_link']);
        $this->roomsChanged($hotel);

        return (string) $answer['password_link'];
    }

    /** @param array $data profile, plan and module columns of pms_hotels */
    public function update(PmsHotel $hotel, array $data): void
    {
        $linked = ! $hotel->property_id && ! empty($data['property_id']);
        $hotel->fill($data);

        if ($hotel->state !== PmsHotel::DRAFT) {
            $this->remember($hotel, $this->client->send('PATCH', "hotels/{$hotel->code}", $this->profile($hotel)));
        }
        $hotel->save();

        if ($linked) {
            $this->roomsChanged($hotel);
        }
    }

    public function recordPayment(PmsHotel $hotel, array $data, User $by): PmsPayment
    {
        $hotel->fill(['subscription_status' => 'ACTIVE'] + (! empty($data['paid_until']) ? ['expires_on' => $data['paid_until']] : []));
        $this->remember($hotel, $this->client->send('PATCH', "hotels/{$hotel->code}", [
            'subscription_status'     => $hotel->subscription_status,
            'subscription_expires_at' => $this->expiry($hotel),
            'payment'                 => ['amount' => (float) $data['amount'], 'method' => $data['method'], 'reference' => $data['reference'] ?? null],
        ]));

        return DB::transaction(function () use ($hotel, $data, $by) {
            $hotel->save();

            return PmsPayment::create($data + ['pms_hotel_id' => $hotel->id, 'recorded_by' => $by->id]);
        });
    }

    /** Give more or less time without a payment. A suspended hotel stays suspended. */
    public function setExpiry(PmsHotel $hotel, string $date): void
    {
        $this->update($hotel, ['expires_on' => $date] + ($hotel->subscription_status === 'EXPIRED' ? ['subscription_status' => 'ACTIVE'] : []));
    }

    /** Stop or allow work in the PMS. Bookings from Prime Booking still arrive while suspended. */
    public function setSuspended(PmsHotel $hotel, bool $suspended): void
    {
        $this->update($hotel, ['subscription_status' => $suspended ? 'SUSPENDED' : 'ACTIVE']);
    }

    /** Bills and history stay in the PMS. Prime Booking sells by its own room numbers again. */
    public function close(PmsHotel $hotel): void
    {
        $this->remember($hotel, $this->client->send('POST', "hotels/{$hotel->code}/archive"));
        $hotel->state = PmsHotel::CLOSED;
        $hotel->save();
        $this->availability->clear($hotel);
    }

    public function reopen(PmsHotel $hotel): void
    {
        $this->remember($hotel, $this->client->send('POST', "hotels/{$hotel->code}/restore"));
        $hotel->state = PmsHotel::OPEN;
        $hotel->save();
        $this->roomsChanged($hotel);
    }

    public function supportUrl(PmsHotel $hotel, User $by, string $reason): string
    {
        return (string) $this->client->send('POST', "hotels/{$hotel->code}/support-login", [
            'actor' => "{$by->name} (Support)", 'reason' => $reason,
        ])['url'];
    }

    public function newPasswordLink(PmsHotel $hotel): string
    {
        $answer = $this->client->send('POST', "hotels/{$hotel->code}/owner-password-link");
        $hotel->update(['owner_email' => $answer['email'] ?? $hotel->owner_email]);
        $this->mailOwner($hotel, (string) $answer['password_link']);

        return (string) $answer['password_link'];
    }

    /** @return array{permissions: list<array>, roles: list<array>, users: list<array>} */
    public function access(PmsHotel $hotel): array
    {
        return $this->client->send('GET', "hotels/{$hotel->code}/access")['data'];
    }

    /** @param array{key?: string, name?: string, permissions: list<string>} $role without a key a new role is made */
    public function saveRole(PmsHotel $hotel, array $role): void
    {
        $this->client->send('PUT', "hotels/{$hotel->code}/roles", $role);
    }

    public function deleteRole(PmsHotel $hotel, string $key): void
    {
        $this->client->send('DELETE', "hotels/{$hotel->code}/roles/" . rawurlencode($key));
    }

    /** @param array{name: string, email: string, phone?: ?string, role: string, password: string} $person */
    public function addStaff(PmsHotel $hotel, array $person): void
    {
        $this->client->send('POST', "hotels/{$hotel->code}/users", $person);
    }

    /** @param array{name?: string, email?: string, phone?: ?string, role?: string, password?: string, is_active?: bool} $change */
    public function updateStaff(PmsHotel $hotel, int $userId, array $change): void
    {
        $this->client->send('PATCH', "hotels/{$hotel->code}/users/{$userId}", $change);
    }

    /** @return array{email: string, password_link: string} */
    public function staffPasswordLink(PmsHotel $hotel, int $userId): array
    {
        return $this->client->send('POST', "hotels/{$hotel->code}/users/{$userId}/password-link");
    }

    /** Room types changed on Prime Booking: send them soon, and until they arrive. */
    public function roomsChanged(PmsHotel $hotel): void
    {
        if ($hotel->property_id && $hotel->state === PmsHotel::OPEN) {
            $hotel->update(['rooms_pending' => true]);
            SyncPmsRooms::dispatch((int) $hotel->id)->afterCommit();
        }
    }

    /** Send the room types, then the bookings that need them. Failures are stored and tried again. */
    public function sendRooms(PmsHotel $hotel): void
    {
        if ($hotel->state !== PmsHotel::OPEN || ! $hotel->property_id) {
            return;
        }

        $rooms = Room::where('property_id', $hotel->property_id)->orderBy('id')->get()->map(fn (Room $room) => [
            'room_id'      => (int) $room->id,
            'name'         => mb_substr((string) $room->name, 0, 255),
            'base_price'   => max(0, (float) $room->price_per_night),
            'max_adults'   => min(50, max(1, (int) ($room->max_adults ?: $room->max_guests ?: 2))),
            'max_children' => min(50, max(0, (int) $room->max_children)),
        ])->all();

        try {
            $this->remember($hotel, $this->client->send('PUT', "hotels/{$hotel->code}/room-types", ['rooms' => $rooms]));
            $hotel->fill(['rooms_pending' => false, 'last_error' => null])->save();
        } catch (PmsRefused | PmsUnreachable $e) {
            $hotel->update(['last_error' => 'Room types: ' . $e->getMessage()]);

            return;
        }

        $this->bookings->sendUpcoming($hotel);
    }

    /** Read every hotel's live numbers. @return int hotels updated */
    public function refreshAll(): int
    {
        $updated = 0;
        $page    = 1;
        do {
            $answer = $this->client->send('GET', "hotels?per_page=100&page={$page}");
            $known  = PmsHotel::whereIn('code', array_column($answer['data'], 'code'))->get()->keyBy('code');
            foreach ($answer['data'] as $remote) {
                if ($hotel = $known->get($remote['code'])) {
                    $this->remember($hotel, ['data' => $remote]);
                    $hotel->save();
                    $updated++;
                }
            }
        } while (++$page <= ($answer['meta']['last_page'] ?? 1));

        return $updated;
    }

    /** A lost answer may have hidden a successful opening, so look before creating. */
    private function createRemote(PmsHotel $hotel): array
    {
        try {
            $found = $this->client->send('GET', "hotels/{$hotel->code}");

            return $found + $this->client->send('POST', "hotels/{$hotel->code}/owner-password-link");
        } catch (PmsRefused $e) {
            if ($e->status !== 404) {
                throw $e;
            }
        }

        return $this->client->send('POST', 'hotels', $this->profile($hotel) + [
            'code'  => $hotel->code,
            'owner' => ['name' => $hotel->owner_name, 'email' => $hotel->owner_email, 'phone' => $hotel->owner_phone],
        ]);
    }

    private function profile(PmsHotel $hotel): array
    {
        return [
            'name'                      => $hotel->name,
            'star_rating'               => $hotel->star_rating,
            'email'                     => $hotel->email,
            'phone'                     => $hotel->phone,
            'address'                   => $hotel->address,
            'city'                      => $hotel->city,
            'tax_percentage'            => (float) $hotel->tax_percentage,
            'service_charge_percentage' => (float) $hotel->service_charge_percentage,
            'modules'                   => array_values($hotel->modules),
            'menus_off'                 => array_values($hotel->menus_off ?? []),
            'subscription_plan'         => $hotel->plan,
            'subscription_status'       => $hotel->subscription_status,
            'subscription_expires_at'   => $this->expiry($hotel),
            'monthly_fee'               => (float) $hotel->monthly_fee,
            'domain'                    => $hotel->domain,
            'prime_booking_property_id' => $hotel->property_id ? (string) $hotel->property_id : null,
        ];
    }

    /** The hotel can work until the end of its last day, Bangladesh time. */
    private function expiry(PmsHotel $hotel): ?string
    {
        return $hotel->expires_on ? $hotel->expires_on->format('Y-m-d') . 'T23:59:59+06:00' : null;
    }

    private function remember(PmsHotel $hotel, array $answer): void
    {
        $hotel->fill(['remote' => $answer['data'] ?? $hotel->remote, 'remote_checked_at' => now()]);
    }

    private function mailOwner(PmsHotel $hotel, string $link): void
    {
        try {
            Notification::route('mail', $hotel->owner_email)->notify(new PmsAccountOpened($hotel->name, $hotel->owner_name, $link));
        } catch (\Throwable $e) {
            Log::warning("PMS account e-mail failed for hotel {$hotel->code}: {$e->getMessage()}");
        }
    }

    private function newCode(): string
    {
        do {
            $code = 'PB-';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (PmsHotel::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}

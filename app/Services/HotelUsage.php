<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** How much hotels use the system, for the platform's super admin. Counts only, no guest details. */
class HotelUsage
{
    /** Tables that grow with the work of a hotel. */
    private const RECORDS = ['guests', 'reservations', 'folio_items', 'payments', 'housekeeping_tasks', 'stock_movements', 'attendances', 'audit_logs'];

    /**
     * A fixed number of queries however many hotels there are.
     *
     * @param  list<int>  $hotelIds
     * @return array<int, array{users: int, users_active: int, last_seen_at: ?string, bookings_this_month: int, records: int, photo_bytes: int}>
     */
    public function of(array $hotelIds): array
    {
        $users = DB::table('users')->whereIn('hotel_id', $hotelIds)
            ->selectRaw('hotel_id, COUNT(*) as total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active, MAX(last_seen_at) as seen')
            ->groupBy('hotel_id')->get()->keyBy('hotel_id');
        $bookings = $this->count('reservations', $hotelIds, fn ($q) => $q->where('created_at', '>=', now()->startOfMonth()));
        $records = array_map(fn (string $table) => $this->count($table, $hotelIds), self::RECORDS);
        $usage = [];
        foreach ($hotelIds as $id) {
            $person = $users->get($id);
            $usage[$id] = [
                'users' => (int) ($person->total ?? 0),
                'users_active' => (int) ($person->active ?? 0),
                'last_seen_at' => isset($person->seen) ? \Carbon\CarbonImmutable::parse($person->seen)->toIso8601String() : null,
                'bookings_this_month' => (int) $bookings->get($id, 0),
                'records' => (int) array_sum(array_map(fn (Collection $table) => $table->get($id, 0), $records)),
                'photo_bytes' => $this->photoBytes($id),
            ];
        }

        return $usage;
    }

    /** @param list<int> $hotelIds */
    private function count(string $table, array $hotelIds, ?callable $only = null): Collection
    {
        return DB::table($table)->whereIn('hotel_id', $hotelIds)->when($only, $only)
            ->selectRaw('hotel_id, COUNT(*) as total')->groupBy('hotel_id')->pluck('total', 'hotel_id');
    }

    private function photoBytes(int $hotelId): int
    {
        $disk = Storage::disk('public');

        return array_sum(array_map(fn (string $file) => $disk->size($file), $disk->files("rooms/{$hotelId}")));
    }
}

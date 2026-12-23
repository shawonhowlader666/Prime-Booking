<?php

namespace App\Console\Commands;

use App\Models\Folio;
use App\Models\Hotel;
use App\Models\InventoryItem;
use App\Models\Reservation;
use App\Models\SyncEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PmsHealthCheckCommand extends Command
{
    protected $signature = 'pms:health';

    protected $description = 'Look for wrong data: bills that do not add up, rooms booked twice, negative stock, failed messages';

    public function handle(): int
    {
        $paid = "(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payments.folio_id = folios.id AND payments.status = 'SUCCESS')";
        $charged = '(SELECT COALESCE(SUM(total_amount), 0) FROM folio_items WHERE folio_items.folio_id = folios.id)';
        $today = today()->toDateString();

        $problems = [
            'Bills that do not add up' => Folio::withoutGlobalScopes()->whereRaw("ABS({$charged} - {$paid} - balance) > 0.009")->count(),
            'Rooms booked twice for the same night' => DB::table('reservations as a')->join('reservations as b', fn ($join) => $join
                ->on('a.room_id', '=', 'b.room_id')->on('a.id', '<', 'b.id')
                ->on('a.check_in_date', '<', 'b.check_out_date')->on('b.check_in_date', '<', 'a.check_out_date'))
                ->whereIn('a.status', Reservation::HOLDS_ROOM)->whereIn('b.status', Reservation::HOLDS_ROOM)
                ->where('a.check_out_date', '>', $today)->where('b.check_out_date', '>', $today)->count(),
            'Online bookings without a free room' => Reservation::withoutGlobalScopes()->where('status', 'CONFIRMED')->where('is_overbooked', true)->count(),
            'Items with negative stock' => InventoryItem::withoutGlobalScopes()->where('current_stock', '<', 0)->count(),
            'Failed messages in 24 hours' => SyncEvent::withoutGlobalScopes()->where('status', 'FAILED')->where('created_at', '>=', now()->subDay())->count(),
            'Failed jobs' => DB::table('failed_jobs')->count(),
        ];

        $this->info('Hotels: '.Hotel::whereNull('archived_at')->count());
        $this->table(['Check', 'Found'], collect($problems)->map(fn ($count, $name) => [$name, $count])->values()->all());

        return array_sum($problems) === 0 ? self::SUCCESS : self::FAILURE;
    }
}

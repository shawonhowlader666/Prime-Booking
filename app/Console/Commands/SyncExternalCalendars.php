<?php

namespace App\Console\Commands;

use App\Models\Room;
use App\Services\ICalSyncService;
use Illuminate\Console\Command;

/**
 * Repeats the import of every saved external calendar so a night sold on another
 * booking site closes here without anyone pressing a button.
 */
class SyncExternalCalendars extends Command
{
    protected $signature = 'ical:sync {--room= : Only this room id}';

    protected $description = 'Import the saved external iCal calendar of every room';

    public function handle(ICalSyncService $ical): int
    {
        $ok = 0;
        $failed = 0;

        Room::with('property')
            ->whereNotNull('ical_import_url')
            ->when($this->option('room'), fn ($q, $id) => $q->whereKey($id))
            ->chunkById(100, function ($rooms) use ($ical, &$ok, &$failed) {
                foreach ($rooms as $room) {
                    $result = $ical->importExternalIcs($room, (string) $room->ical_import_url);
                    $result['success'] ? $ok++ : $failed++;

                    if (! $result['success']) {
                        $this->warn("Room #{$room->id}: {$result['message']}");
                    }
                }
            });

        $this->info("External calendars synced: {$ok} ok, {$failed} failed.");

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Property;
use App\Models\Room;
use Illuminate\Console\Command;

/**
 * Checks listings against the publish rule (Property::publishBlockers) and the room
 * selling rule (Room::sellingBlockers).
 *
 * Read-only by default. With --apply, live rooms that fail are taken off sale and live
 * listings that fail go offline; nothing is ever put live by this command.
 */
class ListingReadinessCommand extends Command
{
    protected $signature = 'listings:readiness
        {--apply : Take failing live rooms and listings offline}
        {--csv= : Also write the report to this CSV file}';

    protected $description = 'Report (and optionally take offline) listings that do not pass the publish check';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $rows = [];
        $offlineRooms = 0;
        $offlineListings = 0;

        Property::with('rooms')->orderBy('id')->chunk(100, function ($properties) use ($apply, &$rows, &$offlineRooms, &$offlineListings) {
            foreach ($properties as $property) {
                $live = in_array($property->status, Property::LIVE_STATUSES, true);

                foreach ($property->rooms as $room) {
                    /** @var Room $room */
                    $room->setRelation('property', $property);   // the room's check reads its hotel
                    if ($room->status === 'active' && ($missing = $room->sellingBlockers()) !== []) {
                        if ($apply) {
                            $room->update(['status' => 'inactive']);
                            $offlineRooms++;
                        }
                        $rows[] = [$property->id, $property->name, $property->status, 'room: ' . $room->name, implode('; ', $missing)];
                    }
                }

                $blockers = $property->publishBlockers();
                if ($blockers === []) {
                    continue;
                }
                if ($apply && $live) {
                    $property->update(['status' => 'inactive']);
                    $offlineListings++;
                }
                $rows[] = [$property->id, $property->name, $property->status, 'listing', implode('; ', $blockers)];
            }
        });

        $this->table(['ID', 'Property', 'Status', 'What', 'Missing'], array_map(
            fn ($r) => [$r[0], mb_strimwidth($r[1], 0, 40, '…'), $r[2], mb_strimwidth($r[3], 0, 30, '…'), mb_strimwidth($r[4], 0, 90, '…')],
            $rows
        ));

        if ($path = $this->option('csv')) {
            $fh = fopen($path, 'w');
            fwrite($fh, "\xEF\xBB\xBF");
            fputcsv($fh, ['id', 'property', 'status', 'what', 'missing']);
            foreach ($rows as $r) {
                fputcsv($fh, $r);
            }
            fclose($fh);
            $this->info("CSV written to {$path}");
        }

        $this->info(count($rows) . ' problems found.' . ($apply
            ? " Taken offline: {$offlineRooms} rooms, {$offlineListings} listings."
            : ' Nothing changed (run with --apply to take failing live items offline).'));

        return self::SUCCESS;
    }
}

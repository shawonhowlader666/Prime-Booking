<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Sets room prices collected from each hotel's own website, then puts a hotel
 * live once it has a priced room (the same rule as Admin → Properties → Publish).
 *
 * Input JSON: { "<drive folder>": { "name": "...", "rooms": { "<room name>": {"price": 5000, "original": 8000|null, "source": "https://..."} } } }
 * The drive folder is matched to the listing through the import report.
 */
class ApplyListingPrices extends Command
{
    protected $signature = 'listings:apply-prices {prices : Prices JSON} {--admin=1 : Admin user id recorded in the activity log}';

    protected $description = 'Set room prices taken from hotel websites and publish listings that become bookable';

    public function handle(): int
    {
        $prices = json_decode((string) File::get((string) $this->argument('prices')), true);
        $map = [];
        foreach (File::glob(storage_path('app/drive-import/report-*.json')) as $f) {
            foreach ((array) json_decode(File::get($f), true) as $folder => $row) {
                if (($row['result'] ?? '') === 'added') {
                    $map[$folder] = (int) $row['property_id'];
                }
            }
        }

        $admin = User::find((int) $this->option('admin'));
        $result = [];

        foreach ((array) $prices as $folder => $hotel) {
            $property = isset($map[$folder]) ? Property::find($map[$folder]) : null;
            if (!$property) {
                $result[$folder] = 'listing not found';
                continue;
            }

            $set = [];
            DB::transaction(function () use ($property, $hotel, &$set) {
                foreach ((array) $hotel['rooms'] as $name => $p) {
                    $room = Room::where('property_id', $property->id)->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $name))])->first();
                    if (!$room || (float) $p['price'] < 1) {
                        continue;
                    }
                    $price = round((float) $p['price'], 2);
                    $was = (float) ($p['original'] ?? 0);
                    // Bookable only with what the admin room form requires: guests and number of rooms.
                    $sellable = (int) $room->max_adults >= 1 && (int) $room->total_rooms >= 1;
                    $room->update([
                        'price_per_night' => $price,
                        'original_price'  => $was > $price ? round($was, 2) : null,
                        'status'          => $sellable ? 'active' : 'inactive',
                    ]);
                    $set[] = "{$room->name}: ৳" . number_format($price) . " (source: {$p['source']})"
                        . ($sellable ? '' : ' — stays offline until max guests and number of rooms are entered');
                }

                // Starting price = cheapest priced room, even while the listing is offline.
                $priced = $property->rooms()->where('price_per_night', '>', 0)->min('price_per_night');
                $cheapest = $property->cheapestRoomPrice();
                $property->update(array_filter([
                    'price_per_night' => $priced !== null ? (float) $priced : null,
                ], fn ($v) => $v !== null) + ($cheapest !== null
                    ? ['status' => 'active', 'approved_at' => $property->approved_at ?? now(), 'admin_suspended_at' => null]
                    : ['status' => 'inactive']));
            });

            if ($set) {
                ActivityLog::create([
                    'user_id'     => $admin?->id,
                    'user_name'   => $admin?->name ?? 'Price import',
                    'action'      => 'property.prices_set',
                    'model_type'  => Property::class,
                    'model_id'    => $property->id,
                    'description' => "Room prices for \"{$property->name}\" taken from the hotel's own website:\n" . implode("\n", $set),
                    'ip_address'  => '127.0.0.1',
                    'user_agent'  => 'artisan listings:apply-prices',
                ]);
            }

            $result[$folder] = ['property_id' => $property->id, 'rooms_priced' => count($set), 'status' => $property->fresh()->status];
            $this->line("{$property->name}: " . count($set) . ' room prices, ' . $property->fresh()->status);
        }

        File::put(storage_path('app/drive-import/prices-applied.json'), json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}

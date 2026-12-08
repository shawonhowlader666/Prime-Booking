<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\Room;
use App\Services\Property\PropertyFormService;
use App\Services\Property\RoomFormService;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Adds hotels and their room types from a Drive manifest through the same
 * services the admin panel uses (PropertyFormService / RoomFormService), so
 * every listing is stored, de-duplicated and checked exactly like one typed
 * into Admin → Properties → Add.
 *
 * Nothing is filled in: a value the manifest does not have stays blank and is
 * listed in the report, and the admin "completeness" check shows it as missing.
 * Listings and rooms without a price stay offline (same rule as the admin form).
 *
 * Re-runnable: finished hotels are recorded in a state file and skipped; a hotel
 * that was interrupted half-way is removed and added again.
 */
class ImportDriveListings extends Command
{
    protected $signature = 'listings:import-drive
        {manifest : Path to the manifest JSON}
        {--only= : Import only hotels whose Drive folder contains this text}
        {--limit=0 : Stop after this many hotels}
        {--shard=0 : This worker\'s number (0-based) when running several in parallel}
        {--shards=1 : Total number of parallel workers}
        {--admin=1 : Admin user id recorded in the activity log}';

    protected $description = 'Add hotels and room types from the Google Drive manifest via the admin save path';

    private const DRIVE_URL = 'https://drive.usercontent.google.com/download?id=%s&export=download&confirm=t';
    private const MAX_VIDEO_BYTES = 100 * 1024 * 1024;

    private string $workDir;
    private string $tmpDir;

    public function handle(PropertyFormService $propertyForm, RoomFormService $roomForm): int
    {
        $manifest = json_decode((string) File::get((string) $this->argument('manifest')), true);
        if (!is_array($manifest)) {
            $this->error('Manifest is not valid JSON.');
            return self::FAILURE;
        }

        $shard  = (int) $this->option('shard');
        $shards = max(1, (int) $this->option('shards'));
        $this->workDir = storage_path('app/drive-import');
        $this->tmpDir  = $this->workDir . "/tmp-{$shard}";
        File::ensureDirectoryExists($this->tmpDir);

        $stateFile  = $this->workDir . "/state-{$shard}.json";
        $reportFile = $this->workDir . "/report-{$shard}.json";
        $state  = File::exists($stateFile) ? (array) json_decode(File::get($stateFile), true) : [];
        $report = File::exists($reportFile) ? (array) json_decode(File::get($reportFile), true) : [];

        // Hotels finished by any worker (also from an earlier run with a different number of workers).
        $finished = [];
        foreach (File::glob($this->workDir . '/state-*.json') as $f) {
            $finished += (array) json_decode(File::get($f), true);
        }

        $admin = \App\Models\User::find((int) $this->option('admin'));
        $done = 0;

        foreach ($manifest as $i => $hotel) {
            if ($i % $shards !== $shard) {
                continue;
            }
            $key = (string) $hotel['drive_folder'];
            if (isset($state[$key]) || isset($finished[$key])) {
                continue;
            }
            if ($this->option('only') && !str_contains($key, (string) $this->option('only'))) {
                continue;
            }
            if ((int) $this->option('limit') > 0 && $done >= (int) $this->option('limit')) {
                break;
            }

            $this->line("[{$shard}] #{$i} {$hotel['name']}");
            try {
                $row = $this->importHotel($hotel, $propertyForm, $roomForm, $admin);
            } catch (\Throwable $e) {
                report($e);
                $row = ['drive_folder' => $key, 'name' => $hotel['name'], 'result' => 'failed', 'error' => $e->getMessage()];
                $this->error('  failed: ' . $e->getMessage());
            }

            $report[$key] = $row;
            $state[$key]  = $row['result'];
            File::put($reportFile, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            File::put($stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            File::cleanDirectory($this->tmpDir);
            $done++;
        }

        $this->info("Shard {$shard}: {$done} hotels processed. Report: {$reportFile}");

        return self::SUCCESS;
    }

    private function importHotel(array $h, PropertyFormService $form, RoomFormService $roomForm, ?\App\Models\User $admin): array
    {
        $city = $form->city($h['city'] ?? '');
        $name = trim((string) $h['name']);

        // Same duplicate rule as the admin form: one listing per name + city.
        $existing = Property::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->whereRaw('LOWER(TRIM(city)) = ?', [mb_strtolower($city)])
            ->first(['id', 'name', 'city']);
        if ($existing) {
            if ($this->isOwnPartial($existing->id, (string) $h['drive_folder'])) {
                $this->removePartial($existing);
            } else {
                return ['drive_folder' => $h['drive_folder'], 'name' => $name, 'result' => 'duplicate',
                    'duplicate_of' => $existing->id, 'note' => "Already listed in {$existing->city} (#{$existing->id}); not added twice."];
            }
        }

        $missing = [];
        $failedFiles = [];

        // ---- photos for the gallery, each with its category (property_views / rooms / facilities / dining / other)
        $files = []; $cats = [];
        foreach ($h['gallery'] as $img) {
            $file = $this->download($img['id'], $img['name'], true);
            if ($file === null) {
                $failedFiles[] = $img['name'];
                continue;
            }
            $files[] = $file;
            $cats[]  = $img['category'];
        }

        $video = null;
        if (!empty($h['video'])) {
            $video = $this->download($h['video']['id'], $h['video']['name'], false);
            if ($video && $video->getSize() > self::MAX_VIDEO_BYTES) {
                $missing[] = 'Video larger than 100 MB (upload a smaller copy in admin)';
                $video = null;
            }
        }

        $type = $h['type'] ?? null;
        if (!$type) {
            $missing[] = 'Property type (not in sheet)';
        }
        if (($h['star_rating'] ?? null) === null) {
            $missing[] = 'Star rating';
        }

        $input = array_filter([
            'name'          => $name,
            'type'          => $type ?: 'hotel',
            'city'          => $city,
            'star_rating'   => (int) ($h['star_rating'] ?? 0),
            'address'       => $h['address'] ?? '',
            'price_per_night' => 0,
            'description'   => $h['description'] ?? '',
            'checkin_time'  => $h['checkin_time'] ?? '',
            'checkout_time' => $h['checkout_time'] ?? '',
            'contact_phone' => $this->fitPhones($h['contact_phone'] ?? null, $missing),
            'contact_email' => filter_var($h['contact_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
            'latitude'      => $h['lat'] ?? null,
            'longitude'     => $h['lng'] ?? null,
            'gallery_image_categories' => $cats,
            'status'        => 'inactive',
        ], fn ($v) => $v !== null);

        $request = Request::create('/admin/properties', 'POST', $input, [], array_filter([
            'gallery_image_files' => $files,
            'video_file'          => $video,
        ]));

        $attrs = $form->attributes($request, null, isAdmin: true);
        foreach (['description', 'checkin_time', 'checkout_time', 'address'] as $f) {
            if (($attrs[$f] ?? '') === '') {
                $attrs[$f] = null;
            }
        }

        $property = DB::transaction(fn () => Property::create($attrs + [
            'slug'   => $form->uniqueSlug($attrs['name']),
            'status' => 'inactive',
        ]));
        $this->markPartial($property->id, (string) $h['drive_folder']);

        // ---- room types, under the hotel's own room names
        $roomRows = [];
        foreach ($h['rooms'] as $room) {
            $roomFiles = [];
            foreach ($room['images'] as $img) {
                $f = $this->download($img['id'], $img['name'], true);
                $f ? $roomFiles[] = $f : $failedFiles[] = $img['name'];
            }
            $req = Request::create('/admin/rooms', 'POST', [
                'name'            => $room['name'],
                'price_per_night' => 0,
                'max_adults'      => '',
                'status'          => 'inactive', // no price yet: not bookable, exactly like the admin rule
            ], [], ['image_files' => $roomFiles]);

            $exists = Room::where('property_id', $property->id)->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($room['name']))])->exists();
            if ($exists) {
                $roomRows[] = ['name' => $room['name'], 'result' => 'duplicate name, merged'];
                continue;
            }
            $r = Room::create($roomForm->attributes($req, null) + ['property_id' => $property->id]);
            $stored = json_decode((string) $r->getRawOriginal('images'), true);
            $roomRows[] = ['id' => $r->id, 'name' => $r->name, 'photos' => is_array($stored) ? count($stored) : 0];
        }

        $property->refresh()->loadCount('rooms');
        $completeness = $property->completeness;

        ActivityLog::create([
            'user_id'     => $admin?->id,
            'user_name'   => $admin?->name ?? 'Drive import',
            'action'      => 'property.imported',
            'model_type'  => Property::class,
            'model_id'    => $property->id,
            'description' => sprintf('Added "%s" (%s) from Google Drive: %d photos, %d room types. Offline until room prices are entered.',
                $property->name, $property->city, count((array) $property->images), count($roomRows)),
            'ip_address'  => null, // run from the command line: there is no visitor IP
            'user_agent'  => 'artisan listings:import-drive',
        ]);

        $this->clearPartial($property->id);

        return [
            'drive_folder'   => $h['drive_folder'],
            'name'           => $property->name,
            'city'           => $property->city,
            'result'         => 'added',
            'property_id'    => $property->id,
            'status'         => $property->status,
            'photos'         => count((array) $property->images),
            'video'          => (bool) $property->video_url,
            'room_source'    => $h['room_source'] ?? null,
            'rooms'          => $roomRows,
            'room_folders_merged' => $h['duplicate_room_folders_merged'] ?? [],
            'photos_over_120_not_added' => $h['gallery_dropped_over_cap'] ?? 0,
            'failed_files'   => $failedFiles,
            'missing'        => array_values(array_unique(array_merge(
                ['Room prices', 'Starting price'],
                $missing,
                $completeness['missing'],
            ))),
            'completeness'   => $completeness['score'],
        ];
    }

    /**
     * The phone column holds 50 characters. Keep as many whole numbers as fit (never a cut-off
     * number) and list the others in the report so the admin can add them where needed.
     */
    private function fitPhones(?string $raw, array &$missing): ?string
    {
        $numbers = array_values(array_filter(array_map('trim', preg_split('/\s*[,\/;]\s*/', (string) $raw))));
        $kept = [];
        foreach ($numbers as $n) {
            if (mb_strlen(implode(', ', [...$kept, $n])) <= 50) {
                $kept[] = $n;
            }
        }
        $left = array_diff($numbers, $kept);
        if ($left !== []) {
            $missing[] = 'Phone numbers that did not fit the phone field: ' . implode(', ', $left);
        }

        return $kept === [] ? null : implode(', ', $kept);
    }

    /** Downloads one Drive file to the temp folder. Images are checked to really be images. */
    private function download(string $id, string $name, bool $image): ?UploadedFile
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?: 'file';
        $path = $this->tmpDir . '/' . substr(md5($id), 0, 8) . '_' . $safe;

        for ($try = 1; $try <= 4; $try++) {
            try {
                $res = Http::timeout(600)->withOptions(['sink' => $path])->get(sprintf(self::DRIVE_URL, $id));
                if ($res->successful() && filesize($path) > 0) {
                    break;
                }
            } catch (\Throwable) {
            }
            @unlink($path);
            sleep(3 * $try);
        }
        if (!is_file($path)) {
            return null;
        }

        if ($image) {
            $info = @getimagesize($path);
            // Only the formats the admin upload accepts; anything else (BMP, HEIC, TIFF ...) is skipped and reported.
            if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'], true)) {
                @unlink($path);
                return null;
            }
            $file = new UploadedFile($path, $name, $info['mime'], null, true);
            // MediaService decides by the detected type; skip what it would refuse instead of failing the hotel.
            if (!in_array(strtolower((string) $file->extension()), ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'], true)) {
                @unlink($path);
                return null;
            }
            return $file;
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';
        if (!str_starts_with($mime, 'video/')) {
            @unlink($path);
            return null;
        }

        return new UploadedFile($path, $name, $mime, null, true);
    }

    // A hotel interrupted half-way is tracked in a small file so a re-run can remove and redo it.
    private function partialFile(int $id): string
    {
        return $this->workDir . "/partial-{$id}.txt";
    }

    private function markPartial(int $id, string $folder): void
    {
        File::put($this->partialFile($id), $folder);
    }

    private function clearPartial(int $id): void
    {
        File::delete($this->partialFile($id));
    }

    private function isOwnPartial(int $id, string $folder): bool
    {
        return File::exists($this->partialFile($id)) && trim(File::get($this->partialFile($id))) === $folder;
    }

    private function removePartial(Property $property): void
    {
        $property = Property::with('rooms')->find($property->id);
        foreach ($property->rooms as $room) {
            $room->delete();
        }
        $property->delete();
        $this->clearPartial($property->id);
    }
}

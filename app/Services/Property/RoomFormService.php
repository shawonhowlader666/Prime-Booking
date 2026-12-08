<?php

declare(strict_types=1);

namespace App\Services\Property;

use App\Models\CatalogOption;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomRatePlan;
use App\Services\Catalog\CatalogService;
use App\Services\Media\MediaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * One implementation of "save a room type" shared by the admin panel and the
 * vendor extranet.
 *
 * Nothing is filled in on the editor's behalf: a detail left blank is stored
 * as blank and the website shows "—". Values from option lists (room name,
 * bed, view, facilities ...) are stored in the list's spelling and never twice.
 */
class RoomFormService
{
    private const MAX_IMAGES = 40;

    public function __construct(private readonly CatalogService $catalog)
    {
    }

    public function rules(int $propertyId, ?Room $room = null): array
    {
        // A hotel the admin let go live with missing room details may leave the bed type blank.
        $bedOptional = (bool) \App\Models\Property::whereKey($propertyId)->value('allow_incomplete_rooms');

        return [
            'name'              => ['required', 'string', 'min:2', 'max:255', $this->uniqueNameRule($propertyId, $room)],
            'bed_type'          => $bedOptional ? 'nullable|string|max:255' : ($room ? 'sometimes|' : '') . 'required|string|max:255',
            'price_per_night'   => ($room ? 'nullable|numeric|min:0' : 'required|numeric|min:1') . '|max:99999999',
            'original_price'    => 'nullable|numeric|min:0|max:99999999',
            'max_adults'        => ($room ? 'nullable|integer|min:0' : 'required|integer|min:1') . '|max:30',
            'max_children'      => 'nullable|integer|min:0|max:20',
            'room_size_sqm'     => 'nullable|integer|min:1|max:5000',
            'max_extra_beds'    => 'nullable|integer|min:0|max:10',
            'max_baby_cots'     => 'nullable|integer|min:0|max:10',
            'total_rooms'       => ($room ? 'nullable' : 'required') . '|integer|min:1|max:10000',
            'view_type'         => 'nullable|string|max:100',
            'bathroom_count'    => 'nullable|integer|min:0|max:20',
            'bathroom_features' => 'nullable|array|max:50',
            'rate_inclusions'   => 'nullable|array|max:30',
            'rate_inclusions.*' => 'nullable|string|max:120',
            'bathroom_features.*' => 'nullable|string|max:120',
            'smoking_policy'    => 'nullable|string|max:50',
            'balcony_type'      => 'nullable|string|max:100',
            'cancellation_policy' => 'nullable|string|max:5000',
            'description'       => 'nullable|string|max:5000',
            'rate_plans'                       => 'nullable|array|max:' . RoomRatePlan::MAX_PER_ROOM,
            'rate_plans.*.id'                  => 'nullable|integer',
            'rate_plans.*.name'                => 'nullable|string|max:120',
            'rate_plans.*.meal_plan'           => ['nullable', Rule::in(array_keys(RoomRatePlan::MEAL_PLANS))],
            'rate_plans.*.refundable'          => 'nullable|boolean',
            'rate_plans.*.adjustment_type'     => ['nullable', Rule::in(array_keys(RoomRatePlan::ADJUSTMENT_TYPES))],
            'rate_plans.*.adjustment'          => ['nullable', 'numeric', 'min:-9999999', 'max:9999999', function (string $a, mixed $v, \Closure $fail): void {
                $type = request()->input(str_replace('.adjustment', '.adjustment_type', $a));
                if ($type === 'percent' && is_numeric($v) && ((float) $v <= -100 || (float) $v > 500)) {
                    $fail('A percent change must be above -100% and at most +500%.');
                }
            }],
            'rate_plans.*.cancellation_policy' => 'nullable|string|max:2000',
            'rate_plans.*.inclusions'          => 'nullable|string|max:1000',
            'rate_plans.*.status'              => ['nullable', Rule::in(['active', 'inactive'])],
            'amenities'         => 'nullable|array|max:200',
            'amenities.*'       => 'nullable|string|max:120',
            'facilities'        => 'nullable|array|max:200',
            'facilities.*'      => 'nullable|string|max:120',
            'facilities_text'   => 'nullable|string|max:5000',
            'status'            => ['nullable', Rule::in(['active', 'inactive'])],
            'image_file'        => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:10240',
            'image_files'       => 'nullable|array|max:' . self::MAX_IMAGES,
            'image_files.*'     => 'image|mimes:jpeg,png,jpg,webp,avif|max:10240',
            'image_url'         => 'nullable|string|max:10000',
            'image_urls'        => 'nullable|string|max:10000',
            'delete_images'     => 'nullable|array|max:' . self::MAX_IMAGES,
            'delete_images.*'   => 'string|max:2000',
            'existing_images_order'   => 'nullable|array|max:' . self::MAX_IMAGES,
            'existing_images_order.*' => 'string|max:2000',
        ];
    }

    /**
     * Validate and add a room. The property row is locked first, so two submits of the same
     * form (a double click, a retry, two tabs) are handled one after the other: the second
     * one sees the first room and is refused by the name rule instead of adding it twice.
     */
    public function create(Property $property, Request $request): Room
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($property, $request) {
            Property::whereKey($property->id)->lockForUpdate()->first();

            $request->validate($this->rules((int) $property->id), [], $this->attributeNames());

            return Room::create($this->attributes($request, null) + ['property_id' => $property->id]);
        });
    }

    /** Validate and save an existing room under the same lock (a rename cannot collide either). */
    public function update(Room $room, Request $request): Room
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($room, $request) {
            Property::whereKey($room->property_id)->lockForUpdate()->first();

            $request->validate($this->rules((int) $room->property_id, $room), [], $this->attributeNames());
            $room->update($this->attributes($request, $room));

            return $room;
        });
    }

    public function attributeNames(): array
    {
        return [
            'name' => 'room name', 'bed_type' => 'bed type', 'price_per_night' => 'price per night',
            'original_price' => 'price before discount', 'max_adults' => 'maximum adults', 'max_children' => 'maximum children',
            'room_size_sqm' => 'room size', 'total_rooms' => 'number of rooms of this type', 'view_type' => 'room view',
            'bathroom_count' => 'number of bathrooms', 'smoking_policy' => 'smoking policy', 'balcony_type' => 'balcony / window',
            'max_extra_beds' => 'extra beds', 'max_baby_cots' => 'baby cots', 'description' => 'room description',
            'rate_plans.*.name' => 'offer name', 'rate_plans.*.adjustment' => 'price change', 'rate_plans.*.cancellation_policy' => 'offer cancellation policy',
            'image_files.*' => 'room photo',
        ];
    }

    public function attributes(Request $request, ?Room $room): array
    {
        $creating = $room === null;
        $adults   = (int) $request->input('max_adults');
        $children = $request->filled('max_children') ? (int) $request->input('max_children') : (int) ($room?->max_children ?? 0);

        $attrs = [
            'name'            => $this->catalog->resolve(CatalogOption::ROOM_NAME, $request->input('name')),
            'price_per_night'=> round((float) $request->input('price_per_night'), 2),
            'max_adults'      => $adults,
            'max_children'    => $children,
            'max_guests'      => $adults + $children,
            'images'          => $this->images($request, $room),
        ];

        if ($creating || $request->has('bed_type')) {
            $attrs['bed_type'] = $this->catalog->resolve(CatalogOption::BED_TYPE, $request->input('bed_type'));
        }

        // Optional list values: blank clears the detail.
        foreach (['view_type' => CatalogOption::VIEW_TYPE, 'smoking_policy' => CatalogOption::SMOKING_POLICY, 'balcony_type' => CatalogOption::BALCONY_TYPE] as $field => $group) {
            if ($creating || $request->has($field)) {
                $attrs[$field] = $this->catalog->resolve($group, $request->input($field));
            }
        }

        // "Was" price only when it is higher than the selling price.
        if ($creating || $request->has('original_price')) {
            $was = (float) $request->input('original_price', 0);
            $attrs['original_price'] = $was > $attrs['price_per_night'] ? round($was, 2) : null;
        }

        foreach (['cancellation_policy', 'description'] as $field) {
            if ($creating || $request->has($field)) {
                $attrs[$field] = trim((string) $request->input($field)) ?: null;
            }
        }

        foreach (['room_size_sqm', 'bathroom_count'] as $field) {
            if ($creating || $request->has($field)) {
                $attrs[$field] = $request->filled($field) ? (int) $request->input($field) : null;
            }
        }

        if ($request->filled('total_rooms')) {
            $attrs['total_rooms'] = (int) $request->input('total_rooms');
        }

        // Tick lists. A hidden "_full_form" marker tells us the full form was posted,
        // so an empty list means "none selected" rather than "field not on this form".
        $fullForm = $creating || $request->boolean('_full_form') || $request->has('amenities') || $request->has('facilities') || $request->has('facilities_text');
        if ($fullForm) {
            $facilities = array_merge((array) $request->input('amenities', []), (array) $request->input('facilities', []));
            foreach (preg_split('/\R/', (string) $request->input('facilities_text', '')) as $line) {
                $facilities[] = $line;
            }
            $attrs['facilities'] = $this->catalog->resolveMany(CatalogOption::ROOM_FACILITY, $facilities, 200);
        }

        if ($creating || $request->boolean('_full_form') || $request->has('bathroom_features')) {
            $attrs['bathroom_features'] = $this->catalog->resolveMany(CatalogOption::BATHROOM_FEATURE, (array) $request->input('bathroom_features', []), 50);
        }
        if ($creating || $request->boolean('_full_form') || $request->has('rate_inclusions')) {
            $attrs['rate_inclusions'] = $this->catalog->resolveMany(CatalogOption::RATE_INCLUSION, (array) $request->input('rate_inclusions', []), 30);
        }

        foreach (['max_extra_beds', 'max_baby_cots'] as $field) {
            if ($creating || $request->has($field)) {
                $attrs[$field] = $request->filled($field) ? (int) $request->input($field) : null;
            }
        }
        // The yes / no flag search and older screens read follows the count when the form sends one.
        if (array_key_exists('max_extra_beds', $attrs) && !$request->has('extra_bed_allowed')) {
            $attrs['extra_bed_allowed'] = (int) $attrs['max_extra_beds'] > 0;
        }

        // Checkboxes (forms post a hidden "0" twin).
        foreach (['breakfast_included', 'free_cancellation', 'extra_bed_allowed'] as $flag) {
            if ($request->has($flag)) {
                $attrs[$flag] = $request->boolean($flag);
            } elseif ($creating && !array_key_exists($flag, $attrs)) {
                $attrs[$flag] = false;
            }
        }

        if ($request->filled('status')) {
            $attrs['status'] = $request->input('status');
        } elseif ($creating) {
            $attrs['status'] = 'active';
        }

        return $attrs;
    }

    /**
     * Runs after the room row is saved: stores its offers and enforces the selling rule.
     * Returns a warning for the editor when the room was kept offline, or null.
     */
    public function afterSave(Room $room, Request $request): ?string
    {
        if ($request->boolean('_full_form') || $request->has('rate_plans')) {
            $this->syncRatePlans($room, (array) $request->input('rate_plans', []));
        }

        return $this->enforceSellable($room);
    }

    /**
     * A room goes on sale only with what a guest needs to book it. An incomplete room is
     * saved but kept offline, and a live listing left with nothing to sell goes offline too.
     */
    public function enforceSellable(Room $room): ?string
    {
        $room->refresh();
        $missing = $room->sellingBlockers();
        if ($room->status !== 'active' || $missing === []) {
            return null;
        }

        $room->update(['status' => 'inactive']);

        $property = $room->property;
        $note = '';
        if ($property && in_array($property->status, Property::LIVE_STATUSES, true)
            && !$property->rooms()->get()->contains(fn (Room $r) => $r->status === 'active' && $r->sellingBlockers() === [])) {
            $property->update(['status' => 'inactive']);
            $note = ' The property has no other room on sale, so it is offline too.';
        }

        return '"' . $room->name . '" is saved but stays offline until it has: ' . implode(', ', $missing) . '.' . $note;
    }

    /**
     * Offers from the form's repeater. Rows are matched by id; a row without a name is
     * ignored, an existing offer missing from the post is deleted. Past bookings keep the
     * offer's name and refund terms on the booking itself, so deleting is safe.
     */
    private function syncRatePlans(Room $room, array $rows): void
    {
        $existing = $room->ratePlans()->get()->keyBy('id');
        $keep = [];
        $order = 0;

        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = mb_substr(CatalogOption::cleanLabel((string) ($row['name'] ?? '')), 0, 120);
            if ($name === '' || $order >= RoomRatePlan::MAX_PER_ROOM) {
                continue;
            }
            $type = ($row['adjustment_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
            $data = [
                'name'                => $name,
                'meal_plan'           => array_key_exists($row['meal_plan'] ?? '', RoomRatePlan::MEAL_PLANS) ? $row['meal_plan'] : 'room_only',
                // Typed as a comma list in the offer row; each label joins the "Rate inclusions" list.
                'inclusions'          => $this->catalog->resolveMany(CatalogOption::RATE_INCLUSION, explode(',', (string) ($row['inclusions'] ?? '')), 30),
                'refundable'          => filter_var($row['refundable'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'cancellation_policy' => trim((string) ($row['cancellation_policy'] ?? '')) ?: null,
                'adjustment_type'     => $type,
                'adjustment'          => is_numeric($row['adjustment'] ?? null) ? round((float) $row['adjustment'], 2) : 0,
                'status'              => ($row['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
                'sort_order'          => $order++,
            ];

            $plan = isset($row['id']) ? $existing->get((int) $row['id']) : null;
            if ($plan) {
                $plan->update($data);
            } else {
                $plan = $room->ratePlans()->create($data);
            }
            $keep[] = $plan->id;
        }

        $room->ratePlans()->whereNotIn('id', $keep ?: [0])->delete();
    }

    /** No second room type with the same name in one property. */
    private function uniqueNameRule(int $propertyId, ?Room $room): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($propertyId, $room): void {
            if (! is_scalar($value)) {
                return; // the string rule reports the bad type
            }
            $typed = CatalogOption::cleanLabel((string) $value);
            $label = mb_strtolower($this->catalog->find(CatalogOption::ROOM_NAME, $typed)?->label ?? $typed);
            if ($label === '') {
                return;
            }

            $exists = Room::where('property_id', $propertyId)
                ->when($room, fn ($q) => $q->whereKeyNot($room->id))
                ->whereRaw('LOWER(TRIM(name)) = ?', [$label])
                ->exists();

            if ($exists) {
                $fail("This property already has a room called \"{$typed}\". Edit that room instead of adding it twice.");
            }
        };
    }

    /** Stored room photos: relative paths for uploads, validated links for external images. */
    private function images(Request $request, ?Room $room): array
    {
        // Raw stored values — the model accessor returns fully-resolved URLs, which must not be written back.
        $stored = [];
        if ($room) {
            $raw = $room->getRawOriginal('images');
            $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
            foreach (is_array($decoded) ? $decoded : [] as $img) {
                if (is_string($img) && trim($img) !== '') {
                    $stored[] = trim($img);
                }
            }
        }

        // The form lists photos by their resolved URL, so match against both forms.
        $matches = fn (string $stored, string $ref) => $stored === $ref || MediaService::url($stored) === $ref;

        $delete = array_map('strval', (array) $request->input('delete_images', []));
        $kept = [];
        foreach ($stored as $img) {
            if (array_filter($delete, fn ($d) => $matches($img, $d))) {
                $this->deleteIfOwnUpload($img);
                continue;
            }
            $kept[] = $img;
        }

        // Drag & drop order of the existing photos.
        $order = array_map('strval', (array) $request->input('existing_images_order', []));
        if ($order !== []) {
            $sorted = [];
            foreach ($order as $ref) {
                foreach ($kept as $k) {
                    if ($matches($k, $ref) && !in_array($k, $sorted, true)) {
                        $sorted[] = $k;
                    }
                }
            }
            $kept = array_merge($sorted, array_values(array_diff($kept, $sorted)));
        }

        $files = (array) $request->file('image_files', []);
        if ($request->file('image_file')) {
            $files[] = $request->file('image_file');
        }
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $kept[] = MediaService::uploadImage($file, 'uploads/rooms');
            }
        }

        $pasted = (string) $request->input('image_urls', '') . "\n" . (string) $request->input('image_url', '');
        foreach (preg_split('/\R/', $pasted) as $line) {
            $line = trim($line);
            if ($line !== '' && strlen($line) <= 2000 && preg_match('#^https?://#i', $line) && filter_var($line, FILTER_VALIDATE_URL)) {
                $kept[] = $line;
            }
        }

        return array_slice(array_values(array_unique($kept)), 0, self::MAX_IMAGES);
    }

    private function deleteIfOwnUpload(string $reference): void
    {
        $path = preg_match('#^https?://#i', $reference) ? (string) parse_url($reference, PHP_URL_PATH) : $reference;
        $pos  = strpos($path, 'storage/uploads/rooms/');
        if ($pos === false) {
            return;
        }

        try {
            MediaService::delete(substr($path, $pos));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

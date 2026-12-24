<?php

declare(strict_types=1);

namespace App\Services\Property;

use App\Models\CatalogOption;
use App\Models\Property;
use App\Services\Catalog\CatalogService;
use App\Services\Geo\BangladeshLocationService;
use App\Services\Media\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One implementation of "save a hotel listing" for both the admin panel and
 * the vendor extranet, so the two can never drift apart.
 *
 * What a vendor may never write: ratings, review counts, badges, commission,
 * featured flag, owner and publication status. Those are either earned from
 * real guest reviews or decided by the platform.
 *
 * Every value that comes from an option list (amenities, languages, pet policy,
 * photo categories, badges) is passed through the CatalogService, so it is
 * stored in the list's spelling and never twice.
 */
class PropertyFormService
{
    /** The types offered before property types became an admin list; used once to seed it. */
    public const LEGACY_TYPES = [
        'hotel' => 'Hotel', 'resort' => 'Resort', 'apartment' => 'Serviced apartment', 'homestay' => 'Homestay',
        'guesthouse' => 'Guest house', 'villa' => 'Villa', 'cottage' => 'Cottage', 'hostel' => 'Hostel',
        'houseboat' => 'Houseboat / Cruise ship',
    ];
    public const STATUSES = [
        'active' => 'Live — bookable on the website', 'inactive' => 'Offline — hidden from guests',
        'pending' => 'Waiting for review', 'rejected' => 'Changes requested',
    ];
    private const MAX_GALLERY_ITEMS = 120;
    private const MAX_NEARBY = 30;

    /** Optional text columns: an empty input clears the value. */
    private const NULLABLE_TEXT = [
        'nearest_landmark', 'map_embed_url', 'postal_code', 'contact_phone', 'contact_email',
        'house_rules', 'cancellation_policy', 'feature_snippet',
    ];

    public function __construct(
        private readonly CatalogService $catalog,
        private readonly BangladeshLocationService $places,
    ) {
    }

    /** Registry spelling of the city when it is a known place, otherwise the text as typed. */
    public function city(?string $input): string
    {
        $typed = trim(preg_replace('/\s+/u', ' ', (string) $input));

        return $this->places->canonicalName($typed) ?? $typed;
    }

    public function rules(bool $isAdmin, ?Property $property = null): array
    {
        $image = 'image|mimes:jpeg,png,jpg,webp,avif|max:10240';
        $time  = ['required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'];

        $rules = [
            'name'              => ['required', 'string', 'min:3', 'max:255', $this->uniqueListingRule($property)],
            // Active types from Admin → Listing options, plus the listing's current type.
            'type'              => ['required', 'string', 'max:50', Rule::in(array_values(array_filter(array_merge(
                $this->catalog->options(CatalogOption::PROPERTY_TYPE)->pluck('slug')->all(),
                [$property?->type],
            ))))],
            'city'              => 'required|string|max:120',
            'star_rating'       => 'required|integer|min:0|max:5',
            'address'           => 'required|string|max:255',
            // On edit, price and description may still be blank (imported listings): the
            // go-live gate keeps such a hotel offline, and a blank price falls back to the
            // cheapest priced room, so saving other fields is never blocked.
            'price_per_night'   => $property ? 'nullable|numeric|min:0|max:99999999' : 'required|numeric|min:1|max:99999999',
            'original_price'    => 'nullable|numeric|min:0|max:99999999',
            'description'       => $property ? 'nullable|string|max:20000' : 'required|string|min:20|max:20000',
            'nearest_landmark'  => 'nullable|string|max:255',
            'nearby_places_text' => 'nullable|string|max:10000',
            'nearby_places'     => 'nullable|array|max:' . self::MAX_NEARBY,
            'nearby_places.*.name'     => 'nullable|string|max:150',
            'nearby_places.*.distance' => 'nullable|numeric|min:0|max:20000',
            'nearby_places.*.unit'     => ['nullable', Rule::in(['km', 'm'])],
            'nearby_places.*.category' => ['nullable', Rule::in(array_keys(Property::NEARBY_CATEGORIES))],
            'latitude'          => 'nullable|numeric|between:-90,90',
            'longitude'         => 'nullable|numeric|between:-180,180',
            'map_embed_url'     => 'nullable|string|max:2000',
            'postal_code'       => 'nullable|string|max:20',
            'checkin_time'      => $time,
            'checkout_time'     => $time,
            'contact_phone'     => 'nullable|string|max:50',
            'contact_email'     => 'nullable|email|max:100',
            'house_rules'       => 'nullable|string|max:10000',
            'cancellation_policy' => 'nullable|string|max:10000',
            'feature_snippet'   => 'nullable|string|max:255',
            'card_show'         => 'nullable|array|max:30',
            'card_show.*'       => ['nullable', Rule::in(array_keys(Property::CARD_PARTS))],
            'card_deal_badge'   => 'nullable|string|max:60',
            'total_floors'      => 'nullable|integer|min:0|max:300',
            'total_rooms_count' => 'nullable|integer|min:0|max:100000',
            'year_built'        => 'nullable|integer|min:1800|max:' . ((int) date('Y') + 2),
            'languages_spoken'  => 'nullable|array|max:30',
            'languages_spoken.*' => 'nullable|string|max:120',
            'pets_policy'       => 'nullable|string|max:120',
            'amenities'         => 'nullable|array|max:300',
            'amenities.*'       => 'nullable|string|max:120',
            'primary_image'     => 'nullable|string|max:2000',
            'set_primary_image_url' => 'nullable|string|max:2000',
            'video_url'         => ['nullable', 'string', 'max:2000', $this->playableVideoRule()],
            'gallery_images'    => 'nullable|string|max:20000',
            'new_gallery_category' => 'nullable|string|max:120',
            'primary_image_file'    => 'nullable|' . $image,
            'gallery_image_files'   => 'nullable|array|max:40',
            'gallery_image_files.*' => $image,
            'gallery_image_categories'   => 'nullable|array|max:40',
            'gallery_image_categories.*' => 'nullable|string|max:120',
            'gallery_image_captions'     => 'nullable|array|max:40',
            'gallery_image_captions.*'   => 'nullable|string|max:150',
            'existing_gallery'      => 'nullable|array|max:' . self::MAX_GALLERY_ITEMS,
            'existing_gallery.*.category' => 'nullable|string|max:120',
            'existing_gallery.*.title'    => 'nullable|string|max:150',
            'existing_gallery_replace.*' => 'nullable|' . $image,
            'video_file'            => 'nullable|file|mimes:mp4,webm,mov|max:102400',
        ] + $this->factRules();

        if ($isAdmin) {
            $rules += [
                'commission_rate' => 'nullable|numeric|min:0|max:100',
                'status'          => ['nullable', Rule::in(array_keys(self::STATUSES) + [99 => 'published'])],
                'vendor_id'       => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'vendor')],
                'location_score'  => 'nullable|numeric|min:0|max:10',
                'ribbon_badge'    => 'nullable|string|max:100',
                'external_rating_source' => 'nullable|string|max:60',
                'external_rating_score'  => 'nullable|numeric|min:0|max:10',
                'external_rating_label'  => 'nullable|string|max:40',
                'external_rating_count'  => 'nullable|integer|min:0|max:10000000',
                'external_rating_url'    => 'nullable|url|max:500',
                'allow_incomplete_rooms' => 'nullable|boolean',
                'is_preferred'    => 'nullable|boolean',
            ];
        }

        return $rules;
    }

    /**
     * Rules of the guest facts (check-in window, children and extra beds, getting around,
     * breakfast, parking, internet, payments, building). All optional: blank = not stated.
     */
    private function factRules(): array
    {
        $optTime = ['nullable', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'];
        $money   = 'nullable|numeric|min:0|max:9999999';
        $choice  = fn (string $fact) => ['nullable', Rule::in(array_keys(Property::FACT_CHOICES[$fact]))];
        $yesNo   = ['nullable', Rule::in(['0', '1', 0, 1, true, false])];

        return [
            'checkin_until'          => $optTime,
            'checkout_from'          => $optTime,
            'smoking_policy'         => 'nullable|string|max:50',
            'payment_methods'        => 'nullable|array|max:30',
            'payment_methods.*'      => 'nullable|string|max:120',
            'deposit_policy'         => 'nullable|string|max:500',

            'children_allowed'       => $yesNo,
            'infants_allowed'        => $yesNo,
            'min_guest_age'          => 'nullable|integer|min:0|max:99',
            'infant_age_until'       => 'nullable|integer|min:0|max:5',
            // Children are older than infants (compared only when both are given).
            'child_age_until'        => ['nullable', 'integer', 'min:1', 'max:20', function (string $a, mixed $v, \Closure $fail): void {
                $infant = request()->input('infant_age_until');
                if (is_numeric($infant) && is_numeric($v) && (int) $v <= (int) $infant) {
                    $fail('Children must end at an older age than infants (infants until ' . (int) $infant . ').');
                }
            }],
            'child_price_rules'      => 'nullable|array|max:10',
            'child_price_rules.*.from'  => 'nullable|integer|min:0|max:20',
            'child_price_rules.*.to'    => ['nullable', 'integer', 'min:0', 'max:20', function (string $a, mixed $v, \Closure $fail): void {
                $from = request()->input(str_replace('.to', '.from', $a));
                if (is_numeric($from) && is_numeric($v) && (int) $v < (int) $from) {
                    $fail('An age range must end at or after its start age.');
                }
            }],
            'child_price_rules.*.price' => $money,
            'child_price_rules.*.note'  => 'nullable|string|max:150',
            'extra_bed_price'        => $money,
            'baby_cot_price'         => $money,

            'city_center_distance_km' => 'nullable|numeric|min:0|max:5000',
            'nearest_airport'        => 'nullable|string|max:150',
            'airport_distance_km'    => 'nullable|numeric|min:0|max:5000',
            'airport_travel_minutes' => 'nullable|integer|min:0|max:1440',
            'airport_transfer'       => $choice('airport_transfer'),
            // A fee is checked only for a paid service; for free / none it is cleared on save.
            'airport_transfer_fee'   => ['exclude_unless:airport_transfer,paid', 'required', 'numeric', 'min:1', 'max:9999999'],

            'breakfast'              => $choice('breakfast'),
            'breakfast_charge'       => ['exclude_unless:breakfast,paid', 'required', 'numeric', 'min:1', 'max:9999999'],
            'breakfast_types'        => 'nullable|array|max:20',
            'breakfast_types.*'      => 'nullable|string|max:120',
            'breakfast_from'         => $optTime,
            'breakfast_until'        => $optTime,
            'restaurants_count'      => 'nullable|integer|min:0|max:500',
            'bars_count'             => 'nullable|integer|min:0|max:500',

            'parking'                => $choice('parking'),
            'parking_location'       => $choice('parking_location'),
            'parking_fee'            => ['exclude_unless:parking,paid', ...explode('|', $money)],
            'internet'               => $choice('internet'),

            'year_renovated'         => 'nullable|integer|min:1800|max:' . ((int) date('Y') + 2),
            'room_voltage'           => 'nullable|integer|min:100|max:400',

            'area'                   => 'nullable|string|max:120',
            'couple_policy'          => $choice('couple_policy'),
            'id_required'            => $yesNo,
            'vat_percent'            => 'nullable|numeric|min:0|max:50',
            'service_charge_percent' => 'nullable|numeric|min:0|max:50',
            'accessibility'          => 'nullable|array|max:40',
            'accessibility.*'        => 'nullable|string|max:120',
        ];
    }

    /** Friendly names for validation messages ("The property name field is required."). */
    /**
     * Run a "new listing" save alone for its name and city. Two submits of the same form
     * (a double click, a retry, two tabs) run one after the other, so the second one meets
     * the duplicate rule instead of adding the hotel twice. Validate inside $save.
     *
     * @template T
     * @param  \Closure(): T $save
     * @return T
     */
    public function exclusive(Request $request, \Closure $save): mixed
    {
        $name = is_scalar($request->input('name')) ? (string) $request->input('name') : '';
        $city = is_scalar($request->input('city')) ? (string) $request->input('city') : '';
        $key  = 'listing-save:' . md5(mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)) . '|' . trim($city)));

        try {
            return \Illuminate\Support\Facades\Cache::store('durable')->lock($key, 60)->block(15, $save);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => 'This listing is being saved in another window. Wait a moment, then check the property list before adding it again.',
            ]);
        }
    }

    public function attributeNames(): array
    {
        return [
            'name' => 'property name', 'type' => 'property type', 'city' => 'city / destination',
            'star_rating' => 'star rating', 'address' => 'street address', 'price_per_night' => 'starting price per night',
            'original_price' => 'price before discount', 'description' => 'property description',
            'checkin_time' => 'check-in time', 'checkout_time' => 'check-out time', 'contact_email' => 'reservation email',
            'contact_phone' => 'reservation phone', 'video_url' => 'video link', 'video_file' => 'video file',
            'primary_image_file' => 'cover photo', 'gallery_image_files.*' => 'photo', 'existing_gallery_replace.*' => 'replacement photo',
            'commission_rate' => 'commission rate', 'location_score' => 'location rating', 'ribbon_badge' => 'photo ribbon badge',
            'nearby_places.*.name' => 'place name', 'nearby_places.*.distance' => 'distance',
            'checkin_until' => 'latest check-in time', 'checkout_from' => 'earliest check-out time',
            'min_guest_age' => 'minimum guest age', 'infant_age_until' => 'infant age', 'child_age_until' => 'child age',
            'child_price_rules.*.from' => 'age from', 'child_price_rules.*.to' => 'age to', 'child_price_rules.*.price' => 'child price',
            'extra_bed_price' => 'extra bed price', 'baby_cot_price' => 'baby cot price',
            'city_center_distance_km' => 'distance from city centre', 'airport_distance_km' => 'distance to airport',
            'airport_travel_minutes' => 'travel time to airport', 'airport_transfer_fee' => 'airport transfer fee',
            'breakfast_charge' => 'breakfast price', 'breakfast_from' => 'breakfast start time', 'breakfast_until' => 'breakfast end time',
            'parking_fee' => 'parking fee', 'year_renovated' => 'year renovated', 'room_voltage' => 'room voltage',
            'area' => 'area / neighbourhood', 'couple_policy' => 'couple policy', 'id_required' => 'photo ID at check-in',
            'vat_percent' => 'VAT', 'service_charge_percent' => 'service charge',
        ];
    }

    /** Guest facts to write. A field the form did not post is left as it is. */
    private function facts(Request $request, ?Property $property): array
    {
        $creating = $property === null;
        $attrs = [];
        $posted = fn (string $f) => $creating || $request->has($f);
        $blank  = fn (string $f) => trim((string) $request->input($f, '')) === '';

        foreach (['checkin_until', 'checkout_from', 'breakfast_from', 'breakfast_until', 'nearest_airport', 'deposit_policy'] as $f) {
            if ($posted($f)) {
                $attrs[$f] = $blank($f) ? null : trim((string) $request->input($f));
            }
        }

        foreach (['min_guest_age', 'infant_age_until', 'child_age_until', 'airport_travel_minutes', 'restaurants_count', 'bars_count', 'year_renovated', 'room_voltage'] as $f) {
            if ($posted($f)) {
                $attrs[$f] = $blank($f) ? null : (int) $request->input($f);
            }
        }

        if ($posted('area')) {
            $attrs['area'] = $blank('area') ? null : mb_substr(CatalogOption::cleanLabel((string) $request->input('area')), 0, 120);
        }

        foreach (['extra_bed_price', 'baby_cot_price', 'city_center_distance_km', 'airport_distance_km', 'airport_transfer_fee', 'breakfast_charge', 'parking_fee', 'vat_percent', 'service_charge_percent'] as $f) {
            if ($posted($f)) {
                $attrs[$f] = $blank($f) ? null : round((float) $request->input($f), 2);
            }
        }

        // Yes / no / not stated.
        foreach (['children_allowed', 'infants_allowed', 'id_required'] as $f) {
            if ($posted($f)) {
                $attrs[$f] = $blank($f) ? null : $request->boolean($f);
            }
        }

        foreach (array_keys(Property::FACT_CHOICES) as $f) {
            if ($posted($f)) {
                $attrs[$f] = $blank($f) ? null : (string) $request->input($f);
            }
        }

        // A fee belongs only to a paid service: "free" or "none" clears it, so a stale fee is never shown or charged.
        foreach (['airport_transfer' => 'airport_transfer_fee', 'breakfast' => 'breakfast_charge', 'parking' => 'parking_fee'] as $state => $fee) {
            $current = array_key_exists($state, $attrs) ? $attrs[$state] : $property?->{$state};
            if ($current !== 'paid' && ($posted($state) || $posted($fee))) {
                $attrs[$fee] = null;
            }
        }
        if (array_key_exists('parking', $attrs) && $attrs['parking'] === 'none') {
            $attrs['parking_location'] = null;
        }
        // No breakfast: its kind and serving hours no longer apply.
        $noBreakfast = array_key_exists('breakfast', $attrs) && $attrs['breakfast'] === 'none';

        if ($posted('smoking_policy')) {
            $attrs['smoking_policy'] = $this->catalog->resolve(CatalogOption::SMOKING_POLICY, $request->input('smoking_policy'));
        }
        if ($posted('payment_methods')) {
            $attrs['payment_methods'] = $this->catalog->resolveMany(CatalogOption::PAYMENT_METHOD, (array) $request->input('payment_methods', []), 30);
        }
        if ($posted('accessibility') || $request->boolean('_full_form')) {
            $attrs['accessibility'] = $this->catalog->resolveMany(CatalogOption::ACCESSIBILITY, (array) $request->input('accessibility', []), 40);
        }
        if ($posted('breakfast_types') || $noBreakfast) {
            $attrs['breakfast_types'] = $noBreakfast ? [] : $this->catalog->resolveMany(CatalogOption::BREAKFAST_TYPE, (array) $request->input('breakfast_types', []), 20);
        }
        if ($noBreakfast) {
            $attrs['breakfast_from'] = $attrs['breakfast_until'] = null;
        }

        if (is_array($request->input('child_price_rules')) || $creating) {
            $attrs['child_price_rules'] = $this->childPriceRules((array) $request->input('child_price_rules', []));
        }

        return $attrs;
    }

    /**
     * Child price rows from the form's repeater: age range, nightly price (blank or 0 = free) and a note.
     *
     * @return list<array{from: int, to: int, price: ?float, note: string}>
     */
    private function childPriceRules(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !is_numeric($row['from'] ?? null) || !is_numeric($row['to'] ?? null)) {
                continue;
            }
            $price = is_numeric($row['price'] ?? null) ? round((float) $row['price'], 2) : null;
            $out[] = [
                'from'  => (int) $row['from'],
                'to'    => (int) $row['to'],
                'price' => $price !== null && $price > 0 ? $price : null,
                'note'  => mb_substr(CatalogOption::cleanLabel((string) ($row['note'] ?? '')), 0, 150),
            ];
        }
        usort($out, fn ($a, $b) => $a['from'] <=> $b['from']);

        return array_slice($out, 0, 10);
    }

    /**
     * Attributes to write for this request. Uploads are stored as a side effect.
     */
    public function attributes(Request $request, ?Property $property, bool $isAdmin): array
    {
        $creating = $property === null;

        $attrs = [
            'name'            => CatalogOption::cleanLabel((string) $request->input('name')) ?: trim((string) $request->input('name')),
            'type'            => trim((string) $request->input('type', $property?->type)),
            'city'            => $this->city($request->input('city', $property?->city)),
            'star_rating'     => (int) $request->input('star_rating', $property?->star_rating ?? 0),
            'address'         => trim((string) $request->input('address', $property?->address)),
            'price_per_night' => round((float) $request->input('price_per_night'), 2),
            'description'     => trim((string) $request->input('description')),
            'checkin_time'    => (string) $request->input('checkin_time'),
            'checkout_time'   => (string) $request->input('checkout_time'),
            'pets_policy'     => $this->catalog->resolve(CatalogOption::PETS_POLICY, $request->input('pets_policy')),
        ];

        // Blank starting price on edit: use the cheapest priced room (real data), else keep 0.
        if (! $creating && $attrs['price_per_night'] <= 0) {
            $cheapest = $property->rooms()->where('price_per_night', '>', 0)->min('price_per_night');
            $attrs['price_per_night'] = $cheapest !== null ? round((float) $cheapest, 2) : 0;
        }

        // "Was" price only makes sense when it is higher than the selling price.
        if ($creating || $request->has('original_price')) {
            $original = (float) $request->input('original_price', 0);
            $attrs['original_price'] = $original > $attrs['price_per_night'] ? round($original, 2) : null;
        }

        foreach (self::NULLABLE_TEXT as $field) {
            if ($creating || $request->has($field)) {
                $value = trim((string) $request->input($field, ''));
                $attrs[$field] = $value !== '' ? $value : null;
            }
        }

        foreach (['latitude', 'longitude'] as $field) {
            if ($creating || $request->has($field)) {
                $attrs[$field] = $request->filled($field) ? (string) (float) $request->input($field) : null;
            }
        }

        foreach (['total_floors', 'total_rooms_count', 'year_built'] as $field) {
            if ($creating || $request->has($field)) {
                $attrs[$field] = $request->filled($field) ? (int) $request->input($field) : null;
            }
        }

        if (is_array($request->input('nearby_places'))) {
            $attrs['nearby_places'] = $this->nearbyFromRows($request->input('nearby_places'));
        } elseif ($creating || $request->has('nearby_places_text')) {
            $attrs['nearby_places'] = $this->nearbyPlaces((string) $request->input('nearby_places_text', ''));
        }

        if ($creating || $request->has('languages_spoken')) {
            $attrs['languages_spoken'] = $this->catalog->resolveMany(
                CatalogOption::LANGUAGE,
                (array) $request->input('languages_spoken', []),
                30
            );
        }

        // The amenity picker always posts its full selection, so an absent list means "none".
        $attrs['amenities'] = $this->catalog->resolveMany(CatalogOption::PROPERTY_AMENITY, (array) $request->input('amenities', []));

        // Checkboxes: forms post a hidden "0" next to each box, so "present" means "the form has this control".
        foreach (['free_cancellation' => true, 'no_credit_card_required' => false, 'pay_at_hotel' => false, 'is_sold_out' => false] as $flag => $default) {
            if ($request->has($flag)) {
                $attrs[$flag] = $request->boolean($flag);
            } elseif ($creating) {
                $attrs[$flag] = $default;
            }
        }

        // Search card parts: the form posts the ticked (shown) parts; everything else is stored as hidden.
        if ($request->boolean('_card_show_form')) {
            $hidden = array_values(array_diff(array_keys(Property::CARD_PARTS), (array) $request->input('card_show', [])));
            $attrs['card_hidden'] = $hidden ?: null;
        }
        // Deal badge: vendors pick from the admin's list; only the admin adds new labels.
        if ($creating || $request->has('card_deal_badge')) {
            $deal = trim((string) $request->input('card_deal_badge', ''));
            $attrs['card_deal_badge'] = $deal === '' ? null
                : ($isAdmin ? $this->catalog->resolve(CatalogOption::DEAL_BADGE, $deal) : $this->catalog->resolve(CatalogOption::DEAL_BADGE, $deal, false));
            if (! $isAdmin && $attrs['card_deal_badge'] !== null && ! in_array($attrs['card_deal_badge'], $this->catalog->options(CatalogOption::DEAL_BADGE)->pluck('label')->all(), true)) {
                $attrs['card_deal_badge'] = $property?->card_deal_badge;
            }
        }

        $attrs += $this->facts($request, $property);
        $attrs += $this->media($request, $property);

        if ($isAdmin) {
            $attrs += $this->adminOnly($request, $property);
        }

        return $attrs;
    }

    /**
     * Nearby places typed one per line as "Name | distance | category".
     * Distance accepts "1.2", "1.2 km" or "350 m"; category is optional and guessed from the name.
     *
     * @return list<array{name: string, distance_km: ?float, category: string}>
     */
    private function nearbyPlaces(string $text): array
    {
        $rows = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $parts = array_map('trim', explode('|', $line));
            $distance = null;
            $unit = 'km';
            if (preg_match('/^(\d+(?:\.\d+)?)\s*(km|m)?$/i', str_replace(',', '.', $parts[1] ?? ''), $m)) {
                $distance = $m[1];
                $unit = strtolower($m[2] ?? 'km') ?: 'km';
            }
            $rows[] = ['name' => $parts[0] ?? '', 'distance' => $distance, 'unit' => $unit, 'category' => strtolower($parts[2] ?? '')];
        }

        return $this->nearbyFromRows($rows);
    }

    /**
     * Nearby places from the form's repeater rows: name, distance, unit (km|m), category.
     *
     * @return list<array{name: string, distance_km: ?float, category: string}>
     */
    private function nearbyFromRows(array $rows): array
    {
        $places = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = mb_substr(CatalogOption::cleanLabel((string) ($row['name'] ?? '')), 0, 150);
            if ($name === '' || isset($seen[mb_strtolower($name)])) {
                continue;
            }
            $seen[mb_strtolower($name)] = true;

            $km = null;
            if (isset($row['distance']) && is_numeric($row['distance'])) {
                $km = (float) $row['distance'];
                if (($row['unit'] ?? 'km') === 'm') {
                    $km /= 1000;
                }
                $km = round(min(max($km, 0), 20000), 3);
            }

            $category = (string) ($row['category'] ?? '');
            if (!array_key_exists($category, Property::NEARBY_CATEGORIES)) {
                $category = 'landmark';   // plain pin icon; the editor picks the real category
            }

            $places[] = ['name' => $name, 'distance_km' => $km, 'category' => $category];
            if (count($places) >= self::MAX_NEARBY) {
                break;
            }
        }

        return $places;
    }

    /** Fields only the platform may set. Guest rating and review count are earned from reviews, never typed. */
    private function adminOnly(Request $request, ?Property $property): array
    {
        $creating = $property === null;
        $attrs = [];

        if ($request->filled('commission_rate')) {
            $attrs['commission_rate'] = round((float) $request->input('commission_rate'), 2);
        }

        if ($request->has('is_featured') || $creating) {
            $attrs['is_featured'] = $request->boolean('is_featured');
        }

        // "Prime Booking Preferred": a platform decision, like the featured flag.
        if ($request->has('is_preferred') || $creating) {
            $attrs['is_preferred'] = $request->boolean('is_preferred');
        }

        if ($request->has('vendor_id')) {
            $attrs['vendor_id'] = $request->filled('vendor_id') ? (int) $request->input('vendor_id') : null;
        }

        if ($request->has('ribbon_badge')) {
            $attrs['ribbon_badge'] = $this->catalog->resolve(CatalogOption::RIBBON_BADGE, $request->input('ribbon_badge'));
        }

        // Location rating as researched by the platform; blank means "not rated" (the page shows no score).
        if ($request->has('location_score') || $creating) {
            $attrs['location_score'] = $request->filled('location_score') ? round((float) $request->input('location_score'), 1) : null;
        }

        // Rating on another booking site, shown with its name and link: numbers only, never review texts.
        foreach (['external_rating_source', 'external_rating_label', 'external_rating_url'] as $f) {
            if ($request->has($f) || $creating) {
                $val = trim((string) $request->input($f, ''));
                $attrs[$f] = $val !== '' ? $val : null;
            }
        }
        if ($request->has('external_rating_score') || $creating) {
            $attrs['external_rating_score'] = $request->filled('external_rating_score') ? round((float) $request->input('external_rating_score'), 1) : null;
        }
        if ($request->has('external_rating_count') || $creating) {
            $attrs['external_rating_count'] = $request->filled('external_rating_count') ? (int) $request->input('external_rating_count') : null;
        }

        if ($request->has('allow_incomplete_rooms') || $creating) {
            $attrs['allow_incomplete_rooms'] = $request->boolean('allow_incomplete_rooms');
        }

        if ($creating) {
            $attrs['rating_score']  = 0;
            $attrs['total_reviews'] = 0;
        }

        return $attrs;
    }

    /** Cover image, gallery and video. Paths are stored relative so they survive a domain or CDN change. */
    private function media(Request $request, ?Property $property): array
    {
        $name     = trim((string) $request->input('name'));
        $category = $request->filled('new_gallery_category')
            ? $this->catalog->galleryKey((string) $request->input('new_gallery_category'))
            : 'property_views';

        $before  = $this->normaliseGallery($property?->images, $property?->name ?? $name);
        $gallery = [];

        // 1. Existing photos: keep / re-categorise / re-title / replace / delete.
        if (is_array($request->input('existing_gallery'))) {
            foreach ($request->input('existing_gallery') as $index => $item) {
                if (!is_array($item) || !empty($item['delete'])) {
                    continue;
                }

                $url = $this->safeMediaReference((string) ($item['url'] ?? ''));

                $replacement = $request->file("existing_gallery_replace.{$index}");
                if ($replacement && $replacement->isValid()) {
                    $url = MediaService::uploadImage($replacement, 'uploads/properties/gallery');
                }

                if ($url === null) {
                    continue;
                }

                $cat = $this->catalog->galleryKey((string) ($item['category'] ?? ''));

                $gallery[] = [
                    'url'      => $url,
                    'category' => $cat,
                    'title'    => Str::limit(trim((string) ($item['title'] ?? '')) ?: $this->defaultTitle($name, $cat), 150, ''),
                ];
            }
        } else {
            $gallery = $before;
        }

        // 2. New uploads, each with its own category and caption.
        $newCategories = array_values((array) $request->input('gallery_image_categories', []));
        $newCaptions   = array_values((array) $request->input('gallery_image_captions', []));
        foreach (array_values((array) $request->file('gallery_image_files', [])) as $fileIdx => $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $fileCat = isset($newCategories[$fileIdx]) && trim((string) $newCategories[$fileIdx]) !== ''
                ? $this->catalog->galleryKey((string) $newCategories[$fileIdx])
                : $category;
            $customTitle = trim((string) ($newCaptions[$fileIdx] ?? ''));
            $gallery[] = [
                'url'      => MediaService::uploadImage($file, 'uploads/properties/gallery'),
                'category' => $fileCat,
                'title'    => $customTitle !== '' ? Str::limit($customTitle, 150, '') : $this->defaultTitle($name, $fileCat),
            ];
        }

        // 3. Pasted image links, one per line.
        foreach (preg_split('/\R/', (string) $request->input('gallery_images', '')) as $line) {
            $url = $this->safeMediaReference(trim($line));
            if ($url !== null) {
                $gallery[] = ['url' => $url, 'category' => $category, 'title' => $this->defaultTitle($name, $category)];
            }
        }

        // De-duplicate by URL, keep order, cap the size.
        $seen = [];
        $gallery = array_values(array_filter($gallery, function ($item) use (&$seen) {
            if (isset($seen[$item['url']])) {
                return false;
            }
            return $seen[$item['url']] = true;
        }));
        $gallery = array_slice($gallery, 0, self::MAX_GALLERY_ITEMS);

        // Cover image.
        $cover = $property?->primary_image;
        $coverFile = $request->file('primary_image_file');
        if ($coverFile && $coverFile->isValid()) {
            $cover = MediaService::uploadImage($coverFile, 'uploads/properties');
        } elseif (($picked = $this->safeMediaReference((string) $request->input('set_primary_image_url', ''))) !== null) {
            $cover = $picked;
        } elseif (($typed = $this->safeMediaReference((string) $request->input('primary_image', ''))) !== null) {
            $cover = $typed;
        }
        // A cover that was just deleted from the gallery is not kept as the cover.
        $galleryUrls = array_column($gallery, 'url');
        $deletedUrls = array_diff(array_column($before, 'url'), $galleryUrls);
        if ($cover && in_array($cover, $deletedUrls, true) && !($coverFile && $coverFile->isValid())) {
            $cover = null;
        }
        if (empty($cover) && $gallery !== []) {
            $cover = $gallery[0]['url'];
        }

        // Video.
        $video = $property?->video_url;
        $videoFile = $request->file('video_file');
        if ($request->boolean('remove_video')) {
            $video = null;
        } elseif ($videoFile && $videoFile->isValid()) {
            $video = MediaService::uploadVideo($videoFile, 'uploads/properties/videos');
        } elseif ($request->has('video_url')) {
            $video = $this->normaliseVideoUrl((string) $request->input('video_url', '')) ?? ($request->filled('video_url') ? $video : null);
        }

        $this->deleteOrphans($before, $gallery, $property, $cover, $video);

        return ['images' => $gallery, 'primary_image' => $cover ?: null, 'video_url' => $video];
    }

    /** Gallery rows as [{url, category, title}], whatever shape they were stored in. */
    public function normaliseGallery(mixed $images, string $name = ''): array
    {
        if (is_string($images)) {
            $images = json_decode($images, true);
        }

        $known = $this->catalog->galleryCategories();
        $out = [];
        foreach (is_array($images) ? $images : [] as $item) {
            $url = is_array($item) ? ($item['url'] ?? $item['path'] ?? null) : $item;
            if (!is_string($url) || trim($url) === '') {
                continue;
            }
            $cat = is_array($item) && isset($known[$item['category'] ?? '']) ? $item['category'] : 'property_views';
            $out[] = [
                'url'      => trim($url),
                'category' => $cat,
                'title'    => is_array($item) && !empty($item['title']) ? (string) $item['title'] : $this->defaultTitle($name, $cat),
            ];
        }

        return $out;
    }

    /**
     * The gallery as the photo manager edits it: every stored photo plus the cover photo
     * when it is not part of the gallery yet (so it can be re-categorised or removed).
     *
     * @return list<array{url: string, category: string, title: string, is_cover: bool}>
     */
    public function galleryForEditor(Property $property): array
    {
        $gallery = $this->normaliseGallery($property->images, $property->name);
        $cover   = (string) $property->primary_image;

        if ($cover !== '' && !in_array($cover, array_column($gallery, 'url'), true)) {
            array_unshift($gallery, ['url' => $cover, 'category' => 'property_views', 'title' => $property->name . ' - Cover photo']);
        }

        return array_map(fn ($g) => $g + ['is_cover' => $g['url'] === $cover], $gallery);
    }

    /** Accept only http(s) links or files in our own storage. Anything else (javascript:, data:, ../) is dropped. */
    private function safeMediaReference(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || strlen($value) > 2000) {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
        }

        if (preg_match('#^/?storage/[A-Za-z0-9_\-./]+$#', $value) && !str_contains($value, '..')) {
            return '/' . ltrim($value, '/');
        }

        return null;
    }

    private function normaliseVideoUrl(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i', $value, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return $this->safeMediaReference($value);
    }

    /** Share pages (Google Drive, Dropbox web view) cannot play on the hotel page, so they are refused with a hint. */
    private function playableVideoRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $v = strtolower(trim((string) $value));
            if ($v === '') {
                return;
            }
            if (str_contains($v, 'drive.google.com') || str_contains($v, 'dropbox.com/s/') || str_contains($v, 'facebook.com')) {
                $fail('This link opens a share page, not a video file, so it cannot play on the hotel page. Upload the video file instead, or use a YouTube link.');
            }
        };
    }

    /** No second listing with the same name in the same city. */
    private function uniqueListingRule(?Property $property): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($property): void {
            $cityInput = request()->input('city', $property?->city);
            if (! is_scalar($value) || ! (is_scalar($cityInput) || $cityInput === null)) {
                return; // the string rules report the bad type
            }
            $name = mb_strtolower(CatalogOption::cleanLabel((string) $value));
            $city = mb_strtolower($this->city((string) $cityInput));
            if ($name === '' || $city === '') {
                return;
            }

            $duplicate = Property::query()
                ->when($property, fn ($q) => $q->whereKeyNot($property->id))
                ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                ->whereRaw('LOWER(TRIM(city)) = ?', [$city])
                ->first(['id', 'name', 'city']);

            if ($duplicate) {
                $fail("\"{$duplicate->name}\" is already listed in {$duplicate->city} (#{$duplicate->id}). Edit that listing instead of adding it again.");
            }
        };
    }

    private function defaultTitle(string $name, string $category): string
    {
        $label = $this->catalog->galleryCategories()[$category] ?? Str::headline($category);

        return Str::limit(trim($name . ' - ' . $label), 150, '');
    }

    /** Remove uploaded files that this save dropped from the listing. External links are left alone. */
    private function deleteOrphans(array $before, array $after, ?Property $property, ?string $cover, ?string $video): void
    {
        if (!$property) {
            return;
        }

        $kept = array_column($after, 'url');
        $kept[] = (string) $cover;
        $kept[] = (string) $video;

        $candidates = array_column($before, 'url');
        $candidates[] = (string) $property->primary_image;
        $candidates[] = (string) $property->video_url;

        foreach (array_unique(array_filter($candidates)) as $old) {
            if (in_array($old, $kept, true) || !$this->isOwnUpload($old)) {
                continue;
            }
            try {
                MediaService::delete($this->relativeStoragePath($old));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private function isOwnUpload(string $reference): bool
    {
        return str_contains($this->relativeStoragePath($reference), 'uploads/properties/');
    }

    /** "/storage/uploads/x.webp" and "https://host/storage/uploads/x.webp" both become "storage/uploads/x.webp". */
    private function relativeStoragePath(string $reference): string
    {
        $path = preg_match('#^https?://#i', $reference) ? (string) parse_url($reference, PHP_URL_PATH) : $reference;
        $pos  = strpos($path, 'storage/');

        return $pos === false ? '' : substr($path, $pos);
    }

    /** A unique, readable slug that does not change when the name is edited later. */
    public function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'property';
        $slug = $base;
        $n = 2;
        while (Property::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}

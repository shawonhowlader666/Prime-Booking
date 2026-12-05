<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One reusable choice in a listing form: a room name, a bed type, an amenity,
 * a gallery tab, and so on. Admins and vendors pick from these lists; a value
 * typed that is not on the list yet is added once and offered to everyone
 * from then on. (group, slug) is unique, so "Deluxe room", "deluxe  Room" and
 * "Deluxe Room" are the same option.
 *
 * @property int         $id
 * @property string      $group
 * @property string      $label
 * @property string      $slug
 * @property string|null $icon
 * @property array|null  $meta        property types: ['search_tabs' => list<string>, 'entire_home' => bool]
 * @property int         $sort_order
 * @property bool        $is_active
 * @property int|null    $created_by
 */
class CatalogOption extends Model
{
    public const PROPERTY_AMENITY = 'property_amenity';
    public const ROOM_FACILITY    = 'room_facility';
    public const BATHROOM_FEATURE = 'bathroom_feature';
    public const ROOM_NAME        = 'room_name';
    public const BED_TYPE         = 'bed_type';
    public const VIEW_TYPE        = 'view_type';
    public const BALCONY_TYPE     = 'balcony_type';
    public const SMOKING_POLICY   = 'smoking_policy';
    public const LANGUAGE         = 'language';
    public const PETS_POLICY      = 'pets_policy';
    public const GALLERY_CATEGORY = 'gallery_category';
    public const RIBBON_BADGE     = 'ribbon_badge';
    public const PROPERTY_TYPE    = 'property_type';
    public const PAYMENT_METHOD   = 'payment_method';
    public const BREAKFAST_TYPE   = 'breakfast_type';
    public const ACCESSIBILITY    = 'accessibility';
    public const RATE_INCLUSION   = 'rate_inclusion';
    public const DEAL_BADGE       = 'deal_badge';

    /** Lists whose listings store the option's key (slug), not its label: renaming changes only the label. */
    public const KEYED = [self::GALLERY_CATEGORY, self::PROPERTY_TYPE];

    /**
     * Every list the forms use, in the order the admin "Listing options" page shows them.
     * `vendor` = vendors may add new values to this list from their forms.
     *
     * @var array<string, array{label: string, help: string, vendor: bool}>
     */
    public const GROUPS = [
        self::PROPERTY_TYPE    => ['label' => 'Property types',      'help' => 'Types offered in the hotel form and used by search filters. The key never changes; rename the label freely.', 'vendor' => false],
        self::ROOM_NAME        => ['label' => 'Room names',          'help' => 'Room type names offered when adding a room, e.g. "Deluxe Double Room".', 'vendor' => true],
        self::BED_TYPE         => ['label' => 'Bed types',           'help' => 'Bed configurations, e.g. "1 King Bed or 2 Twin Beds".', 'vendor' => true],
        self::VIEW_TYPE        => ['label' => 'Room views',          'help' => 'What guests see from the room, e.g. "Sea View".', 'vendor' => true],
        self::BALCONY_TYPE     => ['label' => 'Balcony & windows',   'help' => 'Outdoor space or window type of a room.', 'vendor' => true],
        self::SMOKING_POLICY   => ['label' => 'Smoking policies',    'help' => 'Smoking rule of a room or a whole property.', 'vendor' => false],
        self::ROOM_FACILITY    => ['label' => 'Room facilities',     'help' => 'In-room facilities shown on each room card.', 'vendor' => true],
        self::BATHROOM_FEATURE => ['label' => 'Bathroom features',   'help' => 'Bathroom items shown in room details.', 'vendor' => true],
        self::PROPERTY_AMENITY => ['label' => 'Hotel amenities',     'help' => 'Property-wide facilities shown on the hotel page and used by search filters.', 'vendor' => true],
        self::GALLERY_CATEGORY => ['label' => 'Photo categories',    'help' => 'Tabs of the hotel photo gallery. The key of the built-in tabs never changes.', 'vendor' => true],
        self::LANGUAGE         => ['label' => 'Languages',           'help' => 'Languages the front desk speaks.', 'vendor' => true],
        self::PETS_POLICY      => ['label' => 'Pet policies',        'help' => 'Pet rule of a property.', 'vendor' => false],
        self::PAYMENT_METHOD   => ['label' => 'Payment methods',     'help' => 'Ways a guest can pay at the property, e.g. "bKash" or "Visa".', 'vendor' => true],
        self::BREAKFAST_TYPE   => ['label' => 'Breakfast types',     'help' => 'Kinds of breakfast a property serves, e.g. "Buffet".', 'vendor' => true],
        self::ACCESSIBILITY    => ['label' => 'Accessibility',       'help' => 'Features for guests with limited mobility, sight or hearing, e.g. "Wheelchair-accessible lift".', 'vendor' => true],
        self::RATE_INCLUSION   => ['label' => 'Rate inclusions',     'help' => 'What a room offer includes besides the stay, e.g. "Parking" or "Welcome drink". Shown under each offer.', 'vendor' => true],
        self::RIBBON_BADGE     => ['label' => 'Photo ribbon badges', 'help' => 'Admin-only badge printed over a hotel photo in search results.', 'vendor' => false],
        self::DEAL_BADGE       => ['label' => 'Deal badges',         'help' => 'Deal label at the foot of a search result card, e.g. "VIP Deals". Use only for a real offer.', 'vendor' => false],
    ];

    /** Gallery tabs the hotel page has always had. Their slug is stored on photos, so it is fixed. */
    public const BUILT_IN_GALLERY = ['property_views', 'rooms', 'facilities', 'dining', 'other'];

    /**
     * Short values older forms stored instead of a name. They are read as the named option.
     *
     * @var array<string, array<string, string>>
     */
    public const ALIASES = [
        self::PROPERTY_AMENITY => [
            'wifi' => 'Free WiFi', 'pool' => 'Swimming Pool', 'ac' => 'Air Conditioning', 'gym' => 'Fitness Center',
            'spa' => 'Spa & Wellness', 'bar' => 'Bar & Lounge', 'pet' => 'Pet-Friendly', 'transfer' => 'Airport Transfer',
            'laundry' => 'Laundry Service', 'elevator' => 'Elevator',
        ],
        self::ROOM_FACILITY => [
            'ac' => 'Air Conditioning', 'wifi' => 'Free WiFi', 'tv' => 'Flat-screen TV',
        ],
    ];

    /**
     * Where each list's values are stored on listings: [model, column, shape], or a list of
     * such triples when one list feeds several columns (smoking: rooms and properties).
     * shape: "one" = a plain column, "many" = a JSON list of labels, "gallery" = photo category keys.
     *
     * @var array<string, array{0: class-string<Model>, 1: string, 2: string}|list<array{0: class-string<Model>, 1: string, 2: string}>>
     */
    public const USED_BY = [
        self::ROOM_NAME        => [Room::class, 'name', 'one'],
        self::BED_TYPE         => [Room::class, 'bed_type', 'one'],
        self::VIEW_TYPE        => [Room::class, 'view_type', 'one'],
        self::BALCONY_TYPE     => [Room::class, 'balcony_type', 'one'],
        self::SMOKING_POLICY   => [[Room::class, 'smoking_policy', 'one'], [Property::class, 'smoking_policy', 'one']],
        self::ROOM_FACILITY    => [Room::class, 'facilities', 'many'],
        self::BATHROOM_FEATURE => [Room::class, 'bathroom_features', 'many'],
        self::PROPERTY_AMENITY => [Property::class, 'amenities', 'many'],
        self::LANGUAGE         => [Property::class, 'languages_spoken', 'many'],
        self::PETS_POLICY      => [Property::class, 'pets_policy', 'one'],
        self::PAYMENT_METHOD   => [Property::class, 'payment_methods', 'many'],
        self::BREAKFAST_TYPE   => [Property::class, 'breakfast_types', 'many'],
        self::ACCESSIBILITY    => [Property::class, 'accessibility', 'many'],
        self::RATE_INCLUSION   => [[Room::class, 'rate_inclusions', 'many'], [RoomRatePlan::class, 'inclusions', 'many']],
        self::RIBBON_BADGE     => [Property::class, 'ribbon_badge', 'one'],
        self::DEAL_BADGE       => [Property::class, 'card_deal_badge', 'one'],
        self::GALLERY_CATEGORY => [Property::class, 'images', 'gallery'],
        self::PROPERTY_TYPE    => [Property::class, 'type', 'key'],
    ];

    /**
     * Search-bar tabs a property type can be listed under (tab key => tab name on the search bar).
     * The "Hotels" tab lists every property, so it is not here.
     */
    public const SEARCH_TABS = [
        'homes'             => 'Homes & Apts',
        'sundarban_ship'    => 'Sundarbans Ship',
        'tanguar_houseboat' => 'Tanguar Haor Houseboat',
        'homestay'          => 'Home Stay',
    ];

    /** Other spellings of the tab keys used by links and older URLs. */
    public const SEARCH_TAB_ALIASES = [
        'home' => 'homes',
        'sundarban' => 'sundarban_ship', 'sundarbans' => 'sundarban_ship', 'sundarbans_ship' => 'sundarban_ship',
        'tanguar' => 'tanguar_houseboat', 'tanguar_haor' => 'tanguar_houseboat',
        'homestays' => 'homestay', 'home_stay' => 'homestay',
    ];

    protected $fillable = ['group', 'label', 'slug', 'icon', 'meta', 'sort_order', 'is_active', 'created_by'];

    protected $casts = [
        'meta'       => 'array',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
        'created_by' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeInGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('label');
    }

    public function isKeyed(): bool
    {
        return in_array($this->group, self::KEYED, true);
    }

    /** @return list<string> search-bar tabs this property type is listed under */
    public function searchTabs(): array
    {
        return array_values(array_intersect((array) ($this->meta['search_tabs'] ?? []), array_keys(self::SEARCH_TABS)));
    }

    /** Property types: shown as a card in the home page "Browse by Property Type" row. */
    public function isHomeCard(): bool
    {
        return (bool) ($this->meta['home_card'] ?? false);
    }

    /** Property types: the home card's title (falls back to the option label). */
    public function homeLabel(): string
    {
        $label = trim((string) ($this->meta['home_label'] ?? ''));

        return $label !== '' ? $label : (string) $this->label;
    }

    /** Property types: the home card's picture path or URL, '' when none was uploaded. */
    public function homeImage(): string
    {
        return trim((string) ($this->meta['home_image'] ?? ''));
    }

    /** Property types: the home card picture as a URL (site placeholder when none). */
    public function homeImageUrl(): string
    {
        $img = $this->homeImage();

        // Bundled pictures live in public/images; admin uploads in media storage.
        return str_starts_with($img, '/images/')
            ? asset(ltrim($img, '/'))
            : media_url($img !== '' ? $img : null, asset('images/placeholder-hotel.svg'));
    }

    /** Property types: position of the home card (lower first). */
    public function homeOrder(): int
    {
        return (int) ($this->meta['home_order'] ?? ($this->sort_order ?? 0));
    }

    public function isEntireHome(): bool
    {
        return (bool) ($this->meta['entire_home'] ?? false);
    }

    public function isBuiltInGalleryTab(): bool
    {
        return $this->group === self::GALLERY_CATEGORY && in_array($this->slug, self::BUILT_IN_GALLERY, true);
    }

    /** "Property views" -> "property_views". Non-Latin labels get a stable hash so they still dedupe. */
    public static function slugFor(string $label): string
    {
        $clean = mb_strtolower(self::cleanLabel($label));
        $slug  = Str::slug($clean, '_');

        if ($slug === '' || !preg_match('/[a-z0-9]/', $slug)) {
            $slug = 'u_' . substr(sha1($clean), 0, 16);
        }

        return mb_substr($slug, 0, 140);
    }

    /** Trim, drop tags and collapse inner whitespace. */
    public static function cleanLabel(string $label): string
    {
        $label = strip_tags($label);
        $label = (string) preg_replace('/\s+/u', ' ', $label);

        return mb_substr(trim($label), 0, 120);
    }

    public static function isGroup(string $group): bool
    {
        return array_key_exists($group, self::GROUPS);
    }
}

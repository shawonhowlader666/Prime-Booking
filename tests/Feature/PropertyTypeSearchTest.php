<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CatalogOption;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Repositories\PropertyRepository;
use App\Services\Catalog\CatalogService;
use App\Services\Search\FilterAggregator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Property types are an admin list. Which search-bar tab lists a type and whether it counts as
 * an "entire home" is set per type in Listing options, so a type an admin adds is searchable.
 */
class PropertyTypeSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        app()->forgetScopedInstances();   // drop the option list read while migrating
        $this->admin  = $this->user('admin');
        $this->vendor = $this->user('vendor');
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    private function property(string $type, string $name): Property
    {
        $property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => $name, 'slug' => Str::slug($name) . '-' . Str::random(4), 'type' => $type,
            'city' => 'Dhaka', 'address' => 'Gulshan', 'price_per_night' => 5000, 'star_rating' => 3, 'status' => 'active',
            'description' => 'Listing used by the property type search tests.', 'checkin_time' => '14:00', 'checkout_time' => '12:00',
        ]);
        // Search lists only properties with a bookable room.
        Room::create(['property_id' => $property->id, 'name' => 'Double Room', 'bed_type' => '1 Double Bed', 'price_per_night' => 5000, 'total_rooms' => 2, 'max_adults' => 2, 'max_guests' => 2, 'status' => 'active']);

        return $property;
    }

    /** @return list<string> names found by a search */
    private function names(array $params): array
    {
        Cache::flush();
        app()->forgetScopedInstances();
        $items = app(PropertyRepository::class)->search($params + ['per_page' => 50])['results'];

        return collect($items)->map(fn ($p) => is_array($p) ? $p['name'] : $p->name)->sort()->values()->all();
    }

    private function type(string $key): CatalogOption
    {
        return CatalogOption::inGroup(CatalogOption::PROPERTY_TYPE)->where('slug', $key)->firstOrFail();
    }

    public function test_existing_types_keep_their_tab_grouping(): void
    {
        $this->property('Hotel', 'Capital Hotel');
        $this->property('villa', 'Lake Villa');
        $this->property('apartment', 'City Apartment');
        $this->property('guesthouse', 'Village Guest House');
        $this->property('houseboat', 'Haor Boat');

        $this->assertSame(['City Apartment', 'Lake Villa'], $this->names(['search_type' => 'homes']));
        $this->assertSame(['Village Guest House'], $this->names(['search_type' => 'homestay']));
        $this->assertSame(['Haor Boat'], $this->names(['search_type' => 'tanguar_houseboat']));
        $this->assertSame(['City Apartment', 'Lake Villa'], $this->names(['entire_home' => 1]));
        // Hotels tab lists everything; a type key lists that type, whatever its stored casing.
        $this->assertCount(5, $this->names(['search_type' => 'hotel']));
        $this->assertSame(['Capital Hotel'], $this->names(['property_type' => ['hotel']]));
        // A tab no type is listed under shows nothing rather than every property.
        $this->assertSame([], $this->names(['search_type' => 'sundarban_ship']));
    }

    public function test_type_added_by_admin_is_searchable_from_tab_sidebar_and_entire_homes(): void
    {
        $this->actingAs($this->admin)->post(route('admin.catalog.store'), ['group' => CatalogOption::PROPERTY_TYPE, 'label' => 'Tree House'])->assertRedirect();
        $tree = $this->type('tree_house');
        $this->property('tree_house', 'Forest Tree House');
        $this->property('hotel', 'Capital Hotel');

        // Not under any tab yet.
        $this->assertSame([], $this->names(['search_type' => 'homes']));
        $this->assertSame(['Forest Tree House'], $this->names(['property_type' => ['tree_house']]));
        $this->assertSame(['Forest Tree House'], $this->names(['search_type' => 'tree_house']));

        $this->actingAs($this->admin)->put(route('admin.catalog.update', $tree->id), [
            'label' => 'Tree House', 'sort_order' => 5, 'is_active' => 1,
            'search_settings' => 1, 'search_tabs' => ['homes'], 'entire_home' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(['homes'], $tree->fresh()->searchTabs());
        $this->assertSame(['Forest Tree House'], $this->names(['search_type' => 'homes']));
        $this->assertSame(['Forest Tree House'], $this->names(['entire_home' => 1]));

        // Unticking everything removes it again.
        $this->actingAs($this->admin)->put(route('admin.catalog.update', $tree->id), [
            'label' => 'Tree House', 'is_active' => 1, 'search_settings' => 1,
        ])->assertRedirect();
        $this->assertSame([], $tree->fresh()->searchTabs());
        $this->assertFalse($tree->fresh()->isEntireHome());
    }

    public function test_unknown_tab_value_is_rejected_and_admin_page_shows_settings(): void
    {
        $hotel = $this->type('hotel');
        $this->actingAs($this->admin)->put(route('admin.catalog.update', $hotel->id), [
            'search_settings' => 1, 'search_tabs' => ['not_a_tab'],
        ])->assertSessionHasErrors('search_tabs.0');

        $this->actingAs($this->admin)->get(route('admin.catalog.index', ['group' => CatalogOption::PROPERTY_TYPE]))
            ->assertOk()->assertSee('Entire home')->assertSee('Homes &amp; Apts', false);
    }

    public function test_capitalised_stored_type_counts_as_in_use(): void
    {
        $this->property('Hotel', 'Capital Hotel');
        $hotel = $this->type('hotel');

        $this->assertSame(1, app(CatalogService::class)->usage(CatalogOption::PROPERTY_TYPE)[$hotel->id] ?? 0);
        $this->actingAs($this->admin)->delete(route('admin.catalog.destroy', $hotel->id))->assertSessionHas('error');
        $this->assertNotNull($hotel->fresh());

        // Merging moves capitalised listings too.
        $this->actingAs($this->admin)->post(route('admin.catalog.merge', $hotel->id), ['into' => $this->type('resort')->id])->assertRedirect();
        $this->assertSame('resort', Property::where('name', 'Capital Hotel')->value('type'));
    }

    public function test_sidebar_and_filter_api_name_types_from_the_list(): void
    {
        $this->property('Hotel', 'Capital Hotel');
        $this->property('apartment', 'City Apartment');
        $this->property('Ship / Houseboat', 'Old Ship');
        $this->type('apartment')->update(['label' => 'Serviced flat']);
        Cache::flush();
        app()->forgetScopedInstances();

        $types = collect(app(FilterAggregator::class)->getFilterMetadata())->get('property_types');
        $byKey = collect($types)->keyBy('type');
        $this->assertSame('Hotel', $byKey['hotel']['label']);
        $this->assertSame('Serviced flat', $byKey['apartment']['label']);
        $this->assertSame('Ship / Houseboat', $byKey['ship / houseboat']['label']);

        $html = $this->get(route('search.index', ['destination' => '']))->assertOk()->getContent();
        $this->assertStringContainsString('value="apartment"', $html);
        $this->assertStringContainsString('Serviced flat <span class="pb-check-count">(1)</span>', $html);
        $this->assertStringContainsString('Ship / Houseboat <span class="pb-check-count">(1)</span>', $html);
        $this->assertStringContainsString('Resort <span class="pb-check-count">(0)</span>', $html);
        $this->assertStringNotContainsString('Villa <span class="pb-check-count">', $html);
    }
}

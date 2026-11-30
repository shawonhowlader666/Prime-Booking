<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CatalogOption;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Services\Catalog\CatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Option lists behind the listing forms: values are reused, never duplicated,
 * never invented, and what an editor types is what guests see.
 */
class ListingOptionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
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

    private function hotelForm(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Lagoon View Hotel', 'type' => 'hotel', 'city' => "Cox's Bazar", 'star_rating' => 4,
            'address' => 'Kolatoli Road', 'price_per_night' => 6000, 'checkin_time' => '14:00', 'checkout_time' => '12:00',
            'description' => 'A quiet beachfront hotel with a pool and a rooftop restaurant.',
        ];
    }

    private function property(array $overrides = []): Property
    {
        return Property::create($overrides + [
            'vendor_id' => $this->vendor->id, 'name' => 'Seeded Hotel', 'slug' => 'seeded-' . Str::random(5), 'type' => 'hotel',
            'city' => 'Dhaka', 'address' => 'Gulshan', 'price_per_night' => 5000, 'star_rating' => 4, 'status' => 'active',
            'description' => 'Seeded listing for option tests.', 'checkin_time' => '14:00', 'checkout_time' => '12:00',
        ]);
    }

    private function roomForm(array $overrides = []): array
    {
        return $overrides + ['_full_form' => 1, 'name' => 'Deluxe Room', 'bed_type' => '1 King Bed', 'price_per_night' => 5000, 'max_adults' => 2, 'total_rooms' => 3];
    }

    public function test_form_pages_render_for_admin_and_vendor(): void
    {
        $property = $this->property();
        $room = Room::create(['property_id' => $property->id, 'name' => 'Suite', 'bed_type' => '1 King Bed', 'price_per_night' => 9000, 'total_rooms' => 1, 'max_adults' => 2, 'max_guests' => 2, 'status' => 'active']);

        foreach ([
            route('admin.properties.create'), route('admin.properties.edit', $property->id),
            route('admin.rooms.create', $property->id), route('admin.rooms.edit', [$property->id, $room->id]),
            route('admin.catalog.index'), route('admin.catalog.index', ['group' => 'room_facility']),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }

        foreach ([
            route('vendor.properties.create'), route('vendor.properties.edit', $property->id),
            route('vendor.rooms.create', $property->id), route('vendor.rooms.edit', [$property->id, $room->id]),
        ] as $url) {
            $this->actingAs($this->vendor)->get($url)->assertOk()->assertDontSee('Platform settings');
        }

        // Admin pages answer non-admins with 403 or a cloaking 404, never with the page.
        $this->assertContains($this->actingAs($this->vendor)->get(route('admin.catalog.index'))->status(), [403, 404]);
    }

    public function test_the_same_amenity_in_another_spelling_is_stored_once(): void
    {
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm([
            'amenities' => ['Sky Lounge', 'sky  lounge', 'SKY LOUNGE', 'Free WiFi'],
        ]))->assertRedirect();

        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm([
            'name' => 'Second Hotel', 'amenities' => ['free wifi', 'Sky lounge'],
        ]))->assertRedirect();

        $this->assertSame(['Sky Lounge', 'Free WiFi'], Property::where('name', 'Lagoon View Hotel')->first()->amenities);
        $this->assertSame(['Free WiFi', 'Sky Lounge'], Property::where('name', 'Second Hotel')->first()->amenities, 'Stored in the list\'s spelling.');
        // Default options are on the list too; these two spellings exist once each.
        $this->assertSame(1, CatalogOption::where('group', CatalogOption::PROPERTY_AMENITY)->whereRaw('LOWER(label) = ?', ['sky lounge'])->count());
        $this->assertSame(1, CatalogOption::where('group', CatalogOption::PROPERTY_AMENITY)->whereRaw('LOWER(label) = ?', ['free wifi'])->count());
    }

    public function test_a_property_cannot_have_two_rooms_with_the_same_name(): void
    {
        $property = $this->property();
        $other = $this->property(['name' => 'Other Hotel']);

        $this->actingAs($this->vendor)->post(route('vendor.rooms.store', $property->id), $this->roomForm())->assertRedirect();
        $this->actingAs($this->vendor)->post(route('vendor.rooms.store', $property->id), $this->roomForm(['name' => ' deluxe  ROOM ']))
            ->assertSessionHasErrors('name');
        $this->actingAs($this->vendor)->post(route('vendor.rooms.store', $other->id), $this->roomForm(['name' => 'deluxe room']))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(1, Room::where('property_id', $property->id)->count());
        $this->assertSame('Deluxe Room', Room::where('property_id', $other->id)->value('name'), 'Another hotel reuses the option.');
        $this->assertSame(1, CatalogOption::where('group', CatalogOption::ROOM_NAME)->whereRaw('LOWER(label) = ?', ['deluxe room'])->count());

        // Editing a room may keep its own name.
        $room = Room::where('property_id', $property->id)->first();
        $this->actingAs($this->vendor)->put(route('vendor.rooms.update', [$property->id, $room->id]), $this->roomForm(['price_per_night' => 5500]))
            ->assertSessionDoesntHaveErrors();
    }

    public function test_the_same_hotel_cannot_be_listed_twice_in_one_city(): void
    {
        $this->property(['name' => 'Lagoon View Hotel', 'city' => "Cox's Bazar"]);

        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm(['name' => 'lagoon view  hotel']))
            ->assertSessionHasErrors('name');
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm(['city' => 'Sylhet']))
            ->assertSessionDoesntHaveErrors();
    }

    public function test_nothing_is_filled_in_that_the_editor_did_not_enter(): void
    {
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm(['city' => 'Dhaka']))->assertRedirect();
        $property = Property::where('name', 'Lagoon View Hotel')->firstOrFail();

        $this->assertNull($property->latitude, 'No coordinates guessed from the city.');
        $this->assertNull($property->longitude);
        $this->assertSame([], $property->languages_spoken);
        $this->assertNull($property->pets_policy);
        $this->assertNull($property->location_score);

        $this->actingAs($this->vendor)->post(route('vendor.rooms.store', $property->id), $this->roomForm())->assertRedirect();
        $room = Room::where('property_id', $property->id)->firstOrFail();

        $this->assertNull($room->view_type);
        $this->assertNull($room->balcony_type);
        $this->assertNull($room->smoking_policy);
        $this->assertNull($room->room_size_sqm);
        $this->assertSame('—', $room->formatted_size);
        $this->assertFalse($room->breakfast_included);
        $this->assertEquals(6000.0, (float) $property->fresh()->price_per_night, 'The typed starting price is kept, not replaced by a room price.');
    }

    public function test_check_in_and_check_out_times_are_required(): void
    {
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm(['checkin_time' => '', 'checkout_time' => '25:00']))
            ->assertSessionHasErrors(['checkin_time', 'checkout_time']);
    }

    public function test_a_drive_share_link_is_refused_as_video(): void
    {
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm([
            'video_url' => 'https://drive.google.com/file/d/abc/view',
        ]))->assertSessionHasErrors('video_url');
    }

    public function test_a_new_photo_category_becomes_a_gallery_tab(): void
    {
        $property = $this->property(['images' => [['url' => 'https://cdn.example.com/a.jpg', 'category' => 'property_views', 'title' => 'A']]]);

        $this->actingAs($this->admin)->put(route('admin.properties.update', $property->id), $this->hotelForm([
            'name' => $property->name, 'city' => $property->city,
            'existing_gallery' => [['url' => 'https://cdn.example.com/a.jpg', 'category' => 'Rooftop Pool', 'title' => 'Pool']],
        ]))->assertSessionDoesntHaveErrors();

        $this->assertSame('rooftop_pool', $property->fresh()->images[0]['category']);
        $this->get('/property/' . $property->slug)->assertOk()->assertSee('data-cat="rooftop_pool"', false)->assertSee('Rooftop Pool (1)');
    }

    public function test_renaming_and_merging_options_updates_every_listing(): void
    {
        $catalog = app(CatalogService::class);
        $property = $this->property(['amenities' => ['WiFi Zone', 'Gym']]);
        Room::create(['property_id' => $property->id, 'name' => 'Std', 'bed_type' => 'Dbl Bed', 'price_per_night' => 1, 'total_rooms' => 1, 'max_adults' => 2, 'max_guests' => 2, 'status' => 'active']);
        $catalog->sync();

        $wifi = $catalog->find(CatalogOption::PROPERTY_AMENITY, 'WiFi Zone');
        $gym  = $catalog->find(CatalogOption::PROPERTY_AMENITY, 'Gym');
        $fit  = $catalog->add(CatalogOption::PROPERTY_AMENITY, 'Fitness Zone');

        $this->actingAs($this->admin)->put(route('admin.catalog.update', $wifi->id), ['label' => 'Free WiFi'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.catalog.merge', $gym->id), ['into' => $fit->id])->assertRedirect();

        $this->assertSame(['Free WiFi', 'Fitness Zone'], $property->fresh()->amenities);
        $this->assertNull(CatalogOption::find($gym->id));

        $bed = CatalogOption::where('group', CatalogOption::BED_TYPE)->where('slug', 'dbl_bed')->firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.catalog.update', $bed->id), ['label' => 'Double Bed Plus'])->assertRedirect();
        $this->assertSame('Double Bed Plus', Room::where('property_id', $property->id)->value('bed_type'));

        // An option still in use cannot be deleted (it can be hidden instead).
        $this->actingAs($this->admin)->delete(route('admin.catalog.destroy', $fit->id))->assertSessionHas('error');
        $this->assertNotNull(CatalogOption::find($fit->id));
    }

    public function test_renaming_a_hotel_keeps_its_public_url(): void
    {
        $property = $this->property(['name' => 'Old Name', 'slug' => 'old-name']);

        $this->actingAs($this->admin)->put(route('admin.properties.update', $property->id), $this->hotelForm(['name' => 'New Name', 'city' => 'Dhaka']))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame('old-name', $property->fresh()->slug);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * One default commission for the platform: Admin → Settings → "Platform Commission %".
 * New listings start at it (whoever creates them); a listing's own rate is never changed by it.
 */
class CommissionDefaultTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->admin  = $this->user('admin');
        $this->vendor = $this->user('vendor');
        SiteSetting::set('platform_commission', '10');
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Commission Hotel ' . Str::random(4), 'type' => 'hotel', 'city' => 'Dhaka', 'star_rating' => 3,
            'address' => 'Dhanmondi', 'price_per_night' => 4000, 'checkin_time' => '14:00', 'checkout_time' => '12:00',
            'description' => 'A listing used to check the default commission.',
        ];
    }

    public function test_the_admin_setting_is_the_platform_default(): void
    {
        $this->assertSame(10.0, AccountingService::defaultCommissionRate());

        SiteSetting::set('platform_commission', 'abc');
        $this->assertSame(AccountingService::DEFAULT_COMMISSION_RATE, AccountingService::defaultCommissionRate(), 'Invalid values fall back.');
    }

    public function test_new_listings_start_at_the_platform_default_whoever_creates_them(): void
    {
        $this->actingAs($this->admin)->post(route('admin.properties.store'), $this->form(['name' => 'Admin Blank', 'commission_rate' => '']))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.properties.store'), $this->form(['name' => 'Admin Own', 'commission_rate' => '18']))->assertSessionHasNoErrors();
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->form(['name' => 'Vendor Made']))->assertSessionHasNoErrors();
        $direct = Property::create(['name' => 'Imported', 'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'x', 'price_per_night' => 1]);

        $this->assertEquals(10, (float) Property::where('name', 'Admin Blank')->value('commission_rate'));
        $this->assertEquals(18, (float) Property::where('name', 'Admin Own')->value('commission_rate'));
        $this->assertEquals(10, (float) Property::where('name', 'Vendor Made')->value('commission_rate'), 'Never the old database default of 15%.');
        $this->assertEquals(10, (float) $direct->fresh()->commission_rate);
    }

    public function test_changing_the_default_does_not_touch_existing_listings(): void
    {
        $p = Property::create(['name' => 'Old', 'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'x', 'price_per_night' => 1]);
        SiteSetting::set('platform_commission', '20');

        $this->assertEquals(10, (float) $p->fresh()->commission_rate);
    }

    public function test_settings_page_rejects_an_impossible_rate(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update'), ['platform_commission' => '150'])
            ->assertSessionHasErrors('platform_commission');
    }
}

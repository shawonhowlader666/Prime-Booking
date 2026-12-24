<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** The admin's full control over the vendors: login, ban, delete, password and menus. */
class VendorControlTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $vendor;
    private Tenant $row;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->super  = $this->user('super_admin', 'super@example.com');
        $this->vendor = $this->user('vendor', 'vendor@example.com');
        $this->row    = $this->vendor->tenant()->firstOrFail();
    }

    private function user(string $role, string $email): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $email, 'password' => Hash::make('Secret123!'), 'role' => $role, 'status' => 'active']);
    }

    private function hotel(): Property
    {
        $hotel = (new Property)->forceFill(['name' => 'Lake Hotel', 'slug' => 'lake-hotel', 'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'Road 1', 'description' => 'x', 'price_per_night' => 1000, 'status' => 'active', 'vendor_id' => $this->vendor->id]);
        $hotel->save();

        return $hotel;
    }

    private function names(array $query = []): array
    {
        return $this->actingAs($this->super)->get(route('admin.tenants.index', $query))->assertOk()->viewData('tenants')->pluck('email')->sort()->values()->all();
    }

    public function test_every_vendor_account_is_in_the_list_and_nobody_else(): void
    {
        $guest = $this->user('customer', 'guest@example.com');
        $this->assertSame(['vendor@example.com'], $this->names());

        $guest->update(['role' => 'vendor']);
        Tenant::create(['name' => 'Paper Co', 'email' => 'paper@example.com', 'saas_plan' => 'Starter', 'commission_rate' => 10]);
        $this->assertSame(['guest@example.com', 'paper@example.com', 'vendor@example.com'], $this->names());
        $this->assertSame(['paper@example.com'], $this->names(['status' => 'no-login']));
        $this->assertSame(['guest@example.com'], $this->names(['search' => 'guest@']));

        $guest->update(['role' => 'customer']);
        $this->assertSame(['paper@example.com', 'vendor@example.com'], $this->names());
        $this->get(route('admin.tenants.index', ['search' => ['x'], 'status' => ['y']]))->assertOk();
    }

    public function test_a_switched_off_menu_disappears_and_does_not_open(): void
    {
        $this->actingAs($this->super)->get(route('admin.tenants.menus', $this->row->id))->assertOk()->assertSee('Promo Codes');
        $keep = array_values(array_diff(array_keys(config('vendor-menus')), ['promotions', 'payouts', 'properties-add', 'accounts', 'earnings', 'reports', 'plans']));
        $this->put(route('admin.tenants.menus.save', $this->row->id), ['menus' => ['nonsense']])->assertSessionHasErrors();
        $this->put(route('admin.tenants.menus.save', $this->row->id), ['menus' => $keep])->assertSessionHas('success');
        $this->names();

        $this->actingAs($this->vendor->fresh());
        $page = $this->get(route('vendor.dashboard'))->assertOk()->assertSee('Tour Packages')->assertDontSee('Promo Codes')->getContent();
        $this->assertStringNotContainsString('id="menuVendorFin"', $page);
        $this->assertStringContainsString('id="menuVendorProps"', $page);
        foreach (['vendor.promotions.index', 'vendor.promotions.create', 'vendor.payouts.index', 'vendor.property.create'] as $off) {
            $this->get(route($off))->assertRedirect(route('vendor.dashboard'))->assertSessionHas('error');
        }
        $this->post(route('vendor.payouts.store'), ['amount' => 5])->assertRedirect(route('vendor.dashboard'));
        $this->getJson(route('vendor.payouts.index'))->assertForbidden();
        foreach (['vendor.packages.index', 'vendor.properties.index', 'vendor.profile', 'vendor.bookings.index'] as $on) {
            $this->get(route($on))->assertOk();
        }

        $this->actingAs($this->user('vendor', 'other@example.com'))->get(route('vendor.promotions.index'))->assertOk();
    }

    /** A new vendor page without a switch would silently escape the control. */
    public function test_every_vendor_page_belongs_to_a_menu(): void
    {
        $always = ['vendor.dashboard', 'vendor.profile', 'vendor.profile.update'];
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (str_starts_with($name, 'vendor.') && in_array('vendor.menus', $route->gatherMiddleware(), true) && ! in_array($name, $always, true)) {
                $this->assertNotNull(\App\Http\Middleware\VendorMenuAccess::menuOf($name), "{$name} belongs to no menu");
            }
        }
        foreach (config('vendor-menus') as $menu) {
            foreach ((array) $menu['entry'] as $entry) {
                $this->assertTrue(Route::has($entry), $entry);
            }
        }
    }

    public function test_ban_password_edit_and_first_login(): void
    {
        $this->actingAs($this->super)->post(route('admin.tenants.toggle', $this->row->id))->assertSessionHas('success');
        $this->assertTrue($this->vendor->refresh()->isBanned());
        $this->assertSame(['vendor@example.com'], $this->names(['status' => 'banned']));
        $this->post(route('admin.tenants.toggle', $this->row->id));
        $this->assertFalse($this->vendor->refresh()->isBlocked());

        $this->put(route('admin.tenants.password', $this->row->id), ['password' => 'x'])->assertSessionHasErrors('password');
        $this->put(route('admin.tenants.password', $this->row->id), ['password' => 'ABCD-efgh-2345'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('ABCD-efgh-2345', $this->vendor->refresh()->password));
        $this->assertStringNotContainsString('ABCD-efgh', ActivityLog::pluck('description')->implode(' '));

        $form = ['name' => 'Lake Group', 'owner_name' => 'Rahim', 'email' => 'new@example.com', 'phone' => '01700', 'saas_plan' => 'Enterprise', 'commission_rate' => 7];
        $hotel = $this->hotel();
        $this->put(route('admin.tenants.update', $this->row->id), $form)->assertSessionHas('success');
        $this->assertNotEquals(7, $hotel->refresh()->commission_rate);
        $this->put(route('admin.tenants.update', $this->row->id), $form + ['apply_all' => 1])->assertSessionHas('success');
        $this->assertSame(['Rahim', 'new@example.com', 7.0], [$this->vendor->refresh()->name, $this->vendor->email, (float) $hotel->refresh()->commission_rate]);
        $this->put(route('admin.tenants.update', $this->row->id), ['email' => 'super@example.com'] + $form)->assertSessionHasErrors('email');

        $this->post(route('admin.tenants.store'), ['name' => 'Paper Co', 'email' => 'paper@example.com'] + $form)->assertSessionHas('success');
        $paper = Tenant::where('email', 'paper@example.com')->firstOrFail();
        $this->put(route('admin.tenants.password', $paper->id), ['password' => 'ABCD-efgh-2345'])->assertSessionHas('success');
        $this->assertTrue($paper->refresh()->user->isVendor());
        $this->post(route('admin.tenants.store'), ['name' => 'Quick Co', 'email' => 'quick@example.com', 'password' => 'ABCD-efgh-2345'] + $form)->assertSessionHas('success');
        $this->assertSame(1, Tenant::where('email', 'quick@example.com')->whereNotNull('user_id')->count());

        $taken = Tenant::create(['name' => 'T', 'email' => 'super@example.com', 'saas_plan' => 'Starter', 'commission_rate' => 1]);
        $this->put(route('admin.tenants.password', $taken->id), ['password' => 'ABCD-efgh-2345'])->assertSessionHas('error');
        $this->assertTrue($this->super->refresh()->isSuperAdmin());
    }

    public function test_delete_keeps_everything_and_can_be_undone(): void
    {
        $hotel = $this->hotel();
        $stay  = (new Booking)->forceFill(['booking_reference' => 'PB-1', 'property_id' => $hotel->id, 'guest_name' => 'G', 'guest_email' => 'g@example.com', 'guest_phone' => '01700', 'check_in' => now()->addDay(), 'check_out' => now()->addDays(2), 'status' => 'confirmed', 'total_price' => 100]);
        $stay->save();
        $this->actingAs($this->super)->delete(route('admin.tenants.destroy', $this->row->id))->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->row);

        $stay->forceFill(['status' => 'cancelled'])->save();
        $this->delete(route('admin.tenants.destroy', $this->row->id))->assertSessionHas('success');
        $this->assertSoftDeleted($this->row);
        $this->assertSoftDeleted($this->vendor);
        $this->assertSame([[], ['vendor@example.com']], [$this->names(), $this->names(['status' => 'deleted'])]);

        $this->post(route('admin.tenants.restore', $this->row->id))->assertSessionHas('success');
        $this->assertSame(['vendor@example.com'], $this->names());
        $this->assertSame(1, $this->row->refresh()->properties()->count());
    }

    public function test_an_ordinary_admin_cannot_take_over_a_vendor(): void
    {
        $this->actingAs($this->user('admin', 'admin@example.com'))->get(route('admin.tenants.index'))->assertOk()->assertDontSee('Change password')->assertDontSee('Log in as vendor');
        $this->put(route('admin.tenants.password', $this->row->id), ['password' => 'ABCD-efgh-2345'])->assertNotFound();
        $this->put(route('admin.tenants.update', $this->row->id), ['name' => 'V', 'email' => 'mine@example.com', 'saas_plan' => 'Starter', 'commission_rate' => 5])->assertSessionHas('error');
        $this->assertSame('vendor@example.com', $this->vendor->refresh()->email);
        $this->actingAs($this->vendor)->post(route('admin.tenants.toggle', $this->row->id))->assertNotFound();
    }
}

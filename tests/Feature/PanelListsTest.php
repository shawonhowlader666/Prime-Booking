<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Property;
use App\Models\User;
use App\Models\VendorSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** The shared lists of the admin and vendor panels: search, rows per page, page numbers, real totals. */
class PanelListsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->admin  = $this->user('super_admin');
        $this->vendor = $this->user('vendor');
    }

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $role . '@example.com', 'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active']);
    }

    private function coupons(int $count, array $with = []): void
    {
        Coupon::query()->delete(); // the migrations bring two of their own
        foreach (range(1, $count) as $n) {
            Coupon::create($with + ['code' => sprintf('LIST%03d', $n), 'type' => 'fixed', 'amount' => 100, 'status' => 'active', 'expires_at' => now()->addMonth()]);
        }
    }

    private function property(string $name, string $status, string $type = 'hotel'): Property
    {
        return Property::create(['vendor_id' => $this->vendor->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'type' => $type, 'city' => 'Dhaka', 'address' => 'Gulshan', 'price_per_night' => 5000, 'status' => $status, 'description' => 'A test property.']);
    }

    public function test_a_list_remembers_its_rows_per_page_and_an_export_does_not_change_it(): void
    {
        $this->coupons(30);
        $this->actingAs($this->admin);

        $this->assertCount(12, $this->get(route('admin.coupons.index'))->assertOk()->viewData('coupons'));
        $this->assertCount(20, $this->get(route('admin.coupons.index', ['per_page' => 20]))->viewData('coupons'));
        $this->assertCount(20, $this->get(route('admin.coupons.index'))->viewData('coupons'));
        $this->assertCount(30, $this->get(route('admin.coupons.index', ['per_page' => 200, 'rows' => 1]))->viewData('coupons'));
        $this->assertCount(20, $this->get(route('admin.coupons.index'))->viewData('coupons'));
        $this->assertCount(20, $this->get(route('admin.coupons.index', ['per_page' => 99999]))->viewData('coupons'));
    }

    public function test_the_search_works_on_the_server_and_the_pager_shows_the_range(): void
    {
        $this->coupons(30);
        $this->actingAs($this->admin);

        $this->get(route('admin.coupons.index'))->assertSee('tba-pager', false)->assertSee('data-total="30"', false);
        $found = $this->get(route('admin.coupons.index', ['search' => 'LIST007']))->assertOk()->viewData('coupons');
        $this->assertSame(['LIST007'], collect($found->items())->pluck('code')->all());
        $this->get(route('admin.coupons.index', ['search' => ['x']]))->assertOk();
    }

    public function test_the_cards_count_every_row_not_the_page_in_view(): void
    {
        $this->coupons(30, ['used_count' => 2]);
        $stats = $this->actingAs($this->admin)->get(route('admin.coupons.index'))->viewData('stats');

        $this->assertSame(30, $stats['active']);
        $this->assertSame(60, $stats['used']);
    }

    public function test_the_pages_with_new_totals_open(): void
    {
        $this->actingAs($this->admin);
        foreach (['admin.dashboard', 'admin.coupons.index', 'admin.deals.index', 'admin.packages.index', 'admin.payouts.index', 'admin.tenants.index', 'admin.transfers.bookings', 'admin.accounts.vendor-statements', 'admin.rewards.index', 'admin.subscriptions.index', 'admin.staff-payroll.index', 'admin.staff-leave.index'] as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                $this->get(route($name, ['search' => 'a']))->assertOk();
            }
        }
    }

    public function test_a_vendor_filters_and_searches_only_their_own_properties(): void
    {
        $this->property('Lake Hotel', 'active');
        $this->property('Hill Resort', 'pending', 'resort');
        $other = User::create(['name' => 'Other', 'email' => 'other@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'vendor', 'status' => 'active']);
        $this->property('Lake Villa', 'active')->forceFill(['vendor_id' => $other->id])->save();
        $this->actingAs($this->vendor);

        $names = fn (array $query) => collect($this->get(route('vendor.properties.index', $query))->assertOk()->viewData('properties')->items())->pluck('name')->sort()->values()->all();
        $this->assertSame(['Hill Resort', 'Lake Hotel'], $names([]));
        $this->assertSame(['Lake Hotel'], $names(['search' => 'Lake']));
        $this->assertSame(['Lake Hotel'], $names(['status' => 'live']));
        $this->assertSame(['Hill Resort'], $names(['status' => 'pending']));
        $this->get(route('vendor.dashboard'))->assertOk()->assertSee('Lake Hotel')->assertDontSee('Lake Villa');
    }

    public function test_the_plan_page_shows_the_real_plan_and_its_buttons_work(): void
    {
        $this->actingAs($this->vendor);
        $page = $this->get(route('vendor.plans.index'))->assertOk()->assertSee('No plan yet')->assertDontSee('Renews Sep 30, 2026');
        $this->assertSame(6, substr_count($page->getContent(), 'name="plan_name"'));

        $this->post(route('vendor.plans.select'), ['plan_name' => 'Pro Partner'])->assertSessionHasNoErrors();
        $this->assertSame('pending', VendorSubscription::where('vendor_id', $this->vendor->id)->value('status'));
        $this->get(route('vendor.plans.index'))->assertSee('Requested Plan')->assertSee('No plan yet');
    }
}

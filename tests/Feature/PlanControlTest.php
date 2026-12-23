<?php

namespace Tests\Feature;

use App\Support\Menus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** What Prime Booking's super admin decides: which menus a hotel has, and until when. */
class PlanControlTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    /** @return list<array{string, string, string}> method, address, name of every page behind sign-in */
    private function pages(): array
    {
        $list = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('tenant', $route->gatherMiddleware(), true)) {
                continue;
            }
            foreach ($route->uri() === 'lists/{list}' ? ['facilities', 'beds', 'sizes', 'agents', 'complimentary', 'offers', 'checklist', 'categories', 'units'] : [''] as $which) {
                $uri = preg_replace('/\{[^}]+\}/', '1', str_replace('{list}', $which ?: 'beds', $route->uri()));
                $list[] = [$route->methods()[0], '/'.ltrim($uri, '/'), (string) $route->getName()];
            }
        }

        return $list;
    }

    public function test_every_menu_key_points_at_a_real_page_and_no_module_page_is_forgotten(): void
    {
        $names = collect(Route::getRoutes())->map->getName()->filter();
        foreach (config('pms.menus') as $key => $menu) {
            $this->assertArrayHasKey($menu['module'], config('pms.modules'));
            foreach ($menu['routes'] as $pattern) {
                $this->assertTrue(str_starts_with($pattern, 'list:') || $names->contains(fn ($n) => Str::is($pattern, $n)), "{$key}: {$pattern}");
            }
        }
        foreach ($names as $name) {
            if (Str::is(['housekeeping.*', 'hrms.*', 'inventory.*', 'amenities*', 'cabs.*', 'chat*', 'inbox*', 'calendar*'], $name)) {
                $this->assertNotNull(Menus::forRoute($name), "{$name} belongs to no menu");
            }
        }
    }

    public function test_a_menu_that_is_off_is_hidden_and_closed_everywhere(): void
    {
        $hotel = $this->openHotel();
        $owner = $this->owner($hotel);
        $all = array_keys(config('pms.menus'));
        $this->actingAs($owner)->get('/')->assertOk()->assertSee(route('hrms.payroll'))->assertSee(route('lists.index', 'beds'));

        $this->platform('PATCH', "/hotels/{$hotel->code}", ['menus_off' => $all])->assertOk()->assertJsonPath('data.menus_off', $all);
        $this->platform('PATCH', "/hotels/{$hotel->code}", ['menus_off' => ['everything']])->assertStatus(422);

        $owner = $owner->fresh();
        $this->actingAs($owner)->get('/')->assertOk()->assertDontSee(route('hrms.payroll'))->assertDontSee(route('lists.index', 'beds'))->assertSee(route('reservations'));
        $closed = 0;
        foreach ($this->pages() as [$method, $uri, $name]) {
            $menu = $name !== '' ? Menus::forRoute($name, Str::afterLast($uri, '/lists/') ?: null) : null;
            if ($menu || Str::is(['/api/v1/guests*', '/api/v1/housekeeping*', '/api/v1/hrms*', '/api/v1/inventory*', '/api/v1/amenities*', '/api/v1/cabs*'], $uri)) {
                $this->actingAs($owner, str_starts_with($uri, '/api') ? 'sanctum' : 'web')->json($method, $uri)->assertForbidden()->assertJsonPath('message', Menus::REFUSED);
                $closed++;
            }
        }
        $this->assertGreaterThan(60, $closed);
        $this->get(route('rooms'))->assertOk();
        $this->get(route('hrms.payroll'))->assertForbidden()->assertSee('not in your plan');

        $this->platform('PATCH', "/hotels/{$hotel->code}", ['menus_off' => ['salary']])->assertOk();
        $this->actingAs($owner->fresh())->get(route('hrms.employees'))->assertOk();
        $this->get(route('hrms.payroll'))->assertForbidden();
    }

    public function test_clocking_in_needs_the_staff_module(): void
    {
        $hotel = $this->openHotel(['star_rating' => 0]);
        $this->actingAs($this->staff($hotel, 'RECEPTIONIST'), 'sanctum')->postJson('/api/v1/hrms/attendance/clock-in')->assertForbidden();
    }

    public function test_the_hotel_is_locked_after_its_last_day_and_opens_when_extended(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $last = today()->addDays(3);
        $hotel = $this->openHotel(['subscription_expires_at' => $last->format('Y-m-d').'T23:59:59+06:00']);
        $owner = $this->owner($hotel);
        $this->assertSame(3, $hotel->daysUntilExpiry());
        $this->actingAs($owner)->get('/')->assertOk()->assertSee('Plan days left')->assertSee('The plan ends in 3 days');
        $this->actingAs($this->staff($hotel, 'RECEPTIONIST'))->get('/')->assertOk()->assertDontSee('The plan ends in');

        $this->travelTo($last->copy()->setTime(23, 59));
        $this->actingAs($owner->fresh())->get('/')->assertOk()->assertSee('The plan ends today');

        // No scheduled job has run: the lock does not depend on one.
        $this->travelTo($last->copy()->addDay()->setTime(0, 1));
        $owner = $owner->fresh();
        $locked = 0;
        foreach ($this->pages() as [$method, $uri]) {
            if (in_array($uri, ['/subscription', '/logout', '/api/v1/auth/me', '/api/v1/auth/logout'], true)) {
                continue;
            }
            $this->actingAs($owner, str_starts_with($uri, '/api') ? 'sanctum' : 'web');
            $this->assertSame(403, $this->json($method, $uri)->status(), "{$method} {$uri} works although the plan has ended");
            $locked++;
        }
        $this->assertGreaterThan(120, $locked);
        $this->actingAs($owner, 'web')->get('/reservations')->assertRedirect(route('subscription.show'));
        $this->get(route('subscription.show'))->assertOk()->assertSee('The plan has ended');
        $this->artisan('pms:check-subscriptions')->assertSuccessful();
        $this->assertSame('EXPIRED', $hotel->refresh()->subscription_status);

        $this->platform('PATCH', "/hotels/{$hotel->code}", ['subscription_status' => 'ACTIVE', 'subscription_expires_at' => today()->addDays(30)->format('Y-m-d').'T23:59:59+06:00'])->assertOk()->assertJsonPath('data.can_work', true);
        $this->actingAs($owner->fresh(), 'web')->get('/reservations')->assertOk();
    }
}

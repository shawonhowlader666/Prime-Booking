<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Walks every admin and vendor route.
 *  - every page opens for the roles allowed to use it (no server error)
 *  - every action answers a bad or empty submission with validation or 404, never a crash
 *  - nobody outside the role gets in, and a vendor never reaches another vendor's records
 */
class AdminVendorRouteSweepTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $superAdmin;
    private User $vendor;
    private User $otherVendor;
    private User $customer;
    private Property $property;
    private Property $otherProperty;
    private Room $room;
    private Room $otherRoom;
    private Booking $booking;
    private Booking $otherBooking;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $GLOBALS["sweepCount"] = 0;
        Storage::fake('public');
        Mail::fake();
        Http::fake();

        $user = fn (string $role) => User::create([
            'name' => ucfirst($role) . ' User', 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);

        $this->admin       = $user('admin');
        $this->superAdmin  = $user('super_admin');
        $this->vendor      = $user('vendor');
        $this->otherVendor = $user('vendor');
        $this->customer    = $user('customer');

        [$this->property, $this->room, $this->booking] = $this->listing($this->vendor, 'Sweep Hotel');
        [$this->otherProperty, $this->otherRoom, $this->otherBooking] = $this->listing($this->otherVendor, 'Rival Hotel');
    }

    private function listing(User $owner, string $name): array
    {
        $property = Property::create([
            'vendor_id' => $owner->id, 'name' => $name, 'slug' => Str::slug($name) . '-' . Str::random(4),
            'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'Gulshan', 'price_per_night' => 5000,
            'commission_rate' => 10, 'status' => 'active', 'description' => 'A real test property description.',
        ]);
        $room = Room::create([
            'property_id' => $property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 3, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);
        $booking = Booking::create([
            'booking_reference' => 'SW-' . Str::upper(Str::random(8)), 'property_id' => $property->id, 'room_id' => $room->id,
            'user_id' => $this->customer->id, 'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'pay_at_hotel', 'payment_status' => 'pending', 'status' => 'confirmed',
        ]);

        return [$property, $room, $booking];
    }

    /** @return list<Route> */
    private function panelRoutes(string $prefix): array
    {
        return array_values(array_filter(
            app('router')->getRoutes()->getRoutes(),
            fn (Route $r) => str_starts_with($r->uri(), $prefix . '/') || $r->uri() === $prefix,
        ));
    }

    private function isGuarded(Route $r): bool
    {
        return collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'role:'));
    }

    /** Fill route parameters with records owned by $owner (or missing ids). */
    private function url(Route $r, bool $own, bool $missing = false): string
    {
        $params = [];
        foreach ($r->parameterNames() as $name) {
            $params[$name] = match (true) {
                $missing                                  => '999999',
                in_array($name, ['propertyId', 'property'], true) => $own ? $this->property->id : $this->otherProperty->id,
                in_array($name, ['roomId', 'room'], true)         => $own ? $this->room->id : $this->otherRoom->id,
                $name === 'reference'                     => $own ? $this->booking->booking_reference : $this->otherBooking->booking_reference,
                $name === 'vendorId'                      => $own ? $this->vendor->id : $this->otherVendor->id,
                default                                   => $own ? $this->booking->id : $this->otherBooking->id,
            };
        }

        return '/' . ltrim(preg_replace_callback('#\{(\w+)\??\}#', fn ($m) => (string) ($params[$m[1]] ?? ''), $r->uri()), '/');
    }

    private function crashes(array $failures): string
    {
        return "Server errors:\n" . implode("\n", $failures);
    }

    public function test_every_admin_page_opens_for_admin_and_super_admin(): void
    {
        $failures = [];
        foreach ([$this->admin, $this->superAdmin] as $who) {
            foreach ($this->panelRoutes('admin') as $r) {
                if (! in_array('GET', $r->methods(), true) || ! $this->isGuarded($r)) {
                    continue;
                }
                $url = $this->url($r, own: true);
                $status = $this->actingAs($who)->get($url)->getStatusCode();
                $GLOBALS["sweepCount"] = ($GLOBALS["sweepCount"] ?? 0) + 1;
                if ($status >= 500) {
                    $failures[] = "{$who->role} GET {$url} → {$status}";
                }
            }
        }
        fwrite(STDERR, __FUNCTION__ . " checked: " . ($GLOBALS["sweepCount"] ?? 0) . "
");
        $this->assertSame([], $failures, $this->crashes($failures));
    }

    public function test_every_vendor_page_opens_for_its_vendor(): void
    {
        $failures = [];
        foreach ($this->panelRoutes('vendor') as $r) {
            if (! in_array('GET', $r->methods(), true) || ! $this->isGuarded($r)) {
                continue;
            }
            $url = $this->url($r, own: true);
            $status = $this->actingAs($this->vendor)->get($url)->getStatusCode();
            $GLOBALS["sweepCount"] = ($GLOBALS["sweepCount"] ?? 0) + 1;
            if ($status >= 500) {
                $failures[] = "GET {$url} → {$status}";
            }
        }
        fwrite(STDERR, __FUNCTION__ . " checked: " . ($GLOBALS["sweepCount"] ?? 0) . "
");
        $this->assertSame([], $failures, $this->crashes($failures));
    }

    public function test_every_action_rejects_empty_or_unknown_input_without_crashing(): void
    {
        $failures = [];
        foreach (['admin' => $this->superAdmin, 'vendor' => $this->vendor] as $prefix => $who) {
            foreach ($this->panelRoutes($prefix) as $r) {
                $method = collect($r->methods())->first(fn ($m) => in_array($m, ['POST', 'PUT', 'PATCH', 'DELETE'], true));
                if (! $method || ! $this->isGuarded($r)) {
                    continue;
                }
                foreach ([true, false] as $missing) {
                    if (! $missing && $r->parameterNames() === []) {
                        continue;
                    }
                    $url = $this->url($r, own: true, missing: $missing);
                    $status = $this->actingAs($who)->call($method, $url, [])->getStatusCode();
                    $GLOBALS["sweepCount"] = ($GLOBALS["sweepCount"] ?? 0) + 1;
                    if ($status >= 500) {
                        $failures[] = "{$who->role} {$method} {$url} (empty body) → {$status}";
                    }
                }
            }
        }
        fwrite(STDERR, __FUNCTION__ . " checked: " . ($GLOBALS["sweepCount"] ?? 0) . "
");
        $this->assertSame([], $failures, $this->crashes($failures));
    }

    public function test_outsiders_cannot_open_any_admin_or_vendor_route(): void
    {
        $leaks = [];
        $check = function (?User $who, Route $r, string $label) use (&$leaks) {
            $method = $r->methods()[0];
            $this->app['auth']->forgetGuards();
            $response = $who ? $this->actingAs($who)->call($method, $this->url($r, own: true), []) : $this->call($method, $this->url($r, own: true), []);
            $status = $response->getStatusCode();
            $toLogin = $response->isRedirect() && ! str_contains((string) $response->headers->get('Location'), '/admin') && ! str_contains((string) $response->headers->get('Location'), '/vendor');
            if (! in_array($status, [401, 403, 404, 419], true) && ! $toLogin) {
                $leaks[] = "{$label} {$method} {$r->uri()} → {$status}";
            }
        };

        foreach ($this->panelRoutes('admin') as $r) {
            if (! $this->isGuarded($r)) {
                continue;
            }
            $check(null, $r, 'guest');
            $check($this->customer, $r, 'customer');
            $check($this->vendor, $r, 'vendor');
        }
        foreach ($this->panelRoutes('vendor') as $r) {
            if (! $this->isGuarded($r)) {
                continue;
            }
            $check(null, $r, 'guest');
            $check($this->customer, $r, 'customer');
        }

        $this->assertSame([], $leaks, "Reachable by the wrong role:\n" . implode("\n", $leaks));
    }

    public function test_vendor_cannot_read_or_change_another_vendors_records(): void
    {
        $leaks = [];
        foreach ($this->panelRoutes('vendor') as $r) {
            if (! $this->isGuarded($r) || $r->parameterNames() === []) {
                continue;
            }
            $method = $r->methods()[0];
            $url = $this->url($r, own: false);
            $response = $this->actingAs($this->vendor)->call($method, $url, []);
            $status = $response->getStatusCode();
            if ($status === 200 && $method === 'GET') {
                $body = (string) $response->getContent();
                if (str_contains($body, 'Rival Hotel') || str_contains($body, $this->otherBooking->booking_reference)) {
                    $leaks[] = "GET {$url} shows the other vendor's data";
                }
            }
        }

        // Nothing of the other vendor changed.
        $this->assertSame('Rival Hotel', $this->otherProperty->fresh()->name);
        $this->assertSame('active', $this->otherProperty->fresh()->status);
        $this->assertNotNull($this->otherRoom->fresh());
        $this->assertSame('confirmed', $this->otherBooking->fresh()->status);
        $this->assertSame('pending', $this->otherBooking->fresh()->payment_status);
        $this->assertSame([], $leaks, implode("\n", $leaks));
    }
}

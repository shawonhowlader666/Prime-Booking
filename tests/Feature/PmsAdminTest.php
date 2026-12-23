<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PmsAvailability;
use App\Models\PmsBooking;
use App\Models\PmsDocument;
use App\Models\PmsHotel;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Notifications\PmsAccountOpened;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as Sent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The super admin opens and controls hotels' PMS accounts. */
class PmsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    /** The fake PMS: "METHOD path below /platform/" => [status, body] */
    private array $answers = [];
    private bool $down = false;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Notification::fake();
        Storage::fake('local');
        config(['pms.url' => 'http://pms.test', 'pms.secret' => str_repeat('s', 40)]);
        Http::preventStrayRequests();
        Http::fake(function (Sent $request) {
            if ($this->down) {
                return Http::failedConnection();
            }
            $key = $request->method() . ' ' . preg_replace('#PB-[A-Z0-9]{6}#', '{code}', explode('/platform/', $request->url())[1]);
            [$status, $body] = $this->answers[$key] ?? match ($key) {
                'GET hotels/{code}' => [404, ['success' => false, 'message' => 'Not found']],
                'POST hotels'       => [201, ['success' => true, 'data' => $this->live(), 'password_link' => 'http://pms.test/reset/abc']],
                default             => [200, ['success' => true, 'data' => $this->live()]],
            };

            return Http::response($body, $status);
        });
        $this->super = $this->user('super_admin');
    }

    private function live(): array
    {
        return ['rooms' => ['total' => 10, 'occupied' => 4, 'available' => 6], 'active_bookings' => 7, 'overbooked' => 0, 'failed_messages_24h' => 0];
    }

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => "{$role}@example.com", 'password' => 'Secret123!', 'role' => $role, 'status' => 'active']);
    }

    private function property(): Property
    {
        $property = Property::create([
            'vendor_id' => User::where('role', 'vendor')->value('id') ?? $this->user('vendor')->id, 'name' => 'River View', 'slug' => 'river-view', 'type' => 'hotel',
            'city' => 'Khulna', 'address' => 'Boyra', 'price_per_night' => 3000, 'commission_rate' => 10, 'status' => 'active', 'star_rating' => 3,
        ]);
        Room::create(['property_id' => $property->id, 'name' => 'Double', 'price_per_night' => 3000, 'total_rooms' => 4, 'max_adults' => 2, 'max_guests' => 2, 'status' => 'active']);

        return $property;
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Padma Guest House', 'star_rating' => 0, 'phone' => '01711000000', 'address' => 'Station Road', 'city' => 'Rajshahi',
            'owner_name' => 'Rahima Begum', 'owner_email' => 'rahima@example.com', 'owner_phone' => '01811000000',
            'plan' => 'Small', 'monthly_fee' => 500, 'subscription_status' => 'ACTIVE', 'expires_on' => '2027-06-30',
            'tax_percentage' => 0, 'service_charge_percentage' => 0, 'modules' => ['core', 'housekeeping'],
        ];
    }

    /** Fake uploads report the type their name suggests; this one is judged by its content. */
    private function realFile(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pms');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function open(array $overrides = []): PmsHotel
    {
        $this->actingAs($this->super)->post(route('admin.pms.store'), $this->form($overrides))->assertSessionHasNoErrors();

        return PmsHotel::latest('id')->firstOrFail();
    }

    public function test_only_a_super_admin_reaches_the_pages(): void
    {
        $hotel = $this->open();
        foreach (['admin', 'vendor', 'customer'] as $role) {
            $user = $this->user($role);
            foreach (['admin.pms.index', 'admin.pms.create'] as $page) {
                $this->actingAs($user)->get(route($page))->assertNotFound();
            }
            $this->actingAs($user)->get(route('admin.pms.show', $hotel))->assertNotFound();
            $this->actingAs($user)->post(route('admin.pms.support-login', $hotel), ['reason' => 'curious'])->assertNotFound();
        }
        $this->actingAs(User::where('role', 'admin')->first())->get(route('admin.dashboard'))->assertOk()->assertDontSee('Hotel PMS Accounts');
        $this->actingAs($this->super)->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.pms.index'));
    }

    public function test_an_account_for_a_hotel_that_is_not_on_prime_booking_with_its_papers(): void
    {
        $response = $this->actingAs($this->super)->post(route('admin.pms.store'), $this->form(['documents' => [
            'trade_licence' => ['file' => UploadedFile::fake()->create('licence.pdf', 200, 'application/pdf'), 'number' => 'TL-55', 'expires_on' => '2027-06-30'],
            'owner_nid'     => ['file' => UploadedFile::fake()->image('nid.jpg')],
            'tin'           => ['number' => ''],
        ]]));

        $hotel = PmsHotel::firstOrFail();
        $response->assertRedirect(route('admin.pms.show', $hotel))->assertSessionHas('password_link', 'http://pms.test/reset/abc');
        $this->assertSame('open', $hotel->state);
        $this->assertMatchesRegularExpression('/^PB-[A-HJ-NP-Z2-9]{6}$/', $hotel->code);

        Http::assertSent(fn (Sent $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/hotels')
            && $r['owner'] === ['name' => 'Rahima Begum', 'email' => 'rahima@example.com', 'phone' => '01811000000']
            && $r['star_rating'] === 0 && $r['tax_percentage'] == 0 && $r['prime_booking_property_id'] === null
            && $r['subscription_expires_at'] === '2027-06-30T23:59:59+06:00' && $r['modules'] === ['core', 'housekeeping']);
        Notification::assertSentOnDemand(PmsAccountOpened::class, fn ($n, $channels, $to) => $to->routes['mail'] === 'rahima@example.com');

        $this->assertSame(['TIN certificate'], $hotel->missingDocuments());
        foreach ($hotel->documents as $document) {
            Storage::disk('local')->assertExists($document->path);
            $this->assertStringNotContainsString('licence', $document->path);
        }
        $this->get(route('admin.pms.show', $hotel))->assertOk()->assertSee('Trade licence')->assertSee('TL-55')->assertSee('Missing: TIN certificate')->assertSee('4 in use');
        $this->get(route('admin.pms.index'))->assertOk()->assertSee('Padma Guest House')->assertSee('2 to check');
        $this->get(route('admin.pms.index', ['search' => '%']))->assertOk()->assertDontSee('Padma Guest House');
    }

    public function test_the_form_uses_what_the_hotel_already_gave_and_sends_its_rooms_and_bookings(): void
    {
        $property = $this->property();
        $booking  = Booking::create([
            'booking_reference' => 'PRM-OLD', 'property_id' => $property->id, 'room_id' => $property->rooms()->value('id'), 'guest_name' => 'Early Guest', 'guest_phone' => '017',
            'check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(6)->toDateString(), 'guests' => 1, 'rooms_count' => 1, 'total_price' => 3000,
            'payment_method' => 'pay_at_hotel', 'payment_status' => 'unpaid', 'status' => 'confirmed',
        ]);
        $this->actingAs($this->super)->get(route('admin.pms.create', ['property' => $property->id]))->assertOk()->assertSee('value="River View"', false)->assertSee('value="Khulna"', false);

        $hotel = $this->open(['property_id' => $property->id, 'name' => 'River View']);
        $this->assertFalse($hotel->rooms_pending);
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), '/room-types') && $r['rooms'][0]['name'] === 'Double');
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), '/bookings/PRM-OLD') && $r['guest']['name'] === 'Early Guest');
        $this->assertSame('sent', PmsBooking::where('booking_id', $booking->id)->value('state'));

        // One account per hotel.
        $this->post(route('admin.pms.store'), $this->form(['property_id' => $property->id, 'owner_email' => 'x@example.com']))->assertSessionHasErrors('property_id');
        $this->get(route('admin.pms.edit', $hotel))->assertOk()->assertDontSee('name="property_id"', false);

        // The vendor sees a way in only now.
        $this->actingAs($property->vendor)->get(route('vendor.dashboard'))->assertOk()->assertSee('http://pms.test/login');
    }

    public function test_an_unreachable_pms_keeps_the_details_and_papers_for_another_try(): void
    {
        $this->down = true;
        $hotel = $this->open(['documents' => ['tin' => ['file' => UploadedFile::fake()->image('tin.png')]]]);
        $this->assertSame('draft', $hotel->state);
        $this->assertCount(1, $hotel->documents);
        $this->get(route('admin.pms.show', $hotel))->assertOk()->assertSee('The PMS did not answer.');

        // A wrong e-mail can be corrected before opening.
        $this->put(route('admin.pms.update', $hotel), $this->form(['owner_email' => 'correct@example.com']))->assertSessionHas('success');

        $this->down = false;
        $this->post(route('admin.pms.open', $hotel))->assertSessionHas('password_link');
        $this->assertSame(['open', null, 'correct@example.com'], [$hotel->refresh()->state, $hotel->last_error, $hotel->owner_email]);
        $this->post(route('admin.pms.open', $hotel))->assertNotFound();
    }

    public function test_an_opening_whose_answer_was_lost_is_picked_up(): void
    {
        $this->answers['GET hotels/{code}'] = [200, ['success' => true, 'data' => $this->live()]];
        $this->answers['POST hotels/{code}/owner-password-link'] = [200, ['success' => true, 'password_link' => 'http://pms.test/reset/second']];
        $this->assertSame('open', $this->open()->state);
        Http::assertNotSent(fn (Sent $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/hotels'));
    }

    public function test_the_reason_the_pms_refuses_is_shown_and_nothing_is_saved_here(): void
    {
        $hotel = $this->open();
        $this->answers['PATCH hotels/{code}'] = [422, ['message' => 'Invalid', 'errors' => ['monthly_fee' => ['The fee is too high.']]]];

        $this->from(route('admin.pms.edit', $hotel))->put(route('admin.pms.update', $hotel), $this->form(['monthly_fee' => 9999]))
            ->assertRedirect(route('admin.pms.edit', $hotel))->assertSessionHas('error', 'The fee is too high.');
        $this->assertEquals(500, $hotel->refresh()->monthly_fee);
        $this->post(route('admin.pms.suspend', $hotel), ['suspended' => 1])->assertSessionHas('error');
        $this->assertSame('ACTIVE', $hotel->refresh()->subscription_status);
    }

    public function test_the_owner_sign_in_cannot_be_changed_after_opening(): void
    {
        $hotel = $this->open();
        $this->put(route('admin.pms.update', $hotel), $this->form(['owner_email' => 'thief@example.com', 'plan' => 'Large']))->assertSessionHas('success');
        $this->assertSame(['rahima@example.com', 'Large'], [$hotel->refresh()->owner_email, $hotel->plan]);
    }

    public function test_suspend_payment_close_and_open_again(): void
    {
        $property = $this->property();
        $hotel    = $this->open(['property_id' => $property->id]);

        $this->post(route('admin.pms.suspend', $hotel), ['suspended' => 1])->assertSessionHas('success');
        $this->assertSame('SUSPENDED', $hotel->refresh()->subscription_status);
        $this->get(route('admin.pms.index'))->assertSee('Suspended');

        $this->post(route('admin.pms.payment', $hotel), ['amount' => 1500, 'method' => 'bKash', 'reference' => 'TX1', 'paid_until' => '2027-12-31'])->assertSessionHas('success');
        Http::assertSent(fn (Sent $r) => $r->method() === 'PATCH' && ($r->data()['payment']['reference'] ?? null) === 'TX1' && $r['subscription_status'] === 'ACTIVE');
        $this->assertSame(['ACTIVE', '2027-12-31'], [$hotel->refresh()->subscription_status, $hotel->expires_on->toDateString()]);
        $this->assertSame(1, $hotel->payments()->count());

        PmsAvailability::insert(['room_id' => $property->rooms()->value('id'), 'date' => now()->addDay()->toDateString(), 'available_qty' => 0]);
        $this->post(route('admin.pms.close', $hotel))->assertSessionHas('success');
        $this->assertSame('closed', $hotel->refresh()->state);
        $this->assertSame(0, PmsAvailability::count(), 'A closed account must not keep the hotel sold out.');
        $this->post(route('admin.pms.support-login', $hotel), ['reason' => 'look around'])->assertNotFound();

        $this->post(route('admin.pms.reopen', $hotel))->assertSessionHas('success');
        $this->assertSame('open', $hotel->refresh()->state);
    }

    public function test_entering_a_hotel_needs_a_reason_and_is_recorded(): void
    {
        $hotel = $this->open();
        $this->answers['POST hotels/{code}/support-login'] = [200, ['success' => true, 'url' => 'http://pms.test/support/tok']];

        $this->post(route('admin.pms.support-login', $hotel))->assertSessionHasErrors('reason');
        $this->post(route('admin.pms.support-login', $hotel), ['reason' => 'Owner asked for help'])->assertRedirect('http://pms.test/support/tok');
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), '/support-login') && $r['reason'] === 'Owner asked for help' && str_contains($r['actor'], $this->super->name));
        $this->assertTrue(ActivityLog::where('action', 'pms_support_login')->where('user_id', $this->super->id)->exists());
    }

    public function test_papers_are_private_checked_and_reviewed(): void
    {
        $hotel = $this->open();
        $url   = route('admin.pms.documents.store', $hotel);

        $this->post($url, ['type' => 'tin', 'file' => $this->realFile('shell.pdf', '<?php system($_GET["c"]);')])->assertSessionHasErrors('file');
        $this->post($url, ['type' => 'tin', 'file' => $this->realFile('page.png', '<html><script>alert(1)</script></html>')])->assertSessionHasErrors('file');
        $this->post($url, ['type' => 'tin', 'file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])->assertSessionHasErrors('file');
        $this->post($url, ['type' => 'passport_of_king', 'file' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('type');
        $this->post($url, ['type' => 'tin', 'file' => UploadedFile::fake()->image('tin.png'), 'number' => '1234'])->assertSessionHas('success');

        $document = PmsDocument::firstOrFail();
        $view     = route('admin.pms.documents.show', $document);
        $this->get($view)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue(ActivityLog::where('action', 'pms_document_viewed')->exists());

        $review = route('admin.pms.documents.review', $document);
        $this->post($review, ['status' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->post($review, ['status' => 'rejected', 'review_note' => 'Not readable'])->assertSessionHas('success');
        $this->assertContains('TIN certificate', $hotel->fresh()->missingDocuments());
        $this->post($review, ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame(['approved', $this->super->id], [$document->refresh()->status, $document->reviewed_by]);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->user('admin'))->get($view)->assertNotFound();
    }

    public function test_live_status_is_read_for_every_hotel(): void
    {
        $hotel = $this->open();
        $this->answers['GET hotels?per_page=100&page=1'] = [200, ['success' => true, 'meta' => ['last_page' => 1], 'data' => [
            ['code' => $hotel->code, 'rooms' => ['total' => 12, 'occupied' => 9, 'available' => 3]] + $this->live(), ['code' => 'PB-ELSEWH'] + $this->live(),
        ]]];
        $this->artisan('pms:check')->assertSuccessful();
        $this->assertSame(9, $hotel->refresh()->remote['rooms']['occupied']);

        $this->down = true;
        $this->artisan('pms:check')->assertFailed();
    }

    public function test_the_pages_say_so_when_the_connection_is_not_set_up(): void
    {
        config(['pms.url' => '', 'pms.secret' => null]);
        $this->actingAs($this->super)->get(route('admin.pms.index'))->assertOk()->assertSee('The PMS connection is not set up');
        $this->assertSame('draft', $this->open()->state);
        $this->artisan('pms:deliver')->assertSuccessful();
    }
}

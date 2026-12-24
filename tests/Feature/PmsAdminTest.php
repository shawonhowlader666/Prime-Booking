<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PmsAvailability;
use App\Models\PmsBooking;
use App\Models\PmsDocument;
use App\Models\PmsHotel;
use App\Models\PmsPackage;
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
            foreach (['admin.pms.index', 'admin.pms.create', 'admin.pms.overview', 'admin.pms.payments'] as $page) {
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
        $this->get(route('admin.pms.index'))->assertOk()->assertSee('Padma Guest House')->assertSee('2 papers to check');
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

    public function test_packages_fill_a_hotel_and_a_hotel_can_differ(): void
    {
        $menus = collect(config('pms.menus'));
        $on    = $menus->only('core', 'housekeeping')->flatMap(fn ($l) => array_keys($l))->diff(['qr-codes'])->values()->all();
        $form  = ['name' => 'Basic', 'monthly_fee' => 1000, 'is_active' => 1, 'modules' => ['core', 'housekeeping'], 'menus_sent' => 1, 'menus' => $on];
        $this->actingAs($this->super)->post(route('admin.pms.packages.store'), $form)->assertSessionHasNoErrors();
        $this->post(route('admin.pms.packages.store'), $form)->assertSessionHasErrors('name');
        $this->post(route('admin.pms.packages.store'), ['name' => 'X', 'menus' => ['nonsense']] + $form)->assertSessionHasErrors('menus.0');
        $package = PmsPackage::sole();
        $this->assertSame(['qr-codes'], $package->menus_off);
        $this->get(route('admin.pms.settings'))->assertOk()->assertSee('Basic')->assertSee('1 single menu off');
        $this->get(route('admin.pms.create'))->assertOk()->assertSee('Basic, ৳1,000');

        // Chosen for a hotel, with the staff's Guests menu taken off for this hotel only.
        $hotel = $this->open(['package_id' => $package->id, 'plan' => 'ignored', 'monthly_fee' => 800, 'menus_sent' => 1, 'menus' => array_values(array_diff($on, ['guests']))]);
        $this->assertSame(['Basic', '800.00'], [$hotel->plan, $hotel->monthly_fee]);
        $this->assertEqualsCanonicalizing(['guests', 'qr-codes'], $hotel->menus_off);
        Http::assertSent(fn (Sent $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/hotels') && in_array('guests', $r['menus_off'], true) && $r['subscription_plan'] === 'Basic');
        $this->get(route('admin.pms.show', $hotel))->assertOk()->assertSee('Guests, Room QR codes');
        $this->get(route('admin.pms.edit', $hotel))->assertOk();

        // A new package price reaches existing hotels only when asked.
        $url = route('admin.pms.packages.update', $package);
        $this->get(route('admin.pms.packages.edit', $package))->assertOk()->assertSee('the 1 hotel that already has it');
        $this->put($url, ['monthly_fee' => 1200] + $form)->assertSessionHasNoErrors();
        $this->assertSame('800.00', $hotel->refresh()->monthly_fee);
        $this->down = true;
        $this->put($url, ['monthly_fee' => 1200, 'apply' => 1] + $form)->assertSessionHas('error');
        $this->assertSame('800.00', $hotel->refresh()->monthly_fee);
        $this->down = false;
        $this->put($url, ['monthly_fee' => 1200, 'apply' => 1] + $form)->assertSessionMissing('error');
        $this->assertSame(['1200.00', ['qr-codes']], [$hotel->refresh()->monthly_fee, $hotel->menus_off]);

        $this->delete(route('admin.pms.packages.destroy', $package))->assertSessionHas('error');
        $this->assertSame(1, PmsPackage::count());
        foreach (['admin', 'vendor'] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('admin.pms.settings'))->assertNotFound();
            $this->actingAs($user)->put($url, $form)->assertNotFound();
            $this->actingAs($user)->post(route('admin.pms.extend', $hotel), ['expires_on' => '2030-01-01', 'reason' => 'free'])->assertNotFound();
        }
    }

    public function test_a_hotel_can_have_its_own_web_address(): void
    {
        $hotel = $this->open(['domain' => ' https://www.HotelPospBilash.com/login ']);
        $this->assertSame('hotelpospbilash.com', $hotel->domain);
        Http::assertSent(fn (Sent $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/hotels') && $r['domain'] === 'hotelpospbilash.com');
        $this->get(route('admin.pms.show', $hotel))->assertOk()->assertSee('hotelpospbilash.com · not connected yet');
        $hotel->update(['remote' => ['domain' => 'hotelpospbilash.com', 'domain_ready' => true] + $hotel->remote]);
        $this->get(route('admin.pms.show', $hotel))->assertOk()->assertSee('hotelpospbilash.com · works');
        $this->get(route('admin.pms.edit', $hotel))->assertOk()->assertSee('value="hotelpospbilash.com"', false);

        foreach (['hotelpospbilash.com', 'two words.com', 'nodot', '10.0.0.1', ['a']] as $bad) {
            $this->post(route('admin.pms.store'), $this->form(['owner_email' => 'b@example.com', 'domain' => $bad]))->assertSessionHasErrors('domain');
        }

        $mail = (new \App\Notifications\PmsAccountOpened('Hotel Pospo Bilash', 'Rana', 'https://hotelpospbilash.com/x'))->toMail(new \stdClass());
        $this->assertStringNotContainsStringIgnoringCase('prime', $mail->subject . $mail->render());

        $this->put(route('admin.pms.update', $hotel), $this->form(['domain' => '']))->assertSessionHasNoErrors();
        $this->assertNull($hotel->refresh()->domain);
    }

    public function test_time_left_is_shown_and_the_end_date_can_move_both_ways(): void
    {
        $this->actingAs($this->super)->post(route('admin.pms.store'), $this->form(['expires_on' => null]))->assertSessionHasErrors('expires_on');
        $hotel = $this->open(['expires_on' => site_today(5)]);
        $this->assertSame(5, $hotel->daysLeft());
        $this->get(route('admin.pms.index'))->assertOk()->assertSee('5 days left');

        $url = route('admin.pms.extend', $hotel);
        $this->post($url, ['expires_on' => site_today(40), 'reason' => 'Will pay Sunday'])->assertSessionHas('success');
        $this->post($url, ['expires_on' => site_today(2), 'reason' => 'Less time'])->assertSessionHas('success');
        $this->assertSame(2, $hotel->refresh()->daysLeft());
        Http::assertSent(fn (Sent $r) => $r->method() === 'PATCH' && $r['subscription_expires_at'] === site_today(2) . 'T23:59:59+06:00');
        $this->assertTrue(ActivityLog::where('action', 'pms_hotel_extended')->where('description', 'like', '%Will pay Sunday%')->exists());
        $this->post($url, ['expires_on' => site_today(-1), 'reason' => 'past'])->assertSessionHasErrors('expires_on');
        $this->post($url, ['expires_on' => site_today(9)])->assertSessionHasErrors('reason');

        $hotel->update(['expires_on' => site_today(-3), 'subscription_status' => 'EXPIRED']);
        $this->get(route('admin.pms.index', ['state' => 'ending']))->assertOk()->assertSee('Locked 3 days ago');
        $this->get(route('admin.pms.settings', ['tab' => 'expiry']))->assertOk()->assertSee('Locked 3 days ago');
        $this->post($url, ['expires_on' => site_today(), 'reason' => 'One more day'])->assertSessionHas('success');
        $this->assertSame(['ACTIVE', 0], [$hotel->refresh()->subscription_status, $hotel->daysLeft()]);
        $this->post(route('admin.pms.suspend', $hotel), ['suspended' => 1]);
        $this->post($url, ['expires_on' => site_today(30), 'reason' => 'Still stopped'])->assertSessionHas('success');
        $this->assertSame('SUSPENDED', $hotel->refresh()->subscription_status);
    }

    public function test_entering_a_hotel_needs_a_reason_and_is_recorded(): void
    {
        $hotel = $this->open();
        $this->answers['POST hotels/{code}/support-login'] = [200, ['success' => true, 'url' => 'http://pms.test/support/tok']];

        $this->get(route('admin.pms.index'))->assertOk()->assertSee('Login to PMS')->assertSee('data-action="' . route('admin.pms.support-login', $hotel) . '"', false);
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

    public function test_the_overview_counts_money_use_and_hotels_that_need_attention(): void
    {
        $use = ['users' => 6, 'users_active' => 5, 'last_seen_at' => now()->subDays(20)->toIso8601String(), 'bookings_this_month' => 31, 'records' => 12345, 'photo_bytes' => 2097152];
        $busy = $this->open(['name' => 'Busy Hotel']);
        $busy->update(['monthly_fee' => 3000, 'plan' => 'Gold', 'expires_on' => site_today(60), 'subscription_status' => 'ACTIVE', 'remote' => $this->live() + ['usage' => ['last_seen_at' => now()->toIso8601String()] + $use]]);
        $make = fn (array $data) => PmsHotel::create($data + ['code' => 'PB-' . fake()->unique()->regexify('[A-Z]{6}')] + $busy->only($busy->getFillable()));
        $make(['name' => 'Quiet Hotel', 'property_id' => null, 'domain' => null, 'opened_at' => now()->subMonth(), 'remote' => $this->live() + ['usage' => $use]]);
        $locked = $make(['name' => 'Locked Hotel', 'property_id' => null, 'domain' => null, 'expires_on' => site_today(-2), 'remote' => $this->live()]);
        foreach ([[3000, now()], [500, now()->subMonths(2)]] as [$amount, $at]) {
            (new \App\Models\PmsPayment)->forceFill(['pms_hotel_id' => $busy->id, 'amount' => $amount, 'method' => 'bKash', 'reference' => "TX{$amount}", 'recorded_by' => $this->super->id, 'created_at' => $at, 'updated_at' => $at])->save();
        }

        $this->actingAs($this->super)->get(route('admin.pms.overview'))->assertOk()
            ->assertViewHas('totals', ['open' => 3, 'working' => 2, 'locked' => 1, 'monthly' => 6000.0, 'received' => 3000.0, 'users' => 10, 'bookings' => 62, 'records' => 24690, 'photos' => 4194304])
            ->assertViewHas('attention', fn ($h) => $h->pluck('name')->all() === ['Locked Hotel'])
            ->assertViewHas('quiet', fn ($h) => $h->pluck('name')->all() === ['Quiet Hotel']);
        $this->get(route('admin.pms.index', ['state' => 'locked']))->assertOk()->assertSee('Locked Hotel')->assertDontSee('Busy Hotel');
        $this->get(route('admin.pms.index'))->assertSee('5 users')->assertSee('12,345 records');
        $this->get(route('admin.pms.show', $busy))->assertOk()->assertSee('5 can sign in');
        $this->get(route('admin.pms.show', $locked))->assertOk();

        $this->get(route('admin.pms.payments'))->assertOk()->assertSee('TX3000')->assertDontSee('TX500');
        $this->get(route('admin.pms.payments', ['month' => now()->subMonths(2)->format('Y-m')]))->assertSee('TX500')->assertDontSee('TX3000');
        $this->get(route('admin.pms.payments', ['month' => 'x', 'search' => ['y']]))->assertOk()->assertSee('TX3000');
    }

    public function test_the_pages_say_so_when_the_connection_is_not_set_up(): void
    {
        config(['pms.url' => '', 'pms.secret' => null]);
        $this->actingAs($this->super)->get(route('admin.pms.index'))->assertOk()->assertSee('The PMS connection is not set up');
        $this->assertSame('draft', $this->open()->state);
        $this->artisan('pms:deliver')->assertSuccessful();
    }

    public function test_a_deleted_account_leaves_the_list_and_can_be_put_back(): void
    {
        $hotel = $this->open();
        $this->delete(route('admin.pms.destroy', $hotel), ['code' => 'WRONG'])->assertSessionHasErrors('code');
        $this->down = true;
        $this->delete(route('admin.pms.destroy', $hotel), ['code' => $hotel->code])->assertSessionHas('error');
        $this->assertNotSoftDeleted($hotel);
        $this->down = false;

        $this->delete(route('admin.pms.destroy', $hotel), ['code' => $hotel->code])->assertRedirect(route('admin.pms.index'))->assertSessionHas('success');
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), "/hotels/{$hotel->code}/archive"));
        $this->assertSoftDeleted($hotel);
        $this->get(route('admin.pms.index'))->assertOk()->assertDontSee('Padma Guest House</a>', false);
        $this->get(route('admin.pms.show', $hotel))->assertNotFound();
        $this->get(route('admin.pms.index', ['state' => 'deleted']))->assertOk()->assertSee('Padma Guest House')->assertSee('Put back');

        $this->post(route('admin.pms.restore', $hotel->id))->assertRedirect(route('admin.pms.show', $hotel));
        $this->assertSame(PmsHotel::CLOSED, $hotel->fresh()->state);
    }

    public function test_menus_roles_and_staff_of_a_hotel_are_controlled(): void
    {
        $hotel = $this->open();
        $url   = fn (string $name, array $more = []) => route("admin.pms.control.{$name}", [$hotel, ...$more]);
        $this->answers['GET hotels/{code}/access'] = [200, ['success' => true, 'data' => [
            'permissions' => [['key' => 'dashboard.view', 'module' => 'core', 'label' => 'See the dashboard']],
            'roles' => [
                ['key' => 'HOTEL_OWNER', 'name' => 'Hotel Owner', 'permissions' => ['dashboard.view'], 'builtin' => true, 'staff' => 1, 'changed' => false],
                ['key' => 'MANAGER', 'name' => 'Manager', 'permissions' => ['dashboard.view'], 'builtin' => true, 'staff' => 0, 'changed' => true]],
            'users' => [['id' => 5, 'name' => 'Rahima Begum', 'email' => 'rahima@example.com', 'phone' => null, 'role' => 'HOTEL_OWNER', 'is_active' => true, 'last_seen_at' => null]],
        ]]];

        $this->get($url('show'))->assertOk()->assertSee('Save menus');
        $this->get($url('show', ['tab' => 'roles']))->assertOk()->assertSee('See the dashboard')->assertSee('Back to the standard permissions');
        $this->get($url('show', ['tab' => 'staff']))->assertOk()->assertSee('rahima@example.com')->assertSee('Ban user');

        $this->put($url('menus'), ['modules' => ['core'], 'menus' => ['desk']])->assertSessionHas('success');
        $this->assertSame(['core'], $hotel->fresh()->modules);
        $this->assertContains('guests', $hotel->fresh()->menus_off);

        $this->put($url('roles.save'), ['key' => 'MANAGER', 'permissions' => ['dashboard.view']])->assertSessionHas('success');
        Http::assertSent(fn (Sent $r) => $r->method() === 'PUT' && $r['key'] === 'MANAGER' && $r['permissions'] === ['dashboard.view']);
        $this->delete($url('roles.destroy', ['MANAGER']))->assertSessionHas('success');

        $person = ['name' => 'Nadia', 'email' => 'nadia@example.com', 'role' => 'MANAGER'];
        $this->post($url('staff.store'), $person)->assertSessionHasErrorsIn('staff', 'password');
        $this->post($url('staff.store'), $person + ['password' => 'Secret-Pass-9'])->assertSessionHas('success');
        $this->patch($url('staff.update', [5]), $person + ['password' => ''])->assertSessionHas('success');
        Http::assertSent(fn (Sent $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), '/users/5') && ! isset($r['password']) && $r['name'] === 'Nadia');
        $this->patch($url('staff.update', [5]), $person + ['password' => 'Other-Pass-9'])->assertSessionHas('success');
        $this->patch($url('staff.update', [5]), ['is_active' => 0])->assertSessionHas('success');
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), '/users/5') && $r->data() === ['is_active' => false]);
        $this->assertStringNotContainsString('-Pass-9', ActivityLog::all()->toJson());

        $this->actingAs($this->user('admin'))->get($url('show'))->assertNotFound();
        $this->patch($url('staff.update', [5]), ['is_active' => 1])->assertNotFound();
    }
}

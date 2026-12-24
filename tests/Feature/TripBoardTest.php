<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\SmsMessage;
use App\Models\StaffMember;
use App\Models\StaffRole;
use App\Models\TripBooking;
use App\Models\TripOrganizer;
use App\Models\TripPayment;
use App\Models\TripPayout;
use App\Models\TripPost;
use App\Models\TripReview;
use App\Models\TripSlide;
use App\Models\User;
use App\Notifications\TripBoardUpdate;
use App\Services\Payment\SSLCommerzPaymentService;
use App\Services\Sms\SmsGateway;
use App\Services\System\MailSettings;
use App\Services\Trips\TripBookingService;
use App\Services\Trips\TripGuides;
use App\Services\Trips\TripPaymentService;
use App\Services\Trips\TripPricing;
use App\Services\Trips\TripWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TripBoardTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function member(string $role = 'customer'): User
    {
        $this->n++;

        return User::create(['name' => "Member {$this->n}", 'email' => "m{$this->n}@trip.test", 'phone' => '0171100000' . $this->n, 'password' => 'Secret123!', 'role' => $role, 'status' => 'active', 'email_verified_at' => now()]);
    }

    private function trip(?User $owner = null, array $with = []): TripPost
    {
        $owner ??= $this->member();
        TripOrganizer::for($owner);

        return TripPost::create($with + [
            'user_id' => $owner->id, 'type' => 'houseboat', 'title' => 'Sajek two nights ' . ++$this->n, 'from_place' => 'Dhaka', 'destination' => 'Sajek', 'departs_at' => now()->addDays(5),
            'description' => 'Two nights in Sajek with bus and food.', 'contact_phone' => '01799999999', 'seats_total' => 10, 'price_per_seat' => 1000, 'status' => 'approved', 'approved_at' => now(),
        ])->refresh();
    }

    private function form(array $with = []): array
    {
        return $with + [
            'type' => 'houseboat', 'title' => 'Bandarban weekend', 'from_place' => 'Dhaka', 'destination' => 'Bandarban', 'departs_at' => now(site_tz())->addDays(4)->format('Y-m-d\TH:i'),
            'description' => 'A weekend in the hills with guide and jeep.', 'contact_phone' => '01711111111', 'seats_total' => 12, 'price_per_seat' => 3500, 'discount_percent' => 10, 'inclusions' => 'Jeep, Guide',
        ];
    }

    private function book(TripPost $trip, User $user, int $seats = 2, string $method = TripBooking::ONLINE): TripBooking
    {
        return app(TripBookingService::class)->book($trip, $user, ['seats' => $seats, 'passenger_name' => $user->name, 'passenger_phone' => $user->phone, 'note' => null, 'payment_method' => $method]);
    }

    private function pay(TripBooking $booking, ?float $amount = null): TripPayment
    {
        $service = app(TripPaymentService::class);
        $payment = $service->forBooking($booking->refresh(), 'sslcommerz');
        $service->settle($payment, 'TX' . $payment->id, $amount ?? $payment->amount);

        return $payment->refresh();
    }

    public function test_posting_needs_an_account_and_waits_for_approval(): void
    {
        $this->get('/trip-board/post')->assertRedirect(route('signin'));
        $this->get('/trip-board')->assertOk();

        $member = $this->member();
        $this->actingAs($member)->post('/trip-board/post', $this->form())->assertRedirect(route('trip-board.mine'))->assertSessionHasNoErrors();
        $trip = TripPost::firstOrFail();
        $this->assertSame('pending', $trip->status);
        $this->assertSame(['Jeep', 'Guide'], $trip->inclusions);

        auth()->logout();
        $this->get('/trip-board')->assertDontSee('Bandarban weekend');
        $this->get("/trip-board/{$trip->slug}")->assertNotFound();

        $this->actingAs($this->member('admin'))->post("/admin/trip-board/{$trip->id}/approve")->assertSessionHas('success');
        auth()->logout();
        $this->get('/trip-board')->assertSee('Bandarban weekend')->assertDontSee('01711111111');
    }

    public function test_departure_is_local_time_and_files_are_stored_and_replaced(): void
    {
        Storage::fake('public');
        $member = $this->member();
        $local  = now(site_tz())->addDays(4)->setTime(22, 30);
        $this->actingAs($member)->post('/trip-board/post', $this->form([
            'departs_at' => $local->format('Y-m-d\TH:i'), 'banner' => UploadedFile::fake()->image('b.jpg', 800, 300), 'images' => [UploadedFile::fake()->image('1.png'), UploadedFile::fake()->image('2.jpg')],
            'voices' => [$this->wav()],
        ]))->assertSessionHasNoErrors();

        $trip = TripPost::with('media')->firstOrFail();
        $this->assertSame($local->format('Y-m-d H:i'), $trip->departs_at->timezone(site_tz())->format('Y-m-d H:i'));
        $this->assertCount(2, $trip->media->where('kind', 'image'));
        $this->assertStringEndsWith('.wav', $trip->media->firstWhere('kind', 'voice')->path);
        $old = $trip->media->firstWhere('kind', 'image');
        Storage::disk('public')->assertExists(substr($old->path, 9));

        $this->post("/trip-board/post/{$trip->id}", $this->form(['remove_media' => [$old->id]]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(substr($old->path, 9));
        $this->assertSame(1, $trip->media()->where('kind', 'image')->count());

        // A real file, so its content is looked at and not only its name.
        $script = tempnam(sys_get_temp_dir(), 'trip');
        file_put_contents($script, '<?php echo 1;');
        $this->post('/trip-board/post', $this->form(['voices' => [new UploadedFile($script, 'v.mp3', 'audio/mpeg', null, true)]]))->assertSessionHasErrors('voices.0');
        @unlink($script);
    }

    public function test_commission_follows_trip_then_organizer_then_default_and_discounts_are_split_fairly(): void
    {
        $trip = $this->trip(null, ['discount_percent' => 10]);
        $q = TripPricing::quote($trip, 2);
        $this->assertSame([1800.0, 180.0, 1620.0], [$q['total_amount'], $q['commission_amount'], $q['organizer_amount']]);

        $trip->organizer->update(['commission_rate' => 5]);
        $this->assertSame(90.0, TripPricing::quote($trip->fresh(), 2)['commission_amount']);
        $trip->update(['commission_rate' => 20]);
        $this->assertSame(360.0, TripPricing::quote($trip->fresh(), 2)['commission_amount']);

        // Our own discount comes out of our commission and never out of the organizer's money.
        $trip->update(['platform_discount_percent' => 5]);
        $q = TripPricing::quote($trip->fresh(), 2);
        $this->assertSame([1710.0, 270.0, 1440.0], [$q['total_amount'], $q['commission_amount'], $q['organizer_amount']]);
        $trip->update(['platform_discount_percent' => 90]);
        $q = TripPricing::quote($trip->fresh(), 2);
        $this->assertSame([1440.0, 0.0, 1440.0], [$q['total_amount'], $q['commission_amount'], $q['organizer_amount']]);
    }

    public function test_seats_cannot_be_oversold_and_a_full_trip_leaves_the_board(): void
    {
        $trip = $this->trip(null, ['seats_total' => 3]);
        $this->pay($this->book($trip, $this->member(), 2));
        $buyer = $this->member();
        $this->actingAs($buyer)->post("/trip-board/{$trip->slug}/book", ['seats' => 2, 'passenger_name' => 'Late', 'passenger_phone' => '01700000000', 'pay' => 'sslcommerz'])->assertSessionHas('error');
        $this->assertSame(1, TripPost::open()->count());

        $last = $this->book($trip, $buyer, 1);
        $this->assertSame(0, TripPost::open()->count());
        $this->get('/trip-board')->assertDontSee($trip->title);

        app(TripBookingService::class)->cancel($last, 'changed', true);
        $this->assertSame(1, TripPost::open()->count());
        $this->assertSame(2, $trip->refresh()->seats_booked);
    }

    public function test_unpaid_seats_are_released_and_late_money_is_never_lost(): void
    {
        $trip = $this->trip(null, ['seats_total' => 2]);
        $booking = $this->book($trip, $this->member(), 2);
        $service = app(TripPaymentService::class);
        $first   = $service->forBooking($booking, 'sslcommerz');
        $second  = $service->forBooking($booking, 'sslcommerz');

        $this->travel(21)->minutes();
        $this->artisan('trips:process')->assertSuccessful();
        $this->assertSame('expired', $booking->refresh()->status);
        $this->assertSame(0, $trip->refresh()->seats_booked);

        // Paid a moment too late, seats still free: the booking comes back. A second payment is refunded.
        $service->settle($first, 'A', $first->amount);
        $service->settle($first, 'A', $first->amount);
        $this->assertSame(['confirmed', 'paid'], [$booking->refresh()->status, $booking->payment_status]);
        $this->assertSame(2, $trip->refresh()->seats_booked);
        $service->settle($second, 'B', $second->amount);
        $this->assertSame('refund_due', $second->refresh()->status);

        // Someone else took the seats first.
        $trip2 = $this->trip(null, ['seats_total' => 1]);
        $slow  = $this->book($trip2, $this->member(), 1);
        $late  = $service->forBooking($slow, 'sslcommerz');
        $this->travel(21)->minutes();
        $this->pay($this->book($trip2, $this->member(), 1));
        $service->settle($late, 'C', $late->amount);
        $this->assertSame('refund_due', $late->refresh()->status);
        $this->assertSame(1, $trip2->refresh()->seats_booked);
    }

    public function test_a_wrong_amount_is_not_accepted(): void
    {
        $booking = $this->book($this->trip(), $this->member());
        $this->assertSame('review', $this->pay($booking, 1.0)->status);
        $this->assertSame('awaiting_payment', $booking->refresh()->status);
    }

    public function test_sslcommerz_return_is_checked_with_the_gateway(): void
    {
        config(['services.sslcommerz.store_id' => 'realstore', 'services.sslcommerz.store_password' => 'realpass']);
        $this->app->forgetInstance(SSLCommerzPaymentService::class);
        $booking = $this->book($this->trip(), $this->member());
        $payment = app(TripPaymentService::class)->forBooking($booking, 'sslcommerz');

        Http::fake(['*' => Http::response(['status' => 'INVALID_TRANSACTION'])]);
        $this->post('/trip-board/pay/ssl/success', ['val_id' => 'fake', 'tran_id' => $payment->reference . '_X', 'status' => 'VALID', 'amount' => $payment->amount])->assertRedirect();
        $this->assertSame('awaiting_payment', $booking->refresh()->status);

        $this->app->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
        Http::fake(['*' => Http::response(['status' => 'VALID', 'tran_id' => $payment->reference . '_X', 'amount' => (string) $payment->amount, 'currency_type' => 'BDT', 'bank_tran_id' => 'BANK1'])]);
        $to = $this->post('/trip-board/pay/ssl/success', ['val_id' => 'v1', 'tran_id' => $payment->reference . '_X'])->assertRedirect()->headers->get('Location');
        $this->assertSame('confirmed', $booking->refresh()->status);
        $this->get($to)->assertOk()->assertSee($payment->reference);
        $this->get(strtok($to, '?'))->assertForbidden();
    }

    public function test_pay_the_organizer_flow_and_commission_debt(): void
    {
        $owner = $this->member();
        $trip  = $this->trip($owner, ['price_per_seat' => 20000]);
        $guest = $this->member();
        $b     = $this->book($trip, $guest, 2, TripBooking::PAY_ORGANIZER);

        $this->actingAs($guest)->get("/trip-board/booking/{$b->reference}")->assertOk()->assertDontSee('01799999999');
        $this->actingAs($guest)->post("/trip-board/booking/{$b->reference}/accept")->assertNotFound();
        $this->actingAs($owner)->post("/trip-board/booking/{$b->reference}/accept")->assertSessionHas('success');
        $this->actingAs($guest)->get("/trip-board/booking/{$b->reference}")->assertSee('01799999999');
        $this->assertSame(0.0, TripWallet::of($owner->id)['owes']);

        $this->travel(6)->days();
        $this->artisan('trips:process');
        $this->assertSame('completed', $b->refresh()->status);
        $this->assertSame(4000.0, TripWallet::of($owner->id)['owes']);
        $this->actingAs($owner)->get('/trip-board/post')->assertRedirect()->assertSessionHas('error');

        $service = app(TripPaymentService::class);
        $pay = $service->forCommission($owner, 'sslcommerz');
        $service->settle($pay, 'COM', 4000.0);
        $this->assertSame(0.0, TripWallet::of($owner->id)['owes']);
        $this->get('/trip-board/post')->assertOk();
    }

    public function test_money_can_be_withdrawn_once_and_only_after_departure(): void
    {
        $owner = $this->member();
        $trip  = $this->trip($owner);
        $this->pay($this->book($trip, $this->member(), 2));
        $ask = ['amount' => 1800, 'method' => 'bkash', 'account_details' => '01711111111'];

        $this->actingAs($owner)->post('/trip-board/wallet/withdraw', $ask)->assertSessionHas('error');
        $this->travel(6)->days();
        $this->post('/trip-board/wallet/withdraw', $ask)->assertSessionHas('success');
        $this->post('/trip-board/wallet/withdraw', $ask)->assertSessionHas('error');

        $payout = TripPayout::sole();
        $admin  = $this->member('admin');
        $this->actingAs($admin)->post("/admin/trip-board/payouts/{$payout->id}", ['status' => 'paid'])->assertSessionHasErrors('reference_number');
        $this->post("/admin/trip-board/payouts/{$payout->id}", ['status' => 'paid', 'reference_number' => 'BKX12345'])->assertSessionHas('success');
        $this->post("/admin/trip-board/payouts/{$payout->id}", ['status' => 'rejected', 'note' => 'again'])->assertSessionHas('error');
        $this->assertSame(0.0, TripWallet::of($owner->id)['available']);
    }

    public function test_cancelling_a_trip_queues_refunds_and_admin_records_them(): void
    {
        $owner = $this->member();
        $trip  = $this->trip($owner);
        $b     = $this->book($trip, $this->member(), 2);
        $p     = $this->pay($b);
        $this->actingAs($owner)->post("/trip-board/post/{$trip->id}/cancel", ['reason' => 'Bad weather'])->assertSessionHas('success');
        $this->assertSame(['cancelled', 'refund_due'], [$b->refresh()->status, $b->payment_status]);
        $this->assertSame('refund_due', $p->refresh()->status);

        $this->actingAs($this->member('admin'))->post("/admin/trip-board/payments/{$p->id}/refunded", ['refund_reference' => 'RF-1234'])->assertSessionHas('success');
        $this->assertSame(['refunded', 'refunded'], [$p->refresh()->status, $b->refresh()->payment_status]);
    }

    public function test_paid_seats_cannot_be_cancelled_too_late(): void
    {
        $guest = $this->member();
        $b = $this->book($this->trip(null, ['departs_at' => now()->addHours(10)]), $guest);
        $this->pay($b);
        $this->actingAs($guest)->post("/trip-board/booking/{$b->reference}/cancel")->assertSessionHas('error');
        $this->assertSame('confirmed', $b->refresh()->status);
    }

    public function test_board_order_is_pin_then_boost_then_newest(): void
    {
        $old    = $this->trip(null, ['approved_at' => now()->subDays(3)]);
        $new    = $this->trip();
        $boost  = $this->trip(null, ['approved_at' => now()->subDays(2)]);
        $pinned = $this->trip(null, ['approved_at' => now()->subDays(5), 'admin_priority' => 5]);

        $service = app(TripPaymentService::class);
        $payment = $service->forBoost($boost, 3, 'sslcommerz');
        $this->assertSame(300.0, $payment->amount);
        $this->assertFalse($boost->refresh()->isBoosted());
        $service->settle($payment, 'BST', 300.0);
        $this->assertTrue($boost->refresh()->isBoosted());

        $this->assertSame([$pinned->id, $boost->id, $new->id, $old->id], TripPost::open()->boardOrder()->pluck('id')->all());
        $this->travel(4)->days();
        $this->assertSame([$pinned->id, $new->id, $boost->id, $old->id], TripPost::open()->boardOrder()->pluck('id')->all());
    }

    public function test_members_cannot_touch_each_others_trips_or_the_admin_side(): void
    {
        $trip = $this->trip();
        $this->actingAs($this->member());
        $this->get("/trip-board/post/{$trip->id}/edit")->assertNotFound();
        $this->post("/trip-board/post/{$trip->id}/seats", ['seats_total' => 1])->assertNotFound();
        $this->post("/trip-board/post/{$trip->id}/cancel", ['reason' => 'ha ha'])->assertNotFound();
        $this->get("/trip-board/post/{$trip->id}/passengers.csv")->assertNotFound();
        $this->get('/admin/trip-board')->assertNotFound();
        $b = $this->book($trip, $this->member());
        $this->get("/trip-board/booking/{$b->reference}")->assertNotFound();
    }

    public function test_booked_route_is_locked_and_admin_hide_wins(): void
    {
        $owner = $this->member();
        $trip  = $this->trip($owner);
        $this->book($trip, $this->member());
        $this->actingAs($owner)->post("/trip-board/post/{$trip->id}", $this->form())->assertSessionHasErrors('departs_at');
        $this->post("/trip-board/post/{$trip->id}/seats", ['seats_total' => 1])->assertSessionHas('error');

        $this->actingAs($this->member('admin'))->post("/admin/trip-board/{$trip->id}/visibility");
        $this->actingAs($owner)->post("/trip-board/post/{$trip->id}/visibility")->assertSessionHas('error');
        $this->assertSame('hidden', $trip->refresh()->status);
    }

    public function test_only_a_traveller_can_review_and_reports_reach_the_admin(): void
    {
        $trip  = $this->trip();
        $guest = $this->member();
        $b     = $this->book($trip, $guest);
        $this->pay($b);
        $this->actingAs($guest)->post("/trip-board/{$trip->slug}/report", ['reason' => 'wrong', 'details' => 'Date is wrong'])->assertSessionHas('success');
        $this->post("/trip-board/booking/{$b->reference}/review", ['rating' => 5])->assertSessionHas('error');

        $this->travel(6)->days();
        $this->artisan('trips:process');
        $this->post("/trip-board/booking/{$b->reference}/review", ['rating' => 4, 'comment' => 'Good bus'])->assertSessionHas('success');
        $this->post("/trip-board/booking/{$b->reference}/review", ['rating' => 5, 'comment' => 'Great bus'])->assertSessionHas('success');
        $this->assertSame(1, TripReview::count());
        $this->get("/trip-board/organizer/{$trip->user_id}")->assertOk()->assertSee('Great bus');
        $this->actingAs($this->member('admin'))->get('/admin/trip-board/feedback')->assertSee('Date is wrong')->assertSee('Great bus');
    }

    public function test_every_page_renders_with_data(): void
    {
        $owner = $this->member();
        $trip  = $this->trip($owner, ['video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'inclusions' => ['Food'], 'returns_at' => now()->addDays(7)]);
        $guest = $this->member();
        $b     = $this->book($trip, $guest);
        $this->pay($b);

        foreach (['trips', 'passengers', 'bookings', 'wallet', 'profile'] as $tab) {
            $this->actingAs($owner)->get("/trip-board/my?tab={$tab}")->assertOk();
            $this->actingAs($guest)->get("/trip-board/my?tab={$tab}")->assertOk();
        }
        $this->actingAs($owner)->get("/trip-board/post?copy={$trip->id}")->assertOk()->assertSee($trip->title);
        $this->get("/trip-board/post/{$trip->id}/edit")->assertOk()->assertHeader('Permissions-Policy', 'camera=(), microphone=(self), geolocation=(self)');
        $this->get("/trip-board/{$trip->slug}")->assertOk()->assertSee('youtube-nocookie');
        $this->assertStringContainsString($b->reference, $this->get("/trip-board/post/{$trip->id}/passengers.csv")->streamedContent());
        foreach (['q=Sajek&seats=2&type=houseboat&sort=price_low', 'date=2020-01-01', 'q[]=x&seats[]=1&sort=zzz'] as $query) {
            $this->get("/trip-board?{$query}")->assertOk();
        }

        $this->actingAs($this->member('admin'));
        foreach (['', '/trips', '/' . $trip->id, '/' . $trip->id . '/edit', '/bookings', '/payments', '/payments?purpose=boost&status=paid', '/payouts', '/organizers', '/feedback', '/settings', '/trips?tab=open', '/trips?tab=sold_out', '/trips?tab[]=x', '/trips?tab=all&search=Sajek'] as $path) {
            $this->get('/admin/trip-board' . $path)->assertOk();
        }
    }

    public function test_admin_can_edit_any_trip_and_passengers_hear_about_a_new_time(): void
    {
        Notification::fake();
        $trip  = $this->trip();
        $guest = $this->member();
        $this->book($trip, $guest);
        $admin = $this->member('admin');

        $this->actingAs($admin)->post("/admin/trip-board/{$trip->id}/edit", $this->form(['title' => 'Corrected title', 'seats_total' => 1]))->assertSessionHasErrors('seats_total');
        Notification::assertNothingSentTo($guest);
        $this->post("/admin/trip-board/{$trip->id}/edit", $this->form(['title' => 'Corrected title']))->assertSessionHasNoErrors()->assertRedirect(route('admin.trips.show', $trip->id));

        $trip->refresh();
        $this->assertSame(['Corrected title', 'Bandarban', 'approved', 2], [$trip->title, $trip->destination, $trip->status, $trip->seats_booked]);
        Notification::assertSentTo($guest, TripBoardUpdate::class);

        $this->actingAs($this->member())->get("/admin/trip-board/{$trip->id}/edit")->assertNotFound();
        $done = $this->trip(null, ['status' => 'cancelled']);
        $this->actingAs($admin)->post("/admin/trip-board/{$done->id}/edit", $this->form())->assertSessionHas('error');
    }

    public function test_admin_dashboard_adds_up_and_bulk_actions_skip_what_does_not_fit(): void
    {
        $this->pay($this->book($this->trip(), $this->member(), 2));
        $a = $this->trip(null, ['status' => 'pending', 'approved_at' => null]);
        $b = $this->trip(null, ['status' => 'cancelled']);

        $page = $this->actingAs($this->member('admin'))->get('/admin/trip-board')->assertOk()->assertSee($a->title);
        $days = $page->viewData('days');
        $this->assertCount(30, $days);
        $this->assertSame([2000.0, 200.0, 2], [end($days)['sales'], end($days)['commission'], end($days)['seats']]);

        $this->post('/admin/trip-board/trips/bulk', ['do' => 'approve', 'ids' => [$a->id, $b->id, 99999]])->assertSessionHas('success', '1 trip(s) changed. 2 skipped: not in the right state for this.');
        $this->assertSame(['approved', 'cancelled'], [$a->refresh()->status, $b->refresh()->status]);
        $this->post('/admin/trip-board/trips/bulk', ['do' => 'hide', 'ids' => [$a->id]]);
        $this->assertSame('hidden', $a->refresh()->status);
    }

    public function test_admin_lists_remember_rows_per_page_and_exports_do_not_change_it(): void
    {
        $this->actingAs($this->member('admin'));
        foreach (range(1, 13) as $i) {
            $this->trip(null, ['title' => "Boat number {$i}."]);
        }

        $this->get('/admin/trip-board/trips')->assertSee('1–12 of 13')->assertDontSee('Boat number 1.');
        $this->get('/admin/trip-board/trips?page=2')->assertSee('13–13 of 13')->assertSee('Boat number 1.');
        // An export reads full pages as a table and leaves the view and the size as they were.
        $this->get('/admin/trip-board/trips?rows=1&per_page=200')->assertSee('id="tripList"', false)->assertSee('1–13 of 13');
        $this->get('/admin/trip-board/trips')->assertSee('fleet-card')->assertSee('1–12 of 13');

        $this->get('/admin/trip-board/trips?per_page=20')->assertSee('1–13 of 13');
        $this->get('/admin/trip-board/trips')->assertSee('1–13 of 13');
        $this->get('/admin/trip-board/trips?per_page=9999')->assertSee('1–13 of 13')->assertDontSee('9999 / page');
        $this->get('/admin/trip-board/payouts?search=nobody')->assertOk()->assertSee('No withdrawal requests');
        $this->get('/admin/trip-board/bookings?pay=organizer')->assertOk()->assertSee('No bookings');
    }

    public function test_admin_trip_page_filters_by_departure_and_remembers_the_view(): void
    {
        $soon = $this->trip(null, ['title' => 'Leaves this month', 'departs_at' => now(site_tz())->endOfMonth()->subHour()->utc()]);
        $this->trip(null, ['title' => 'Leaves next year', 'departs_at' => now()->addYear()->addMonth()]);
        $this->pay($this->book($soon->fresh(), $this->member(), 2));
        $this->actingAs($this->member('admin'));

        $page = $this->get('/admin/trip-board/trips')->assertOk()->assertSee('Leaves this month')->assertSee('Leaves next year')->assertSee('fleet-card')->assertSee('Organizer Share');
        $this->assertSame([2, 2000.0, 200.0, 1800.0, 2], [$page->viewData('counts')['all'], ...array_values(array_intersect_key($page->viewData('summary'), array_flip(['sales', 'commission', 'organizer', 'seats'])))]);

        $page = $this->get('/admin/trip-board/trips?period=this_month&view=table')->assertSee('Leaves this month')->assertDontSee('Leaves next year')->assertDontSee('fleet-card');
        $this->assertSame(1, $page->viewData('counts')['all']);
        $day = now()->addYear()->addMonth()->timezone(site_tz())->toDateString();
        $page = $this->get("/admin/trip-board/trips?from={$day}&to={$day}")->assertSee('Leaves next year')->assertDontSee('Leaves this month')->assertDontSee('fleet-card');
        $this->assertSame(0.0, $page->viewData('summary')['sales']);

        foreach (['/trips?period[]=x&search[]=y&view[]=z', '/trips?from=nonsense&to[]=x', '?period=last_month', '?period=this_year', '?from=2020-01-01', '/bookings?status=zzz', '/payments?search=TX&status[]=x', '/payouts?status=paid', '/organizers?show=blocked', '/feedback?reviews_page=1'] as $path) {
            $this->get('/admin/trip-board' . $path)->assertOk();
        }
    }

    public function test_staff_roles_limit_the_trip_board_menu_and_actions(): void
    {
        $trip = $this->trip(null, ['status' => 'pending', 'approved_at' => null]);
        $user = $this->member('admin');
        $role = StaffRole::create(['name' => 'Trip viewer', 'slug' => 'trip-viewer', 'permissions' => ['trips.view', 'trip-bookings.view']]);
        StaffMember::create(['user_id' => $user->id, 'staff_role_id' => $role->id, 'employee_code' => 'T-1', 'name' => $user->name, 'status' => 'active', 'joined_on' => now()->toDateString()]);

        $this->actingAs($user)->get('/admin/trip-board/trips')->assertOk()->assertSee('Seat Bookings')->assertDontSee('Organizer Payouts')->assertDontSee('Trip Settings')
            // No sales figures and no buttons that this role may not use; tabs are not repeated in the menu.
            ->assertDontSee('Our Income')->assertDontSee('id="tbaBulk"', false)->assertDontSee('Waiting Approval')->assertDontSee('Boosted Trips');
        $this->get('/admin/trip-board/bookings')->assertOk()->assertDontSee('Our Commission');
        $this->get('/admin/trip-board/payouts')->assertRedirect(route('admin.my.index'));
        $this->post("/admin/trip-board/{$trip->id}/approve")->assertRedirect(route('admin.my.index'));
        $this->post('/admin/trip-board/trips/bulk', ['do' => 'approve', 'ids' => [$trip->id]])->assertRedirect(route('admin.my.index'));
        $this->assertSame('pending', $trip->refresh()->status);
    }

    public function test_settings_change_the_rules_and_can_close_the_board(): void
    {
        $this->actingAs($this->member('admin'))->post('/admin/trip-board/settings', [
            'trips_commission' => 15, 'trips_order' => 'departure', 'trips_beam' => 'boosted', 'trips_hold_minutes' => 30, 'trips_free_cancel_hours' => 12,
            'trips_max_due' => 0, 'trips_min_payout' => 100, 'trips_boost_price' => 50, 'trips_boost_max_days' => 7,
        ])->assertSessionHasNoErrors();
        $this->assertSame(15.0, TripPricing::commissionRate($this->trip()));
        auth()->logout();
        $this->get('/trip-board')->assertNotFound();
        SiteSetting::set('trips_enabled', '1');
        $this->get('/trip-board')->assertOk();
    }

    public function test_demo_trips_are_marked_and_cannot_be_booked_or_boosted(): void
    {
        Storage::fake('public');
        $real = $this->trip();
        $this->artisan('trips:demo')->assertSuccessful();
        $this->artisan('trips:demo')->assertSuccessful();
        $this->assertSame(5, TripPost::where('is_demo', true)->count());
        $this->assertSame(5, TripSlide::count());

        $page = $this->get('/trip-board')->assertOk()->assertSee('Demo')->assertSee('id="tbSlides"', false)->assertSee('Lalakhal, Sylhet');
        $page->assertSeeInOrder([$real->title, 'Maheshkhali island by speedboat']);

        $demo = TripPost::where('is_demo', true)->firstOrFail();
        $this->assertGreaterThan(0, $demo->seatsLeft());
        Storage::disk('public')->assertExists(substr($demo->banner, 9));
        $this->get("/trip-board/{$demo->slug}")->assertOk()->assertSee('This is a demo trip')->assertSee('noindex')->assertSee('<fieldset disabled>', false)->assertSee('SSLCommerz')->assertDontSee("/trip-board/{$demo->slug}/book", false);
        $this->actingAs($this->member())->post("/trip-board/{$demo->slug}/book", ['seats' => 1, 'passenger_name' => 'A Person', 'passenger_phone' => '01711111111', 'pay' => 'pay_organizer']);
        $this->assertSame(0, TripBooking::count());
        $this->expectException(\App\Services\Trips\TripActionException::class);
        app(TripPaymentService::class)->forBoost($demo, 1, 'sslcommerz');
    }

    public function test_admin_edits_and_deletes_trips_but_not_booked_ones(): void
    {
        Storage::fake('public');
        $this->artisan('trips:demo');
        $demo = TripPost::where('is_demo', true)->firstOrFail();
        $this->actingAs($this->member('admin'));
        $this->get('/admin/trip-board/trips?tab=all')->assertOk()->assertSee('Demo');
        $this->post("/admin/trip-board/{$demo->id}/edit", $this->form(['type' => 'trawler', 'title' => 'Changed demo title', 'seats_total' => 30]))->assertSessionHasNoErrors();
        $this->assertSame('Changed demo title', $demo->refresh()->title);
        $this->assertTrue($demo->is_demo);

        $this->delete("/admin/trip-board/{$demo->id}")->assertRedirect()->assertSessionHas('success');
        $this->assertNull(TripPost::find($demo->id));
        Storage::disk('public')->assertMissing(substr($demo->banner, 9));

        $trip = $this->trip();
        $this->book($trip, $this->member());
        $this->delete("/admin/trip-board/{$trip->id}")->assertSessionHas('error');
        $this->assertNotNull(TripPost::find($trip->id));

        $this->actingAs($this->member())->delete("/admin/trip-board/{$trip->id}");
        $this->assertNotNull(TripPost::find($trip->id));
    }

    public function test_admin_manages_slides(): void
    {
        Storage::fake('public');
        $this->get('/trip-board')->assertOk()->assertDontSee('has-slides');
        $this->actingAs($this->member('admin'));
        $this->get('/admin/trip-board/slides')->assertOk()->assertSee('No slides');

        $this->post('/admin/trip-board/slides', ['title' => 'x'])->assertSessionHasErrors('image');
        $this->post('/admin/trip-board/slides', ['image' => UploadedFile::fake()->image('a.jpg', 1200, 600), 'link' => 'javascript:alert(1)'])->assertSessionHasErrors('link');
        $this->post('/admin/trip-board/slides', ['image' => UploadedFile::fake()->image('a.jpg', 1200, 600), 'link' => '//evil.test'])->assertSessionHasErrors('link');
        $this->post('/admin/trip-board/slides', ['image' => UploadedFile::fake()->image('a.jpg', 1200, 600), 'title' => 'Bhola', 'link' => '/trip-board?q=Bhola'])->assertSessionHasNoErrors();
        $slide = TripSlide::firstOrFail();
        $first = substr($slide->image, 9);
        Storage::disk('public')->assertExists($first);
        $this->get('/trip-board')->assertSee('Bhola')->assertSee('has-slides')->assertDontSee('id="tbSlides"', false);

        $this->put("/admin/trip-board/slides/{$slide->id}", ['image' => UploadedFile::fake()->image('b.png', 900, 500), 'title' => 'Hatiya', 'sort_order' => 4])->assertSessionHasNoErrors();
        $slide->refresh();
        $this->assertSame(['Hatiya', 4, false], [$slide->title, $slide->sort_order, $slide->is_active]);
        Storage::disk('public')->assertMissing($first);
        $this->get('/trip-board')->assertDontSee('Hatiya');

        $this->delete("/admin/trip-board/slides/{$slide->id}")->assertSessionHas('success');
        $this->assertSame(0, TripSlide::count());
        Storage::disk('public')->assertMissing(substr($slide->image, 9));
    }

    public function test_places_are_suggested_down_to_the_village_and_found_on_the_board(): void
    {
        $names = fn (string $q) => array_column($this->getJson('/api/geo/places?q=' . urlencode($q))->assertOk()->json('data'), 'value');
        $this->assertContains('Tahirpur, Sunamganj', $names('tahir'));
        $this->assertContains('Tahirpur, Sunamganj', $names('তাহিরপুর'));
        $this->assertContains('Gobindapur, Kalmakanda, Netrokona', $names('gobindopur netrokona'));
        $this->assertContains('Sreemangal', $names('Sreemongol'));
        $this->assertSame([], $names('a'));
        $this->assertSame([], $names('||\t.*'));
        $this->getJson('/api/geo/places?q[]=x')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/api/geo/places?q=%ff%fe%fd')->assertOk();

        // An empty box offers popular places, those with an open trip first.
        $popular = fn (string $side) => $this->getJson("/api/geo/places?popular={$side}")->assertOk()->json('data');
        $this->assertCount(8, $popular('to'));
        $this->assertSame('Sundarbans', $popular('to')[0]['value']);
        $this->assertCount(8, $popular('from'));
        $this->assertSame([], $popular('x'));
        $this->trip(null, ['destination' => 'Kuakata, Patuakhali']);
        $this->trip(null, ['destination' => 'Secret Island', 'status' => 'pending']);
        $names = array_column($popular('to'), 'value');
        $this->assertSame('Kuakata, Patuakhali', $names[0]);
        $this->assertNotContains('Kuakata', $names);
        $this->assertNotContains('Secret Island', $names);

        $village = $this->trip(null, ['destination' => 'Gobindapur, Kalmakanda, Netrokona']);
        $plain   = $this->trip(null, ['destination' => 'Tahirpur']);
        $this->get('/trip-board?q=' . urlencode('Kalmakanda, Netrokona'))->assertSee($village->title)->assertDontSee($plain->title);
        $this->get('/trip-board?q=' . urlencode('Tahirpur, Sunamganj'))->assertSee($plain->title)->assertDontSee($village->title);
        $this->get('/trip-board?q=' . urlencode('তাহিরপুর'))->assertSee($plain->title)->assertDontSee($village->title);
        $this->get('/trip-board?from=Dhaka')->assertSee($plain->title);
        $this->get('/trip-board?from=Khulna')->assertDontSee($plain->title);
    }

    public function test_a_trip_posted_by_an_admin_goes_live_at_once(): void
    {
        $this->actingAs($this->member('super_admin'))->post('/trip-board/post', $this->form())->assertSessionHasNoErrors();
        $this->assertSame('approved', TripPost::firstOrFail()->status);
        $this->get('/trip-board')->assertSee('Bandarban weekend');
    }

    private function wav(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('v.wav', "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x40\x1f\x00\x00\x80\x3e\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00");
    }

    public function test_a_trip_carries_up_to_five_voice_clips_in_the_order_given(): void
    {
        Storage::fake('public');
        $this->actingAs($this->member())->post('/trip-board/post', $this->form(['voices' => [$this->wav(), $this->wav(), $this->wav()]]))->assertSessionHasNoErrors();
        $trip  = TripPost::firstOrFail();
        $clips = fn () => $trip->media()->where('kind', 'voice')->get();
        $first = $clips();
        $this->assertCount(3, $first);

        // Three more do not fit; two do, after the ones already there. One can be taken out to make room.
        $this->post("/trip-board/post/{$trip->id}", $this->form(['voices' => [$this->wav(), $this->wav(), $this->wav()]]))->assertSessionHasErrors('voices');
        $this->post("/trip-board/post/{$trip->id}", $this->form(['voices' => [$this->wav(), $this->wav()]]))->assertSessionHasNoErrors();
        $this->assertSame($first->pluck('id')->all(), $clips()->take(3)->pluck('id')->all());
        $this->post("/trip-board/post/{$trip->id}", $this->form(['voices' => [$this->wav()], 'remove_media' => [$first[0]->id]]))->assertSessionHasNoErrors();
        $this->assertCount(5, $clips());
        Storage::disk('public')->assertMissing(substr($first[0]->path, 9));

        $trip->update(['status' => 'approved', 'approved_at' => now()]);
        $this->get('/trip-board')->assertSee('aria-label="Clip 5"', false)->assertDontSee('Clip 6');
        $this->get("/trip-board/{$trip->slug}")->assertSee('Clip 5');
        $this->get("/trip-board/organizer/{$trip->user_id}")->assertOk()->assertSee('Trip organizer');
    }

    public function test_ticket_is_shown_and_used_once_at_the_ghat(): void
    {
        $owner = $this->member();
        $trip  = $this->trip($owner, ['departs_at' => now()->addHours(5), 'meeting_point' => 'Sadarghat 5']);
        $buyer = $this->member();
        $b     = $this->book($trip, $buyer, 3);
        $url   = "/trip-board/post/{$trip->id}/check-in";

        // Before payment there is no code to show and nothing to check in.
        $this->get("/trip-board/ticket/{$b->ticket_code}")->assertOk()->assertSee('Not valid')->assertDontSee('id="tkQr"', false)->assertDontSee('01799999999');
        $this->actingAs($owner)->postJson($url, ['code' => $b->reference])->assertJson(['ok' => false]);

        $this->pay($b);
        auth()->logout();
        $this->get("/trip-board/ticket/{$b->ticket_code}")->assertSee('id="tkQr"', false)->assertSee('Sadarghat 5')->assertSee('noindex')->assertDontSee('Check in 3');
        $this->get('/trip-board/ticket/AAAAAAAAAAAAAA')->assertNotFound();
        $this->get($url)->assertRedirect();

        $this->actingAs($buyer)->get($url)->assertNotFound();
        $this->postJson($url, ['code' => $b->ticket_code])->assertNotFound();
        $this->get("/trip-board/booking/{$b->reference}")->assertSee($b->ticketUrl());

        $this->actingAs($owner)->get($url)->assertOk()->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self)');
        $this->get('/trip-board')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
        $this->get("/trip-board/ticket/{$b->ticket_code}")->assertSee('Check in 3');
        $this->postJson($url, ['code' => $b->ticketUrl()])->assertJson(['ok' => true, 'id' => $b->id]);
        $this->postJson($url, ['code' => $b->ticketUrl()])->assertJson(['ok' => false]);
        $this->assertSame($owner->id, (int) $b->refresh()->checked_in_by);

        // A passenger on board cannot take the money back; another trip's ticket is refused.
        SiteSetting::set('trips_free_cancel_hours', '0');
        $this->actingAs($buyer)->post("/trip-board/booking/{$b->reference}/cancel")->assertSessionHas('error');
        $this->assertSame('confirmed', $b->refresh()->status);
        $other = $this->trip($owner, ['departs_at' => now()->addHours(5)]);
        $this->actingAs($owner)->postJson("/trip-board/post/{$other->id}/check-in", ['code' => $b->reference])->assertJson(['ok' => false, 'message' => 'This ticket is for another trip.']);

        $this->post($url, ['code' => $b->ticket_code, 'undo' => 1])->assertSessionHas('success');
        $this->assertNull($b->refresh()->checked_in_at);
        $trip->update(['departs_at' => now()->addDays(4)]);
        $this->postJson($url, ['code' => $b->ticket_code])->assertJson(['ok' => false]);
    }

    public function test_travellers_and_organizer_are_reminded_once_by_day(): void
    {
        Notification::fake();
        $trip  = $this->trip(null, ['departs_at' => now(site_tz())->addDays(3)->setTime(7, 0)->utc()]);
        $b     = $this->book($trip, $this->member());
        $this->pay($b);
        $late  = $this->book($trip, $this->member(), 1);
        $run   = fn () => app(TripBookingService::class)->process()['reminded'];

        $this->assertSame(0, $run());
        $this->travelTo($trip->departs_at->copy()->subHours(23)); // 8 in the morning: too early
        $this->assertSame(0, $run());
        $this->travelTo($trip->departs_at->copy()->subHours(20));
        $late->update(['status' => 'confirmed', 'confirmed_at' => now()->subHour()]);
        $this->assertSame(1, $run());
        $this->assertSame(0, $run());
        $is = fn (string $subject) => fn (TripBoardUpdate $n) => $n->subject === $subject;
        Notification::assertSentToTimes($b->user, TripBoardUpdate::class, 2); // confirmed, reminder
        Notification::assertSentTo($b->user, TripBoardUpdate::class, $is('Your trip is coming up'));
        Notification::assertSentTo($trip->user, TripBoardUpdate::class, $is('Your trip leaves soon'));

        // A new time asks for a new reminder.
        $trip->refresh()->update(['departs_at' => $trip->departs_at->copy()->addDay()]);
        $this->assertNull($b->refresh()->reminded_at);
        $this->travelTo($trip->departs_at->copy()->subHours(20));
        $this->assertSame(2, $run());
    }

    public function test_text_messages_wait_for_a_gateway_and_tell_the_truth(): void
    {
        Http::preventStrayRequests();
        $first = $this->book($this->trip(), $this->member());
        $this->pay($first);
        $this->assertSame(0, SmsMessage::count()); // no gateway: nothing piles up

        SiteSetting::set('sms_api_key', 'SECRETKEY');
        $answer = ['response_code' => 1007, 'error_message' => 'Balance Insufficient SECRETKEY'];
        Http::fake(['bulksmsbd.net/*' => function () use (&$answer) { return Http::response($answer); }]);
        $trip = $this->trip();
        $this->pay($this->book($trip, $this->member()));
        $this->assertSame(2, SmsMessage::count());
        $text = SmsMessage::firstOrFail()->message;
        $this->assertStringContainsString('/trip-board/ticket/', $text);
        $this->assertLessThanOrEqual(160, strlen(str_replace(url('/'), 'https://primebooking.com.bd', $text)));
        $this->assertSame(1, preg_match('/^[\x20-\x7E]+$/', $text));

        // HTTP 200 with a refusal inside is not "sent".
        $this->assertSame(0, SmsMessage::deliverWaiting());
        $this->assertSame('queued', SmsMessage::first()->status);
        $this->assertStringNotContainsString('SECRETKEY', (string) SmsMessage::first()->answer);
        $answer = ['response_code' => 202, 'success_message' => 'SMS Submitted Successfully'];
        $this->assertSame(2, SmsMessage::deliverWaiting());
        $this->assertSame(0, SmsMessage::deliverWaiting());
        Http::assertSent(fn ($r) => str_starts_with((string) $r['number'], '8801') && $r['api_key'] === 'SECRETKEY');

        // Old news is dropped.
        SmsMessage::create(['phone' => '8801711111111', 'message' => 'x'])->forceFill(['created_at' => now()->subHours(3)])->save();
        $this->assertSame(0, SmsMessage::deliverWaiting());

        $admin = $this->member('admin');
        $this->actingAs($admin)->get('/admin/trip-board/settings')->assertOk()->assertSee('Last text messages');
        $this->postJson('/admin/settings/send-test-sms', ['test_phone' => '01711111111', 'test_msg' => 'Hi'])->assertOk()->assertJson(['success' => true]);
        $answer = ['response_code' => 1002];
        $this->postJson('/admin/settings/send-test-sms', ['test_phone' => '01711111111', 'test_msg' => 'Hi'])->assertStatus(422);
        $this->assertFalse(app(\App\Services\NotificationService::class)->sendSms('01711111111', 'Hi'));
    }

    public function test_every_sms_provider_answer_is_read_in_its_own_way(): void
    {
        SiteSetting::set('sms_api_key', 'K');
        foreach (['greenweb' => ['Ok: SMS Sent', 'Error: Invalid Token'], 'alphanet' => [['error' => 0], ['error' => 405]], 'sslcommerz_sms' => [['status' => 'SUCCESS'], ['status' => 'FAILED']]] as $provider => [$good, $bad]) {
            SiteSetting::set('sms_provider', $provider);
            SiteSetting::set('sms_api_url', 'http://bulksmsbd.net/api/smsapi'); // left over from the first provider
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake([SmsGateway::URLS[$provider] => Http::sequence()->push($good)->push($bad)]);
            $this->assertTrue(app(SmsGateway::class)->send('01711111111', 'Hi')['ok'], $provider);
            $this->assertFalse(app(SmsGateway::class)->send('+880 1711-111111', 'Hi')['ok'], $provider);
        }
        $this->assertNull(SmsGateway::number('123'));
        $this->assertSame('8801711111111', SmsGateway::number('01711-111111'));
        $this->assertSame('8801711111111', SmsGateway::number('+8801711111111'));
    }

    public function test_admin_sends_a_refund_through_sslcommerz(): void
    {
        $b = $this->book($this->trip(), $this->member());
        $p = $this->pay($b);
        app(TripBookingService::class)->cancel($b->refresh(), 'Test');
        $p->refresh()->update(['gateway_response' => ['bank_tran_id' => 'BANK1']]);

        $ssl = $this->mock(SSLCommerzPaymentService::class);
        $ssl->shouldReceive('isConfigured')->andReturn(true);
        $ssl->shouldReceive('refund')->twice()->with('BANK1', 2000.0, \Mockery::any(), 'RF' . $p->reference)->andReturn(
            ['ok' => false, 'state' => 'refused', 'reference' => null, 'message' => 'Refused.'], ['ok' => true, 'state' => 'success', 'reference' => 'REF123', 'message' => 'Sent.']
        );
        $this->actingAs($this->member('admin'))->get('/admin/trip-board/payments')->assertSee('Refund via SSLCommerz');
        $this->post("/admin/trip-board/payments/{$p->id}/refund")->assertSessionHas('error');
        $this->assertSame('refund_due', $p->refresh()->status);
        $this->post("/admin/trip-board/payments/{$p->id}/refund")->assertSessionHas('success');
        $this->assertSame(['refunded', 'REF123'], [$p->refresh()->status, $p->refund_reference]);
        $this->assertSame('refunded', $b->refresh()->payment_status);
        $this->post("/admin/trip-board/payments/{$p->id}/refund")->assertSessionHas('error');
    }

    public function test_the_mailbox_saved_in_admin_is_used(): void
    {
        $this->actingAs($this->member('admin'));
        $this->postJson('/admin/settings/send-test-mail', ['test_email' => 'a@trip.test'])->assertStatus(422);
        MailSettings::apply();
        $this->assertNotSame('smtp.hostinger.com', config('mail.mailers.smtp.host'));

        foreach (['mail_host' => 'smtp.hostinger.com', 'mail_port' => '465', 'mail_username' => 'booking@trip.test', 'mail_password' => 'p'] as $k => $v) {
            SiteSetting::set($k, $v);
        }
        $this->app->forgetInstance('mail.manager');
        app('mail.manager');
        $this->assertSame(['smtp', 'smtps', 'booking@trip.test'], [config('mail.default'), config('mail.mailers.smtp.scheme'), config('mail.from.address')]);
        $this->get('/admin/settings')->assertOk()->assertSee('id="tab-mail"', false);
    }

    public function test_search_engines_find_the_board_in_both_languages(): void
    {
        $trip  = $this->trip(null, ['title' => 'Sundorbon three days', 'destination' => 'Mongla']);
        $other = $this->trip(null, ['destination' => 'Kuakata']);
        $demo  = $this->trip(null, ['destination' => 'Sundarbans', 'is_demo' => true]);

        foreach (array_keys(TripGuides::all()) as $slug) {
            foreach (['en', 'bn'] as $lang) {
                $this->flushSession();
                $url = TripGuides::url($slug, $lang);
                $this->get($url)->assertOk()->assertSee('<html lang="' . $lang . '"', false)->assertSee(e(TripGuides::all()[$slug][$lang]['title']), false)
                    ->assertSee('rel="canonical" href="' . $url . '"', false)
                    ->assertSee('hreflang="bn" href="' . TripGuides::url($slug, 'bn') . '"', false)->assertSee('hreflang="en" href="' . TripGuides::url($slug, 'en') . '"', false);
            }
        }
        $this->get('/trip-board/to/sundarbans')->assertSee($trip->title)->assertDontSee($other->title);
        $this->get('/trip-board/to/nowhere')->assertNotFound();

        // Bangla stays for the next page, and the language menu leads out of the /bn/ address.
        $this->flushSession();
        $this->get('/bn/trip-board')->assertSee('rel="canonical" href="' . url('/bn/trip-board') . '"', false)->assertSee('ট্রিপ বোর্ড');
        $this->get('/trip-board')->assertSee('<html lang="bn"', false)->assertSee('rel="canonical" href="' . url('/trip-board') . '"', false);
        $this->from('/bn/trip-board/to/kuakata')->get('/lang/switch/en')->assertRedirect(url('/trip-board/to/kuakata'));
        $this->get('/trip-board/to/kuakata')->assertSee('<html lang="en"', false);

        $this->get("/trip-board/{$trip->slug}")->assertSee('TouristTrip')->assertSee('"priceCurrency":"BDT"', false);
        $this->get("/trip-board/{$demo->slug}")->assertDontSee('TouristTrip');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/bn/trip-board/to/sundarbans')->assertSee($trip->slug)->assertDontSee($demo->slug);
    }
}

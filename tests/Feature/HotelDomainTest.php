<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\User;
use App\Support\HotelDomain;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** A hotel on its own web address: its name everywhere, only its people, and links that work. */
class HotelDomainTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    private const AT = 'https://hotelpospbilash.com';

    private const SHARED = 'http://localhost';

    private function hotelWithDomain(bool $ready = true): Hotel
    {
        $hotel = $this->openHotel(['name' => 'Hotel Pospo Bilash', 'domain' => 'hotelpospbilash.com']);
        $this->owner($hotel)->update(['password' => 'secret-pass-1']);
        $hotel->forceFill(['domain_ready_at' => $ready ? now() : null])->save();

        return $hotel;
    }

    private function signIn(string $at, User $user)
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushSession();

        return $this->post($at.'/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
    }

    public function test_the_address_shows_the_hotel_and_only_lets_its_people_in(): void
    {
        $hotel = $this->hotelWithDomain();
        $other = $this->owner($this->openHotel());
        $other->update(['password' => 'secret-pass-1']);

        foreach ([self::AT, 'https://www.hotelpospbilash.com'] as $at) {
            $this->get($at.'/login')->assertOk()->assertSee('Hotel Pospo Bilash')->assertDontSee('Prime');
        }
        $this->get(self::SHARED.'/login')->assertOk()->assertDontSee('Hotel Pospo Bilash');

        $this->signIn(self::AT, $other)->assertSessionHasErrors(['email' => 'The email or password is wrong, or the account is off.']);
        $this->assertGuest();
        $this->postJson(self::AT.'/api/v1/auth/login', ['email' => $other->email, 'password' => 'secret-pass-1'])->assertStatus(422);

        $this->signIn(self::AT, $this->owner($hotel))->assertSessionHasNoErrors();
        foreach (['/', '/subscription', '/room-types', '/settings'] as $page) {
            $this->get(self::AT.$page)->assertOk()->assertSee('Hotel Pospo Bilash')->assertDontSee('Prime Booking')->assertDontSee('Prime PMS');
        }

        // A session or token of another hotel is worth nothing here, and shows nothing.
        $this->actingAs($other)->get(self::AT.'/reservations')->assertRedirect(self::AT.'/login');
        $this->assertGuest();
        $token = $other->createToken('t')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(self::AT.'/api/v1/reservations')->assertForbidden();

        // The shared address still works for everybody.
        $this->withoutToken()->signIn(self::SHARED, $this->owner($hotel))->assertSessionHasNoErrors();
        $this->get(self::SHARED.'/')->assertOk();
    }

    public function test_unknown_addresses_and_the_platform_api_are_refused(): void
    {
        $hotel = $this->hotelWithDomain();
        foreach (['/login', '/', '/.well-known/hotel-address'] as $page) {
            $this->get('https://somebody-else.com'.$page)->assertNotFound()->assertDontSee('Prime');
        }
        $this->get(self::AT.'/api/v1/platform/hotels')->assertNotFound();
        $this->get(self::AT.'/.well-known/hotel-address')->assertOk()->assertContent(HotelDomain::proof('hotelpospbilash.com'));

        $hotel->update(['archived_at' => now()]);
        $this->get(self::AT.'/login')->assertNotFound();
    }

    public function test_links_use_the_address_only_when_it_works(): void
    {
        $hotel = $this->hotelWithDomain(ready: false);
        $works = false;
        Http::fake(function ($request) use (&$works) {
            $this->assertSame(self::AT.'/.well-known/hotel-address', $request->url());

            return $works ? Http::response(HotelDomain::proof('hotelpospbilash.com')) : Http::response('Domain parking page');
        });

        $this->platform('GET', "/hotels/{$hotel->code}")->assertOk()->assertJsonPath('data.domain', 'hotelpospbilash.com')->assertJsonPath('data.domain_ready', false);
        $this->assertStringStartsWith(config('app.url'), $this->platform('POST', "/hotels/{$hotel->code}/owner-password-link")->json('password_link'));

        $works = true;
        $this->platform('GET', "/hotels/{$hotel->code}")->assertJsonPath('data.domain_ready', true);
        $link = $this->platform('POST', "/hotels/{$hotel->code}/owner-password-link")->json('password_link');
        $this->assertStringStartsWith(self::AT.'/reset-password/', $link);
        $this->get($link)->assertOk()->assertSee('Hotel Pospo Bilash');
        $this->get(self::SHARED.'/login'); // the next relative address belongs to the shared one again
        $support = $this->platform('POST', "/hotels/{$hotel->code}/support-login", ['actor' => 'Rana (Support)'])->json('url');
        $this->assertStringStartsWith(self::AT.'/support/', $support);
        $this->post($support)->assertRedirect(self::AT);
        $this->assertAuthenticatedAs($this->owner($hotel));

        // One bad hour changes nothing; a day without the address does.
        $works = false;
        $this->artisan('pms:check-domains')->assertSuccessful();
        $this->assertNotNull($hotel->refresh()->domain_ready_at);
        $this->travel(25)->hours();
        $this->artisan('pms:check-domains')->assertSuccessful();
        $this->assertNull($hotel->refresh()->domain_ready_at);
    }

    public function test_reset_mail_carries_the_hotels_name_and_never_the_visitors_host(): void
    {
        Notification::fake();
        $hotel = $this->hotelWithDomain();
        $owner = $this->owner($hotel);
        $other = $this->owner($this->openHotel());

        $this->post(self::AT.'/forgot-password', ['email' => $other->email])->assertSessionHas('success');
        Notification::assertNothingSent();

        $this->post(self::SHARED.'/forgot-password', ['email' => $owner->email])->assertSessionHas('success');
        Notification::assertSentTo($owner, ResetPassword::class, function (ResetPassword $n) use ($owner) {
            $mail = $n->toMail($owner);
            $html = (string) $mail->render();
            $this->assertSame('Hotel Pospo Bilash', $mail->from[1]);
            $this->assertStringContainsString(self::AT.'/reset-password/', $html);
            $this->assertStringNotContainsString('Prime', $html);

            return true;
        });
    }

    public function test_prime_booking_sets_changes_and_removes_the_address(): void
    {
        Http::fake(fn () => throw new ConnectionException('no such host'));
        $hotel = $this->hotelWithDomain();
        $second = $this->openHotel();

        $url = "/hotels/{$second->code}";
        $ours = parse_url(config('app.url'), PHP_URL_HOST);
        foreach (['hotelpospbilash.com', 'https://x.com', 'www.x.com', 'X.com', 'x', '10.0.0.1', 'x.com/a', 'x.com:80', 'x..com', '-x.com', $ours] as $bad) {
            $this->platform('PATCH', $url, ['domain' => $bad])->assertStatus(422)->assertJsonValidationErrors('domain');
        }
        config(['app.url' => 'https://pms.example.com', 'pms.prime_booking.url' => 'https://www.booking.example.com']);
        foreach (['pms.example.com', 'booking.example.com'] as $bad) {
            $this->platform('PATCH', $url, ['domain' => $bad])->assertStatus(422);
        }
        config(['app.url' => 'http://localhost']);

        // A new address must prove itself again; an update of something else leaves it alone.
        $this->platform('PATCH', "/hotels/{$hotel->code}", ['phone' => '017'])->assertJsonPath('data.domain_ready', true);
        $this->platform('PATCH', "/hotels/{$hotel->code}", ['domain' => 'new-name.com.bd'])->assertOk()->assertJsonPath('data.domain_ready', false);
        $this->platform('PATCH', "/hotels/{$hotel->code}", ['domain' => null])->assertOk()->assertJsonPath('data.domain', null);
        $this->platform('PATCH', $url, ['domain' => 'hotelpospbilash.com'])->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    public function test_one_hotel_cannot_reach_another(): void
    {
        [$a, $b] = [$this->openHotel(), $this->openHotel()];
        [$type, [$room]] = $this->rooms($b);
        $theirs = $this->book($this->owner($b), $type)->load('folio');
        [$mine] = $this->rooms($a);

        $this->actingAs($this->owner($a));
        foreach ([route('reservations.show', $theirs), route('guests.show', $theirs->guest_id), route('folio.invoice', $theirs->folio->id), route('housekeeping.room', $room), route('hrms.employees.edit', $this->owner($b)->id)] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post(route('reservations.cancel', $theirs), ['reason' => 'x'])->assertNotFound();
        $this->post(route('rooms.set-status', $room), ['status' => 'DIRTY'])->assertNotFound();
        $this->post(route('admin.user.toggle', $this->owner($b)->id))->assertNotFound();
        $this->post(route('reservations.store'), $this->bookingForm($type))->assertSessionHasErrors('room_type_id');
        $this->post(route('reservations.store'), $this->bookingForm($mine, ['room_id' => $room->id]))->assertSessionHasErrors('room_id');
        $this->get(route('reservations'))->assertDontSee($theirs->reservation_code);
        $this->get(route('search', ['q' => 'Rahim']))->assertDontSee($theirs->reservation_code);

        $token = $this->owner($a)->createToken('phone')->plainTextToken;
        \Auth::forgetGuards();
        $this->withToken($token)->getJson("/api/v1/reservations/{$theirs->id}")->assertNotFound();
        $this->withToken($token)->withHeader('X-Hotel-ID', (string) $b->id)->getJson('/api/v1/reservations')->assertOk()->assertDontSee($theirs->reservation_code);
    }

    public function test_roles_and_modules_are_enforced_on_the_server(): void
    {
        $small = $this->openHotel(['star_rating' => 1]);
        $this->assertSame(['core', 'housekeeping'], $small->modules);
        $this->actingAs($this->owner($small))->get(route('hrms.payroll'))->assertForbidden();
        $this->get('/')->assertDontSee(route('inventory.items'));

        $big = $this->openHotel(['star_rating' => 6]);
        $this->actingAs($this->owner($big))->get(route('hrms.payroll'))->assertOk();
        $cleaner = $this->staff($big, 'HOUSEKEEPER');
        foreach (['reservations', 'transactions', 'admin.users', 'settings.hotel', 'hrms.payroll', 'reports.booking'] as $page) {
            $this->actingAs($cleaner)->get(route($page))->assertForbidden();
        }
        $this->post(route('admin.user.store'), ['name' => 'x', 'email' => 'x@example.test', 'role' => 'HOTEL_OWNER', 'password' => 'secret-pass-1'])->assertForbidden();
    }

    public function test_a_role_can_be_made_changed_and_removed(): void
    {
        $hotel = $this->openHotel();
        $owner = $this->owner($hotel);
        $this->actingAs($owner)->post(route('admin.role.create'), ['name' => 'Restaurant'])->assertSessionHasNoErrors();
        $this->post(route('admin.role.permission.save'), ['role' => 'RESTAURANT', 'permissions' => ['dashboard.view', 'billing.view']])->assertSessionHasNoErrors();
        $waiter = $this->staff($hotel, 'RESTAURANT');
        $this->actingAs($waiter)->get(route('transactions'))->assertOk();
        $this->get(route('reservations'))->assertForbidden();
        $this->actingAs($owner)->delete(route('admin.role.destroy', 'RESTAURANT'))->assertSessionHasErrors();
        $this->post(route('admin.role.assign'), ['user_id' => $waiter->id, 'role' => 'HOUSEKEEPER'])->assertSessionHasNoErrors();
        $this->delete(route('admin.role.destroy', 'RESTAURANT'))->assertSessionHasNoErrors();
        $this->post(route('admin.role.permission.save'), ['role' => 'HOTEL_OWNER', 'permissions' => []])->assertSessionHasErrors('role');
    }

    public function test_a_manager_cannot_take_over_the_owner(): void
    {
        $hotel = $this->openHotel();
        $owner = $this->owner($hotel);
        $manager = $this->staff($hotel, 'MANAGER');
        $this->actingAs($manager)->post(route('admin.role.assign'), ['user_id' => $manager->id, 'role' => 'HOTEL_OWNER'])->assertSessionHasErrors('role');
        $this->post(route('admin.user.toggle', $owner->id))->assertForbidden();
        $this->put(route('hrms.employees.update', $owner->id), ['name' => 'x', 'email' => 'taken@example.test', 'role' => 'MANAGER'])->assertForbidden();
        $this->assertTrue($owner->refresh()->is_active);
        $this->actingAs($owner)->post(route('admin.user.toggle', $owner->id));
        $this->assertTrue($owner->refresh()->is_active);
    }

    public function test_sign_in_limits_and_switched_off_accounts(): void
    {
        $hotel = $this->openHotel();
        $user = $this->staff($hotel, 'MANAGER');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])->assertRedirect('/');
        $this->post('/logout')->assertRedirect('/login');
        $user->update(['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
        for ($i = 0; $i < 12; $i++) {
            $last = $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $last->assertStatus(429);
        $this->actingAs($user)->get('/')->assertRedirect('/login');
    }

    public function test_owner_sets_a_password_from_the_link(): void
    {
        $owner = $this->owner($this->openHotel());
        $token = Password::broker()->createToken($owner);
        $form = ['token' => $token, 'email' => $owner->email, 'password' => 'short', 'password_confirmation' => 'short'];
        $this->post('/reset-password', $form)->assertSessionHasErrors('password');
        $form = [...$form, 'password' => 'New-pass-2026', 'password_confirmation' => 'New-pass-2026'];
        $this->post('/reset-password', $form)->assertRedirect('/login');
        $this->post('/reset-password', $form)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $owner->email, 'password' => 'New-pass-2026'])->assertRedirect('/');
    }

    public function test_profile_needs_the_current_password_for_a_new_one(): void
    {
        $user = $this->staff($this->openHotel(), 'MANAGER');
        $form = ['name' => 'New name', 'email' => $user->email, 'password' => 'Other-pass-9', 'password_confirmation' => 'Other-pass-9'];
        $this->actingAs($user)->post(route('profile.update'), $form)->assertSessionHasErrors('current_password');
        $this->post(route('profile.update'), [...$form, 'current_password' => 'secret-pass-1'])->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('Other-pass-9', $user->refresh()->password));
    }

    public function test_ended_plan_locks_pages_but_not_the_plan_page(): void
    {
        $hotel = $this->openHotel();
        $hotel->update(['subscription_expires_at' => now()->subDay()]);
        $this->actingAs($this->owner($hotel))->get('/')->assertRedirect(route('subscription.show'));
        $this->get(route('subscription.show'))->assertOk();
        $this->artisan('pms:check-subscriptions')->assertSuccessful();
        $this->assertSame('EXPIRED', $hotel->refresh()->subscription_status);
    }

    public function test_guest_text_is_escaped_and_headers_are_set(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel);
        $booking = $this->book($this->owner($hotel), $type, ['guest_first_name' => '<script>alert(1)</script>']);
        $this->get(route('reservations.show', $booking))->assertDontSee('<script>alert(1)</script>', false)
            ->assertHeader('X-Frame-Options')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('activity'))->assertOk();
        $this->assertFalse(AuditLog::where('new_values', 'like', '%secret-pass%')->exists());
    }
}

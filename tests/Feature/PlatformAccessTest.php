<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\HotelRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** Prime Booking's super admin controls roles, permissions and staff of one hotel. */
class PlatformAccessTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    public function test_changed_permissions_work_at_once_and_only_in_that_hotel(): void
    {
        [$hotel, $other] = [$this->openHotel(), $this->openHotel()];
        [$desk, $otherDesk] = [$this->staff($hotel, 'RECEPTIONIST'), $this->staff($other, 'RECEPTIONIST')];
        $this->actingAs($desk)->get(route('reservations'))->assertOk();

        $this->platform('PUT', "/hotels/{$hotel->code}/roles", ['key' => 'RECEPTIONIST', 'permissions' => ['dashboard.view']])->assertOk();
        $this->actingAs($desk->fresh())->get(route('reservations'))->assertForbidden();
        $this->actingAs($otherDesk)->get(route('reservations'))->assertOk();
        $this->assertTrue(AuditLog::withoutGlobalScopes()->where('hotel_id', $hotel->id)->where('action', 'ROLE_SAVED_BY_PLATFORM')->exists());

        $this->platform('DELETE', "/hotels/{$hotel->code}/roles/RECEPTIONIST")->assertOk();
        $this->actingAs($desk->fresh())->get(route('reservations'))->assertOk();
    }

    public function test_roles_are_made_and_removed_and_the_owner_role_stays(): void
    {
        $hotel = $this->openHotel();
        $url = "/hotels/{$hotel->code}/roles";
        $this->platform('PUT', $url, ['name' => 'Night desk', 'permissions' => ['dashboard.view']])->assertOk()->assertJsonFragment(['key' => 'NIGHT_DESK']);
        $this->platform('PUT', $url, ['name' => 'Night desk', 'permissions' => []])->assertStatus(422);
        $this->platform('PUT', $url, ['key' => 'HOTEL_OWNER', 'permissions' => []])->assertStatus(422);
        $this->platform('PUT', $url, ['key' => 'NOBODY', 'permissions' => []])->assertNotFound();
        $this->platform('PUT', $url, ['key' => 'MANAGER', 'permissions' => ['everything']])->assertStatus(422);

        $person = $this->staff($hotel, 'NIGHT_DESK');
        $this->platform('DELETE', "$url/NIGHT_DESK")->assertStatus(422);
        $this->platform('PATCH', "/hotels/{$hotel->code}/users/{$person->id}", ['role' => 'MANAGER'])->assertOk();
        $this->platform('DELETE', "$url/NIGHT_DESK")->assertOk();
        $this->assertSame(0, HotelRole::withoutGlobalScopes()->count());
    }

    public function test_a_person_is_banned_and_allowed_but_the_last_owner_is_not(): void
    {
        [$hotel, $other] = [$this->openHotel(), $this->openHotel()];
        $desk = $this->staff($hotel, 'RECEPTIONIST');
        $desk->createToken('phone');
        $url = "/hotels/{$hotel->code}/users";

        $this->platform('PATCH', "$url/{$desk->id}", ['is_active' => false])->assertOk();
        $this->assertFalse($desk->refresh()->is_active);
        $this->assertSame(0, $desk->tokens()->count());
        $this->platform('POST', "$url/{$desk->id}/password-link")->assertStatus(422);
        $this->platform('PATCH', "$url/{$desk->id}", ['is_active' => true])->assertOk();
        $this->platform('POST', "$url/{$desk->id}/password-link")->assertOk()->assertJsonPath('email', $desk->email);

        $owner = $this->owner($hotel);
        $this->platform('PATCH', "$url/{$owner->id}", ['is_active' => false])->assertStatus(422);
        $this->platform('PATCH', "$url/{$owner->id}", ['role' => 'MANAGER'])->assertStatus(422);
        $this->platform('PATCH', "$url/{$this->owner($other)->id}", ['is_active' => false])->assertNotFound();
        $this->assertTrue($this->owner($other)->is_active);

        $data = $this->platform('GET', "/hotels/{$hotel->code}/access")->assertOk()->json('data');
        $this->assertCount(2, $data['users']);
        $this->assertCount(count(config('pms.permissions')), $data['permissions']);
        $this->getJson("/api/v1/platform/hotels/{$hotel->code}/access")->assertUnauthorized();
    }

    public function test_staff_are_added_and_changed_and_a_new_password_signs_them_out(): void
    {
        [$hotel, $other] = [$this->openHotel(), $this->openHotel()];
        $url = "/hotels/{$hotel->code}/users";
        $new = ['name' => 'Nadia', 'email' => 'nadia@example.test', 'role' => 'RECEPTIONIST', 'password' => 'First-Pass-2026'];
        $this->platform('POST', $url, $new)->assertOk();
        $this->platform('POST', "/hotels/{$other->code}/users", $new)->assertStatus(422);
        $this->platform('POST', $url, ['email' => 'b@example.test', 'password' => 'short'] + $new)->assertStatus(422);
        $this->platform('POST', $url, ['email' => 'c@example.test', 'role' => 'SUPERADMIN'] + $new)->assertStatus(422);

        $person = User::withoutGlobalScopes()->where('email', 'nadia@example.test')->firstOrFail();
        $this->assertSame($hotel->id, $person->hotel_id);
        $person->createToken('phone');
        $this->platform('PATCH', "$url/{$person->id}", ['name' => 'Nadia Islam', 'phone' => '01700000001'])->assertOk();
        $this->assertSame(1, $person->tokens()->count());
        $this->platform('PATCH', "$url/{$person->id}", ['password' => 'Second-Pass-2026'])->assertOk();
        $this->assertSame(0, $person->tokens()->count());
        $this->post(route('login'), ['email' => 'nadia@example.test', 'password' => 'First-Pass-2026'])->assertSessionHasErrors();
        $this->post(route('login'), ['email' => 'nadia@example.test', 'password' => 'Second-Pass-2026'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('Second-Pass', AuditLog::withoutGlobalScopes()->get()->toJson());
        $this->platform('PATCH', "$url/{$this->owner($hotel)->id}", ['email' => 'nadia@example.test'])->assertStatus(422);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\FeaturedDestination;
use App\Models\HeroSlide;
use App\Models\Payout;
use App\Models\User;
use App\Models\UserReward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Session 8 launch audit: vendors cannot settle their own payouts through the API,
 * a guest cannot read another user's reward balance, admin pages never invent
 * sample content, and the staff login slug survives config caching.
 */
class LaunchAuditSession8Test extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create([
            'name'     => ucfirst($role) . ' ' . $email,
            'email'    => $email,
            'password' => bcrypt('Secret-Pass-1'),
            'role'     => $role,
            'status'   => 'active',
        ]);
    }

    public function test_vendor_api_payout_request_is_never_settled_instantly(): void
    {
        $vendor = $this->user('vendor', 'owner@hotel.test');

        $response = $this->actingAs($vendor, 'sanctum')->postJson('/api/v1/accounts/vendor/payout-request', [
            'amount'         => 500,
            'payment_method' => 'bkash',
            'account_number' => '01700000000',
        ]);

        // No matured balance → refused; and whatever happens, nothing is ever marked "paid".
        $response->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame(0, Payout::where('vendor_id', $vendor->id)->where('status', 'paid')->count());
    }

    public function test_vendor_api_payout_request_cannot_target_another_vendor(): void
    {
        $vendor = $this->user('vendor', 'a@hotel.test');
        $other  = $this->user('vendor', 'b@hotel.test');

        $this->actingAs($vendor, 'sanctum')->postJson('/api/v1/accounts/vendor/payout-request', [
            'vendor_id'      => $other->id,
            'amount'         => 500,
            'payment_method' => 'bkash',
            'account_number' => '01700000000',
        ]);

        $this->assertSame(0, Payout::where('vendor_id', $other->id)->count());
    }

    public function test_guest_reward_estimate_ignores_user_id(): void
    {
        $rich = $this->user('customer', 'rich@guest.test');
        UserReward::create(['user_id' => $rich->id, 'points_balance' => 5000, 'total_earned_points' => 5000]);

        $response = $this->postJson('/api/v1/accounts/rewards/estimate', [
            'booking_amount' => 10000,
            'user_id'        => $rich->id,
        ]);

        $response->assertStatus(200);
        $this->assertSame(0, (int) $response->json('data.user_available_points'));
    }

    public function test_admin_reward_estimate_may_look_up_a_user(): void
    {
        $admin = $this->user('admin', 'staff@pb.test');
        $rich  = $this->user('customer', 'rich2@guest.test');
        UserReward::create(['user_id' => $rich->id, 'points_balance' => 5000, 'total_earned_points' => 5000]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/accounts/rewards/estimate', [
            'booking_amount' => 10000,
            'user_id'        => $rich->id,
        ]);

        $response->assertStatus(200);
        $this->assertSame(5000, (int) $response->json('data.user_available_points'));
    }

    public function test_admin_content_pages_do_not_invent_sample_content(): void
    {
        $admin = $this->user('super_admin', 'root@pb.test');

        $this->actingAs($admin)->get(route('admin.blog.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.content.hero'))->assertOk();
        $this->actingAs($admin)->get(route('admin.destinations.index'))->assertOk();

        $this->assertSame(0, BlogPost::count());
        $this->assertSame(0, HeroSlide::count());
        $this->assertSame(0, FeaturedDestination::count());
    }

    public function test_hero_slide_needs_a_real_picture(): void
    {
        $admin = $this->user('super_admin', 'root2@pb.test');

        $this->actingAs($admin)
            ->post(route('admin.content.hero.slides.store'), ['title' => 'No picture'])
            ->assertSessionHasErrors(['image_url', 'slide_file']);

        $this->assertSame(0, HeroSlide::count());
    }

    public function test_admin_login_slug_comes_from_config(): void
    {
        $this->assertSame('/' . config('app.admin_login_slug'), parse_url(route('admin.login'), PHP_URL_PATH));
    }
}

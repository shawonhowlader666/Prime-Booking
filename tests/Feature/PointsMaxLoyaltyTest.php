<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\RewardPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PointsMaxLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Only programmes an admin has added can be linked.
        RewardPartner::create(['name' => 'Biman Loyalty Club', 'code' => 'biman_loyalty_club', 'category' => 'airline', 'is_active' => true]);
        RewardPartner::create(['name' => 'bKash Rewards', 'code' => 'bkash_rewards', 'category' => 'mfs', 'is_active' => true]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function guest_can_link_and_retrieve_pointsmax_program()
    {
        $response = $this->postJson(route('pointsmax.link'), [
            'code'          => 'biman_loyalty_club',
            'membership_id' => 'BG-991203',
            'category'      => 'airline',
            'is_primary'    => true,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'program' => [
                'program'       => 'Biman Loyalty Club',
                'membership_id' => 'BG-991203',
                'is_primary'    => true,
            ]
        ]);

        // Check programs list endpoint
        $listResponse = $this->getJson(route('pointsmax.programs'));
        $listResponse->assertStatus(200);
        $listResponse->assertJsonStructure([
            'status',
            'programs' => [
                '*' => ['id', 'program', 'membership_id', 'is_primary']
            ]
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_link_and_unlink_program()
    {
        $user = User::factory()->make([
            'id' => 99999,
            'name' => 'Test Flyer',
            'email' => 'flyer@test.com',
            'pointsmax_programs' => [],
        ]);

        $this->actingAs($user);

        $linkResponse = $this->postJson(route('pointsmax.link'), [
            'code'          => 'bkash_rewards',
            'membership_id' => '01712345678',
            'category'      => 'mfs',
            'is_primary'    => true,
        ]);

        $linkResponse->assertStatus(200);
        $programId = $linkResponse->json('program.id');
        $this->assertNotEmpty($programId);

        // Unlink
        $unlinkResponse = $this->deleteJson(route('pointsmax.unlink', $programId));
        $unlinkResponse->assertStatus(200);
        $unlinkResponse->assertJson([
            'success' => true,
        ]);
    }
}

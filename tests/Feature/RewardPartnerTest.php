<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\RewardPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RewardPartnerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'a_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => 'admin', 'status' => 'active',
        ]);
    }

    public function test_guests_see_only_prime_until_an_admin_adds_partners(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('Prime Rewards Club', $html);
        foreach (['Biman Loyalty Club', 'Sky Star', 'NexusPay', 'Earn 400 Miles'] as $fake) {
            $this->assertStringNotContainsString($fake, $html);
        }
        $this->assertStringContainsString('All (1)', $html);
    }

    public function test_admin_adds_edits_hides_and_deletes_a_partner(): void
    {
        $this->actingAs($this->admin)->get(route('admin.reward-partners.index'))->assertOk();

        $this->actingAs($this->admin)->post(route('admin.reward-partners.store'), [
            'name' => '  Test  Airline Club ', 'category' => 'airline', 'rate_text' => 'Earn 100 miles per stay',
            'id_label' => 'Frequent flyer number', 'is_active' => '1',
            'logo' => UploadedFile::fake()->image('logo.png', 64, 64),
        ])->assertSessionHasNoErrors();

        $partner = RewardPartner::firstOrFail();
        $this->assertSame('Test Airline Club', $partner->name);
        $this->assertSame('test_airline_club', $partner->code);
        Storage::disk('public')->assertExists($partner->logo_path);

        // Shown in the modal, with its category pill.
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('Test Airline Club', $html);
        $this->assertStringContainsString('Earn 100 miles per stay', $html);
        $this->assertStringContainsString('All (2)', $html);
        $this->assertStringContainsString('data-filter="airline"', $html);

        // Same name twice is refused.
        $this->actingAs($this->admin)->post(route('admin.reward-partners.store'), ['name' => 'Test Airline Club', 'category' => 'bank'])
            ->assertSessionHasErrors('name');

        // Hide it: gone from the modal at once.
        $this->actingAs($this->admin)->put(route('admin.reward-partners.update', $partner), [
            'name' => 'Test Airline Club', 'category' => 'airline', 'is_active' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('data-name="Test Airline Club"', $this->get('/')->getContent());

        $logo = $partner->logo_path;
        $this->actingAs($this->admin)->delete(route('admin.reward-partners.destroy', $partner));
        $this->assertSame(0, RewardPartner::count());
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_svg_logos_are_refused(): void
    {
        $this->actingAs($this->admin)->post(route('admin.reward-partners.store'), [
            'name' => 'Svg Club', 'category' => 'bank',
            'logo' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"></svg>'),
        ])->assertSessionHasErrors('logo');
    }

    public function test_guest_can_link_only_offered_programmes(): void
    {
        $customer = User::create([
            'name' => 'Guest', 'email' => 'g_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => 'customer', 'status' => 'active',
        ]);

        $this->actingAs($customer)->postJson(route('pointsmax.link'), ['code' => 'made_up_club', 'membership_id' => '123'])
            ->assertStatus(422);

        RewardPartner::create(['name' => 'Real Club', 'code' => 'real_club', 'category' => 'bank', 'is_active' => true]);

        $this->actingAs($customer)->postJson(route('pointsmax.link'), [
            'code' => 'real_club', 'membership_id' => ' 555 ', 'program' => 'Spoofed Name',
        ])->assertOk()->assertJsonPath('program.program', 'Real Club')->assertJsonPath('program.membership_id', '555');

        $this->actingAs($customer)->postJson(route('pointsmax.link'), ['code' => RewardPartner::PRIME_CODE, 'membership_id' => 'me@example.com'])
            ->assertOk()->assertJsonPath('program.program', 'Prime Rewards Club');
    }
}

<?php

namespace Tests\Feature;

use App\Models\FeaturedDestination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class DestinationPhotoCreditsTest extends TestCase
{
    use RefreshDatabase;

    private function destination(array $overrides = []): FeaturedDestination
    {
        return FeaturedDestination::create($overrides + [
            'city' => 'Sajek', 'country' => 'Bangladesh', 'image_url' => '/storage/uploads/destinations/sajek.jpg',
            'image_credit' => [
                'title' => 'Sajek valley', 'author' => 'Jane Photographer', 'license' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0', 'source' => 'https://commons.wikimedia.org/wiki/File:Sajek.jpg',
            ],
            'is_active' => true, 'sort_order' => 1,
        ]);
    }

    public function test_photo_credits_page_names_author_licence_and_source(): void
    {
        Cache::flush();
        $this->destination();
        FeaturedDestination::create(['city' => 'Dhaka', 'country' => 'Bangladesh', 'image_url' => '/storage/uploads/destinations/own.jpg', 'is_active' => true]);

        $this->get(route('photo-credits'))
            ->assertOk()
            ->assertSee('Jane Photographer')
            ->assertSee('CC BY-SA 4.0')
            ->assertSee('https://commons.wikimedia.org/wiki/File:Sajek.jpg', false)
            ->assertDontSee('own.jpg', false); // the site's own photo needs no credit
    }

    public function test_footer_links_to_photo_credits(): void
    {
        Cache::flush();
        $this->get(route('photo-credits'))->assertSee(route('photo-credits'), false);
    }

    public function test_new_image_from_admin_drops_the_old_credit_but_other_edits_keep_it(): void
    {
        Cache::flush();
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => 'super_admin', 'status' => 'active',
        ]);
        $dest = $this->destination();
        $form = ['city' => 'Sajek', 'country' => 'Bangladesh', 'description' => 'Valley of clouds', 'is_active' => 1];

        $this->actingAs($admin)->put(route('admin.featured-destinations.update', $dest->id), $form)->assertRedirect();
        $this->assertSame('Jane Photographer', $dest->fresh()->image_credit['author']);

        $this->actingAs($admin)->put(route('admin.featured-destinations.update', $dest->id), $form + ['image_url' => '/storage/uploads/destinations/mine.jpg'])->assertRedirect();
        $this->assertNull($dest->fresh()->image_credit);
    }
}

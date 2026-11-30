<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Home page "Popular searches" box: cities and hotels come from live listings,
 * the text from admin settings, and nothing names a hotel that is not listed
 * or claims something the site does not offer.
 */
class HomeSeoHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function listing(string $name, string $city, int $stars, string $status = 'active'): Property
    {
        return Property::create([
            'name' => $name, 'slug' => Str::slug($name), 'type' => 'hotel', 'city' => $city, 'star_rating' => $stars,
            'address' => 'Main road', 'price_per_night' => 5000, 'status' => $status, 'rating_score' => 0, 'total_reviews' => 0,
        ]);
    }

    private function home(): string
    {
        Cache::flush();

        return $this->get('/')->assertOk()->getContent();
    }

    public function test_columns_list_live_cities_and_listings_only(): void
    {
        $this->listing('Bay View Inn', 'Testpur', 5);
        $this->listing('Hill Lodge', 'Testpur', 3);
        $this->listing('River Stay', 'Nodipur', 0);
        $this->listing('Offline Hotel', 'Ghostpur', 5, 'inactive');

        $html = $this->home();

        $this->assertStringContainsString('Hotels in Testpur (2 stays)', $html);
        $this->assertStringContainsString('Hotels in Nodipur (1 stay)', $html);
        $this->assertStringContainsString(route('seo.city.hotels', 'testpur'), $html);
        $this->assertStringContainsString('Bay View Inn (5-Star)', $html);
        $this->assertStringContainsString(route('hotel.show', 'bay-view-inn'), $html);
        $this->assertStringContainsString('River Stay</a>', $html);   // not star-rated: no "(0-Star)"
        $this->assertStringNotContainsString('Offline Hotel', $html);
        $this->assertStringNotContainsString('Ghostpur', $html);

        foreach (['Ocean Paradise', 'Ramada by Wyndham', 'Dera Resort', '19+ Stays', 'most trusted', 'zero hidden fees'] as $fake) {
            $this->assertStringNotContainsString($fake, $html, "Static copy left: {$fake}");
        }
        // Empty rows keep the column height.
        $this->assertGreaterThanOrEqual(14, substr_count($html, '<li style="visibility: hidden;" aria-hidden="true">—</li>'));
    }

    public function test_guarantee_wording_follows_the_admin_switch(): void
    {
        $this->assertStringNotContainsString('guaranteed lowest prices', $html = $this->home());
        $this->assertStringContainsString('Compare Live Rates on Prime Booking', $html);

        SiteSetting::set('price_guarantee_enabled', '1');
        $html = $this->home();
        $this->assertStringContainsString('guaranteed lowest prices', $html);
        $this->assertStringContainsString('Guaranteed Lowest Rates on Prime Booking', $html);
    }

    public function test_admin_text_and_queries_are_shown_and_sanitised(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'a' . Str::random(5) . '@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'home_seo_heading' => 'Stay in Bangladesh',
            'home_seo_text_1'  => 'Our <strong>own</strong> words<script>alert(1)</script>',
            'home_seo_text_2'  => 'Second paragraph',
            'home_seo_queries' => "Pool hotels | /search?destination=Testpur\nBad link | javascript:alert(1)\nExternal | https://example.org/x\nno separator line",
        ])->assertRedirect();

        $html = $this->home();
        $this->assertStringContainsString('Stay in Bangladesh', $html);
        $this->assertStringContainsString('Our <strong>own</strong> words', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('>Pool hotels</a>', $html);
        $this->assertStringContainsString(url('/search?destination=Testpur'), $html);
        $this->assertStringContainsString('https://example.org/x', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringNotContainsString('no separator line', $html);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Promotion;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Home page promotion cards come from Admin → Promotions, and every number they
 * show is computed from live listings — never typed into the template.
 */
class HomePromotionCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function promo(array $attrs): Promotion
    {
        return Promotion::create(array_merge([
            'title' => 'Card', 'type' => 'general', 'layout' => 'split',
            'bg_color' => '#000000', 'text_color' => '#ffffff', 'badge_bg' => '#ffffff', 'is_active' => true,
        ], $attrs));
    }

    private function listing(array $attrs): Property
    {
        return Property::create($attrs + [
            'name' => 'Listing ' . uniqid(), 'slug' => 'listing-' . uniqid(), 'type' => 'hotel', 'city' => 'Testpur',
            'address' => 'Main road', 'status' => 'active', 'rating_score' => 0, 'total_reviews' => 0,
        ]);
    }

    public function test_offer_line_uses_live_prices_and_hides_when_there_is_nothing_real(): void
    {
        $p = $this->promo(['highlight' => 'From [{min_price}]', 'target_city' => 'Testpur']);
        $this->assertNull($p->highlightParts(), 'No listing in the city: no invented "from" price.');

        $this->listing(['price_per_night' => 5100, 'original_price' => 6000]);
        $this->listing(['price_per_night' => 4300, 'original_price' => null]);
        Cache::flush();

        $this->assertSame(['From ', '৳ 4,300', ''], $p->highlightParts());

        $deal = $this->promo(['highlight' => 'Up to {max_discount} OFF']);
        $this->assertSame(['Up to 15% OFF', '', ''], $deal->highlightParts());
    }

    public function test_home_page_renders_admin_promotions(): void
    {
        $this->promo(['title' => 'Monsoon Escape', 'badge_text' => 'Admin badge', 'highlight' => 'Plain [offer] text']);
        $this->promo(['title' => 'Hidden card', 'is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Monsoon Escape')
            ->assertSee('Admin badge')
            ->assertDontSee('Hidden card')
            ->assertDontSee('৳ 3,499')
            ->assertDontSee('Booked 3 times today');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The search page coupon banner only advertises a coupon that really exists and
 * can be used, and "Activate coupon" hands that coupon to checkout via the session.
 */
class SearchCouponBannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Coupon::query()->delete(); // migrations seed the advertised coupons; start from none
    }

    private function coupon(string $code, string $type, float $amount, array $extra = []): Coupon
    {
        $c = new Coupon();
        $c->forceFill(array_merge([
            'code' => $code, 'type' => $type, 'amount' => $amount, 'status' => 'active',
        ], $extra))->save();

        return $c;
    }

    public function test_no_coupon_means_no_offer(): void
    {
        $this->assertNull(Coupon::bannerOffer());

        $this->postJson(route('search-coupon.activate'))->assertStatus(410)->assertJson(['active' => false]);
        $this->assertNull(session('active_promo_code'));
    }

    public function test_best_site_wide_coupon_is_picked_automatically(): void
    {
        $this->coupon('FLAT500', 'fixed', 500);
        $this->coupon('TEN', 'percentage', 10);
        $this->coupon('HOTELONLY', 'percentage', 50, ['property_id' => 1]);
        $this->coupon('EXPIRED', 'percentage', 40, ['expires_at' => now()->subDays(2)]);
        $this->coupon('OFF', 'percentage', 30, ['status' => 'inactive']);

        $this->assertSame('TEN', Coupon::bannerOffer()?->code);
    }

    public function test_admin_choice_wins_and_is_dropped_when_unusable(): void
    {
        $this->coupon('TEN', 'percentage', 10);
        $this->coupon('FLAT500', 'fixed', 500, ['usage_limit' => 1, 'used_count' => 0]);
        SiteSetting::set('search_banner_coupon_code', 'FLAT500');
        $this->assertSame('FLAT500', Coupon::bannerOffer()?->code);

        Coupon::where('code', 'FLAT500')->update(['used_count' => 1]);
        Cache::flush();
        $this->assertNull(Coupon::bannerOffer(), 'A used-up admin choice must not fall back to another coupon silently.');
    }

    public function test_activate_puts_the_coupon_in_the_session(): void
    {
        $this->coupon('TEN', 'percentage', 10);

        $this->postJson(route('search-coupon.activate'))
            ->assertOk()
            ->assertJson(['active' => true, 'code' => 'TEN', 'amount' => '10%']);

        $this->assertSame('TEN', session('active_promo_code'));
    }
}

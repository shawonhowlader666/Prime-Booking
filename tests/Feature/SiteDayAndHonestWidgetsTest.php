<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Stay dates follow the site's calendar day (Asia/Dhaka by default, not the UTC app clock),
 * the floating offer cards only advertise coupons that really work, and the footer app
 * links come from Admin → Settings.
 */
class SiteDayAndHonestWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_site_today_uses_the_site_time_zone_not_utc(): void
    {
        // 21:30 UTC on 4 Dec is already 03:30 on 5 Dec in Dhaka.
        Carbon::setTestNow(Carbon::parse('2026-12-04 21:30:00', 'UTC'));

        $this->assertSame('2026-12-05', site_today());
        $this->assertSame('2026-12-06', site_today(1));

        SiteSetting::set('timezone', 'UTC');
        Cache::flush();
        $this->assertSame('2026-12-04', site_today());
    }

    public function test_floating_offer_cards_are_hidden_without_a_working_coupon(): void
    {
        Coupon::whereIn('code', ['PRIMECASH8', 'PRIME10'])->update(['status' => 'inactive']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('class="pb-card-top-rewards" id="pbTopRewardsCard"', $html);
        $this->assertStringNotContainsString('class="pb-card-bottom-app" id="pbBottomAppCard"', $html);
    }

    public function test_floating_offer_cards_show_the_real_coupon(): void
    {
        Coupon::where('code', 'PRIMECASH8')->update(['status' => 'inactive']);
        Coupon::where('code', 'PRIME10')->update(['status' => 'active', 'expires_at' => null, 'usage_limit' => null]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="pb-card-bottom-app" id="pbBottomAppCard"', $html);
        $this->assertStringContainsString('PRIME10', $html);
        $this->assertStringNotContainsString('class="pb-card-top-rewards" id="pbTopRewardsCard"', $html);
    }

    public function test_footer_app_links_come_from_settings(): void
    {
        $missing = '/<a href="#"\s+data-pb-app-missing/';
        $this->assertMatchesRegularExpression($missing, $this->get('/')->assertOk()->getContent());

        SiteSetting::set('app_ios_url', 'https://apps.example.com/ios');
        SiteSetting::set('app_android_url', 'https://apps.example.com/android');
        Cache::flush();

        $html = $this->get('/')->assertOk()
            ->assertSee('https://apps.example.com/ios', false)
            ->assertSee('https://apps.example.com/android', false)
            ->getContent();
        $this->assertDoesNotMatchRegularExpression($missing, $html);
    }

    public function test_continue_planning_card_has_no_fixed_sample_dates(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $in   = Carbon::parse(site_today(1));

        $this->assertStringNotContainsString('Oct 22', $html);
        $this->assertStringContainsString('<span id="cpStaysDates">' . $in->format('M j'), $html);
    }
}

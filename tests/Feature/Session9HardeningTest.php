<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CatalogOption;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Session 9: two-step sign-in, settings-driven texts (developer credit, support hours),
 * admin-managed home type cards, sitemap split, cache isolation and removed fake values.
 */
class Session9HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role, string $email): User
    {
        return User::create([
            'name' => 'Staff ' . $email, 'email' => $email, 'password' => bcrypt('Secret-Pass-1'),
            'role' => $role, 'status' => 'active',
        ]);
    }

    private function enableTwoFactor(User $user): array
    {
        $svc = app(TwoFactorService::class);
        $secret = $svc->generateSecret();
        // Enable with the code of the previous step so the current one is still unused.
        $codes = $svc->enable($user, $secret, $svc->codeAt($secret, $svc->currentStep() - 1));
        $this->assertNotNull($codes);

        return [$svc, $secret, $codes];
    }

    // ── TOTP core ────────────────────────────────────────────────────────────

    public function test_totp_matches_the_rfc_6238_reference_vector(): void
    {
        // RFC 6238 appendix B: ASCII "12345678901234567890", T = 59 s → 94287082 (8 digits).
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', app(TwoFactorService::class)->codeAt($secret, 1));
    }

    public function test_a_code_is_accepted_once_and_a_recovery_code_once(): void
    {
        $user = $this->staff('admin', 'a@pb.test');
        [$svc, $secret, $codes] = $this->enableTwoFactor($user);

        $now = $svc->codeAt($secret, $svc->currentStep());
        $this->assertTrue($svc->verify($user->fresh(), $now));
        $this->assertFalse($svc->verify($user->fresh(), $now), 'replayed code must fail');

        $this->assertTrue($svc->verify($user->fresh(), $codes[0]));
        $this->assertFalse($svc->verify($user->fresh(), $codes[0]), 'recovery code is single use');
        $this->assertSame(TwoFactorService::RECOVERY_CODES - 1, $svc->recoveryCodesLeft($user->fresh()));
    }

    // ── Sign-in flow ─────────────────────────────────────────────────────────

    public function test_admin_with_two_factor_is_not_logged_in_until_the_code(): void
    {
        $user = $this->staff('admin', 'b@pb.test');
        [$svc, $secret] = $this->enableTwoFactor($user);

        $this->post(route('admin.login.post'), ['email' => 'b@pb.test', 'password' => 'Secret-Pass-1'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('two-factor.verify'), ['code' => $svc->codeAt($secret, $svc->currentStep())])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_every_password_login_path_asks_for_the_code(): void
    {
        $vendor = $this->staff('vendor', 'v@pb.test');
        $this->enableTwoFactor($vendor);

        $this->post(route('vendor.login.post'), ['email' => 'v@pb.test', 'password' => 'Secret-Pass-1'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->post(route('login.post'), ['login_credential' => 'v@pb.test', 'password' => 'Secret-Pass-1'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
    }

    public function test_code_page_without_a_password_step_goes_back_to_sign_in(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('signin'));
        $this->post(route('two-factor.verify'), ['code' => '123456'])->assertRedirect(route('signin'));
        $this->assertGuest();
    }

    public function test_api_login_requires_the_code_when_enabled(): void
    {
        $user = $this->staff('admin', 'api@pb.test');
        [$svc, $secret] = $this->enableTwoFactor($user);

        $this->postJson('/api/v1/auth/login', ['email' => 'api@pb.test', 'password' => 'Secret-Pass-1'])
            ->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email' => 'api@pb.test', 'password' => 'Secret-Pass-1', 'two_factor_code' => '000000'])
            ->assertStatus(401);
        $this->postJson('/api/v1/auth/login', [
            'email' => 'api@pb.test', 'password' => 'Secret-Pass-1',
            'two_factor_code' => $svc->codeAt($secret, $svc->currentStep()),
        ])->assertOk();
    }

    public function test_staff_can_turn_two_factor_on_and_off(): void
    {
        $user = $this->staff('vendor', 'set@pb.test');
        $svc = app(TwoFactorService::class);

        $this->actingAs($user)->get(route('two-factor.settings'))->assertOk()->assertSee('Turn on');
        $secret = session('two_factor.setup_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($user)->post(route('two-factor.enable'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($user)->post(route('two-factor.enable'), ['code' => $svc->codeAt($secret, $svc->currentStep() - 1)])
            ->assertRedirect(route('two-factor.settings'));
        $this->assertTrue($svc->enabledFor($user->fresh()));
        $this->actingAs($user)->get(route('two-factor.settings'))->assertSee('recovery codes');

        $this->actingAs($user)->post(route('two-factor.disable'), ['password' => 'wrong', 'code' => $svc->codeAt($secret, $svc->currentStep())])
            ->assertSessionHasErrors('code');
        $this->actingAs($user->fresh())->post(route('two-factor.disable'), ['password' => 'Secret-Pass-1', 'code' => $svc->codeAt($secret, $svc->currentStep())])
            ->assertRedirect(route('two-factor.settings'));
        $this->assertFalse($svc->enabledFor($user->fresh()));
    }

    public function test_customers_cannot_open_the_two_factor_page(): void
    {
        $guest = $this->staff('customer', 'c@pb.test');
        $this->actingAs($guest)->get(route('two-factor.settings'))->assertStatus(403);
    }

    // ── Settings-driven texts ────────────────────────────────────────────────

    public function test_developer_credit_and_support_hours_come_from_settings(): void
    {
        $home = $this->get('/')->assertOk();
        $home->assertSee('Shawon Howlader')->assertSee('tel:+8801606352642', false)->assertSee('24/7 Customer Support');

        SiteSetting::set('developer_name', 'Someone Else');
        SiteSetting::set('support_hours', '9 AM–10 PM');
        Cache::flush();

        $this->get('/')->assertOk()->assertSee('Someone Else')->assertSee('9 AM–10 PM Customer Support')->assertDontSee('24/7 Customer Support');
    }

    public function test_no_invented_contact_data_is_left_in_views(): void
    {
        $views = resource_path('views');
        $hits = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views)) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $text = file_get_contents($file->getPathname());
                foreach (['9610-000000', '8801606352642', 'QUICK ROLE DEMO', 'Gulshan 2, Dhaka', 'NAZMUL MIA', 'XXXX-XXXX-XXXX-3907'] as $needle) {
                    if (str_contains($text, $needle)) {
                        $hits[] = $file->getFilename() . ': ' . $needle;
                    }
                }
            }
        }
        $this->assertSame([], $hits);
    }

    // ── Home type cards ──────────────────────────────────────────────────────

    public function test_home_type_cards_come_from_listing_options(): void
    {
        $this->get('/')->assertOk()->assertSee('Ships &amp; Houseboats', false)->assertSee('images/pb/property-types/hotel.jpg', false);

        $hotel = CatalogOption::where('group', CatalogOption::PROPERTY_TYPE)->where('slug', 'hotel')->firstOrFail();
        $hotel->meta = array_merge((array) $hotel->meta, ['home_label' => 'City Hotels']);
        $hotel->save();
        Cache::forget('home_type_cards');

        $this->get('/')->assertOk()->assertSee('City Hotels');
    }

    // ── Sitemap and cache isolation ──────────────────────────────────────────

    public function test_sitemap_files_answer(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/sitemap-hotels-1.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/sitemap-hotels-99.xml')->assertNotFound();
    }

    public function test_flushing_page_cache_keeps_checkout_locks_and_rate_limits(): void
    {
        Cache::store('durable')->put('checkout_lock_test', 1, 60);
        Cache::put('page_cache_test', 1, 60);

        Cache::flush();

        $this->assertNull(Cache::get('page_cache_test'));
        $this->assertSame(1, Cache::store('durable')->get('checkout_lock_test'));
        $this->assertSame('durable', config('cache.limiter'));
    }
}

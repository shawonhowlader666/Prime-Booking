<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Signing in never creates accounts, changes roles or passwords, and never
 * reveals which staff e-mails exist.
 */
class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_HARDCODED_EMAIL = 'admin.primebooking.bd@gmail.com';
    private const OLD_HARDCODED_PASSWORD = 'Prime@Booking,2026';

    public function test_admin_login_cannot_create_or_reset_the_super_admin(): void
    {
        // An old migration creates this account (with a random password); start without it.
        User::where('email', self::OLD_HARDCODED_EMAIL)->forceDelete();

        $this->post(route('admin.login.post'), ['email' => self::OLD_HARDCODED_EMAIL, 'password' => self::OLD_HARDCODED_PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => self::OLD_HARDCODED_EMAIL]);

        $owner = User::create([
            'name' => 'Owner', 'email' => self::OLD_HARDCODED_EMAIL, 'password' => Hash::make('Owner-Own-Secret-9'),
            'role' => 'super_admin', 'status' => 'banned',
        ]);

        $this->post(route('admin.login.post'), ['email' => self::OLD_HARDCODED_EMAIL, 'password' => self::OLD_HARDCODED_PASSWORD]);
        $this->assertGuest();
        $owner->refresh();
        $this->assertTrue(Hash::check('Owner-Own-Secret-9', $owner->password), 'Password unchanged');
        $this->assertSame('banned', $owner->status, 'A banned account is not re-activated by signing in');
    }

    public function test_login_pages_do_not_leak_credentials(): void
    {
        foreach ([route('admin.login'), route('vendor.login')] as $url) {
            $html = $this->get($url)->getContent();
            foreach ([self::OLD_HARDCODED_PASSWORD, self::OLD_HARDCODED_EMAIL, 'vendor@primebooking.com', 'Pass: <strong', 'Auto-fill Official'] as $secret) {
                $this->assertStringNotContainsString($secret, $html, "{$url} leaks {$secret}");
            }
        }
    }

    public function test_failures_do_not_reveal_whether_an_account_exists(): void
    {
        User::create(['name' => 'Guest', 'email' => 'guest@example.com', 'password' => Hash::make('Guest-Secret-1'), 'role' => 'customer', 'status' => 'active']);

        $unknown = $this->post(route('admin.login.post'), ['email' => 'nobody@example.com', 'password' => 'x'])->getSession()->get('errors')->first('email');
        $notStaff = $this->post(route('admin.login.post'), ['email' => 'guest@example.com', 'password' => 'Guest-Secret-1'])->getSession()->get('errors')->first('email');
        $this->assertSame($unknown, $notStaff);
        $this->assertGuest();

        $vendorUnknown = $this->post(route('vendor.login.post'), ['email' => 'nobody@example.com', 'password' => 'x'])->getSession()->get('errors')->first('email');
        $this->assertStringNotContainsString('Default', $vendorUnknown);
    }

    public function test_email_aliases_do_not_sign_into_another_account(): void
    {
        User::create(['name' => 'A', 'email' => 'owner@shop.com', 'password' => Hash::make('Shop-Secret-1'), 'role' => 'admin', 'status' => 'active']);

        $this->post(route('admin.login.post'), ['email' => 'owner@shop.com.bd', 'password' => 'Shop-Secret-1']);
        $this->assertGuest();

        $this->post(route('admin.login.post'), ['email' => 'owner@shop.com', 'password' => 'Shop-Secret-1'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }
}

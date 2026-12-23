<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AccountingLedger;
use App\Models\ActivityLog;
use App\Models\StaffAttendance;
use App\Models\StaffLeaveRequest;
use App\Models\StaffLeaveType;
use App\Models\StaffMember;
use App\Models\StaffPayslip;
use App\Models\StaffRole;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Staff\Payroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Staff & HR: roles, ticks, logins, login-as, attendance, leave, payroll. */
class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
        Http::fake();
        $this->super = $this->user('super_admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role): User
    {
        return User::create(['name' => 'U ' . Str::random(5), 'email' => Str::random(8) . '@example.com', 'password' => 'Secret123!', 'role' => $role, 'status' => 'active']);
    }

    private function role(string $slug): StaffRole
    {
        return StaffRole::where('slug', $slug)->firstOrFail();
    }

    private function staff(string $slug, array $more = []): StaffMember
    {
        return StaffMember::create($more + [
            'employee_code' => StaffMember::nextCode(), 'user_id' => $this->user('admin')->id, 'staff_role_id' => $this->role($slug)->id,
            'name' => 'Staff ' . Str::random(4), 'phone' => '01700000000', 'joined_on' => '2025-01-01', 'weekly_off' => [5],
        ])->fresh();
    }

    /** @return array<string,mixed> */
    private function payload(array $more = []): array
    {
        return $more + ['name' => 'Rahim Uddin', 'phone' => '01711111111', 'employment_type' => 'full_time', 'joined_on' => '2026-01-01', 'shift_start' => '09:00', 'shift_end' => '18:00', 'weekly_off' => [5], 'salary_method' => 'cash'];
    }

    /** The finance API must ask for the same ticks as the panel pages that do the same thing. */
    public function test_finance_api_needs_the_matching_tick(): void
    {
        $bookkeeper = $this->staff('auditor', ['permission_grants' => ['ledger.create']]);
        \Laravel\Sanctum\Sanctum::actingAs($bookkeeper->user);
        $rate   = \App\Models\SiteSetting::get('platform_commission');
        $payout = ['vendor_id' => $this->user('vendor')->id, 'amount' => 500, 'payment_method' => 'bkash', 'account_number' => '01700000001'];

        $this->getJson('/api/v1/accounts/overview')->assertOk();
        $this->getJson('/api/v1/accounts/ledger')->assertOk();
        $this->postJson('/api/v1/accounts/admin/commission-settings', ['default_commission_rate' => 1])->assertForbidden();
        $this->postJson('/api/v1/accounts/vendor/payout-request', $payout)->assertForbidden();
        $this->assertSame($rate, \App\Models\SiteSetting::get('platform_commission'));

        $agent = $this->staff('operations-manager');
        \Laravel\Sanctum\Sanctum::actingAs($agent->user);
        $this->getJson('/api/v1/accounts/overview')->assertOk();
        $this->getJson('/api/v1/accounts/ledger')->assertForbidden(); // no "General Ledger" tick

        $payer = $this->staff('accountant');
        \Laravel\Sanctum\Sanctum::actingAs($payer->user);
        $this->assertNotSame(403, $this->postJson('/api/v1/accounts/vendor/payout-request', $payout)->status());

        $payer->user->forceFill(['must_change_password' => true])->save();
        $this->getJson('/api/v1/accounts/overview')->assertForbidden(); // the temporary password opens nothing
    }

    public function test_the_activity_log_never_shows_salary_amounts(): void
    {
        $member = $this->staff('support-agent', ['basic_salary' => 34567]);
        $this->actingAs($this->super)->post(route('admin.staff-payroll.advances.store'), ['staff_member_id' => $member->id, 'amount' => 7654, 'monthly_recovery' => 7654, 'given_on' => now('Asia/Dhaka')->toDateString(), 'payment_method' => 'cash'])->assertSessionHasNoErrors();
        $this->post(route('admin.staff-payroll.generate'), ['month' => now('Asia/Dhaka')->format('Y-m')])->assertSessionHasNoErrors();
        $slip = StaffPayslip::sole();
        $this->put(route('admin.staff-payroll.update', $slip->id), ['bonus' => 4321, 'other_deduction' => 1234])->assertSessionHasNoErrors();
        $this->post(route('admin.staff-payroll.approve', $slip->id))->assertSessionHasNoErrors();
        $this->post(route('admin.staff-payroll.pay', $slip->id), ['payment_method' => 'cash'])->assertSessionHasNoErrors();

        $log = ActivityLog::where('action', 'like', 'staff_%')->pluck('description')->implode("\n");
        $this->assertStringContainsString('Paid salary', $log);
        foreach (['7654', '4321', '1234', (string) (int) $slip->fresh()->net] as $amount) {
            $this->assertStringNotContainsString($amount, $log);
        }
    }

    public function test_a_password_reset_by_mail_counts_as_the_own_password(): void
    {
        $member = $this->staff('support-agent');
        $member->user->forceFill(['must_change_password' => true])->save();
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->insert(['email' => $member->user->email, 'token' => Hash::make('tok'), 'created_at' => now()]);
        $this->post(route('password.update'), ['token' => 'tok', 'email' => $member->user->email, 'password' => 'Fresh12345', 'password_confirmation' => 'Fresh12345']);
        $this->assertTrue(Hash::check('Fresh12345', $member->user->fresh()->password));
        $this->assertFalse($member->user->fresh()->must_change_password);
    }

    // ── Permission list ──────────────────────────────────────────────────────

    public function test_every_admin_route_has_a_permission_or_is_super_admin_only(): void
    {
        $lost = [];
        foreach (app('router')->getRoutes()->getRoutesByName() as $name => $route) {
            $middleware = $route->gatherMiddleware();
            if (! in_array('admin.section', $middleware, true) || in_array('role:super_admin', $middleware, true) || Str::is(['admin.my.*', 'admin.api.live-alerts'], $name)) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                if (! in_array(AdminAccess::permissionFor($name, $method), AdminAccess::all(), true)) {
                    $lost[] = "{$method} {$name} → " . (AdminAccess::permissionFor($name, $method) ?? 'nothing');
                }
            }
        }
        $this->assertSame([], $lost, "Routes no tick box covers:\n" . implode("\n", $lost));
    }

    public function test_ready_made_roles_only_name_real_permissions(): void
    {
        foreach (config('staff-roles') as $slug => $role) {
            foreach ($role['permissions'] as $item => $abilities) {
                $this->assertArrayHasKey($item, AdminAccess::items(), $slug);
                foreach ($abilities === '*' ? [] : $abilities as $ability) {
                    $this->assertContains("{$item}.{$ability}", AdminAccess::all(), $slug);
                }
            }
            $this->assertNotEmpty($this->role($slug)->permissionList());
        }
    }

    public function test_each_role_reaches_exactly_the_pages_it_ticks(): void
    {
        $wrong = [];
        foreach (array_keys(config('staff-roles')) as $slug) {
            $member = $this->staff($slug);
            foreach (AdminAccess::items() as $key => $item) {
                if (! app('router')->has($item['entry']) || str_contains(app('router')->getRoutes()->getByName($item['entry'])->uri(), '{') || ($item['menu'] ?? true) === false) {
                    continue;
                }
                $allowed = in_array("{$key}.view", $member->permissions(), true);
                $response = $this->actingAs($member->user->fresh())->get(route($item['entry']));
                $opened = $response->getStatusCode() === 200;
                if ($allowed !== $opened) {
                    $wrong[] = "{$slug} {$key}: ticked=" . var_export($allowed, true) . " status={$response->getStatusCode()}";
                }
            }
        }
        $this->assertSame([], $wrong, implode("\n", $wrong));
    }

    public function test_view_only_staff_cannot_change_anything_and_the_menu_shows_only_their_items(): void
    {
        $agent = $this->staff('support-agent')->user;
        $page  = $this->actingAs($agent)->get(route('admin.bookings.index'))->assertOk();
        $page->assertSee('My Workspace')->assertSee('Support Tickets')->assertDontSee('General Ledger (Audit)')->assertDontSee('Payroll &amp; Salary', false)->assertDontSee('Promo Coupons');

        $this->post(route('admin.bookings.update-status', 1))->assertRedirect(route('admin.my.index'))->assertSessionHas('error');
        $this->postJson(route('admin.bookings.update-payment', 1))->assertForbidden();
        $this->deleteJson(route('admin.users.destroy', $this->super->id))->assertForbidden();
        $this->getJson(route('admin.gateways.index'))->assertForbidden();
        $this->getJson(route('admin.system.backup.download'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.my.index'))->assertSessionMissing('error');
        $this->getJson('/vendor/dashboard')->assertForbidden();
    }

    public function test_bulk_actions_need_the_tick_of_what_they_do(): void
    {
        $manager = $this->staff('operations-manager')->user; // users: view, create, edit — not delete
        $target  = $this->user('customer');
        $this->actingAs($manager)->postJson(route('admin.users.bulk-action'), ['action' => 'delete', 'user_ids' => [$target->id]])->assertForbidden();
        $this->assertNotSoftDeleted($target);
    }

    public function test_an_admin_without_staff_record_keeps_the_panel_but_not_roles_and_logins(): void
    {
        $old = $this->user('admin');
        $this->actingAs($old)->get(route('admin.bookings.index'))->assertOk();
        $this->get(route('admin.staff.index'))->assertOk();
        $this->getJson(route('admin.staff-roles.index'))->assertForbidden();
        $member = $this->staff('content-editor');
        $this->postJson(route('admin.staff.access.password', $member->id), ['password' => 'Another123'])->assertForbidden();
    }

    public function test_finance_api_and_guest_documents_follow_the_ticks(): void
    {
        $editor = $this->staff('content-editor')->user;
        $this->assertFalse(AdminAccess::holds($editor, 'finance'));
        $this->assertFalse(AdminAccess::holds($editor, 'properties'));
        $this->actingAs($editor, 'sanctum')->getJson('/api/v1/accounts/overview')->assertForbidden();
        $this->actingAs($this->staff('accountant')->user, 'sanctum')->getJson('/api/v1/accounts/overview')->assertOk();
    }

    // ── Creating, logins, ticks ──────────────────────────────────────────────

    public function test_create_staff_with_login_first_sign_in_forces_a_new_password(): void
    {
        $this->actingAs($this->super)->post(route('admin.staff.store'), $this->payload([
            'give_login' => 1, 'staff_role_id' => $this->role('reservation-agent')->id, 'login_email' => 'Rahim@Example.com', 'password' => 'Start1234', 'basic_salary' => 20000,
        ]))->assertSessionHasNoErrors()->assertSessionHas('credentials');

        $member = StaffMember::firstWhere('name', 'Rahim Uddin');
        $this->assertSame('PB-0001', $member->employee_code);
        $this->assertSame('admin', $member->user->role);
        $this->assertSame('rahim@example.com', $member->user->email);
        $this->assertTrue(Hash::check('Start1234', $member->user->password));

        auth()->logout();
        $this->post(route('admin.login.post'), ['email' => 'rahim@example.com', 'password' => 'Start1234'])->assertRedirect();
        $this->assertAuthenticatedAs($member->user);
        $this->get(route('admin.bookings.index'))->assertRedirect(route('admin.my.password'));
        $this->get(route('admin.my.password'))->assertOk()->assertSee('Set your own password');
        $this->put(route('admin.my.password.update'), ['current_password' => 'Start1234', 'password' => 'Mine56789', 'password_confirmation' => 'Mine56789'])->assertSessionHasNoErrors();
        $this->get(route('admin.bookings.index'))->assertOk();
    }

    public function test_staff_without_login_and_hr_cannot_give_logins(): void
    {
        $hr = $this->staff('hr-manager')->user;
        $this->actingAs($hr)->post(route('admin.staff.store'), $this->payload([
            'give_login' => 1, 'staff_role_id' => $this->role('full-admin')->id, 'login_email' => 'sneaky@example.com', 'password' => 'Start1234',
        ]))->assertSessionHasNoErrors();
        $member = StaffMember::firstWhere('name', 'Rahim Uddin');
        $this->assertNull($member->user_id);
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
        $this->postJson(route('admin.staff.access.give', $member->id), [])->assertForbidden();
        $this->postJson(route('admin.staff-roles.store'), [])->assertForbidden();
    }

    public function test_an_email_already_on_the_site_is_refused(): void
    {
        $customer = $this->user('customer');
        $this->actingAs($this->super)->post(route('admin.staff.store'), $this->payload([
            'give_login' => 1, 'staff_role_id' => $this->role('accountant')->id, 'login_email' => $customer->email, 'password' => 'Start1234',
        ]))->assertSessionHasErrors('login_email');
        $this->assertSame('customer', $customer->fresh()->role);
        $this->assertSame(0, StaffMember::count());
    }

    public function test_personal_ticks_add_to_and_take_from_the_role_and_role_changes_flow_through(): void
    {
        $member = $this->staff('content-editor');
        $role   = $member->role;
        $ticks  = array_values(array_diff([...$role->permissionList(), 'coupons.view', 'coupons.edit'], ['blog.view', 'blog.create', 'blog.edit', 'blog.delete']));
        $this->actingAs($this->super)->put(route('admin.staff.access.update', $member->id), ['staff_role_id' => $role->id, 'permissions' => $ticks])->assertSessionHasNoErrors();

        $user = $member->user->fresh();
        $this->assertTrue(AdminAccess::can($user, 'coupons.edit'));
        $this->assertFalse(AdminAccess::can($user, 'blog.view'));

        $role->update(['permissions' => [...$role->permissions, 'deals.view']]);
        $this->assertTrue(AdminAccess::can($member->user->fresh(), 'deals.view'));
        $this->assertFalse(AdminAccess::can($member->user->fresh(), 'blog.view'));
    }

    public function test_an_action_without_its_view_tick_is_dropped(): void
    {
        $this->assertSame(['coupons.view', 'coupons.edit'], AdminAccess::clean(['coupons.view', 'coupons.edit', 'deals.edit', 'nonsense.view', 5]));
    }

    public function test_nobody_gives_more_than_they_hold(): void
    {
        $lead = StaffRole::create(['name' => 'Team lead', 'slug' => 'team-lead', 'permissions' => ['staff.view', 'staff-access.view', 'staff-access.edit', 'staff-roles.view', 'staff-roles.create', 'staff-roles.edit', 'support.view', 'support.edit', 'inquiries.view', 'inquiries.edit']]);
        $boss = $this->staff('support-agent', ['staff_role_id' => $lead->id]);
        $weak = StaffRole::create(['name' => 'Helper', 'slug' => 'helper', 'permissions' => ['support.view']]);
        $low  = $this->staff('support-agent', ['staff_role_id' => $weak->id]);
        $this->actingAs($boss->user);

        $this->put(route('admin.staff.access.update', $low->id), ['staff_role_id' => $weak->id, 'permissions' => ['support.view', 'support.edit']])->assertSessionHasNoErrors();
        $this->put(route('admin.staff.access.update', $low->id), ['staff_role_id' => $weak->id, 'permissions' => ['support.view', 'payouts.view']])->assertSessionHasErrors('permissions');
        $this->put(route('admin.staff.access.update', $low->id), ['staff_role_id' => $this->role('full-admin')->id])->assertSessionHas('error');
        $this->putJson(route('admin.staff.access.update', $boss->id), ['staff_role_id' => $lead->id])->assertForbidden();
        $this->postJson(route('admin.staff.access.password', $this->staff('accountant')->id), ['password' => 'Another123'])->assertForbidden();
        $this->putJson(route('admin.staff-roles.update', $lead->id), [])->assertForbidden();
        $this->post(route('admin.staff-roles.store'), ['name' => 'Big', 'color' => '#111111', 'permissions' => ['accounts.view']])->assertSessionHasErrors('permissions');
        $this->postJson(route('admin.staff.login-as', $low->id))->assertForbidden();
        $this->assertSame(['support.view', 'support.edit'], $low->fresh()->permissions());
    }

    public function test_full_admin_role_is_locked_and_used_roles_are_not_deleted(): void
    {
        $this->actingAs($this->super);
        $this->putJson(route('admin.staff-roles.update', $this->role('full-admin')->id), [])->assertForbidden();
        $this->post(route('admin.staff-roles.duplicate', $this->role('accountant')->id))->assertRedirect();
        $copy = StaffRole::firstWhere('name', 'Accountant copy');
        $this->staff('accountant', ['staff_role_id' => $copy->id]);
        $this->delete(route('admin.staff-roles.destroy', $copy->id))->assertSessionHas('error');
        $this->assertModelExists($copy);

        $agent = $this->role('reservation-agent');
        $agent->update(['permissions' => ['cms.view']]);
        $this->post(route('admin.staff-roles.reset', $agent->id))->assertSessionHas('success');
        $this->assertContains('bookings.create', $agent->fresh()->permissionList());
    }

    public function test_linking_an_old_admin_account_limits_it_to_the_role(): void
    {
        $old = $this->user('admin');
        $this->actingAs($this->super)->get(route('admin.staff.create', ['user' => $old->id]))->assertOk()->assertSee($old->email);
        $this->post(route('admin.staff.store'), $this->payload(['give_login' => 1, 'link_user_id' => $old->id, 'staff_role_id' => $this->role('content-editor')->id]))->assertSessionHasNoErrors();
        $this->actingAs($old->fresh())->getJson(route('admin.bookings.index'))->assertForbidden();
        $this->get(route('admin.blog.index'))->assertOk();
    }

    // ── Login as ─────────────────────────────────────────────────────────────

    public function test_login_as_opens_the_panel_as_that_role_and_returns(): void
    {
        $member = $this->staff('content-editor');
        $this->actingAs($this->super)->post(route('admin.staff.login-as', $member->id))->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($member->user);
        $this->get(route('admin.blog.index'))->assertOk()->assertSee('Return to admin');
        $this->getJson(route('admin.bookings.index'))->assertForbidden();
        $this->post(route('admin.my.check-in'))->assertForbidden();

        ActivityLog::create(['user_id' => $member->user_id, 'user_name' => $member->name, 'action' => 'updated', 'description' => 'Changed a page']);
        $this->assertStringContainsString("done by {$this->super->name}", ActivityLog::latest('id')->value('description'));

        $this->post(route('impersonation.leave'))->assertRedirect(route('admin.staff.show', $member->id));
        $this->assertAuthenticatedAs($this->super);
        $this->assertDatabaseHas('activity_logs', ['action' => 'impersonation_started', 'user_id' => $this->super->id]);
    }

    public function test_login_as_is_refused_for_no_login_and_for_non_super_admins(): void
    {
        $plain = $this->staff('content-editor', ['user_id' => null]);
        $this->actingAs($this->super)->post(route('admin.staff.login-as', $plain->id))->assertSessionHas('error');
        $this->assertAuthenticatedAs($this->super);
        $this->actingAs($this->staff('full-admin')->user)->post(route('admin.staff.login-as', $this->staff('accountant')->id))->assertNotFound();
    }

    // ── Leaving ──────────────────────────────────────────────────────────────

    public function test_leaving_ends_the_login_at_once_and_rejoining_does_not_give_it_back(): void
    {
        $member = $this->staff('accountant');
        $token  = $member->user->createToken('phone');
        $this->actingAs($this->super)->post(route('admin.staff.offboard', $member->id), ['status' => 'resigned', 'left_on' => now()->subDay()->toDateString()])->assertSessionHas('success');
        $user = $member->user->fresh();
        $this->assertSame('customer', $user->role);
        $this->assertSame(0, $user->tokens()->count());
        $this->actingAs($user)->get(route('admin.my.index'))->assertNotFound();

        // Even if somebody makes the account an admin again, the record of a leaver opens nothing.
        $user->forceFill(['role' => 'admin'])->save();
        $this->actingAs($user->fresh())->getJson(route('admin.accounts.index'))->assertForbidden();
        $user->forceFill(['role' => 'customer'])->save();

        $this->actingAs($this->super)->post(route('admin.staff.rejoin', $member->id), ['joined_on' => now()->toDateString()])->assertSessionHas('success');
        $this->assertFalse($member->fresh()->hasLogin());
        $this->post(route('admin.staff.access.give', $member->id), ['staff_role_id' => $member->staff_role_id, 'login_email' => $user->email, 'password' => 'Again1234'])->assertSessionHasNoErrors();
        $this->assertTrue($member->fresh()->hasLogin());
    }

    public function test_archived_record_never_widens_access(): void
    {
        $member = $this->staff('content-editor');
        $member->delete();
        $this->assertSame([], AdminAccess::staffOf($member->user->fresh())->permissions());
        $this->actingAs($member->user->fresh())->getJson(route('admin.bookings.index'))->assertForbidden();
    }

    // ── Attendance ───────────────────────────────────────────────────────────

    public function test_check_in_and_out_use_office_time_also_past_midnight(): void
    {
        $member = $this->staff('support-agent', ['shift_start' => '18:00', 'shift_end' => '02:00']);
        $this->actingAs($member->user);
        Carbon::setTestNow(Carbon::parse('2026-12-21 18:05', 'Asia/Dhaka'));
        $this->post(route('admin.my.check-in'))->assertSessionHas('success');
        $this->post(route('admin.my.check-in'))->assertSessionHasErrors('attendance');
        Carbon::setTestNow(Carbon::parse('2026-12-22 02:05', 'Asia/Dhaka'));
        $this->post(route('admin.my.check-out'))->assertSessionHas('success');

        $day = $member->attendances()->sole();
        $this->assertSame(['2026-12-21', 'present', 480], [$day->work_date->toDateString(), $day->status, $day->worked_minutes]);

        Carbon::setTestNow(Carbon::parse('2026-12-22 18:16', 'Asia/Dhaka'));
        $this->post(route('admin.my.check-in'));
        $this->assertSame('late', $member->attendances()->whereDate('work_date', '2026-12-22')->value('status'));
    }

    public function test_hr_marks_a_day_but_not_their_own(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 20:00', 'Asia/Dhaka'));
        $hr    = $this->staff('hr-manager');
        $other = $this->staff('support-agent');
        $row   = ['status' => 'present', 'check_in' => '09:00', 'check_out' => '17:30'];
        $this->actingAs($hr->user)->post(route('admin.staff-attendance.save'), ['date' => '2026-12-21', 'rows' => [$hr->id => $row, $other->id => $row]])->assertSessionHasNoErrors();
        $this->assertSame(0, $hr->attendances()->count());
        $day = $other->attendances()->sole();
        $this->assertSame(510, $day->worked_minutes);
        $this->assertSame('03:00', $day->check_in->format('H:i')); // stored in UTC
        $this->post(route('admin.staff-attendance.save'), ['date' => '2026-12-22', 'rows' => [$other->id => $row]])->assertSessionHasErrors('date');
        $this->get(route('admin.staff-attendance.month'))->assertOk()->assertSee($other->name);
        $this->get(route('admin.staff-attendance.export'))->assertOk();
    }

    // ── Leave ────────────────────────────────────────────────────────────────

    public function test_leave_counts_working_days_checks_balance_and_fills_attendance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00', 'Asia/Dhaka'));
        $member = $this->staff('support-agent');
        $casual = StaffLeaveType::firstWhere('name', 'Casual leave');
        \App\Models\StaffHoliday::create(['holiday_date' => '2026-12-24', 'name' => 'Holiday']);
        $ask = ['leave_type_id' => $casual->id, 'from_date' => '2026-12-23', 'to_date' => '2026-12-26', 'reason' => 'Family'];

        $this->actingAs($member->user)->post(route('admin.my.leave.store'), $ask)->assertSessionHasNoErrors();
        $leave = StaffLeaveRequest::sole();
        $this->assertSame(2.0, $leave->days); // 24 holiday, 25 Friday
        $this->post(route('admin.my.leave.store'), $ask)->assertSessionHasErrors('from_date');
        $this->postJson(route('admin.staff-leave.decide', $leave->id), ['decision' => 'approve'])->assertForbidden();

        $hr = $this->staff('hr-manager');
        $this->assertSame(1, \App\Services\SidebarBadgeService::getAdminCounts($hr->user_id, true)['waiting_leave']);
        $this->assertSame(0, \App\Services\SidebarBadgeService::getAdminCounts($member->user_id, true)['waiting_leave']);
        \Illuminate\Support\Facades\Notification::fake();
        $this->actingAs($hr->user)->post(route('admin.staff-leave.decide', $leave->id), ['decision' => 'reject'])->assertSessionHasErrors('decision_note');
        $this->post(route('admin.staff-leave.decide', $leave->id), ['decision' => 'approve'])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Notification::assertSentOnDemand(\App\Notifications\StaffLeaveDecided::class, fn ($mail, $via, $to) => $mail->status === 'approved' && $to->routes['mail'] === $member->user->email && str_contains((string) $mail->toMail($to)->render(), 'approved'));
        $this->assertSame(['2026-12-23', '2026-12-26'], StaffAttendance::where('status', 'leave')->orderBy('work_date')->get()->map(fn ($a) => $a->work_date->toDateString())->all());
        $this->post(route('admin.staff-leave.decide', $leave->id), ['decision' => 'approve'])->assertSessionHasErrors('leave');

        // approved days still ahead are not part of "This month" so far
        $this->actingAs($member->user)->get(route('admin.my.index'))->assertOk()->assertViewHas('recent', fn ($rows) => $rows->isEmpty());

        $casual->update(['days_per_year' => 2]);
        $this->actingAs($member->user)->post(route('admin.my.leave.store'), ['from_date' => '2026-12-28', 'to_date' => '2026-12-28'] + $ask)->assertSessionHasErrors('leave_type_id');

        $this->actingAs($hr->user)->post(route('admin.staff-leave.cancel', $leave->id))->assertSessionHasNoErrors();
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_hr_cannot_approve_their_own_leave(): void
    {
        $hr = $this->staff('hr-manager');
        $leave = $hr->leaveRequests()->create(['leave_type_id' => 1, 'from_date' => '2026-12-28', 'to_date' => '2026-12-28', 'days' => 1, 'reason' => 'x', 'status' => 'pending']);
        $this->actingAs($hr->user)->post(route('admin.staff-leave.decide', $leave->id), ['decision' => 'approve'])->assertSessionHasErrors('leave');
        $this->assertSame('pending', $leave->fresh()->status);
    }

    // ── Payroll ──────────────────────────────────────────────────────────────

    public function test_salary_from_draft_to_ledger_exactly_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00', 'Asia/Dhaka'));
        $member = $this->staff('support-agent', ['basic_salary' => 24000, 'house_allowance' => 6000]);
        foreach (['2026-11-03', '2026-11-04'] as $date) {
            $member->attendances()->create(['work_date' => $date, 'status' => 'absent']);
        }
        $accountant = $this->staff('accountant', ['basic_salary' => 30000]);
        $this->actingAs($accountant->user);

        $this->post(route('admin.staff-payroll.advances.store'), ['staff_member_id' => $member->id, 'amount' => 5000, 'monthly_recovery' => 3000, 'given_on' => '2026-11-10', 'payment_method' => 'cash'])->assertSessionHasNoErrors();
        $this->post(route('admin.staff-payroll.generate'), ['month' => '2026-11'])->assertSessionHas('success');
        $slip = StaffPayslip::firstWhere('staff_member_id', $member->id);
        $this->assertEquals(2000, $slip->unpaid_deduction);                 // 30000 / 30 × 2
        $this->assertEquals(25000, $slip->net);                             // 30000 − 2000 − 3000

        $this->put(route('admin.staff-payroll.update', $slip->id), ['bonus' => 1500, 'other_deduction' => 500])->assertSessionHasNoErrors();
        $this->post(route('admin.staff-payroll.generate'), ['month' => '2026-11']);
        $this->assertEquals(26000, $slip->fresh()->net); // the manual figures survive a recalculation

        $this->post(route('admin.staff-payroll.pay', $slip->id), ['payment_method' => 'bank'])->assertSessionHasErrors('payslip');
        $this->post(route('admin.staff-payroll.approve', $slip->id))->assertSessionHasNoErrors();
        $this->put(route('admin.staff-payroll.update', $slip->id), ['bonus' => 99999])->assertSessionHasErrors('payslip');
        $this->post(route('admin.staff-payroll.pay', $slip->id), ['payment_method' => 'bank', 'payment_reference' => 'TX1'])->assertSessionHasNoErrors();
        $this->post(route('admin.staff-payroll.pay', $slip->id), ['payment_method' => 'bank'])->assertSessionHasErrors('payslip');

        $line = AccountingLedger::where('category', 'staff_salary')->sole();
        $this->assertSame('debit', $line->type);
        $this->assertEquals(26000, $line->net_amount);
        $this->assertEquals(3000, $member->advances()->sole()->recovered);
        // the finance overview counts the salary and the advance as cost, and shows a loss as a loss
        $kpis = app(\App\Services\AccountingService::class)->getOverviewKPIs();
        $this->assertEquals(26000 + $member->advances()->sole()->amount, $kpis['staff_cost']);
        $this->assertEquals(-$kpis['staff_cost'], $kpis['net_profit']);

        Carbon::setTestNow(Carbon::parse('2026-12-31 12:00', 'Asia/Dhaka'));
        app(Payroll::class)->prepare('2026-12');
        $this->assertEquals(2000, $member->payslips()->firstWhere('month', '2026-12')->advance_deduction);

        // Not your own salary.
        $own = $accountant->payslips()->firstWhere('month', '2026-11');
        $this->post(route('admin.staff-payroll.approve', $own->id))->assertSessionHasErrors('payslip');

        $this->get(route('admin.staff-payroll.index', ['month' => '2026-11']))->assertOk();
        $this->get(route('admin.staff-payroll.show', $slip->id))->assertOk()->assertSee('26,000.00');
        $this->get(route('admin.staff-payroll.export', ['month' => '2026-11']))->assertOk();
        $this->actingAs($member->user)->get(route('admin.my.payslip', $slip->id))->assertOk();
        $this->get(route('admin.my.payslip', $own->id))->assertNotFound();
    }

    public function test_a_month_is_paid_by_days_employed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00', 'Asia/Dhaka'));
        $joined = $this->staff('support-agent', ['basic_salary' => 30000, 'joined_on' => '2026-11-16']);
        $left   = $this->staff('support-agent', ['basic_salary' => 30000, 'status' => 'resigned', 'left_on' => '2026-11-10']);
        $gone   = $this->staff('support-agent', ['basic_salary' => 30000, 'status' => 'resigned', 'left_on' => '2026-10-31']);
        app(Payroll::class)->prepare('2026-11');
        $this->assertEquals(15000, $joined->payslips()->sole()->net);
        $this->assertEquals(10000, $left->payslips()->sole()->net);
        $this->assertSame(0, $gone->payslips()->count());
    }

    public function test_hr_prepares_but_does_not_pay_and_cannot_raise_their_own_salary(): void
    {
        $hr = $this->staff('hr-manager', ['basic_salary' => 10000]);
        $this->actingAs($hr->user)->put(route('admin.staff.update', $hr->id), $this->payload(['email' => $hr->user->email, 'basic_salary' => 900000]));
        $this->assertEquals(10000, $hr->fresh()->basic_salary);
        $this->postJson(route('admin.staff-payroll.pay', 1), ['payment_method' => 'cash'])->assertForbidden();
    }

    public function test_salary_and_nid_are_hidden_from_staff_who_only_see_the_list(): void
    {
        $member = $this->staff('support-agent', ['basic_salary' => 43210, 'nid_number' => '1990123456789']);
        $this->assertStringNotContainsString('1990123456789', (string) \DB::table('staff_members')->where('id', $member->id)->value('nid_number'));
        $this->actingAs($this->staff('operations-manager')->user)->get(route('admin.staff.show', $member->id))->assertOk()->assertDontSee('43,210')->assertDontSee('1990123456789');
        $this->actingAs($this->super)->get(route('admin.staff.show', $member->id))->assertOk()->assertSee('43,210')->assertSee('1990123456789');
    }

    // ── Documents and pages ──────────────────────────────────────────────────

    public function test_documents_are_private(): void
    {
        Storage::fake('local');
        $member = $this->staff('support-agent');
        $this->actingAs($this->super)->post(route('admin.staff.documents.store', $member->id), ['type' => 'nid', 'file' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();
        $this->post(route('admin.staff.documents.store', $member->id), ['type' => 'nid', 'file' => UploadedFile::fake()->create('x.php', 1, 'text/x-php')])->assertSessionHasErrors('file');
        $document = $member->documents()->sole();
        Storage::disk('local')->assertExists($document->path);
        $this->get(route('admin.staff.documents.show', $document->id))->assertOk()->assertDownload('nid.pdf');
        $this->actingAs($member->user)->getJson(route('admin.staff.documents.show', $document->id))->assertForbidden();
        $this->actingAs($this->super)->delete(route('admin.staff.documents.destroy', $document->id));
        Storage::disk('local')->assertMissing($document->path);
    }

    public function test_every_staff_page_opens(): void
    {
        $member = $this->staff('accountant', ['basic_salary' => 1000]);
        $plain  = $this->staff('accountant', ['user_id' => null]);
        $this->actingAs($this->super);
        foreach (['staff.index', 'staff.create', 'staff-roles.index', 'staff-roles.create', 'staff-departments.index', 'staff-attendance.index', 'staff-attendance.month', 'staff-leave.index', 'staff-payroll.index', 'staff.export', 'my.index', 'my.password'] as $name) {
            $this->get(route("admin.{$name}"))->assertOk();
        }
        foreach ([$member, $plain] as $m) {
            foreach (['staff.show', 'staff.edit', 'staff.access.show'] as $name) {
                $this->get(route("admin.{$name}", $m->id))->assertOk();
            }
        }
        $this->get(route('admin.staff-roles.edit', $member->staff_role_id))->assertOk()->assertSee('Payout Approvals');
        $this->get(route('admin.users.show', $member->user_id))->assertOk()->assertSee('Open staff record');
        $this->get(route('admin.staff.index', ['q' => $member->employee_code]))->assertSee($member->name)->assertDontSee($plain->name);
        $this->actingAs($member->user)->get(route('admin.my.index'))->assertOk()->assertSee('Check in');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Models\StaffRole;
use App\Services\Auth\AdminAccess;
use App\Services\Auth\TwoFactorService;
use App\Services\Staff\StaffAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** One person's role, personal ticks, password and sign-ins. */
class StaffAccessController extends Controller
{
    public function __construct(private readonly StaffAccounts $accounts)
    {
    }

    public function show(Request $request, int $member, TwoFactorService $twoFactor): View
    {
        $member = StaffMember::with(['role', 'user'])->findOrFail($member);
        $actor  = $request->user();

        return view('admin.staff.access', [
            'member'    => $member,
            'mayManage' => $member->isWorking() && $this->accounts->mayManage($actor, $member) && AdminAccess::can($actor, 'staff-access.edit'),
            'roles'     => StaffRole::orderBy('name')->get()->filter(fn ($role) => $role->id === $member->staff_role_id || $this->accounts->mayGiveRole($actor, $role)),
            'groups'    => AdminAccess::groups(),
            'held'      => $member->permissions(),
            'grantable' => array_values(array_filter(AdminAccess::all(), fn ($p) => AdminAccess::can($actor, $p))),
            'twoFactor' => $member->hasLogin() && $twoFactor->enabledFor($member->user),
        ]);
    }

    public function update(Request $request, int $member): RedirectResponse
    {
        $member = $this->manageable($request, $member);
        $data = $request->validate([
            'staff_role_id' => 'required|exists:staff_roles,id',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|max:80',
        ]);
        $role = StaffRole::findOrFail($data['staff_role_id']);
        if (! $this->accounts->mayGiveRole($request->user(), $role)) {
            return back()->with('error', "You cannot give the role {$role->name}: it can do more than your own account.");
        }

        $this->accounts->setRole($member, $role, $data['permissions'] ?? [], $request->user());

        return back()->with('success', "Access of {$member->name} saved. It applies from their next click.");
    }

    public function give(Request $request, int $member): RedirectResponse
    {
        $member = $this->manageable($request, $member);
        if ($member->hasLogin()) {
            return back()->with('error', 'This person already has a panel login.');
        }
        $data = $request->validate([
            'staff_role_id' => 'required|exists:staff_roles,id',
            'login_email'   => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->user_id)],
            'password'      => ['required', Password::min(8)->letters()->numbers()],
        ], ['login_email.unique' => 'This e-mail already has an account on the site. Use another e-mail for the staff login.']);
        $role = StaffRole::findOrFail($data['staff_role_id']);
        if (! $this->accounts->mayGiveRole($request->user(), $role)) {
            return back()->with('error', "You cannot give the role {$role->name}: it can do more than your own account.");
        }

        $email = strtolower($data['login_email']);
        $this->accounts->giveLogin($member, $role, ['email' => $email, 'password' => $data['password'], 'user_id' => null], $request->user());

        return back()->with('success', "{$member->name} can sign in now.")->with('credentials', ['email' => $email, 'password' => $data['password']]);
    }

    public function take(Request $request, int $member): RedirectResponse
    {
        $member = $this->withLogin($request, $member);
        $this->accounts->takeLogin($member);

        return back()->with('success', "{$member->name} can no longer sign in. The employee record stays.");
    }

    public function password(Request $request, int $member): RedirectResponse
    {
        $member = $this->withLogin($request, $member);
        $data   = $request->validate(['password' => ['required', Password::min(8)->letters()->numbers()]]);
        $this->accounts->resetPassword($member, $data['password']);

        return back()->with('success', 'New password set. It must be changed at the next sign-in.')
            ->with('credentials', ['email' => $member->user->email, 'password' => $data['password']]);
    }

    public function resetTwoFactor(Request $request, int $member): RedirectResponse
    {
        $member = $this->withLogin($request, $member);
        $this->accounts->resetTwoFactor($member);

        return back()->with('success', "Two-step sign-in of {$member->name} is off. They can set it up again on their new phone.");
    }

    public function signOut(Request $request, int $member): RedirectResponse
    {
        $member = $this->withLogin($request, $member);
        $this->accounts->signOut($member);

        return back()->with('success', "{$member->name} is signed out of every device.");
    }

    private function manageable(Request $request, int $id): StaffMember
    {
        $member = StaffMember::with(['role', 'user'])->findOrFail($id);
        abort_unless($member->isWorking(), 422, 'This person no longer works here.');
        abort_unless($this->accounts->mayManage($request->user(), $member), 403, 'You cannot change the access of this person.');

        return $member;
    }

    private function withLogin(Request $request, int $id): StaffMember
    {
        $member = $this->manageable($request, $id);
        abort_unless($member->hasLogin(), 422, 'This person has no panel login.');

        return $member;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Http\Controllers\Admin\Concerns\ChangesPmsHotels;
use App\Http\Controllers\Controller;
use App\Models\PmsHotel;
use App\Models\PmsPackage;
use App\Services\Pms\HotelAccounts;
use App\Services\Pms\PmsClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Super admin: what one hotel sees in its PMS, what its roles may do, and who may sign in. */
class PmsControlController extends Controller
{
    use ChangesPmsHotels;

    public function __construct(private readonly HotelAccounts $accounts)
    {
    }

    public function show(Request $request, PmsHotel $hotel, PmsClient $client)
    {
        $tab    = in_array($request->query('tab'), ['roles', 'staff'], true) && $hotel->state === PmsHotel::OPEN ? $request->query('tab') : 'menus';
        $access = $failed = null;
        if ($tab !== 'menus') {
            try {
                $access = $this->accounts->access($hotel);
            } catch (PmsRefused | PmsUnreachable $e) {
                $failed = $e->getMessage();
            }
        }
        $roles = collect($access['roles'] ?? [])->keyBy('key');

        return view('admin.pms.control', [
            'hotel'       => $hotel,
            'tab'         => $tab,
            'configured'  => $client->isConfigured(),
            'failed'      => $failed,
            'roles'       => $roles,
            'role'        => $roles->get((string) $request->query('role')) ?? $roles->firstWhere('key', '!=', 'HOTEL_OWNER'),
            'permissions' => collect($access['permissions'] ?? [])->groupBy('module'),
            'staff'       => $access['users'] ?? [],
        ]);
    }

    public function saveMenus(Request $request, PmsHotel $hotel): RedirectResponse
    {
        $data = $request->validate(PmsHotelController::menuRules());

        return $this->attempt($hotel, function () use ($hotel, $data) {
            $this->accounts->update($hotel, PmsPackage::menusFrom($data['modules'], $data['menus'] ?? []));
            $this->log('pms_menus_changed', $hotel, "Menus of {$hotel->code} changed");

            return 'Menus saved. The hotel sees the change on its next page.';
        }, to: $this->tab($hotel, 'menus'));
    }

    public function saveRole(Request $request, PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        $data = $request->validate([
            'key'           => 'nullable|string|max:30',
            'name'          => 'required_without:key|nullable|string|max:60',
            'permissions'   => 'nullable|array|max:200',
            'permissions.*' => 'string|max:60',
        ]);
        $role = empty($data['key'])
            ? ['name' => $data['name'], 'permissions' => ['dashboard.view']]
            : ['key' => $data['key'], 'permissions' => $data['permissions'] ?? []];

        return $this->attempt($hotel, function () use ($hotel, $role) {
            $this->accounts->saveRole($hotel, $role);
            $name = $role['key'] ?? $role['name'];
            $this->log('pms_role_saved', $hotel, "Role {$name} of {$hotel->code} saved");

            return isset($role['key']) ? 'Permissions saved.' : 'Role made. Choose it in the list and set what it can do.';
        }, to: $this->tab($hotel, 'roles', ['role' => $data['key'] ?? null]));
    }

    public function deleteRole(PmsHotel $hotel, string $key): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);

        return $this->attempt($hotel, function () use ($hotel, $key) {
            $this->accounts->deleteRole($hotel, $key);
            $this->log('pms_role_removed', $hotel, "Role {$key} of {$hotel->code} removed or reset");

            return 'Done.';
        }, to: $this->tab($hotel, 'roles'));
    }

    public function addStaff(Request $request, PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        $data = $request->validateWithBag('staff', $this->personRules() + ['password' => 'required|string|min:8|max:100']);

        return $this->attempt($hotel, function () use ($hotel, $data) {
            $this->accounts->addStaff($hotel, $data);
            $this->log('pms_staff_added', $hotel, "Staff {$data['email']} added to {$hotel->code}");

            return "{$data['name']} can sign in now with {$data['email']}.";
        }, to: $this->tab($hotel, 'staff'));
    }

    /** Details, role and password from the form, or only the ban switch from the row menu. */
    public function updateStaff(Request $request, PmsHotel $hotel, int $user): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        if ($request->has('is_active')) {
            $data = ['is_active' => (bool) $request->validate(['is_active' => 'required|boolean'])['is_active']];
        } else {
            $data = $request->validateWithBag('staff', $this->personRules() + ['password' => 'nullable|string|min:8|max:100']);
            if (empty($data['password'])) {
                unset($data['password']);
            }
        }

        return $this->attempt($hotel, function () use ($hotel, $user, $data) {
            $this->accounts->updateStaff($hotel, $user, $data);
            $what = isset($data['is_active']) ? ($data['is_active'] ? 'allowed' : 'banned') : "{$data['email']} changed" . (isset($data['password']) ? ', new password' : '');
            $this->log('pms_staff_changed', $hotel, "Staff {$user} of {$hotel->code}: {$what}");

            return match (true) {
                isset($data['password'])   => 'Saved. The new password works now; older sign-ins are closed.',
                ! isset($data['is_active']) => 'Saved.',
                $data['is_active']         => 'This person can sign in again.',
                default                    => 'This person is signed out and cannot sign in.',
            };
        }, to: $this->tab($hotel, 'staff'));
    }

    private function personRules(): array
    {
        return ['name' => 'required|string|max:100', 'email' => 'required|email|max:255', 'phone' => 'nullable|string|max:30', 'role' => 'required|string|max:30'];
    }

    public function staffPasswordLink(PmsHotel $hotel, int $user): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);

        return $this->attempt($hotel, function () use ($hotel, $user) {
            $answer = $this->accounts->staffPasswordLink($hotel, $user);
            session()->flash('password_link', $answer['password_link']);
            $this->log('pms_password_link', $hotel, "New password link made for {$answer['email']} of {$hotel->code}");

            return "Give this link only to {$answer['email']}.";
        }, to: $this->tab($hotel, 'staff'));
    }

    private function tab(PmsHotel $hotel, string $tab, array $more = []): string
    {
        return route('admin.pms.control.show', [$hotel, 'tab' => $tab] + array_filter($more));
    }
}

<?php

namespace App\Support;

use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Decides what a staff member may do: role permissions, limited by the hotel's modules.
 */
class AccessControl
{
    /** @var array<int, Collection<string, HotelRole>> */
    private array $customRoles = [];

    public function allows(User $user, string $permission): bool
    {
        // Permission names contain dots, so the config array is read directly.
        $module = config('pms.permissions')[$permission][0] ?? null;

        if ($module === null || ! $user->is_active || ! $user->hotel_id) {
            return false;
        }

        $menu = config('pms.menu_permissions')[$permission] ?? null;

        return $user->hotel?->hasModule($module) === true
            && ($menu === null || $user->hotel->hasMenu($menu))
            && in_array($permission, $this->permissionsFor((int) $user->hotel_id, $user->role), true);
    }

    /** @return list<string> */
    public function permissionsFor(int $hotelId, ?string $role): array
    {
        return $this->roles($hotelId)[$role]['permissions'] ?? [];
    }

    /**
     * Every role a hotel can give to staff, built-in ones first.
     *
     * @return array<string, array{key: string, name: string, description: ?string, permissions: list<string>, builtin: bool}>
     */
    public function roles(int $hotelId): array
    {
        $all = array_keys(config('pms.permissions'));
        $custom = $this->customRoles[$hotelId] ??= HotelRole::withoutGlobalScopes()
            ->where('hotel_id', $hotelId)->orderBy('name')->get()->keyBy('key');

        $roles = [];
        foreach (config('pms.roles') as $key => $role) {
            $changed = $key === 'HOTEL_OWNER' ? null : $custom->get($key);
            $permissions = $changed ? $changed->permissions : $role['permissions'];
            $roles[$key] = [
                'key' => $key,
                'name' => $role['name'],
                'description' => $changed?->description,
                'permissions' => $permissions === ['*'] ? $all : array_values(array_intersect($all, $permissions)),
                'builtin' => true,
            ];
        }
        foreach ($custom as $key => $role) {
            $roles[$key] ??= [
                'key' => $key,
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => array_values(array_intersect($all, $role->permissions)),
                'builtin' => false,
            ];
        }

        return $roles;
    }

    /**
     * Roles this person may give to others: never more power than they hold themselves.
     *
     * @return array<string, array<string, mixed>>
     */
    public function assignableRoles(User $actor): array
    {
        $own = $this->permissionsFor((int) $actor->hotel_id, $actor->role);

        return array_filter(
            $this->roles((int) $actor->hotel_id),
            fn (array $role) => $actor->role === 'HOTEL_OWNER'
                || ($role['key'] !== 'HOTEL_OWNER' && array_diff($role['permissions'], $own) === [])
        );
    }

    /** Can $actor edit, disable or remove $target's account? */
    public function canManage(User $actor, User $target): bool
    {
        return (int) $actor->hotel_id === (int) $target->hotel_id
            && $actor->isNot($target)
            && array_key_exists($target->role, $this->assignableRoles($actor) + $this->unknownRole($actor, $target));
    }

    public function forget(int $hotelId): void
    {
        unset($this->customRoles[$hotelId]);
    }

    /** Someone left on a role that no longer exists can still be managed. */
    private function unknownRole(User $actor, User $target): array
    {
        return isset($this->roles((int) $actor->hotel_id)[$target->role]) ? [] : [$target->role => true];
    }
}

<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PrimeBooking\HotelProvisioner;
use App\Support\AccessControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Password;

/** Roles, permissions and staff sign-ins of one hotel, for Prime Booking's super admin. */
class HotelAccessController extends Controller
{
    /** What the activity log keeps of a person. */
    private const SHOWN = ['name', 'email', 'phone', 'role', 'is_active'];

    public function __construct(private readonly AccessControl $access) {}

    public function show(Hotel $hotel): JsonResponse
    {
        return $this->answer($hotel);
    }

    /** Make a role, or change what a role may do. */
    public function saveRole(Request $request, Hotel $hotel): JsonResponse
    {
        $data = $request->validate([
            'key' => 'nullable|string|max:30',
            'name' => 'required_without:key|nullable|string|max:60',
            'permissions' => 'present|array',
            'permissions.*' => ['string', Rule::in(array_keys(config('pms.permissions')))],
        ]);
        $roles = $this->access->roles($hotel->id);

        if (empty($data['key'])) {
            $key = substr(strtoupper(Str::slug($data['name'], '_')), 0, 30);
            abort_if($key === '' || $key === 'SUPERADMIN' || isset($roles[$key]), 422, 'A role with this name already exists or the name cannot be used.');
            $role = ['name' => $data['name'], 'description' => null, 'permissions' => []];
        } else {
            $key = $data['key'];
            abort_if($key === 'HOTEL_OWNER', 422, 'The owner role always has full access.');
            abort_unless(isset($roles[$key]), 404, 'This role does not exist.');
            $role = $roles[$key];
        }

        $saved = HotelRole::withoutGlobalScopes()->updateOrCreate(
            ['hotel_id' => $hotel->id, 'key' => $key],
            ['name' => $role['name'], 'description' => $role['description'], 'permissions' => array_values(array_unique($data['permissions']))],
        );
        $this->access->forget($hotel->id);
        AuditService::log($hotel->id, 'ROLE_SAVED_BY_PLATFORM', $saved, ['permissions' => $role['permissions']]);

        return $this->answer($hotel);
    }

    /** Remove a role the hotel made, or put a built-in role back as it was. */
    public function deleteRole(Hotel $hotel, string $key): JsonResponse
    {
        $role = HotelRole::withoutGlobalScopes()->where('hotel_id', $hotel->id)->where('key', $key)->firstOrFail();
        abort_if(! array_key_exists($key, config('pms.roles')) && $this->staff($hotel)->where('role', $key)->exists(),
            422, 'Give the staff with this role another role first.');

        $role->delete();
        $this->access->forget($hotel->id);
        AuditService::log($hotel->id, 'ROLE_REMOVED_BY_PLATFORM', $role);

        return $this->answer($hotel);
    }

    public function storeUser(Request $request, Hotel $hotel): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'role' => ['required', $this->roleRule($hotel)],
            'password' => ['required', 'string', Password::defaults()],
        ], ['email.unique' => 'This e-mail is already used in the PMS.']);

        $person = User::create([...$data, 'hotel_id' => $hotel->id, 'is_active' => true]);
        AuditService::log($hotel->id, 'STAFF_ADDED_BY_PLATFORM', $person, null, $person->only(self::SHOWN));

        return $this->answer($hotel);
    }

    /** Change one person's details, role or password, or ban and allow them. */
    public function updateUser(Request $request, Hotel $hotel, int $user): JsonResponse
    {
        $this->staff($hotel)->findOrFail($user);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => 'sometimes|nullable|string|max:30',
            'is_active' => 'sometimes|required|boolean',
            'role' => ['sometimes', 'required', $this->roleRule($hotel)],
            'password' => ['sometimes', 'required', 'string', Password::defaults()],
        ], ['email.unique' => 'This e-mail is already used in the PMS.']);

        DB::transaction(function () use ($hotel, $user, $data) {
            // Locked, so two changes at the same time cannot leave the hotel without an owner.
            $owners = $this->staff($hotel)->where('role', 'HOTEL_OWNER')->where('is_active', true)->lockForUpdate()->pluck('id');
            $person = $this->staff($hotel)->findOrFail($user);
            $stillOwner = ($data['is_active'] ?? $person->is_active) && ($data['role'] ?? $person->role) === 'HOTEL_OWNER';
            abort_if(! $stillOwner && $owners->all() === [$person->id], 422, 'The hotel needs at least one active owner. To stop the whole hotel, ban the hotel.');

            $old = $person->only(self::SHOWN);
            $person->update($data);
            if (! $person->is_active || isset($data['password'])) {
                $person->tokens()->delete();
                DB::table('sessions')->where('user_id', $person->id)->delete();
            }
            // The log says that the password changed, never what it is.
            AuditService::log($hotel->id, 'STAFF_CHANGED_BY_PLATFORM', $person, $old, $person->only(self::SHOWN) + ['password_changed' => isset($data['password'])]);
        });

        return $this->answer($hotel);
    }

    public function passwordLink(Hotel $hotel, int $user, HotelProvisioner $provisioner): JsonResponse
    {
        $person = $this->staff($hotel)->findOrFail($user);
        abort_unless($person->is_active, 422, 'This person is banned. Allow them first.');
        AuditService::log($hotel->id, 'PASSWORD_LINK_BY_PLATFORM', $person, null, ['email' => $person->email]);

        return response()->json(['success' => true, 'email' => $person->email, 'password_link' => $provisioner->passwordLink($person)]);
    }

    private function roleRule(Hotel $hotel): In
    {
        return Rule::in(array_keys($this->access->roles($hotel->id)));
    }

    private function staff(Hotel $hotel)
    {
        return User::withoutGlobalScopes()->where('hotel_id', $hotel->id);
    }

    private function answer(Hotel $hotel): JsonResponse
    {
        $counts = $this->staff($hotel)->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $changed = HotelRole::withoutGlobalScopes()->where('hotel_id', $hotel->id)->pluck('key')->all();

        return response()->json(['success' => true, 'data' => [
            'permissions' => collect(config('pms.permissions'))->map(fn (array $p, string $key) => ['key' => $key, 'module' => $p[0], 'label' => $p[1]])->values(),
            'roles' => collect($this->access->roles($hotel->id))->map(fn (array $role) => [
                ...$role, 'staff' => (int) ($counts[$role['key']] ?? 0), 'changed' => in_array($role['key'], $changed, true),
            ])->values(),
            'users' => $this->staff($hotel)->orderByDesc('is_active')->orderBy('name')->limit(1000)->get()->map(fn (User $u) => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role,
                'is_active' => (bool) $u->is_active, 'last_seen_at' => $u->last_seen_at ? \Carbon\CarbonImmutable::parse($u->last_seen_at)->toIso8601String() : null,
            ]),
        ]]);
    }
}

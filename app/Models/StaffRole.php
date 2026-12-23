<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Auth\AdminAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A job in the company and the admin panel ticks that come with it. */
class StaffRole extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'color', 'permissions', 'full_access', 'is_system'];

    protected $casts = ['permissions' => 'array', 'full_access' => 'boolean', 'is_system' => 'boolean'];

    public function members(): HasMany
    {
        return $this->hasMany(StaffMember::class);
    }

    /** @return list<string> */
    public function permissionList(): array
    {
        return $this->full_access ? AdminAccess::all() : AdminAccess::clean($this->permissions ?? []);
    }

    /** The ticks config/staff-roles.php gives a ready-made role. @return list<string> */
    public static function defaultPermissions(string $slug): array
    {
        $items = AdminAccess::items();
        $list  = [];
        foreach ((array) config("staff-roles.{$slug}.permissions", []) as $item => $abilities) {
            foreach ($abilities === '*' ? array_keys($items[$item]['abilities']) : $abilities as $ability) {
                $list[] = "{$item}.{$ability}";
            }
        }

        return AdminAccess::clean($list);
    }

    public static function createDefault(string $slug): self
    {
        $role = (array) config("staff-roles.{$slug}");

        return self::firstOrCreate(['slug' => $slug], [
            'name'        => $role['name'],
            'description' => $role['description'],
            'color'       => $role['color'],
            'full_access' => $role['full_access'] ?? false,
            'is_system'   => true,
            'permissions' => self::defaultPermissions($slug),
        ]);
    }
}

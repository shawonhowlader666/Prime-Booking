<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A PMS package sold to hotels: a monthly price and the menus that come with it. */
class PmsPackage extends Model
{
    protected $fillable = ['name', 'description', 'monthly_fee', 'modules', 'menus_off', 'is_active'];

    protected $casts = ['monthly_fee' => 'decimal:2', 'modules' => 'array', 'menus_off' => 'array', 'is_active' => 'boolean'];

    public function hotels(): HasMany
    {
        return $this->hasMany(PmsHotel::class, 'package_id');
    }

    /**
     * The menu tick boxes of a form, as they are stored. Menus of a module that is off are not listed,
     * so they are all there when the module is switched on later.
     *
     * @return array{modules: list<string>, menus_off: list<string>}
     */
    public static function menusFrom(array $modules, array $menus): array
    {
        $modules = array_values(array_unique(['core', ...$modules]));
        $all     = collect(config('pms.menus'))->only($modules)->flatMap(fn (array $list) => array_keys($list));

        return ['modules' => $modules, 'menus_off' => $all->diff($menus)->values()->all()];
    }
}

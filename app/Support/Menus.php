<?php

namespace App\Support;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Which menu a page or API address belongs to, so a menu that is off is closed and not only hidden. */
class Menus
{
    public const REFUSED = 'This is not in your plan. Contact Prime Booking to add it.';

    /** Menu key of a route name, or null for pages every hotel has. */
    public static function forRoute(?string $name, ?string $list = null): ?string
    {
        if ($name === null) {
            return null;
        }
        $name = str_starts_with($name, 'lists.') ? 'list:'.$list : $name;

        return self::find('routes', $name);
    }

    public static function allows(Hotel $hotel, Request $request): bool
    {
        $menu = $request->is('api/*')
            ? self::find('api', Str::after($request->path(), 'api/v1/'))
            : self::forRoute($request->route()?->getName(), $request->route('list'));

        return $menu === null || $hotel->hasMenu($menu);
    }

    private static function find(string $kind, string $value): ?string
    {
        foreach (config('pms.menus') as $key => $menu) {
            if (Str::is($menu[$kind] ?? [], $value)) {
                return $key;
            }
        }

        return null;
    }
}

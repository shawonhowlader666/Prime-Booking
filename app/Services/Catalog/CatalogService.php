<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\CatalogOption;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reads and grows the reusable option lists behind the listing forms.
 *
 * Every value a form saves goes through resolve(): a value already on the list
 * comes back with the list's spelling, a new one is added to the list once.
 * That is what keeps "AC", "ac " and "Ac" from becoming three amenities.
 */
class CatalogService
{
    /** @var array<string, Collection<int, CatalogOption>>|null all options, grouped (per request) */
    private ?array $byGroup = null;

    /** Active options of one list, in display order. */
    public function options(string $group): Collection
    {
        return $this->all($group)->where('is_active', true)->values();
    }

    /** Every option of one list, hidden ones included. */
    public function all(string $group): Collection
    {
        $this->load();

        return $this->byGroup[$group] ?? collect();
    }

    /**
     * Property type keys a search-bar tab or a `?type=` value stands for. A tab gives the types an
     * admin listed under it (possibly none); a type key or its plural gives that one type.
     * Null means the value names nothing, so no type filter applies.
     *
     * @return list<string>|null
     */
    public function propertyTypeKeysFor(string $value): ?array
    {
        $v   = mb_strtolower(trim($value));
        $tab = CatalogOption::SEARCH_TAB_ALIASES[$v] ?? (in_array($v, ['ship', 'ships'], true) ? 'sundarban_ship' : $v);
        $all = $this->all(CatalogOption::PROPERTY_TYPE);

        if (isset(CatalogOption::SEARCH_TABS[$tab])) {
            return $all->filter(fn (CatalogOption $o) => in_array($tab, $o->searchTabs(), true))->pluck('slug')->values()->all();
        }

        foreach ([$v, rtrim($v, 's')] as $key) {
            if ($key !== '' && $all->firstWhere('slug', $key)) {
                return [$key];
            }
        }

        return null;
    }

    /** @return list<string> keys of the property types an admin marked as an entire home */
    public function entireHomeTypeKeys(): array
    {
        return $this->all(CatalogOption::PROPERTY_TYPE)
            ->filter(fn (CatalogOption $o) => $o->isEntireHome())
            ->pluck('slug')->values()->all();
    }

    /** Guest-facing name of a stored property type: the list's label, else the stored text itself. */
    public function propertyTypeLabel(?string $stored): string
    {
        $key = mb_strtolower(trim((string) $stored));

        return $this->all(CatalogOption::PROPERTY_TYPE)->firstWhere('slug', $key)?->label ?? trim((string) $stored);
    }

    /** @return list<string> */
    public function labels(string $group): array
    {
        return $this->options($group)->pluck('label')->all();
    }

    /**
     * The list's spelling of $value, adding it to the list when it is new.
     * Returns null for an empty value. $create = false only looks the value up.
     */
    public function resolve(string $group, ?string $value, bool $create = true): ?string
    {
        $option = $this->find($group, $value) ?? ($create ? $this->add($group, (string) $value) : null);
        if ($option) {
            return $option->label;
        }

        $clean = CatalogOption::cleanLabel((string) $value);

        return $clean === '' ? null : $clean;
    }

    /**
     * resolve() for a list of values; duplicates (in any spelling) are dropped, order kept.
     *
     * @param  iterable<mixed> $values
     * @return list<string>
     */
    public function resolveMany(string $group, iterable $values, int $max = 300): array
    {
        $out = [];
        foreach ($values as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $label = $this->resolve($group, (string) $value);
            if ($label !== null && !in_array(mb_strtolower($label), array_map('mb_strtolower', $out), true)) {
                $out[] = $label;
            }
            if (count($out) >= $max) {
                break;
            }
        }

        return $out;
    }

    /** The option matching a label, a slug or a legacy alias, hidden options included. */
    public function find(string $group, ?string $value): ?CatalogOption
    {
        $clean = CatalogOption::cleanLabel((string) $value);
        if ($clean === '') {
            return null;
        }

        $alias = CatalogOption::ALIASES[$group][mb_strtolower($clean)] ?? null;
        // Exact name first, then a stored key such as "property_views", then a legacy short alias.
        $slugs = array_unique(array_filter([
            CatalogOption::slugFor($clean),
            preg_match('/^[a-z0-9_]+$/', $clean) ? $clean : null,
            $alias ? CatalogOption::slugFor($alias) : null,
        ]));

        foreach ($slugs as $slug) {
            $hit = $this->all($group)->firstWhere('slug', $slug);
            if ($hit) {
                return $hit;
            }
        }

        return null;
    }

    /**
     * Photo gallery tabs as key => label, display order, "Other" always last.
     * Hidden tabs are included so photos already filed under them keep their tab.
     *
     * @return array<string, string>
     */
    public function galleryCategories(bool $activeOnly = false): array
    {
        $list = $activeOnly ? $this->options(CatalogOption::GALLERY_CATEGORY) : $this->all(CatalogOption::GALLERY_CATEGORY);
        $map  = $list->pluck('label', 'slug')->all();

        foreach (['property_views' => 'Property views', 'rooms' => 'Rooms', 'facilities' => 'Facilities', 'dining' => 'Dining'] as $key => $label) {
            if (!$activeOnly) {
                $map += [$key => $label];
            }
        }

        unset($map['other']);
        $map['other'] = $this->all(CatalogOption::GALLERY_CATEGORY)->firstWhere('slug', 'other')?->label ?? 'Other';

        return $map;
    }

    /** Gallery key for a posted category (key or label). New labels become new tabs. Empty means "Property views". */
    public function galleryKey(?string $value, bool $create = true): string
    {
        $option = $this->find(CatalogOption::GALLERY_CATEGORY, $value)
            ?? ($create ? $this->add(CatalogOption::GALLERY_CATEGORY, (string) $value) : null);

        return $option?->slug ?? 'property_views';
    }

    /** Add a value to a list (or return the existing one). */
    public function add(string $group, string $label, ?string $icon = null, ?int $sort = null, ?string $slug = null): ?CatalogOption
    {
        if (!CatalogOption::isGroup($group)) {
            return null;
        }

        $label = CatalogOption::cleanLabel($label);
        if ($label === '') {
            return null;
        }

        $slug ??= CatalogOption::slugFor($label);
        if ($existing = $this->all($group)->firstWhere('slug', $slug)) {
            return $existing;
        }

        try {
            $option = CatalogOption::create([
                'group'      => $group,
                'label'      => $label,
                'slug'       => $slug,
                'icon'       => $icon,
                'sort_order' => $sort ?? 500,
                'is_active'  => true,
                'created_by' => auth()->id(),
            ]);
        } catch (QueryException $e) {
            // Another request added the same value a moment ago.
            $option = CatalogOption::where('group', $group)->where('slug', $slug)->first();
            if (!$option) {
                throw $e;
            }
        }

        if ($this->byGroup !== null) {
            $this->byGroup[$group] = ($this->byGroup[$group] ?? collect())->push($option);
        }

        return $option;
    }

    public function flush(): void
    {
        $this->byGroup = null;
    }

    /**
     * Adds the standard choices of config/catalog-defaults.php that a list does not have yet
     * (matched by slug, so "Sea View" and "Sea view" are one option). Existing options keep
     * their label; one without an icon gets the standard icon. Nothing is selected on listings.
     *
     * @return int options added
     */
    public function loadDefaults(): int
    {
        $added = 0;
        foreach ((array) config('catalog-defaults', []) as $group => $options) {
            if (!CatalogOption::isGroup($group)) {
                continue;
            }

            $existing = CatalogOption::where('group', $group)->pluck('icon', 'slug')->all();
            $sort = (int) CatalogOption::where('group', $group)->max('sort_order');

            foreach ((array) $options as $label => $icon) {
                $label = CatalogOption::cleanLabel((string) $label);
                $slug  = CatalogOption::slugFor($label);
                if ($label === '' || $slug === '') {
                    continue;
                }

                if (array_key_exists($slug, $existing)) {
                    if ($icon && empty($existing[$slug])) {
                        CatalogOption::where('group', $group)->where('slug', $slug)->update(['icon' => $icon]);
                    }
                    continue;
                }

                CatalogOption::create([
                    'group' => $group, 'label' => $label, 'slug' => $slug, 'icon' => $icon,
                    'sort_order' => $sort += 10, 'is_active' => true,
                ]);
                $existing[$slug] = $icon;
                $added++;
            }
        }
        $this->flush();

        return $added;
    }

    /** Whether a label is one of the standard choices of its list (config/catalog-defaults.php). */
    public function isStandard(string $group, string $slug): bool
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach ((array) config('catalog-defaults', []) as $g => $options) {
                foreach (array_keys((array) $options) as $label) {
                    $map[$g][CatalogOption::slugFor(CatalogOption::cleanLabel((string) $label))] = true;
                }
            }
        }

        return isset($map[$group][$slug]);
    }

    /**
     * How many listings use each option of a list.
     *
     * @return array<int, int> option id => listings
     */
    public function usage(string $group): array
    {
        $counts = [];
        $this->eachListing($group, function ($model, $value, string $shape) use ($group, &$counts) {
            $ids = [];
            foreach ($this->valuesOf($value, $shape) as $v) {
                $hit = match ($shape) {
                    'gallery' => $this->all($group)->firstWhere('slug', $v),
                    // Older listings store the key capitalised ("Hotel"); search matches it case-blind too.
                    'key'     => $this->all($group)->firstWhere('slug', mb_strtolower(trim((string) $v))),
                    default   => $this->find($group, $v),
                };
                if ($hit) {
                    $ids[$hit->id] = true;
                }
            }
            foreach (array_keys($ids) as $id) {
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        });

        return $counts;
    }

    /**
     * Rename an option and every listing that uses it. Renaming onto another option's
     * name merges the two. Photo categories keep their key, so only the tab label changes.
     */
    public function rename(CatalogOption $option, string $label): CatalogOption
    {
        $label = CatalogOption::cleanLabel($label);
        if ($label === '' || $label === $option->label) {
            return $option;
        }

        if ($option->isKeyed()) {
            $option->update(['label' => $label]);
            $this->flush();

            return $option;
        }

        $slug  = CatalogOption::slugFor($label);
        $other = CatalogOption::where('group', $option->group)->where('slug', $slug)->whereKeyNot($option->id)->first();
        if ($other) {
            $this->merge($option, $other);

            return $other;
        }

        $old = $option->label;
        $option->update(['label' => $label, 'slug' => $slug]);
        $this->flush();
        $this->replaceInListings($option->group, fn (string $v) => mb_strtolower(CatalogOption::cleanLabel($v)) === mb_strtolower($old) ? $label : null);

        return $option;
    }

    /**
     * Fold $from into $into: every listing using $from now uses $into, then $from is deleted.
     *
     * @return int listings changed
     */
    public function merge(CatalogOption $from, CatalogOption $into): int
    {
        if ($from->group !== $into->group || $from->is($into)) {
            return 0;
        }
        if ($from->isBuiltInGalleryTab()) {
            throw new \InvalidArgumentException('A built-in photo category cannot be merged away.');
        }

        $group   = $from->group;
        $changed = $this->replaceInListings($group, function (string $v) use ($group, $from, $into) {
            if ($from->isKeyed()) {
                $stored = $from->group === CatalogOption::PROPERTY_TYPE ? mb_strtolower(trim($v)) : $v;

                return $stored === $from->slug ? $into->slug : null;
            }

            return $this->find($group, $v)?->is($from) ? $into->label : null;
        });

        $from->delete();
        $this->flush();

        return $changed;
    }

    /** Listings that use an option (for the "in use" guard when deleting). */
    public function isUsed(CatalogOption $option): bool
    {
        return ($this->usage($option->group)[$option->id] ?? 0) > 0;
    }

    /**
     * Run $map over every stored value of a list. $map returns the new value, or null to keep it.
     * Lists are de-duplicated after mapping. Returns the number of listings saved.
     */
    private function replaceInListings(string $group, callable $map): int
    {
        $changed = 0;
        $this->eachListing($group, function ($model, $value, string $shape, string $column) use ($map, &$changed) {
            $new = match ($shape) {
                'one', 'key' => is_string($value) && $value !== '' ? ($map($value) ?? $value) : $value,
                'many'    => $this->dedupe(array_map(fn ($v) => is_string($v) ? ($map($v) ?? $v) : $v, (array) $value)),
                'gallery' => array_map(function ($item) use ($map) {
                    if (is_array($item) && is_string($item['category'] ?? null)) {
                        $item['category'] = $map($item['category']) ?? $item['category'];
                    }
                    return $item;
                }, (array) $value),
            };

            if ($new !== $value) {
                $model->{$column} = $new;
                $model->save();
                $changed++;
            }
        });

        return $changed;
    }

    /** Calls $fn($model, $storedValue, $shape, $column) for every listing row of the list's table. */
    private function eachListing(string $group, callable $fn): void
    {
        $usedBy = CatalogOption::USED_BY[$group] ?? null;
        if (!$usedBy) {
            return;
        }

        // One list can feed several columns (smoking policy: rooms and properties).
        foreach (is_array($usedBy[0]) ? $usedBy : [$usedBy] as [$class, $column, $shape]) {
            $class::query()->select(['id', $column])->whereNotNull($column)->chunkById(200, function ($rows) use ($fn, $column, $shape) {
                foreach ($rows as $row) {
                    // Raw value: model accessors (e.g. room image URLs) must not leak into what is written back.
                    $raw = $row->getAttributes()[$column] ?? null;
                    $value = in_array($shape, ['one', 'key'], true) ? $raw : (is_string($raw) ? json_decode($raw, true) : $raw);
                    $fn($row, $value, $shape, $column);
                }
            });
        }
    }

    /** @return list<string> */
    private function valuesOf(mixed $value, string $shape): array
    {
        return match ($shape) {
            'one', 'key' => is_string($value) && $value !== '' ? [$value] : [],
            'many'    => array_values(array_filter((array) $value, 'is_string')),
            'gallery' => array_values(array_filter(array_map(fn ($i) => is_array($i) ? ($i['category'] ?? null) : null, (array) $value), 'is_string')),
        };
    }

    /** @param list<mixed> $values */
    private function dedupe(array $values): array
    {
        $seen = [];
        $out  = [];
        foreach ($values as $v) {
            $key = is_string($v) ? mb_strtolower($v) : serialize($v);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $out[] = $v;
            }
        }

        return $out;
    }

    /**
     * Insert the default lists and every value already used by a listing. Safe to run again:
     * nothing that exists is changed.
     *
     * @return int number of options added
     */
    public function sync(): int
    {
        $before = CatalogOption::count();

        // No invented starting lists: admins and vendors add every option themselves.
        // Only the photo tabs existing photos are already filed under are registered.
        $sort = 0;
        foreach (['property_views' => 'Property views', 'rooms' => 'Rooms', 'facilities' => 'Facilities', 'dining' => 'Dining', 'other' => 'Other'] as $key => $label) {
            $this->add(CatalogOption::GALLERY_CATEGORY, $label, null, $sort += 10, $key);
        }

        // Property types: the types the hotel form has always offered (their keys are stored on
        // listings and read by search), plus any other type a listing already uses.
        $sort = 0;
        foreach (\App\Services\Property\PropertyFormService::LEGACY_TYPES as $key => $label) {
            $this->add(CatalogOption::PROPERTY_TYPE, $label, null, $sort += 10, $key);
        }
        foreach (Property::query()->whereNotNull('type')->where('type', '!=', '')->distinct()->pluck('type') as $type) {
            $key = strtolower(trim((string) $type));
            if (! $this->all(CatalogOption::PROPERTY_TYPE)->firstWhere('slug', $key)) {
                $this->add(CatalogOption::PROPERTY_TYPE, ucwords(str_replace(['_', '-'], ' ', $key)), null, null, $key);
            }
        }

        // Legacy amenity master list.
        if (Schema::hasTable('amenities')) {
            foreach (DB::table('amenities')->get(['name', 'icon']) as $a) {
                $this->add(CatalogOption::PROPERTY_AMENITY, (string) $a->name, $a->icon ?: null);
            }
        }

        Property::query()->select(['id', 'amenities', 'languages_spoken', 'pets_policy', 'ribbon_badge'])
            ->chunkById(200, function ($properties) {
                foreach ($properties as $p) {
                    foreach ((array) $p->amenities as $a) {
                        if (is_string($a)) {
                            $this->resolve(CatalogOption::PROPERTY_AMENITY, $a);
                        }
                    }
                    foreach ((array) $p->languages_spoken as $l) {
                        if (is_string($l)) {
                            $this->resolve(CatalogOption::LANGUAGE, $l);
                        }
                    }
                    $this->resolve(CatalogOption::PETS_POLICY, $p->pets_policy);
                    $this->resolve(CatalogOption::RIBBON_BADGE, $p->ribbon_badge);
                }
            });

        Room::query()->select(['id', 'name', 'bed_type', 'view_type', 'balcony_type', 'smoking_policy', 'facilities', 'bathroom_features'])
            ->chunkById(200, function ($rooms) {
                foreach ($rooms as $r) {
                    $this->resolve(CatalogOption::ROOM_NAME, $r->name);
                    $this->resolve(CatalogOption::BED_TYPE, $r->bed_type);
                    $this->resolve(CatalogOption::VIEW_TYPE, $r->view_type);
                    $this->resolve(CatalogOption::BALCONY_TYPE, $r->balcony_type);
                    $this->resolve(CatalogOption::SMOKING_POLICY, $r->smoking_policy);
                    foreach ((array) $r->facilities as $f) {
                        if (is_string($f)) {
                            $this->resolve(CatalogOption::ROOM_FACILITY, $f);
                        }
                    }
                    foreach ((array) $r->bathroom_features as $f) {
                        if (is_string($f)) {
                            $this->resolve(CatalogOption::BATHROOM_FEATURE, $f);
                        }
                    }
                }
            });

        return CatalogOption::count() - $before;
    }

    private function load(): void
    {
        if ($this->byGroup !== null) {
            return;
        }

        $this->byGroup = CatalogOption::query()->ordered()->get()->groupBy('group')->all();
    }
}

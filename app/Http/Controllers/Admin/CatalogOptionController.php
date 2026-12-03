<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogOption;
use App\Services\Catalog\CatalogService;
use App\Services\Media\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Listing options: the reusable lists behind the hotel and room forms.
 * Add, rename (listings follow), merge duplicates, reorder, hide, delete unused.
 */
class CatalogOptionController extends Controller
{
    public function __construct(private readonly CatalogService $catalog)
    {
    }

    public function index(Request $request): View
    {
        $group = (string) $request->query('group', CatalogOption::ROOM_NAME);
        abort_unless(CatalogOption::isGroup($group), 404);

        $options = CatalogOption::inGroup($group)->ordered()->with('creator:id,name,role')->get();
        $usage   = $this->catalog->usage($group);
        $counts  = CatalogOption::query()->selectRaw('`group`, COUNT(*) as n')->groupBy('group')->pluck('n', 'group');

        return view('admin.catalog.index', compact('group', 'options', 'usage', 'counts'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'group' => ['required', Rule::in(array_keys(CatalogOption::GROUPS))],
            'label' => 'required|string|max:120',
            'icon'  => ['nullable', 'string', 'max:60', 'regex:/^fa-[a-z0-9-]+$/'],
        ], [], ['label' => 'name', 'icon' => 'icon']);

        $existing = $this->catalog->find($data['group'], $data['label']);
        if ($existing) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok'       => true,
                    'existing' => true,
                    'message'  => '"' . $existing->label . '" is already on this list.',
                    'option'   => [
                        'id'    => $existing->id,
                        'slug'  => $existing->slug,
                        'label' => $existing->label,
                    ],
                ]);
            }
            return back()->with('error', '"' . $existing->label . '" is already on this list.');
        }

        $created = $this->catalog->add($data['group'], $data['label'], $data['icon'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'       => true,
                'existing' => false,
                'message'  => '"' . ($created?->label ?? CatalogOption::cleanLabel($data['label'])) . '" added.',
                'option'   => [
                    'id'    => $created?->id,
                    'slug'  => $created?->slug,
                    'label' => $created?->label ?? CatalogOption::cleanLabel($data['label']),
                ],
            ], 201);
        }

        return back()->with('success', '"' . CatalogOption::cleanLabel($data['label']) . '" added.');
    }

    public function update(Request $request, int $option): RedirectResponse
    {
        $opt  = CatalogOption::findOrFail($option);
        $data = $request->validate([
            'label'      => 'sometimes|required|string|max:120',
            'icon'       => ['nullable', 'string', 'max:60', 'regex:/^fa-[a-z0-9-]+$/'],
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'is_active'  => 'nullable|boolean',
            // Property types only: where search lists the type.
            'search_settings' => 'nullable|boolean',
            'search_tabs'     => 'nullable|array',
            'search_tabs.*'   => ['string', Rule::in(array_keys(CatalogOption::SEARCH_TABS))],
            'entire_home'     => 'nullable|boolean',
            // Property types only: the home page "Browse by Property Type" card.
            'home_card'       => 'nullable|boolean',
            'home_label'      => 'nullable|string|max:60',
            'home_order'      => 'nullable|integer|min:0|max:1000',
            'home_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $result = DB::transaction(function () use ($opt, $data, $request) {
            $target = isset($data['label']) ? $this->catalog->rename($opt, $data['label']) : $opt;
            if (!$target->is($opt)) {
                return $target;            // renamed onto an existing option: merged into it
            }

            $opt->fill([
                'icon'       => $request->has('icon') ? ($data['icon'] ?? null) : $opt->icon,
                'sort_order' => $data['sort_order'] ?? $opt->sort_order,
                'is_active'  => $request->has('is_active') ? (bool) $data['is_active'] : $opt->is_active,
            ]);
            if ($opt->group === CatalogOption::PROPERTY_TYPE && $request->boolean('search_settings')) {
                $opt->meta = array_merge((array) $opt->meta, [
                    'search_tabs' => array_values(array_unique($data['search_tabs'] ?? [])),
                    'entire_home' => (bool) ($data['entire_home'] ?? false),
                    'home_card'   => (bool) ($data['home_card'] ?? false),
                    'home_label'  => trim((string) ($data['home_label'] ?? '')),
                    'home_order'  => (int) ($data['home_order'] ?? 0),
                ]);
                if ($request->hasFile('home_image_file')) {
                    $opt->meta = array_merge((array) $opt->meta, [
                        'home_image' => MediaService::uploadImage($request->file('home_image_file'), 'property-types'),
                    ]);
                }
            }
            $opt->save();
            if ($opt->group === CatalogOption::PROPERTY_TYPE) {
                Cache::forget('home_type_cards');
            }

            return $opt;
        });

        $msg = $result->is($opt)
            ? '"' . $result->label . '" saved.'
            : 'Merged into the existing "' . $result->label . '"; listings were updated.';

        return back()->with('success', $msg);
    }

    public function merge(Request $request, int $option): RedirectResponse
    {
        $from = CatalogOption::findOrFail($option);
        $data = $request->validate(['into' => ['required', 'integer', Rule::exists('catalog_options', 'id')->where('group', $from->group)]]);
        $into = CatalogOption::findOrFail($data['into']);

        if ($from->isBuiltInGalleryTab()) {
            return back()->with('error', 'Built-in photo categories cannot be merged away. Rename or hide them instead.');
        }

        $changed = DB::transaction(fn () => $this->catalog->merge($from, $into));

        return back()->with('success', '"' . $from->label . '" merged into "' . $into->label . '" (' . $changed . ' listing' . ($changed === 1 ? '' : 's') . ' updated).');
    }

    public function destroy(int $option): RedirectResponse
    {
        $opt = CatalogOption::findOrFail($option);

        if ($opt->isBuiltInGalleryTab()) {
            return back()->with('error', 'Built-in photo categories cannot be deleted. Hide it instead.');
        }
        if ($this->catalog->isUsed($opt)) {
            return back()->with('error', '"' . $opt->label . '" is used by listings. Merge it into another option, or hide it so it is no longer offered.');
        }

        $opt->delete();

        return back()->with('success', '"' . $opt->label . '" deleted.');
    }
}

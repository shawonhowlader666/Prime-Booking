<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Admin Promotion Controller
 * ──────────────────────────
 * Full CRUD for homepage banners/promotions.
 * Supports: Accommodation, Flights, Activities, Destination, General types.
 */
class PromotionController extends Controller
{
    /** #rgb, #rrggbb or #rrggbbaa */
    private const HEX_COLOUR = '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/';

    // ─── List ─────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Promotion::with('vendor:id,name')->latest();

        if ($type = $request->type) {
            $query->where('type', $type);
        }
        if ($request->vendor_only) {
            $query->whereNotNull('vendor_id');
        }
        // "All Statuses" submits status="" — only "1" / "0" filter.
        if (in_array($request->input('status'), ['0', '1'], true)) {
            $query->where('is_active', $request->input('status') === '1');
        }
        if ($request->filled('search')) {
            $term = '%' . addcslashes(trim((string) $request->input('search')), '%_\\') . '%';
            $query->where(fn ($q) => $q
                ->where('title', 'like', $term)
                ->orWhere('subtitle', 'like', $term)
                ->orWhere('badge_text', 'like', $term)
                ->orWhere('target_city', 'like', $term));
        }

        $promotions = $query->paginate(per_page(20))->withQueryString();

        $stats = [
            'total'          => Promotion::count(),
            'active'         => Promotion::where('is_active', true)->count(),
            'accommodation'  => Promotion::where('type', 'accommodation')->count(),
            'flights'        => Promotion::where('type', 'flights')->count(),
            'activities'     => Promotion::where('type', 'activities')->count(),
            'vendor_promos'  => Promotion::whereNotNull('vendor_id')->count(),
        ];

        return view('admin.promotions.index', compact('promotions', 'stats'));
    }

    // ─── Create Form ──────────────────────────────────────────────────────

    public function create()
    {
        return view('admin.promotions.create');
    }

    // ─── Store ────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'        => 'required|string|max:100',
            'subtitle'     => 'nullable|string|max:150',
            'badge_text'   => 'nullable|string|max:50',
            'cta_text'     => 'nullable|string|max:60',
            'cta_link'     => 'nullable|string|max:300',
            'image_url'    => 'nullable|url|max:500',
            'icon'         => 'nullable|string|max:60',
            'icon_secondary' => 'nullable|string|max:60',
            'layout'       => 'nullable|in:' . implode(',', array_keys(Promotion::LAYOUTS)),
            'highlight'    => 'nullable|string|max:120',
            'fine_print'   => 'nullable|string|max:80',
            'extra'        => 'nullable|json|max:2000',
            // Colours are printed into the card's style, so only a hex colour is accepted.
            // The quick "New Promotion" box has no colour pickers: left out, the card gets the standard colours.
            'bg_color'     => ['nullable', 'string', 'regex:' . self::HEX_COLOUR],
            'bg_color_end' => ['nullable', 'string', 'regex:' . self::HEX_COLOUR],
            'text_color'   => ['nullable', 'string', 'regex:' . self::HEX_COLOUR],
            'badge_bg'     => ['nullable', 'string', 'regex:' . self::HEX_COLOUR],
            'type'         => 'required|in:accommodation,flights,activities,destination,general',
            'target_type'  => 'nullable|string|max:50',
            'target_city'  => 'nullable|string|max:80',
            'is_active'    => 'boolean',
            'is_featured'  => 'boolean',
            'sort_order'   => 'integer|min:0',
            'starts_at'    => 'nullable|date',
            'ends_at'      => 'nullable|date|after_or_equal:starts_at',
        ]);

        $validated['extra'] = isset($validated['extra']) && $validated['extra'] !== '' ? json_decode($validated['extra'], true) : null;
        // A colour that was not chosen is left to the table's standard colour (a NULL would be refused there).
        foreach (['bg_color', 'text_color', 'badge_bg'] as $colour) {
            if (blank($validated[$colour] ?? null)) {
                unset($validated[$colour]);
            }
        }
        $promotion = Promotion::create($validated);

        $this->clearPromotionCache();
        $this->log('created', $promotion);

        return redirect()->route('admin.promotions.index')
            ->with('success', "Promotion \"{$promotion->title}\" created successfully.");
    }

    // ─── Edit Form ────────────────────────────────────────────────────────

    public function edit(Promotion $promotion)
    {
        return view('admin.promotions.edit', compact('promotion'));
    }

    // ─── Update ───────────────────────────────────────────────────────────

    public function update(Request $request, Promotion $promotion)
    {
        $validated = $request->validate([
            'title'        => 'required|string|max:100',
            'subtitle'     => 'nullable|string|max:150',
            'badge_text'   => 'nullable|string|max:50',
            'cta_text'     => 'nullable|string|max:60',
            'cta_link'     => 'nullable|string|max:300',
            'image_url'    => 'nullable|url|max:500',
            'icon'         => 'nullable|string|max:60',
            'icon_secondary' => 'nullable|string|max:60',
            'layout'       => 'nullable|in:' . implode(',', array_keys(Promotion::LAYOUTS)),
            'highlight'    => 'nullable|string|max:120',
            'fine_print'   => 'nullable|string|max:80',
            'extra'        => 'nullable|json|max:2000',
            'bg_color'     => ['required', 'string', 'regex:' . self::HEX_COLOUR],
            'bg_color_end' => ['nullable', 'string', 'regex:' . self::HEX_COLOUR],
            'text_color'   => ['required', 'string', 'regex:' . self::HEX_COLOUR],
            'badge_bg'     => ['required', 'string', 'regex:' . self::HEX_COLOUR],
            'type'         => 'required|in:accommodation,flights,activities,destination,general',
            'target_type'  => 'nullable|string|max:50',
            'target_city'  => 'nullable|string|max:80',
            'is_active'    => 'boolean',
            'is_featured'  => 'boolean',
            'sort_order'   => 'integer|min:0',
            'starts_at'    => 'nullable|date',
            'ends_at'      => 'nullable|date|after_or_equal:starts_at',
        ]);

        $validated['extra'] = isset($validated['extra']) && $validated['extra'] !== '' ? json_decode($validated['extra'], true) : null;
        // No end colour sent = a solid card.
        $validated['bg_color_end'] = filled($validated['bg_color_end'] ?? null) ? $validated['bg_color_end'] : null;
        $promotion->update($validated);

        $this->clearPromotionCache();
        $this->log('updated', $promotion);

        return back()->with('success', "Promotion \"{$promotion->title}\" updated.");
    }

    // ─── Toggle Active ────────────────────────────────────────────────────

    public function toggleActive(Promotion $promotion)
    {
        $promotion->update(['is_active' => !$promotion->is_active]);
        $this->clearPromotionCache();
        $status = $promotion->fresh()->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Promotion \"{$promotion->title}\" {$status}.");
    }

    // ─── Reorder (AJAX) ───────────────────────────────────────────────────

    public function reorder(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);

        foreach ($request->ids as $index => $id) {
            Promotion::where('id', $id)->update(['sort_order' => $index]);
        }

        $this->clearPromotionCache();

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    // ─── Delete ───────────────────────────────────────────────────────────

    public function destroy(Promotion $promotion)
    {
        $title = $promotion->title;
        $this->log('deleted', $promotion);
        $promotion->delete();
        $this->clearPromotionCache();
        return back()->with('success', "Promotion \"{$title}\" deleted.");
    }

    // ─── Helpers ──────────────────────────────────────────────────────────

    private function clearPromotionCache(): void
    {
        foreach (['accommodation','flights','activities','destination','general'] as $type) {
            Cache::forget("promotions:{$type}");
        }
        Cache::forget('promotions:all');
        Cache::forget('promotions:flights_activities'); // home page "Flights & Activities" row
    }

    private function log(string $action, Promotion $promo): void
    {
        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'user_name'   => auth()->user()?->name ?? 'Admin',
                'action'      => $action,
                'model_type'  => 'Promotion',
                'model_id'    => $promo->id,
                'description' => ucfirst($action) . " promotion: \"{$promo->title}\" [{$promo->type}]",
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Exception $e) {}
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeaturedDestination;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FeaturedDestinationController extends Controller
{
    public function index()
    {
        $destinations = FeaturedDestination::orderBy('sort_order')->get();
        return view('admin.destinations.index', compact('destinations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'city'                    => 'required|string|max:80',
            'country'                 => 'required|string|max:50',
            'image_url'               => 'nullable|string|max:500',
            'image_file'              => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'description'             => 'nullable|string|max:250',
            'property_count_override' => 'nullable|integer|min:0',
            'min_price_override'      => 'nullable|numeric|min:0',
            'is_active'               => 'nullable|boolean',
            'is_featured'             => 'nullable|boolean',
            'sort_order'              => 'nullable|integer|min:0',
        ]);

        $imageUrl = $validated['image_url'] ?? 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800';

        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $path = $request->file('image_file')->store('uploads/destinations', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $dest = FeaturedDestination::create([
            'city'                    => $validated['city'],
            'country'                 => $validated['country'] ?? 'Bangladesh',
            'image_url'               => $imageUrl,
            'description'             => $validated['description'] ?? '',
            'property_count_override' => $validated['property_count_override'] ?? null,
            'min_price_override'      => $validated['min_price_override'] ?? null,
            'is_active'               => $request->has('is_active') ? true : false,
            'is_featured'             => $request->has('is_featured') ? true : false,
            'sort_order'              => $validated['sort_order'] ?? (FeaturedDestination::max('sort_order') + 1),
        ]);

        Cache::forget('featured_destinations');
        $this->log('created', $dest);

        return redirect()->route('admin.destinations.index')
            ->with('success', "\"{$dest->city}\" destination banner added successfully.");
    }

    public function update(Request $request, $id)
    {
        $dest = FeaturedDestination::findOrFail($id);

        $validated = $request->validate([
            'city'                    => 'required|string|max:80',
            'country'                 => 'required|string|max:50',
            'image_url'               => 'nullable|string|max:500',
            'image_file'              => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:5120',
            'description'             => 'nullable|string|max:250',
            'property_count_override' => 'nullable|integer|min:0',
            'min_price_override'      => 'nullable|numeric|min:0',
            'sort_order'              => 'nullable|integer|min:0',
        ]);

        $imageUrl = ($validated['image_url'] ?? null) ?: $dest->image_url;

        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $path = $request->file('image_file')->store('uploads/destinations', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $dest->update([
            'city'                    => $validated['city'],
            'country'                 => $validated['country'] ?? 'Bangladesh',
            'image_url'               => $imageUrl,
            // A new picture is the owner's own: the old photo's credit no longer applies.
            'image_credit'            => $imageUrl === $dest->image_url ? $dest->image_credit : null,
            'description'             => $validated['description'] ?? $dest->description,
            'property_count_override' => $request->filled('property_count_override') ? $validated['property_count_override'] : null,
            'min_price_override'      => $request->filled('min_price_override') ? $validated['min_price_override'] : null,
            'is_active'               => $request->has('is_active'),
            'is_featured'             => $request->has('is_featured'),
            'sort_order'              => $validated['sort_order'] ?? $dest->sort_order,
        ]);

        Cache::forget('featured_destinations');
        $this->log('updated', $dest);

        return redirect()->route('admin.destinations.index')->with('success', "\"{$dest->city}\" destination updated.");
    }

    public function create()
    {
        $destination = null;
        return view('admin.destinations.create', compact('destination'));
    }

    public function edit($id)
    {
        $destination = FeaturedDestination::findOrFail($id);
        return view('admin.destinations.edit', compact('destination'));
    }

    public function reorder(Request $request)
    {
        $orders = $request->input('orders', []);
        foreach ($orders as $order) {
            if (isset($order['id'], $order['sort_order'])) {
                FeaturedDestination::where('id', $order['id'])->update(['sort_order' => (int)$order['sort_order']]);
            }
        }
        Cache::forget('featured_destinations');
        return response()->json(['success' => true]);
    }

    public function ajaxStore(Request $request)
    {
        return $this->store($request);
    }

    public function destroy($id)
    {
        $dest = FeaturedDestination::findOrFail($id);
        $city = $dest->city;
        $this->log('deleted', $dest);
        $dest->delete();
        Cache::forget('featured_destinations');
        return redirect()->route('admin.destinations.index')->with('success', "\"{$city}\" destination removed.");
    }

    private function log(string $action, FeaturedDestination $dest): void
    {
        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'user_name'   => auth()->user()?->name ?? 'Admin',
                'action'      => $action,
                'model_type'  => 'FeaturedDestination',
                'model_id'    => $dest->id,
                'description' => ucfirst($action) . " destination: {$dest->city}, {$dest->country}",
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Exception $e) {}
    }
}

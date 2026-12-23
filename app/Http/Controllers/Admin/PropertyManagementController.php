<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\User;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\Property\PropertyFormService;

class PropertyManagementController extends Controller
{
    public function index(Request $request)
    {
        // 1. Dynamic scope-aware stats aggregate (reflects selected source, city, and type in real-time)
        $statsQuery = Property::query();
        if ($request->filled('source') && $request->source !== 'all') {
            if ($request->source === 'vendor') {
                $statsQuery->whereNotNull('vendor_id');
            } elseif (in_array($request->source, ['admin', 'api_system', 'system'], true)) {
                $statsQuery->whereNull('vendor_id');
            } elseif (is_numeric($request->source)) {
                $statsQuery->where('vendor_id', (int) $request->source);
            }
        }
        if ($request->filled('city')) {
            $statsQuery->where('city', 'like', '%' . $request->city . '%');
        }
        if ($request->filled('type') && $request->type !== 'all') {
            $statsQuery->where('type', $request->type);
        }

        $statsRaw = $statsQuery->selectRaw("
            COUNT(*) as total,
            COUNT(CASE WHEN status IN ('active', 'published') THEN 1 END) as active,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN is_featured = 1 THEN 1 END) as featured,
            COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive
        ")->first();

        $stats = [
            'total'    => (int) ($statsRaw->total ?? 0),
            'active'   => (int) ($statsRaw->active ?? 0),
            'pending'  => (int) ($statsRaw->pending ?? 0),
            'featured' => (int) ($statsRaw->featured ?? 0),
            'inactive' => (int) ($statsRaw->inactive ?? 0),
        ];

        // 2. Lean, optimized query with eager loading to prevent N+1 queries
        $query = Property::with(['vendor:id,name,email'])
            ->select([
                'id', 'vendor_id', 'name', 'slug', 'type', 'city',
                'star_rating', 'address', 'price_per_night', 'primary_image',
                'status', 'is_featured', 'is_preferred', 'created_at',
                // for the completeness column
                'images', 'description', 'latitude', 'longitude', 'nearby_places', 'amenities',
                'house_rules', 'cancellation_policy', 'contact_phone',
                'children_allowed', 'breakfast', 'parking', 'internet', 'airport_transfer', 'payment_methods',
            ])
            ->withCount(['rooms', 'bookings', 'rooms as rooms_without_photos_count' => fn ($q) => $q->where(fn ($w) => $w->whereNull('images')->orWhere('images', '[]')->orWhere('images', ''))]);

        if ($request->filled('source') && $request->source !== 'all') {
            if ($request->source === 'vendor') {
                $query->whereNotNull('vendor_id');
            } elseif (in_array($request->source, ['admin', 'api_system', 'system'], true)) {
                $query->whereNull('vendor_id');
            } elseif (is_numeric($request->source)) {
                $query->where('vendor_id', (int) $request->source);
            }
        }
        if ($request->filled('city')) {
            $query->where('city', 'like', '%' . $request->city . '%');
        }
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'featured') {
                $query->where('is_featured', true);
            } elseif ($request->status === 'preferred') {
                $query->where('is_preferred', true);
            } elseif ($request->status === 'active') {
                $query->whereIn('status', Property::LIVE_STATUSES);   // "published" listings are live too
            } else {
                $query->where('status', $request->status);
            }
        }
        if ($request->filled('search')) {
            $s = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', $s)
                  ->orWhere('city', 'like', $s)
                  ->orWhere('address', 'like', $s)
                  ->orWhere('area', 'like', $s)
                  // Owner / company: search by the vendor's name, email or phone too.
                  ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', $s)
                      ->orWhere('email', 'like', $s)
                      ->orWhere('phone', 'like', $s));
            });
        }

        $properties = $query->latest('id')->paginate(per_page(15))->withQueryString();
        $vendors = User::where('role', 'vendor')->orderBy('name')->get(['id', 'name']);

        // Every type in the admin's catalog (hidden ones too: old listings may still use them), key => label.
        $propertyTypes = app(\App\Services\Catalog\CatalogService::class)
            ->all(\App\Models\CatalogOption::PROPERTY_TYPE)
            ->pluck('label', 'slug');

        return view('admin.properties.index', compact('properties', 'stats', 'vendors', 'propertyTypes'));
    }

    public function create()
    {
        return $this->formPage(new Property());
    }

    public function store(Request $request, PropertyFormService $form)
    {
        // A brand-new listing has no room yet, so it cannot be bookable: it starts offline
        // and goes live once a room with a price exists (same rule as approve()).
        $wanted = $request->input('action') === 'draft' ? 'inactive' : ($request->input('status') ?: 'active');
        $status = in_array($wanted, Property::LIVE_STATUSES, true) ? 'inactive' : $wanted;

        $property = $form->exclusive($request, function () use ($request, $form, $status) {
            $request->validate($form->rules(isAdmin: true), [], $form->attributeNames());

            $attributes = $form->attributes($request, null, isAdmin: true);

            return DB::transaction(fn () => Property::create($attributes + [
                'slug'   => $form->uniqueSlug($attributes['name']),
                'status' => $status,
            ]));
        });

        $next = in_array($wanted, Property::LIVE_STATUSES, true)
            ? 'Property saved. Add its first room, then publish it from the property list.'
            : 'Property saved as an offline draft. Add its rooms next.';

        return redirect()->route('admin.rooms.create', $property->id)->with('success', $next);
    }

    public function edit($id)
    {
        return $this->formPage(Property::findOrFail($id));
    }

    public function update(Request $request, $id, PropertyFormService $form)
    {
        $property = Property::findOrFail($id);

        $request->validate($form->rules(isAdmin: true, property: $property), [], $form->attributeNames());

        $attributes = $form->attributes($request, $property, isAdmin: true);

        // Publishing or hiding a hotel needs its own tick; an editor without it saves the other fields.
        $mayPublish = \App\Services\Auth\AdminAccess::can($request->user(), 'properties.approve');
        if ($mayPublish && $request->filled('status') && $request->input('status') !== $property->status) {
            $status = $request->input('status');
            $goingLive = in_array($status, Property::LIVE_STATUSES, true) && !in_array($property->status, Property::LIVE_STATUSES, true);
            if ($goingLive) {
                // Judge the listing as it will be after this save (new phone, photos ...).
                $preview = (clone $property)->fill($attributes);
                if (!$preview->canGoLive()) {
                    return back()->withInput()->with('error', $preview->publishBlockersMessage());
                }
            }
            $attributes['status'] = $status;
            // Offline by an admin's hand stays offline until an admin says otherwise.
            $attributes['admin_suspended_at'] = $status === Property::STATUS_INACTIVE ? now() : null;
            if ($goingLive && !$property->approved_at) {
                $attributes['approved_at'] = now();
            }
        }

        DB::transaction(fn () => $property->update($attributes));

        return redirect()->route('admin.properties.edit', $property->id)->with('success', 'Changes to "' . $property->name . '" saved.');
    }

    private function formPage(Property $property)
    {
        return view('listing.property-page', [
            'property'  => $property,
            'mode'      => 'admin',
            'action'    => $property->exists ? route('admin.properties.update', $property->id) : route('admin.properties.store'),
            'gallery'   => $property->exists ? app(PropertyFormService::class)->galleryForEditor($property) : [],
            'vendors'   => User::where('role', 'vendor')->orderBy('name')->get(['id', 'name', 'email']),
            'cancelUrl' => route('admin.properties.index'),
            'roomsUrl'  => $property->exists ? route('admin.rooms.index', $property->id) : null,
        ]);
    }

    public function toggleStatus(Request $request, $id)
    {
        $property  = Property::findOrFail($id);
        $oldStatus = $property->status;
        $isLive    = in_array($oldStatus, Property::LIVE_STATUSES, true);

        // Going live needs the minimum listing facts and something to sell, exactly like approve().
        if (!$isLive && !$property->canGoLive()) {
            return back()->with('error', $property->publishBlockersMessage());
        }

        $newStatus = $isLive ? 'inactive' : 'active';
        $property->update(
            ['status' => $newStatus, 'admin_suspended_at' => $newStatus === 'inactive' ? now() : null]
            + ($oldStatus === 'pending' ? ['approved_at' => now(), 'rejection_reason' => null] : [])
        );
        $msg = $oldStatus === 'pending'
            ? 'Property "' . $property->name . '" approved and published live!'
            : 'Property status changed to ' . ucfirst($newStatus) . '.';
        return back()->with('success', $msg);
    }

    /** Explicitly approve a vendor property and publish it live */
    public function approve(Request $request, $id)
    {
        $property = Property::findOrFail($id);

        $request->validate(['commission_rate' => 'nullable|numeric|min:0|max:100']);

        if (!$property->canGoLive()) {
            return back()->with('error', $property->publishBlockersMessage());
        }

        DB::transaction(function () use ($property, $request) {
            $data = [
                'status'             => 'active',
                'approved_at'        => now(),
                'rejection_reason'   => null,
                'admin_suspended_at' => null,
            ];

            if ($request->filled('commission_rate')) {
                $data['commission_rate'] = (float) $request->input('commission_rate');
            }

            $property->update($data);

            // Dispatch System Notification to Vendor Partner
            if ($property->vendor_id) {
                try {
                    \App\Models\Message::create([
                        'sender_id'   => auth()->id() ?? 1,
                        'receiver_id' => $property->vendor_id,
                        'property_id' => $property->id,
                        'subject'     => '🎉 Property Approved & Published Live',
                        'message'     => "Congratulations! Your property '{$property->name}' has been reviewed and approved by admin. It is now live on the platform for guest bookings!",
                    ]);
                } catch (\Exception $e) {}
            }
        });

        return back()->with('success', '✅ Property "' . $property->name . '" has been approved and is now live on the website!');
    }

    /** Explicitly reject/unpublish a vendor property with feedback reason */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $property = Property::findOrFail($id);
        $reason   = $request->input('rejection_reason') ?: 'Listing details did not meet platform quality guidelines.';

        DB::transaction(function () use ($property, $reason) {
            $property->update([
                'status'           => 'rejected',
                'rejected_at'      => now(),
                'rejection_reason' => $reason,
            ]);

            // Dispatch System Notification to Vendor Partner
            if ($property->vendor_id) {
                try {
                    \App\Models\Message::create([
                        'sender_id'   => auth()->id() ?? 1,
                        'receiver_id' => $property->vendor_id,
                        'property_id' => $property->id,
                        'subject'     => '⚠️ Property Listing Review Update',
                        'message'     => "Your property listing '{$property->name}' requires changes before publishing. Admin Feedback: {$reason}",
                    ]);
                } catch (\Exception $e) {}
            }
        });

        return back()->with('success', '⚠️ Property "' . $property->name . '" has been rejected with feedback provided to vendor.');
    }

    /** Handle Bulk Actions for selected properties (Approve, Deactivate, Delete) */
    public function bulkAction(Request $request)
    {
        $ids    = $request->input('ids', []);
        $action = $request->input('bulk_action');

        if (empty($ids) || !is_array($ids)) {
            return back()->with('error', 'Please select at least one property to apply bulk action.');
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));

        // Bulk actions save model by model (never a raw query update), so every listing gets the
        // same audit-log entry and cache refresh as a single action. Selections are one page at most.
        if ($action === 'approve') {
            // Same rule as a single approval: only listings that pass the publish check go live.
            $bookable = Property::whereIn('id', $ids)->get()->filter(fn (Property $p) => $p->canGoLive());
            DB::transaction(fn () => $bookable->each(fn (Property $p) => $p->update([
                'status'             => 'active',
                'rejection_reason'   => null,
                'admin_suspended_at' => null,
                'approved_at'        => $p->approved_at ?? now(),
            ])));
            $bookable = $bookable->modelKeys();

            $skipped = count($ids) - count($bookable);
            $msg = '✅ ' . count($bookable) . ' properties approved and published live.';
            if ($skipped > 0) {
                $msg .= " {$skipped} skipped: required details missing (open each listing to see what).";
            }
            return back()->with($skipped > 0 && $bookable === [] ? 'error' : 'success', $msg);
        }

        if ($action === 'deactivate') {
            // An admin decision: the vendor cannot switch these back on.
            $properties = Property::whereIn('id', $ids)->get();
            DB::transaction(fn () => $properties->each(
                fn (Property $p) => $p->update(['status' => 'inactive', 'admin_suspended_at' => now()])
            ));
            return back()->with('success', 'Selected ' . $properties->count() . ' properties deactivated.');
        }

        if ($action === 'delete') {
            $blocked = [];
            $canDelete = [];

            foreach ($ids as $id) {
                // Same rule as the single delete: a property with reservations or ledger entries is kept.
                $prop = Property::find($id);
                if ($prop && $prop->deletionBlocker() !== null) {
                    $blocked[] = $prop->name;
                } elseif ($prop) {
                    $canDelete[] = $id;
                }
            }

            if (!empty($canDelete)) {
                $deletable = Property::whereIn('id', $canDelete)->get();
                DB::transaction(fn () => $deletable->each(fn (Property $p) => $p->delete()));
            }

            if (!empty($blocked)) {
                $msg = 'These properties have reservations or ledger entries on record and were not deleted (deactivate them instead): ' . implode(', ', $blocked);
                if (!empty($canDelete)) {
                    $msg .= '. (Other ' . count($canDelete) . ' properties deleted successfully).';
                }
                return back()->with('error', $msg);
            }

            return back()->with('success', 'Selected ' . count($canDelete) . ' properties deleted permanently.');
        }

        return back()->with('error', 'Invalid bulk action selected.');
    }

    public function destroy($id)
    {
        $property = Property::findOrFail($id);

        // Security Guard: Prevent deleting properties with active or upcoming reservations
        $activeBookingsCount = Booking::where('property_id', $property->id)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where('check_out', '>=', site_today())
            ->count();

        if ($activeBookingsCount > 0) {
            return back()->with('error', "Cannot delete \"{$property->name}\". There are {$activeBookingsCount} active or upcoming reservation(s) associated with this hotel. Please fulfill or reassign the reservations first.");
        }

        if ($reason = $property->deletionBlocker()) {
            return back()->with('error', $reason);
        }

        $name = $property->name;
        $property->delete();
        return redirect()->route('admin.properties.index')->with('success', '"' . $name . '" deleted successfully.');
    }
}

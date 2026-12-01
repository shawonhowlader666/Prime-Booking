<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Services\Property\RoomFormService;

/**
 * VendorRoomController — Manage room types for vendor's owned properties
 */
class VendorRoomController extends Controller
{
    private function vendorId(): int
    {
        $id = auth()->id();
        abort_unless($id, 403, 'Unauthorized vendor access.');
        return $id;
    }

    /** List rooms for vendor property with real-time KPI metrics */
    public function index($propertyId)
    {
        $vendorId = $this->vendorId();

        $property = Property::where('id', $propertyId)
            ->where('vendor_id', $vendorId)
            ->with(['rooms' => function($q) {
                $q->orderBy('price_per_night', 'asc');
            }])
            ->firstOrFail();

        $rooms = $property->rooms;
        $totalCategories = $rooms->count();
        $totalUnits      = (int) $rooms->sum('total_rooms');
        $avgPrice        = $totalCategories > 0 ? (float) $rooms->avg('price_per_night') : 0;
        $minPrice        = $totalCategories > 0 ? (float) $rooms->min('price_per_night') : 0;
        $maxPrice        = $totalCategories > 0 ? (float) $rooms->max('price_per_night') : 0;

        $stats = [
            'total_categories' => $totalCategories,
            'total_units'      => $totalUnits,
            'avg_price'        => $avgPrice,
            'min_price'        => $minPrice,
            'max_price'        => $maxPrice,
        ];

        return view('vendor.rooms.index', compact('property', 'rooms', 'stats'));
    }

    public function create($propertyId)
    {
        return $this->formPage($this->ownProperty($propertyId), new Room());
    }

    /** Store new room for vendor property */
    public function store(Request $request, $propertyId, RoomFormService $form)
    {
        $property = $this->ownProperty($propertyId);

        $request->validate($form->rules($property->id), [], $form->attributeNames());

        $room = Room::create($form->attributes($request, null) + ['property_id' => $property->id]);
        $warning = $form->afterSave($room, $request);

        return $request->input('after') === 'another'
            ? redirect()->route('vendor.rooms.create', $property->id)->with('success', '"' . $room->name . '" saved. Add the next room type.')->with('warning', $warning)
            : redirect()->route('vendor.rooms.index', $property->id)->with('success', '"' . $room->name . '" saved.')->with('warning', $warning);
    }

    public function edit($propertyId, $roomId)
    {
        $property = $this->ownProperty($propertyId);

        return $this->formPage($property, Room::where('property_id', $property->id)->findOrFail($roomId));
    }

    /** Update room type */
    public function update(Request $request, $propertyId, $roomId, RoomFormService $form)
    {
        $property = $this->ownProperty($propertyId);
        $room = Room::where('property_id', $property->id)->findOrFail($roomId);

        $request->validate($form->rules($property->id, $room), [], $form->attributeNames());

        $room->update($form->attributes($request, $room));
        $warning = $form->afterSave($room, $request);

        return redirect()
            ->route('vendor.rooms.index', $property->id)
            ->with('success', '"' . $room->name . '" updated.')
            ->with('warning', $warning);
    }

    private function ownProperty($propertyId): Property
    {
        return Property::where('id', $propertyId)->where('vendor_id', $this->vendorId())->firstOrFail();
    }

    private function formPage(Property $property, Room $room)
    {
        return view('listing.room-page', [
            'property'  => $property,
            'room'      => $room,
            'mode'      => 'vendor',
            'action'    => $room->exists ? route('vendor.rooms.update', [$property->id, $room->id]) : route('vendor.rooms.store', $property->id),
            'cancelUrl' => route('vendor.rooms.index', $property->id),
        ]);
    }

    /** Delete room type */
    public function destroy($propertyId, $roomId)
    {
        $property = Property::where('id', $propertyId)
            ->where('vendor_id', $this->vendorId())
            ->firstOrFail();

        $room = Room::where('property_id', $property->id)->findOrFail($roomId);

        // Security Guard: Prevent deleting room types with active or upcoming reservations
        $activeBookingsCount = Booking::where('room_id', $room->id)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where('check_out', '>=', now()->toDateString())
            ->count();

        if ($activeBookingsCount > 0) {
            return back()->with('error', "Cannot delete room category \"{$room->name}\". There are {$activeBookingsCount} active or upcoming reservation(s) booked for this room. Please reassign or fulfill the reservations first.");
        }

        $name = $room->name;
        $room->delete();

        return redirect()
            ->route('vendor.rooms.index', $property->id)
            ->with('success', '"' . $name . '" room type deleted.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Services\Property\RoomFormService;

/**
 * Room Types Management — Admin can add/edit/delete room types for any property
 * Accessible at /admin/properties/{id}/rooms
 */
class RoomController extends Controller
{
    /** GET /admin/properties/{propertyId}/rooms — List rooms for a property */
    public function index($propertyId)
    {
        $property = Property::with(['rooms' => function($q) {
            $q->orderBy('price_per_night', 'asc');
        }])->findOrFail($propertyId);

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

        return view('admin.rooms.index', compact('property', 'rooms', 'stats'));
    }

    /** GET /admin/properties/{propertyId}/rooms/create */
    public function create($propertyId)
    {
        return $this->formPage(Property::findOrFail($propertyId), new Room());
    }

    /** POST /admin/properties/{propertyId}/rooms */
    public function store(Request $request, $propertyId, RoomFormService $form)
    {
        $property = Property::findOrFail($propertyId);

        $request->validate($form->rules($property->id), [], $form->attributeNames());

        $room = Room::create($form->attributes($request, null) + ['property_id' => $property->id]);
        $warning = $form->afterSave($room, $request);

        return $request->input('after') === 'another'
            ? redirect()->route('admin.rooms.create', $property->id)->with('success', '"' . $room->name . '" saved. Add the next room type.')->with('warning', $warning)
            : redirect()->route('admin.rooms.index', $property->id)->with('success', '"' . $room->name . '" saved.')->with('warning', $warning);
    }

    /** GET /admin/properties/{propertyId}/rooms/{roomId}/edit */
    public function edit($propertyId, $roomId)
    {
        $property = Property::findOrFail($propertyId);

        return $this->formPage($property, Room::where('property_id', $property->id)->findOrFail($roomId));
    }

    /** PUT /admin/properties/{propertyId}/rooms/{roomId} */
    public function update(Request $request, $propertyId, $roomId, RoomFormService $form)
    {
        $room = Room::where('property_id', $propertyId)->findOrFail($roomId);

        $request->validate($form->rules((int) $propertyId, $room), [], $form->attributeNames());

        $room->update($form->attributes($request, $room));
        $warning = $form->afterSave($room, $request);

        return redirect()
            ->route('admin.rooms.index', $propertyId)
            ->with('success', '"' . $room->name . '" updated.')
            ->with('warning', $warning);
    }

    private function formPage(Property $property, Room $room)
    {
        return view('listing.room-page', [
            'property'  => $property,
            'room'      => $room,
            'mode'      => 'admin',
            'action'    => $room->exists ? route('admin.rooms.update', [$property->id, $room->id]) : route('admin.rooms.store', $property->id),
            'cancelUrl' => route('admin.rooms.index', $property->id),
        ]);
    }

    /** DELETE /admin/properties/{propertyId}/rooms/{roomId} */
    public function destroy($propertyId, $roomId)
    {
        $room = Room::where('property_id', $propertyId)->findOrFail($roomId);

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
            ->route('admin.rooms.index', $propertyId)
            ->with('success', '"' . $name . '" room type deleted.');
    }
}

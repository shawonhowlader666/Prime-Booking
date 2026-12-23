<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BedType;
use App\Models\FloorPlan;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomFacility;
use App\Models\RoomImage;
use App\Models\RoomSize;
use App\Models\RoomType;
use App\Services\AuditService;
use App\Services\HousekeepingService;
use App\Services\PrimeBooking\AvailabilitySync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Rooms, room types, season prices, floors and photos. */
class RoomController extends Controller
{
    public const STATUSES = ['AVAILABLE' => 'Ready', 'OCCUPIED' => 'Occupied', 'DIRTY' => 'Dirty', 'CLEANING' => 'Cleaning', 'MAINTENANCE' => 'Maintenance', 'OUT_OF_ORDER' => 'Out of order'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        return view('pages.rooms', [
            'search' => $search,
            'rooms' => Room::with('roomType')->when($search !== '', fn ($q) => $q->where(fn ($any) => $any
                ->where('room_number', 'like', "%{$search}%")->orWhereHas('roomType', fn ($t) => $t->where('name', 'like', "%{$search}%"))))
                ->orderBy('room_number')->paginate(50)->withQueryString(),
            'roomTypes' => RoomType::orderBy('name')->get(),
        ]);
    }

    public function status(): View
    {
        return view('pages.room-status', [
            'floors' => Room::with(['roomType', 'currentReservation.guest'])->where('is_active', true)->orderBy('room_number')->get()->groupBy('floor')->sortKeys(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->roomRules());
        $room = Room::create([...$data, 'hotel_id' => $this->hotelId(), 'status' => 'AVAILABLE', 'cleanliness' => 'CLEAN', 'is_active' => true]);

        return back()->with('success', __('Room :room_number added.', ['room_number' => $room->room_number]));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate($this->roomRules($room));
        $active = $request->boolean('is_active');
        $moved = (int) $data['room_type_id'] !== $room->room_type_id;

        if ((! $active || $moved) && Reservation::where('room_id', $room->id)->whereIn('status', Reservation::HOLDS_ROOM)->exists()) {
            return back()->withErrors(['room' => __('Room :room_number has bookings. Move them to another room first.', ['room_number' => $room->room_number])]);
        }
        $room->update([...$data, 'is_active' => $active]);

        return back()->with('success', __('Room :room_number saved.', ['room_number' => $room->room_number]));
    }

    public function setStatus(Request $request, Room $room, HousekeepingService $housekeeping): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(self::STATUSES))]]);
        $housekeeping->setRoomStatus($room, $data['status']);

        return back()->with('success', __('Room :room_number: :status.', ['room_number' => $room->room_number, 'status' => __(self::STATUSES[$data['status']])]));
    }

    public function types(): View
    {
        return view('pages.room-types', [
            'roomTypes' => RoomType::with(['ratePlans' => fn ($q) => $q->where('end_date', '>=', today()->toDateString())->orderBy('start_date'), 'bedType', 'roomSize'])
                ->withCount(['rooms' => fn ($q) => $q->where('is_active', true)])->orderBy('name')->get(),
            'beds' => BedType::orderBy('name')->get(),
            'sizes' => RoomSize::orderBy('size_sqft')->get(),
            'facilities' => RoomFacility::orderBy('name')->pluck('name'),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $type = RoomType::create([...$this->typeData($request), 'hotel_id' => $this->hotelId(), 'is_active' => true]);

        return back()->with('success', __('Room type :name added.', ['name' => $type->name]));
    }

    public function updateType(Request $request, RoomType $roomType, AvailabilitySync $sync): RedirectResponse
    {
        $old = $roomType->toArray();
        $roomType->update([...$this->typeData($request, $roomType), 'is_active' => $request->boolean('is_active')]);
        AuditService::log($this->hotelId(), 'ROOM_TYPE_CHANGED', $roomType, $old);
        $sync->queue($this->hotelId());

        return back()->with('success', __('Room type :name saved.', ['name' => $roomType->name]));
    }

    public function storeRate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_type_id' => 'required|tenant_exists:room_types',
            'title' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'price_per_night' => 'required|numeric|min:0|max:9999999',
        ]);
        $rate = RatePlan::create([...$data, 'hotel_id' => $this->hotelId(), 'is_active' => true]);
        AuditService::log($this->hotelId(), 'RATE_ADDED', $rate);

        return back()->with('success', __('Season price :title added.', ['title' => $rate->title]));
    }

    public function destroyRate(RatePlan $ratePlan): RedirectResponse
    {
        AuditService::log($this->hotelId(), 'RATE_REMOVED', $ratePlan);
        $ratePlan->delete();

        return back()->with('success', 'Season price removed.');
    }

    public function floors(): View
    {
        return view('pages.floor-plan-list', [
            'floors' => FloorPlan::orderBy('floor_number')->get(),
            'roomCounts' => Room::where('is_active', true)->selectRaw('floor, COUNT(*) as total')->groupBy('floor')->pluck('total', 'floor'),
            'roomTypes' => RoomType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /** Add a floor and, when a room type is chosen, its rooms numbered in a row. */
    public function storeFloor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'floor_name' => 'required|string|max:100',
            'floor_number' => 'required|integer|min:-5|max:200',
            'number_of_rooms' => 'nullable|integer|min:0|max:200',
            'start_room_number' => 'nullable|required_with:room_type_id|integer|min:1|max:999999',
            'room_type_id' => 'nullable|tenant_exists:room_types',
        ]);

        $added = DB::transaction(function () use ($data) {
            $hotelId = $this->hotelId();
            FloorPlan::updateOrCreate(['hotel_id' => $hotelId, 'floor_number' => $data['floor_number']], [
                'floor_name' => $data['floor_name'],
                'number_of_rooms' => $data['number_of_rooms'] ?? 0,
                'start_room_number' => $data['start_room_number'] ?? null,
            ]);
            if (empty($data['room_type_id']) || empty($data['number_of_rooms'])) {
                return 0;
            }
            $first = (int) $data['start_room_number'];
            $numbers = array_map('strval', range($first, $first + $data['number_of_rooms'] - 1));
            $new = array_diff($numbers, Room::whereIn('room_number', $numbers)->pluck('room_number')->all());
            foreach ($new as $number) {
                Room::create([
                    'hotel_id' => $hotelId, 'room_type_id' => $data['room_type_id'], 'room_number' => $number,
                    'floor' => (string) $data['floor_number'], 'status' => 'AVAILABLE', 'cleanliness' => 'CLEAN', 'is_active' => true,
                ]);
            }

            return count($new);
        });

        return back()->with('success', __('Floor saved. :added rooms added.', ['added' => $added]));
    }

    public function images(): View
    {
        return view('pages.room-image', [
            'images' => RoomImage::with('roomType')->latest('id')->paginate(24),
            'roomTypes' => RoomType::orderBy('name')->get(),
        ]);
    }

    public function storeImage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_type_id' => 'required|tenant_exists:room_types',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'caption' => 'nullable|string|max:255',
        ]);
        RoomImage::create([
            'hotel_id' => $this->hotelId(),
            'room_type_id' => $data['room_type_id'],
            'image_url' => $request->file('image')->store('rooms/'.$this->hotelId(), 'public'),
            'caption' => $data['caption'] ?? null,
        ]);

        return back()->with('success', 'Photo added.');
    }

    public function destroyImage(RoomImage $roomImage): RedirectResponse
    {
        if (str_starts_with($roomImage->image_url, 'rooms/'.$this->hotelId().'/')) {
            Storage::disk('public')->delete($roomImage->image_url);
        }
        $roomImage->delete();

        return back()->with('success', 'Photo removed.');
    }

    private function roomRules(?Room $room = null): array
    {
        return [
            'room_number' => ['required', 'string', 'max:30', Rule::unique('rooms')->where('hotel_id', $this->hotelId())->ignore($room)],
            'room_type_id' => 'required|tenant_exists:room_types',
            'floor' => 'required|string|max:20',
        ];
    }

    private function typeData(Request $request, ?RoomType $type = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:30', Rule::unique('room_types')->where('hotel_id', $this->hotelId())->ignore($type)],
            'base_price' => 'required|numeric|min:0|max:9999999',
            'max_adults' => 'required|integer|min:1|max:50',
            'max_children' => 'required|integer|min:0|max:50',
            'bed_type_id' => 'nullable|tenant_exists:bed_types',
            'room_size_id' => 'nullable|tenant_exists:room_sizes',
            'amenities' => 'nullable|array|max:50',
            'amenities.*' => 'string|max:100',
            'description' => 'nullable|string|max:2000',
        ]) + ['amenities' => []];
    }
}

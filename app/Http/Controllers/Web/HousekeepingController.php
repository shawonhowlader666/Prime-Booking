<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\HousekeepingChecklist;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\HousekeepingService;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HousekeepingController extends Controller
{
    public function __construct(
        protected HousekeepingService $housekeepingService
    ) {}

    public function assignRoom(Request $request): View
    {
        $hotelId = $this->hotelId();
        $rooms = Room::with('roomType')->where('hotel_id', $hotelId)->where('is_active', true)
            ->orderByRaw("CASE cleanliness WHEN 'DIRTY' THEN 0 WHEN 'CLEANING' THEN 1 ELSE 2 END")->orderBy('room_number')->get();
        $housekeepers = $this->housekeepingService->cleaners($hotelId);
        $roomTypes = RoomType::where('hotel_id', $hotelId)->get();

        return view('pages.housekeeping-assign-room', compact('rooms', 'housekeepers', 'roomTypes'));
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $hotelId = $this->hotelId();

        $validated = $request->validate([
            'assigned_to_user_id' => 'required|tenant_exists:users',
            'room_ids' => 'required|array',
            'room_ids.*' => 'tenant_exists:rooms',
            'priority' => 'nullable|string|in:LOW,MEDIUM,HIGH,URGENT',
        ]);

        foreach ($validated['room_ids'] as $roomId) {
            $this->housekeepingService->assignTask($hotelId, [
                'room_id' => $roomId,
                'assigned_to_user_id' => $validated['assigned_to_user_id'],
                'priority' => $validated['priority'] ?? 'MEDIUM',
            ]);
        }

        return redirect()->back()->with('success', 'Rooms assigned.');
    }

    public function roomCleaning(Request $request): View
    {
        $hotelId = $this->hotelId();
        $tasks = $this->housekeepingService->getTasks($hotelId, $request->get('search'), $request->get('status'), 20);

        return view('pages.housekeeping-roomcleaning', compact('tasks'));
    }

    public function completeCleaning(int $taskId): RedirectResponse
    {
        $hotelId = $this->hotelId();
        $this->housekeepingService->completeTask($hotelId, $taskId);

        return redirect()->back()->with('success', 'The room is clean and ready.');
    }

    public function qrList(Request $request): View
    {
        $hotelId = $this->hotelId();
        $rooms = Room::where('hotel_id', $hotelId)->orderBy('room_number')->get();
        $links = $rooms->mapWithKeys(fn (Room $room) => [$room->id => route('housekeeping.room', $room)])->all();
        // Drawing a code takes about 20 ms, so a large hotel keeps its sheet until a room or the address changes.
        $codes = Cache::remember('room-qr:'.md5(json_encode($links)), now()->addDays(30), fn () => array_map(QrCode::svg(...), $links));

        return view('pages.housekeeping-qrlist', compact('rooms', 'codes'));
    }

    public function report(Request $request): View
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $data['from'] ?? today()->startOfMonth()->toDateString();
        $to = $data['to'] ?? today()->toDateString();

        return view('pages.housekeeping-report', ['from' => $from, 'to' => $to, 'reports' => $this->housekeepingService->getStaffReport($this->hotelId(), $from, $to)]);
    }

    /** The page behind the QR code on a room door: staff see that room and its open task. */
    public function room(Room $room): View
    {
        return view('pages.housekeeping-room', [
            'room' => $room->load('roomType'),
            'task' => $room->housekeepingTasks()->with('assignedTo')->where('status', '!=', 'COMPLETED')->latest('id')->first(),
            'checklist' => HousekeepingChecklist::where('is_active', true)->orderBy('id')->get(),
        ]);
    }
}

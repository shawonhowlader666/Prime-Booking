<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\HousekeepingTask;
use App\Models\Room;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HousekeepingService
{
    private const OPEN = ['PENDING', 'IN_PROGRESS'];

    public function __construct(private readonly AccessControl $access) {}

    public function getTasks(int $hotelId, ?string $search = null, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return HousekeepingTask::with(['room.roomType', 'assignedTo'])
            ->where('hotel_id', $hotelId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(fn ($either) => $either
                ->whereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$search}%"))
                ->orWhereHas('assignedTo', fn ($u) => $u->where('name', 'like', "%{$search}%"))))
            ->orderByRaw("CASE status WHEN 'IN_PROGRESS' THEN 0 WHEN 'PENDING' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate($perPage)->withQueryString();
    }

    /** Give a room to a housekeeper. A room that already has an open task keeps that one task. */
    public function assignTask(int $hotelId, array $data): HousekeepingTask
    {
        return DB::transaction(function () use ($hotelId, $data) {
            $room = Room::where('hotel_id', $hotelId)->lockForUpdate()->findOrFail($data['room_id']);
            $task = HousekeepingTask::where('hotel_id', $hotelId)->where('room_id', $room->id)
                ->whereIn('status', self::OPEN)->latest('id')->first() ?? new HousekeepingTask(['hotel_id' => $hotelId, 'room_id' => $room->id]);

            $task->fill([
                'assigned_to_user_id' => $data['assigned_to_user_id'],
                'priority' => $data['priority'] ?? $task->priority ?? 'MEDIUM',
                'status' => 'IN_PROGRESS',
                'notes' => $data['notes'] ?? $task->notes,
            ])->save();

            // A guest's room stays OCCUPIED while it is cleaned.
            $room->update(['cleanliness' => 'CLEANING'] + ($room->status === 'DIRTY' ? ['status' => 'CLEANING'] : []));
            AuditService::log($hotelId, 'HOUSEKEEPING_ASSIGNED', $task);

            return $task;
        });
    }

    /** Finish cleaning. An empty room can be sold again; a guest's room stays occupied. */
    public function completeTask(int $hotelId, int $taskId): HousekeepingTask
    {
        return DB::transaction(function () use ($hotelId, $taskId) {
            $task = HousekeepingTask::where('hotel_id', $hotelId)->lockForUpdate()->findOrFail($taskId);
            if ($task->status === 'COMPLETED') {
                return $task;
            }
            $task->update(['status' => 'COMPLETED', 'completed_at' => now()]);

            $room = Room::where('hotel_id', $hotelId)->lockForUpdate()->find($task->room_id);
            $room?->update(['cleanliness' => 'CLEAN'] + (in_array($room->status, ['DIRTY', 'CLEANING'], true) ? ['status' => 'AVAILABLE'] : []));
            AuditService::log($hotelId, 'HOUSEKEEPING_COMPLETED', $task);

            return $task;
        });
    }

    /** Change a room by hand. Only check-in and check-out may change who is in the room. */
    public function setRoomStatus(Room $room, string $status): Room
    {
        return DB::transaction(function () use ($room, $status) {
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            if ($room->status === $status) {
                return $room;
            }
            if ($status === 'OCCUPIED' || $room->status === 'OCCUPIED') {
                throw new ActionNotAllowed('Use check-in, check-out or move room for an occupied room.');
            }
            $old = $room->only(['status', 'cleanliness']);
            $room->update(['status' => $status] + match ($status) {
                'AVAILABLE' => ['cleanliness' => 'CLEAN'],
                'DIRTY', 'CLEANING' => ['cleanliness' => $status],
                default => [],
            });
            if ($status === 'AVAILABLE') {
                HousekeepingTask::where('room_id', $room->id)->whereIn('status', self::OPEN)->update(['status' => 'COMPLETED', 'completed_at' => now()]);
            }
            AuditService::log($room->hotel_id, 'ROOM_STATUS_CHANGED', $room, $old, ['status' => $status]);

            return $room;
        });
    }

    /** @return Collection<int, User> active staff whose role can clean */
    public function cleaners(int $hotelId): Collection
    {
        $roles = array_keys(array_filter($this->access->roles($hotelId), fn ($r) => in_array('housekeeping.manage', $r['permissions'], true)));

        return User::where('hotel_id', $hotelId)->where('is_active', true)->whereIn('role', $roles)
            ->orderByRaw("CASE role WHEN 'HOUSEKEEPER' THEN 0 ELSE 1 END")->orderBy('name')->get();
    }

    /** Work per person between two days, most work first. */
    public function getStaffReport(int $hotelId, string $from, string $to): Collection
    {
        return HousekeepingTask::where('housekeeping_tasks.hotel_id', $hotelId)
            ->join('users', 'users.id', '=', 'housekeeping_tasks.assigned_to_user_id')
            ->where('housekeeping_tasks.created_at', '>=', $from)
            ->where('housekeeping_tasks.created_at', '<', \Carbon\CarbonImmutable::parse($to)->addDay()->toDateString())
            ->selectRaw("users.id, users.name, COUNT(*) as total,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'IN_PROGRESS' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) as pending")
            ->groupBy('users.id', 'users.name')->orderByDesc('total')->toBase()->get();
    }
}

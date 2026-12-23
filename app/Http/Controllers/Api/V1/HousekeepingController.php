<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HousekeepingTask;
use App\Services\HousekeepingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HousekeepingController extends Controller
{
    public function __construct(private readonly HousekeepingService $housekeeping) {}

    public function tasks(Request $request): JsonResponse
    {
        $tasks = HousekeepingTask::with(['room.roomType', 'assignedTo:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->query('priority')))
            ->when($request->boolean('mine'), fn ($q) => $q->where('assigned_to_user_id', $request->user()->id))
            ->latest('id')->limit(500)->get();

        return response()->json(['success' => true, 'data' => $tasks]);
    }

    public function assignTask(int $id, Request $request): JsonResponse
    {
        $data = $request->validate(['assigned_to_user_id' => 'required|tenant_exists:users']);
        $task = HousekeepingTask::findOrFail($id);
        if ($task->status === 'COMPLETED') {
            return response()->json(['success' => false, 'message' => 'This task is already finished.'], 422);
        }
        $task = $this->housekeeping->assignTask($this->hotelId(), ['room_id' => $task->room_id, 'assigned_to_user_id' => $data['assigned_to_user_id']]);

        return response()->json(['success' => true, 'message' => 'Housekeeping task assigned successfully', 'data' => $task->load('assignedTo:id,name')]);
    }

    public function completeTask(int $id): JsonResponse
    {
        $task = $this->housekeeping->completeTask($this->hotelId(), $id)->load('room');

        return response()->json([
            'success' => true,
            'message' => "Room {$task->room?->room_number} is clean ({$task->room?->status})",
            'data' => $task,
        ]);
    }
}

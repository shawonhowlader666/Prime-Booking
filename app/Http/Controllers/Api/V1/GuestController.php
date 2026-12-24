<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $hotelId = $this->hotelId();

        $query = Guest::where('hotel_id', $hotelId);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->matching((string) $s);
        }

        $guests = $query->withCount('reservations')->latest()->paginate(min(100, max(1, $request->integer('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $guests,
        ]);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $hotelId = $this->hotelId();

        $guest = Guest::with(['reservations' => fn($q) => $q->latest()])
            ->where('hotel_id', $hotelId)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $guest,
        ]);
    }
}

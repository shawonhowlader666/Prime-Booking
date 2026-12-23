<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Services\DynamicPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A suggested price from occupancy and lead time. It never changes a price by itself. */
class PricingController extends Controller
{
    public function __invoke(Request $request, DynamicPricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'room_type_id' => 'required|tenant_exists:room_types',
            'check_in_date' => 'nullable|date',
            'nights' => 'nullable|integer|min:1|max:60',
        ]);

        return response()->json($pricing->calculateDynamicRate(
            RoomType::findOrFail($data['room_type_id']), $data['check_in_date'] ?? today()->toDateString(), (int) ($data['nights'] ?? 1),
        ));
    }
}

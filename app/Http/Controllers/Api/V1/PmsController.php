<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PmsHotel;
use App\Services\Pms\AvailabilityInbox;
use App\Services\Pms\DeskReports;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PmsController extends Controller
{
    public function availability(Request $request, AvailabilityInbox $inbox): JsonResponse
    {
        $data = $request->validate([
            'hotel_code'                 => 'required|string|max:20',
            'generated_at'               => 'required|integer|min:1',
            'room_types'                 => 'present|array|max:500',
            'room_types.*'               => 'required|array:room_id,total,nights',
            'room_types.*.room_id'       => 'required|integer|min:1',
            'room_types.*.total'         => 'sometimes|integer|min:0',
            'room_types.*.nights'        => ['present', 'array', 'max:800', function (string $field, mixed $nights, \Closure $fail) {
                foreach ((array) $nights as $date => $free) {
                    if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', (string) $date) || ! is_int($free) || $free < 0 || $free > 65535) {
                        $fail('Every night must be a Y-m-d date with a whole number of rooms.');

                        return;
                    }
                }
            }],
        ]);

        // Rules on "nights" as a whole keep its dates; validate() does not drop them.
        $stored = $inbox->store($this->hotel($data['hotel_code']), (int) $data['generated_at'], $data['room_types']);

        return response()->json(['success' => true, 'result' => $stored ? 'stored' : 'older_than_known']);
    }

    public function bookingStatus(Request $request, DeskReports $reports): JsonResponse
    {
        $data = $request->validate([
            'hotel_code' => 'required|string|max:20',
            'reference'  => 'required|string|max:60',
            'unit'       => 'required|integer|min:1|max:50',
            'status'     => 'required|in:checked_in,checked_out,no_show',
            'at'         => 'required|date',
        ]);

        $hotel   = $this->hotel($data['hotel_code']);
        $booking = Booking::where('booking_reference', $data['reference'])->where('property_id', $hotel->property_id)->firstOrFail();

        try {
            $reports->apply($hotel, $booking, (int) $data['unit'], $data['status'], CarbonImmutable::parse($data['at'])->setTimezone(config('app.timezone')));
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json(['success' => true]);
    }

    private function hotel(string $code): PmsHotel
    {
        return PmsHotel::open()->where('code', $code)->whereNotNull('property_id')->firstOrFail();
    }
}

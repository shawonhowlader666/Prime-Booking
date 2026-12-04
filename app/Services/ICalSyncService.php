<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomAvailability;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ICalSyncService
 * ───────────────
 * Handles RFC 5545 iCalendar (.ics) exports & imports for Room Inventory
 * Synchronizes availability with Airbnb, Booking.com, Pb, and Expedia.
 */
class ICalSyncService
{
    /**
     * Generate RFC 5545 compliant iCalendar (.ics) string for a Room.
     */
    public function generateIcsForRoom(Room $room, $bookings = null, $blockedDates = null): string
    {
        if ($bookings === null) {
            $bookings = Booking::where('room_id', $room->id)
                ->where(function ($q) {
                    $q->whereIn('status', ['confirmed', 'paid', 'pending'])
                      ->orWhereIn('booking_status', ['confirmed', 'paid']);
                })
                ->whereDate('check_out', '>=', now()->subMonths(1))
                ->get();
        }

        if ($blockedDates === null) {
            $blockedDates = RoomAvailability::where('room_id', $room->id)
                ->where(function ($q) {
                    $q->where('is_blocked', 1)
                      ->orWhere('available_qty', '<=', 0);
                })
                ->whereDate('date', '>=', now()->subMonths(1))
                ->get();
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Prime Booking Enterprise OTA//Channel Manager iCal 2.0//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . addcslashes($room->property->name . ' - ' . $room->name, "\n\r;,"),
            'X-WR-TIMEZONE:UTC',
        ];

        // Export Bookings as VEVENT
        foreach ($bookings as $b) {
            $checkIn  = Carbon::parse($b->check_in)->format('Ymd');
            $checkOut = Carbon::parse($b->check_out)->format('Ymd');
            $uid      = 'booking-' . $b->id . '-' . md5($b->booking_reference) . '@primebooking.com';
            $dtstamp  = $b->created_at ? $b->created_at->format('Ymd\THis\Z') : now()->format('Ymd\THis\Z');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:{$uid}";
            $lines[] = "DTSTAMP:{$dtstamp}";
            $lines[] = "DTSTART;VALUE=DATE:{$checkIn}";
            $lines[] = "DTEND;VALUE=DATE:{$checkOut}";
            $lines[] = "SUMMARY:Reserved - Prime Booking #{$b->booking_reference}";
            $lines[] = "DESCRIPTION:Guest: {$b->guest_name} | Ref: {$b->booking_reference}";
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'END:VEVENT';
        }

        // Export Manual Blocked Dates
        foreach ($blockedDates as $blk) {
            $dateStart = Carbon::parse($blk->date)->format('Ymd');
            $dateEnd   = Carbon::parse($blk->date)->addDay()->format('Ymd');
            $uid       = 'block-' . $blk->id . '@primebooking.com';

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:{$uid}";
            $lines[] = "DTSTAMP:" . now()->format('Ymd\THis\Z');
            $lines[] = "DTSTART;VALUE=DATE:{$dateStart}";
            $lines[] = "DTEND;VALUE=DATE:{$dateEnd}";
            $lines[] = "SUMMARY:Blocked (Owner/Manual)";
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines);
    }

    /** Furthest night an external calendar may block, counted from today. */
    private const IMPORT_HORIZON_DAYS = 730;

    /**
     * True when the address is an https link to a public internet host.
     * The feed is fetched by the server, so private and reserved networks are refused.
     */
    public function isPublicFeedUrl(string $url): bool
    {
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            return false;
        }

        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '') {
            return false;
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        return $ips !== [] && collect($ips)->every(
            fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
        );
    }

    /**
     * Import an external iCal feed (another booking site's calendar) and close the nights it reserves.
     *
     * The address is saved on the room so the scheduler repeats the import. Nights this feed closed
     * earlier and no longer lists are opened again; nights the property closed by hand are left alone.
     */
    public function importExternalIcs(Room $room, string $icsUrl): array
    {
        if (! $this->isPublicFeedUrl($icsUrl)) {
            return ['success' => false, 'message' => 'That calendar address cannot be used. Please provide a public https:// iCal link.'];
        }

        try {
            $response = Http::timeout(15)->withOptions(['allow_redirects' => false])->get($icsUrl);
            if (! $response->successful()) {
                return $this->recordSync($room, $icsUrl, false, 'The calendar address did not return a calendar (HTTP ' . $response->status() . ').');
            }

            $body = $response->body();
            if (stripos($body, 'BEGIN:VCALENDAR') === false) {
                return $this->recordSync($room, $icsUrl, false, 'The address did not return an iCal calendar.');
            }

            $events = $this->parseIcsEvents($body);
            $today  = now()->startOfDay();
            $limit  = $today->copy()->addDays(self::IMPORT_HORIZON_DAYS);

            $dates = [];
            foreach ($events as $ev) {
                $start = Carbon::parse($ev['start'])->startOfDay();
                $end   = Carbon::parse($ev['end'])->startOfDay();
                if ($end->lte($start)) {
                    $end = $start->copy()->addDay();
                }

                for ($day = $start->copy()->max($today); $day->lt($end) && $day->lte($limit); $day->addDay()) {
                    $dates[$day->format('Y-m-d')] = true;
                }
            }
            $dates = array_keys($dates);

            $capacity = max(1, (int) ($room->total_rooms ?? 1));

            DB::transaction(function () use ($room, $dates, $capacity, $today) {
                $wanted = array_flip($dates);

                // Compared in PHP so the result is the same on every database driver.
                $rows = RoomAvailability::where('room_id', $room->id)
                    ->whereDate('date', '>=', $today)
                    ->get()
                    ->keyBy(fn ($row) => $row->date->format('Y-m-d'));

                foreach ($rows as $date => $row) {
                    // Nights this feed closed before and no longer reserves are sold again.
                    if ($row->source === 'ical' && ! isset($wanted[$date])) {
                        $row->update(['is_blocked' => false, 'available_qty' => $capacity, 'source' => null]);
                    }
                }

                foreach ($dates as $date) {
                    $row = $rows->get($date);

                    // A night the property closed by hand stays a manual block.
                    if ($row && $row->is_blocked && $row->source !== 'ical') {
                        continue;
                    }

                    if ($row) {
                        $row->update(['is_blocked' => true, 'available_qty' => 0, 'source' => 'ical']);
                    } else {
                        RoomAvailability::create([
                            'room_id'       => $room->id,
                            'date'          => $date,
                            'is_blocked'    => true,
                            'available_qty' => 0,
                            'source'        => 'ical',
                        ]);
                    }
                }
            });

            $result = $this->recordSync($room, $icsUrl, true, 'Calendar synced. ' . count($dates) . ' night(s) closed from ' . count($events) . ' external reservation(s).');
            $result['events_parsed'] = count($events);

            return $result;
        } catch (\Throwable $e) {
            Log::error("iCal sync error for room #{$room->id}: " . $e->getMessage());

            return $this->recordSync($room, $icsUrl, false, 'The calendar could not be read. Please check the address and try again.');
        }
    }

    /** Stop the automatic import and reopen the nights the external calendar had closed. */
    public function disconnect(Room $room): void
    {
        DB::transaction(function () use ($room) {
            RoomAvailability::where('room_id', $room->id)
                ->where('source', 'ical')
                ->whereDate('date', '>=', now()->startOfDay())
                ->update(['is_blocked' => false, 'available_qty' => max(1, (int) ($room->total_rooms ?? 1)), 'source' => null]);

            $room->forceFill(['ical_import_url' => null, 'ical_synced_at' => null, 'ical_sync_message' => null])->save();
        });
    }

    private function recordSync(Room $room, string $icsUrl, bool $success, string $message): array
    {
        $room->forceFill([
            'ical_import_url'   => $icsUrl,
            'ical_synced_at'    => $success ? now() : $room->ical_synced_at,
            'ical_sync_message' => mb_substr(($success ? '' : 'Failed: ') . $message, 0, 255),
        ])->save();

        return ['success' => $success, 'message' => $message];
    }

    /**
     * Read the VEVENT blocks of an iCalendar document (RFC 5545): folded lines,
     * DATE and DATE-TIME values with or without a TZID, and all-day events without DTEND.
     */
    private function parseIcsEvents(string $icsContent): array
    {
        // Unfold: a line break followed by a space or tab continues the previous line.
        $icsContent = preg_replace("/\r?\n[ \t]/", '', $icsContent) ?? $icsContent;

        $events = [];
        $rawEvents = explode('BEGIN:VEVENT', $icsContent);
        array_shift($rawEvents); // Remove header

        foreach ($rawEvents as $raw) {
            $eventBlock = explode('END:VEVENT', $raw)[0];

            if (preg_match('/^STATUS:\s*CANCELLED/mi', $eventBlock)) {
                continue;
            }

            $dtStart = null;
            $dtEnd = null;
            $summary = 'External Reservation';

            if (preg_match('/^DTSTART(?:;[^:\r\n]*)?:(\d{8})(?:T\d{6}Z?)?/mi', $eventBlock, $mStart)) {
                $dtStart = $mStart[1];
            }
            if (preg_match('/^DTEND(?:;[^:\r\n]*)?:(\d{8})(?:T\d{6}Z?)?/mi', $eventBlock, $mEnd)) {
                $dtEnd = $mEnd[1];
            }
            if (preg_match('/^SUMMARY(?:;[^:\r\n]*)?:(.*)$/mi', $eventBlock, $mSum)) {
                $summary = trim($mSum[1]);
            }

            if ($dtStart) {
                $events[] = [
                    'start'   => $dtStart,
                    'end'     => $dtEnd ?: $dtStart,
                    'summary' => $summary,
                ];
            }
        }

        return $events;
    }
}

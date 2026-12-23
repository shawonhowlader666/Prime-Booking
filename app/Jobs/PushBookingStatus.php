<?php

namespace App\Jobs;

use App\Models\Reservation;
use App\Models\SyncEvent;
use App\Services\PrimeBooking\Client;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

/** Tells Prime Booking that its guest arrived, left or did not come. */
class PushBookingStatus implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    /** @var list<int> */
    public array $backoff = [10, 30, 120, 600, 1800];

    public function __construct(public int $hotelId, public int $reservationId, public string $status) {}

    public function handle(Client $client, TenantContext $tenant): void
    {
        if (! $client->isConfigured()) {
            return;
        }

        $tenant->runFor($this->hotelId, function () use ($client) {
            $reservation = Reservation::with('hotel')->find($this->reservationId);
            if (! $reservation?->ota_reference) {
                return;
            }

            $payload = [
                'hotel_code' => $reservation->hotel->code,
                'reference' => $reservation->ota_reference,
                'unit' => $reservation->ota_unit,
                'status' => strtolower($this->status),
                'at' => now()->toIso8601String(),
            ];
            $event = SyncEvent::create([
                'event_type' => 'BOOKING_'.$this->status, 'payload' => $payload, 'status' => 'PENDING', 'attempts' => $this->attempts(),
            ]);

            try {
                $response = $client->post('booking-status', $payload, "status-{$this->reservationId}-".strtolower($this->status));
                $event->update([
                    'status' => $response->successful() ? 'SUCCESS' : 'FAILED',
                    'response_body' => mb_substr($response->body(), 0, 1000),
                ]);
            } catch (Throwable $e) {
                $event->update(['status' => 'FAILED', 'response_body' => mb_substr($e->getMessage(), 0, 1000)]);
                throw $e;
            }

            // 4xx is a decision (for example "already cancelled"): shown in the sync log, not retried.
            if ($response->serverError() || $response->status() === 429) {
                throw new RuntimeException("Prime Booking could not take the status (HTTP {$response->status()}).");
            }
        });
    }
}

<?php

namespace App\Jobs;

use App\Models\Hotel;
use App\Models\SyncEvent;
use App\Services\PrimeBooking\AvailabilitySync;
use App\Services\PrimeBooking\Client;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use RuntimeException;
use Throwable;

/**
 * Sends the hotel's current availability. Many changes in a short time become one message,
 * and the numbers are read when the job runs, so a late job still sends the truth.
 */
class PushAvailability implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $uniqueFor = 600;

    /** @var list<int> */
    public array $backoff = [10, 30, 120, 600, 1800];

    public function __construct(public int $hotelId)
    {
        $this->delay(now()->addSeconds(3));
    }

    public function uniqueId(): string
    {
        return (string) $this->hotelId;
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->hotelId))->releaseAfter(10)->expireAfter(120)];
    }

    public function handle(AvailabilitySync $sync, Client $client, TenantContext $tenant): void
    {
        $hotel = Hotel::find($this->hotelId);
        if (! $sync->isLinked($hotel)) {
            return;
        }

        $tenant->runFor($hotel, function () use ($hotel, $sync, $client) {
            $payload = $sync->payload($hotel);
            $event = SyncEvent::create([
                'event_type' => 'AVAILABILITY',
                'payload' => ['room_types' => count($payload['room_types']), 'generated_at' => $payload['generated_at']],
                'status' => 'PENDING',
                'attempts' => $this->attempts(),
            ]);

            try {
                $response = $client->post('availability', $payload);
                $event->update([
                    'status' => $response->successful() ? 'SUCCESS' : 'FAILED',
                    'response_body' => mb_substr($response->body(), 0, 1000),
                ]);
            } catch (Throwable $e) {
                $event->update(['status' => 'FAILED', 'response_body' => mb_substr($e->getMessage(), 0, 1000)]);
                throw $e;
            }

            if (! $response->successful()) {
                throw new RuntimeException("Prime Booking refused availability for {$hotel->code} (HTTP {$response->status()}).");
            }
            $hotel->forceFill(['availability_synced_at' => now()])->save();
        });
    }
}

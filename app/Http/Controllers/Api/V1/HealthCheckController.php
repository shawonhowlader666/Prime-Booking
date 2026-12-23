<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Up or down, for a load balancer. Details go to the log, never to the public. */
class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->works(fn () => DB::select('SELECT 1')),
            'cache' => $this->works(fn () => Cache::put('health', 1, 5)),
        ];
        $healthy = ! in_array('DOWN', $checks, true);

        return response()->json([
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    private function works(callable $check): string
    {
        return rescue(function () use ($check) {
            $check();

            return 'UP';
        }, 'DOWN');
    }
}

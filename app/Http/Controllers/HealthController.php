<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    /**
     * Check application and database health.
     */
    public function check(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            $dbStatus = 'connected';
        } catch (\Exception $e) {
            $dbStatus = 'disconnected';
        }

        $isHealthy = $dbStatus === 'connected';

        return response()->json([
            'success' => $isHealthy,
            'status' => $isHealthy ? 'ok' : 'degraded',
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => $dbStatus,
                'api' => 'up',
            ],
            'version' => config('app.latest_version', '2.2.5'),
        ], $isHealthy ? 200 : 503);
    }
}

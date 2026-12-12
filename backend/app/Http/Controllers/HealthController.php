<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => 'ok',
            'cache' => 'ok',
        ];

        try {
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            $checks['database'] = 'fail';
            DB::purge();

            Log::error('Pemeriksaan kesehatan basis data gagal', [
                'event' => 'health.database_connection_failed',
                'actor' => 'healthcheck',
                'action' => 'check_database_connection',
                'component' => 'database',
                'reason' => $e->getMessage(),
            ]);
        }

        try {
            $probeKey = 'healthcheck:probe:'.uniqid('', true);
            $probeValue = 'ok';

            Cache::put($probeKey, $probeValue, 10);
            $readBack = Cache::get($probeKey);
            Cache::forget($probeKey);

            if ($readBack !== $probeValue) {
                throw new \RuntimeException('Nilai cache tidak sesuai saat verifikasi healthcheck');
            }
        } catch (Throwable $e) {
            $checks['cache'] = 'fail';

            Log::error('Pemeriksaan kesehatan cache gagal', [
                'event' => 'health.cache_check_failed',
                'actor' => 'healthcheck',
                'action' => 'check_cache_store',
                'component' => 'cache',
                'reason' => $e->getMessage(),
            ]);
        }

        $isHealthy = ! in_array('fail', $checks, true);

        return response()->json([
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'checks' => $checks,
        ], $isHealthy ? 200 : 503);
    }
}

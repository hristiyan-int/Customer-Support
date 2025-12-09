<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthController extends Controller
{
    /**
     * Simple health check for load balancers (fast response)
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Liveness probe - is the application running?
     * Used by Kubernetes/Docker to determine if container should be restarted
     */
    public function liveness(): JsonResponse
    {
        return response()->json([
            'status' => 'alive',
            'timestamp' => now()->toIso8601String(),
            'uptime' => $this->getUptime(),
        ]);
    }

    /**
     * Readiness probe - is the application ready to accept traffic?
     * Used by Kubernetes/Docker to determine if container should receive traffic
     */
    public function readiness(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
        ];

        $allHealthy = collect($checks)->every(fn($check) => $check['healthy']);

        return response()->json([
            'status' => $allHealthy ? 'ready' : 'not_ready',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $allHealthy ? 200 : 503);
    }

    /**
     * Comprehensive health check with all service details
     * Used for monitoring dashboards and debugging
     */
    public function detailed(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue(),
            'storage' => $this->checkStorage(),
            'memory' => $this->checkMemory(),
        ];

        $healthy = collect($checks)->filter(fn($check) => $check['healthy'])->count();
        $total = count($checks);
        $allHealthy = $healthy === $total;

        return response()->json([
            'status' => $allHealthy ? 'healthy' : 'degraded',
            'timestamp' => now()->toIso8601String(),
            'version' => config('app.version', '1.0.0'),
            'environment' => config('app.env'),
            'uptime' => $this->getUptime(),
            'summary' => [
                'healthy' => $healthy,
                'unhealthy' => $total - $healthy,
                'total' => $total,
            ],
            'checks' => $checks,
        ], $allHealthy ? 200 : 503);
    }

    /**
     * Check database connectivity
     */
    private function checkDatabase(): array
    {
        $start = microtime(true);

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');

            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'healthy' => true,
                'message' => 'Database connection successful',
                'latency_ms' => $latency,
                'driver' => config('database.default'),
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'message' => 'Database connection failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Connection error',
            ];
        }
    }

    /**
     * Check Redis connectivity
     */
    private function checkRedis(): array
    {
        $start = microtime(true);

        try {
            $redis = Redis::connection();
            $pong = $redis->ping();

            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'healthy' => $pong === true || $pong === 'PONG' || $pong === '+PONG',
                'message' => 'Redis connection successful',
                'latency_ms' => $latency,
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'message' => 'Redis connection failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Connection error',
            ];
        }
    }

    /**
     * Check cache functionality
     */
    private function checkCache(): array
    {
        $start = microtime(true);

        try {
            $key = 'health_check_' . uniqid();
            $value = 'test_' . time();

            Cache::put($key, $value, 10);
            $retrieved = Cache::get($key);
            Cache::forget($key);

            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'healthy' => $retrieved === $value,
                'message' => $retrieved === $value ? 'Cache working correctly' : 'Cache read/write mismatch',
                'latency_ms' => $latency,
                'driver' => config('cache.default'),
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'message' => 'Cache check failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Cache error',
            ];
        }
    }

    /**
     * Check queue connectivity
     */
    private function checkQueue(): array
    {
        try {
            $connection = config('queue.default');
            $queueName = config('queue.connections.' . $connection . '.queue', 'default');

            // For Redis queue, check the connection
            if ($connection === 'redis') {
                $size = Queue::size($queueName);

                return [
                    'healthy' => true,
                    'message' => 'Queue connection successful',
                    'driver' => $connection,
                    'queue' => $queueName,
                    'size' => $size,
                ];
            }

            // For database queue
            if ($connection === 'database') {
                $size = DB::table(config('queue.connections.database.table', 'jobs'))->count();

                return [
                    'healthy' => true,
                    'message' => 'Queue connection successful',
                    'driver' => $connection,
                    'queue' => $queueName,
                    'size' => $size,
                ];
            }

            return [
                'healthy' => true,
                'message' => 'Queue configured',
                'driver' => $connection,
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'message' => 'Queue check failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Queue error',
            ];
        }
    }

    /**
     * Check storage/disk space
     */
    private function checkStorage(): array
    {
        try {
            $storagePath = storage_path();
            $freeBytes = disk_free_space($storagePath);
            $totalBytes = disk_total_space($storagePath);

            $freeGb = round($freeBytes / 1024 / 1024 / 1024, 2);
            $totalGb = round($totalBytes / 1024 / 1024 / 1024, 2);
            $usedPercent = round((1 - ($freeBytes / $totalBytes)) * 100, 1);

            // Consider unhealthy if less than 10% free space
            $healthy = $usedPercent < 90;

            return [
                'healthy' => $healthy,
                'message' => $healthy ? 'Disk space adequate' : 'Low disk space warning',
                'free_gb' => $freeGb,
                'total_gb' => $totalGb,
                'used_percent' => $usedPercent,
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'message' => 'Storage check failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Storage error',
            ];
        }
    }

    /**
     * Check memory usage
     */
    private function checkMemory(): array
    {
        try {
            $memoryUsage = memory_get_usage(true);
            $memoryPeak = memory_get_peak_usage(true);
            $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));

            $usageMb = round($memoryUsage / 1024 / 1024, 2);
            $peakMb = round($memoryPeak / 1024 / 1024, 2);
            $limitMb = round($memoryLimit / 1024 / 1024, 2);

            $usedPercent = $memoryLimit > 0 ? round(($memoryUsage / $memoryLimit) * 100, 1) : 0;

            // Consider unhealthy if using more than 80% of memory limit
            $healthy = $usedPercent < 80;

            return [
                'healthy' => $healthy,
                'message' => $healthy ? 'Memory usage normal' : 'High memory usage warning',
                'usage_mb' => $usageMb,
                'peak_mb' => $peakMb,
                'limit_mb' => $limitMb,
                'used_percent' => $usedPercent,
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'message' => 'Memory check failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Memory error',
            ];
        }
    }

    /**
     * Parse PHP memory limit string to bytes
     */
    private function parseMemoryLimit(string $limit): int
    {
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }

        $limit = strtolower(trim($limit));
        $value = (int) $limit;

        $unit = substr($limit, -1);

        switch ($unit) {
            case 'g':
                $value *= 1024 * 1024 * 1024;
                break;
            case 'm':
                $value *= 1024 * 1024;
                break;
            case 'k':
                $value *= 1024;
                break;
        }

        return $value;
    }

    /**
     * Get application uptime (approximate based on request time)
     */
    private function getUptime(): string
    {
        // In a real scenario, you might store the start time in cache/file
        // For now, we return the time since the request started
        $uptimeFile = storage_path('framework/uptime');

        if (!file_exists($uptimeFile)) {
            file_put_contents($uptimeFile, time());
        }

        $startTime = (int) file_get_contents($uptimeFile);
        $uptime = time() - $startTime;

        $days = floor($uptime / 86400);
        $hours = floor(($uptime % 86400) / 3600);
        $minutes = floor(($uptime % 3600) / 60);
        $seconds = $uptime % 60;

        if ($days > 0) {
            return "{$days}d {$hours}h {$minutes}m";
        }
        if ($hours > 0) {
            return "{$hours}h {$minutes}m {$seconds}s";
        }
        if ($minutes > 0) {
            return "{$minutes}m {$seconds}s";
        }

        return "{$seconds}s";
    }
}

import { NextResponse } from 'next/server';

interface HealthCheck {
  healthy: boolean;
  message: string;
  latency_ms?: number;
  error?: string;
}

interface HealthResponse {
  status: 'healthy' | 'degraded' | 'unhealthy';
  timestamp: string;
  version: string;
  environment: string;
  checks: {
    api: HealthCheck;
    memory: HealthCheck;
  };
}

/**
 * Simple health check endpoint for load balancers
 * GET /api/health
 */
export async function GET(): Promise<NextResponse<HealthResponse>> {
  const checks = {
    api: await checkBackendApi(),
    memory: checkMemory(),
  };

  const healthyCount = Object.values(checks).filter((c) => c.healthy).length;
  const totalChecks = Object.keys(checks).length;

  const status: HealthResponse['status'] =
    healthyCount === totalChecks
      ? 'healthy'
      : healthyCount > 0
        ? 'degraded'
        : 'unhealthy';

  const response: HealthResponse = {
    status,
    timestamp: new Date().toISOString(),
    version: process.env.npm_package_version || '1.0.0',
    environment: process.env.NODE_ENV || 'development',
    checks,
  };

  return NextResponse.json(response, {
    status: status === 'healthy' ? 200 : 503,
  });
}

/**
 * Check backend API connectivity
 */
async function checkBackendApi(): Promise<HealthCheck> {
  const apiUrl = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8001/api/v1';
  const healthUrl = apiUrl.replace('/v1', '/health/ping');

  const start = Date.now();

  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 5000);

    const response = await fetch(healthUrl, {
      method: 'GET',
      signal: controller.signal,
      cache: 'no-store',
    });

    clearTimeout(timeoutId);

    const latency = Date.now() - start;

    if (response.ok) {
      return {
        healthy: true,
        message: 'Backend API is reachable',
        latency_ms: latency,
      };
    }

    return {
      healthy: false,
      message: `Backend API returned status ${response.status}`,
      latency_ms: latency,
    };
  } catch (error) {
    return {
      healthy: false,
      message: 'Backend API is unreachable',
      error: error instanceof Error ? error.message : 'Unknown error',
    };
  }
}

/**
 * Check Node.js memory usage
 */
function checkMemory(): HealthCheck {
  if (typeof process === 'undefined' || !process.memoryUsage) {
    return {
      healthy: true,
      message: 'Memory check not available in this environment',
    };
  }

  const usage = process.memoryUsage();
  const heapUsedMb = Math.round(usage.heapUsed / 1024 / 1024);
  const heapTotalMb = Math.round(usage.heapTotal / 1024 / 1024);
  const usedPercent = Math.round((usage.heapUsed / usage.heapTotal) * 100);

  // Consider unhealthy if using more than 85% of heap
  const healthy = usedPercent < 85;

  return {
    healthy,
    message: healthy
      ? `Memory usage: ${heapUsedMb}MB / ${heapTotalMb}MB (${usedPercent}%)`
      : `High memory usage: ${heapUsedMb}MB / ${heapTotalMb}MB (${usedPercent}%)`,
  };
}

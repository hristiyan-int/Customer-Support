import { NextResponse } from 'next/server';

/**
 * Readiness probe for Kubernetes/Docker
 * Returns 200 if the application is ready to accept traffic
 * GET /api/health/ready
 */
export async function GET() {
  const apiUrl = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8001/api/v1';
  const healthUrl = apiUrl.replace('/v1', '/health/ready');

  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 5000);

    const response = await fetch(healthUrl, {
      method: 'GET',
      signal: controller.signal,
      cache: 'no-store',
    });

    clearTimeout(timeoutId);

    if (response.ok) {
      return NextResponse.json({
        status: 'ready',
        timestamp: new Date().toISOString(),
        backend: 'connected',
      });
    }

    return NextResponse.json(
      {
        status: 'not_ready',
        timestamp: new Date().toISOString(),
        backend: 'unhealthy',
        backend_status: response.status,
      },
      { status: 503 }
    );
  } catch (error) {
    return NextResponse.json(
      {
        status: 'not_ready',
        timestamp: new Date().toISOString(),
        backend: 'unreachable',
        error: error instanceof Error ? error.message : 'Unknown error',
      },
      { status: 503 }
    );
  }
}

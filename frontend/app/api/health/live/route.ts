import { NextResponse } from 'next/server';

/**
 * Liveness probe for Kubernetes/Docker
 * Returns 200 if the application is running
 * GET /api/health/live
 */
export async function GET() {
  return NextResponse.json({
    status: 'alive',
    timestamp: new Date().toISOString(),
  });
}

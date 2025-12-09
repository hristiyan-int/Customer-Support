<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SupervisorMiddleware
{
    /**
     * Handle an incoming request - require supervisor or admin role
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authUser = $request->attributes->get('auth_user');

        if (!$authUser) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $allowedRoles = ['admin', 'supervisor'];

        if (!in_array($authUser['role'], $allowedRoles)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden - supervisor or admin access required'
            ], 403);
        }

        return $next($request);
    }
}

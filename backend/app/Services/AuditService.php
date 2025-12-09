<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AuditService
{
    /**
     * Log a security-sensitive action
     */
    public static function log(
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?Request $request = null
    ): void {
        $data = [
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'user_id' => $userId ?? self::getCurrentUserId($request),
            'ip_address' => $request?->ip() ?? request()->ip(),
            'user_agent' => $request?->userAgent() ?? request()->userAgent(),
            'old_values' => $oldValues ? self::sanitizeValues($oldValues) : null,
            'new_values' => $newValues ? self::sanitizeValues($newValues) : null,
            'timestamp' => now()->toIso8601String(),
        ];

        // Log to dedicated audit channel
        Log::channel('audit')->info($action, $data);

        // Also store in database for queryable audit trail
        try {
            DB::table('audit_logs')->insert([
                'id' => \Illuminate\Support\Str::uuid(),
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'user_id' => $data['user_id'],
                'ip_address' => $data['ip_address'],
                'user_agent' => substr($data['user_agent'] ?? '', 0, 500),
                'old_values' => $oldValues ? json_encode(self::sanitizeValues($oldValues)) : null,
                'new_values' => $newValues ? json_encode(self::sanitizeValues($newValues)) : null,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Don't fail the request if audit logging fails
            Log::error('Failed to write audit log to database', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
        }
    }

    /**
     * Log authentication events
     */
    public static function logAuth(string $action, ?int $userId = null, ?Request $request = null, ?array $extra = null): void
    {
        self::log(
            action: "auth.{$action}",
            entityType: 'user',
            entityId: $userId ? (string) $userId : null,
            newValues: $extra,
            userId: $userId,
            request: $request
        );
    }

    /**
     * Log user management events
     */
    public static function logUserChange(string $action, int $targetUserId, ?array $oldValues = null, ?array $newValues = null, ?Request $request = null): void
    {
        self::log(
            action: "user.{$action}",
            entityType: 'user',
            entityId: (string) $targetUserId,
            oldValues: $oldValues,
            newValues: $newValues,
            request: $request
        );
    }

    /**
     * Log permission/role changes
     */
    public static function logPermissionChange(int $userId, string $oldRole, string $newRole, ?Request $request = null): void
    {
        self::log(
            action: 'user.role_changed',
            entityType: 'user',
            entityId: (string) $userId,
            oldValues: ['role' => $oldRole],
            newValues: ['role' => $newRole],
            request: $request
        );
    }

    /**
     * Log data access events (for compliance)
     */
    public static function logDataAccess(string $entityType, string $entityId, string $accessType = 'view', ?Request $request = null): void
    {
        self::log(
            action: "data.{$accessType}",
            entityType: $entityType,
            entityId: $entityId,
            request: $request
        );
    }

    /**
     * Log security events (failed logins, suspicious activity)
     */
    public static function logSecurityEvent(string $event, ?array $details = null, ?Request $request = null): void
    {
        $data = [
            'event' => $event,
            'details' => $details,
            'ip_address' => $request?->ip() ?? request()->ip(),
            'user_agent' => $request?->userAgent() ?? request()->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ];

        Log::channel('security')->warning($event, $data);

        self::log(
            action: "security.{$event}",
            entityType: 'security',
            newValues: $details,
            request: $request
        );
    }

    /**
     * Remove sensitive fields from values before logging
     */
    private static function sanitizeValues(array $values): array
    {
        $sensitiveFields = [
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'token',
            'refresh_token',
            'access_token',
            'api_key',
            'secret',
            'two_factor_secret',
            'credit_card',
            'cvv',
            'ssn',
        ];

        foreach ($sensitiveFields as $field) {
            if (isset($values[$field])) {
                $values[$field] = '[REDACTED]';
            }
        }

        return $values;
    }

    /**
     * Get current user ID from request
     */
    private static function getCurrentUserId(?Request $request = null): ?int
    {
        $request = $request ?? request();
        $authUser = $request->attributes->get('auth_user');

        return $authUser['id'] ?? null;
    }
}

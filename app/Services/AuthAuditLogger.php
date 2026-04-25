<?php

namespace App\Services;

use CodeIgniter\HTTP\RequestInterface;

/**
 * Logs authentication events (login, logout, password reset, lockout).
 */
class AuthAuditLogger
{
    // Event constants
    public const LOGIN_SUCCESS          = 'login_success';
    public const LOGIN_FAILED           = 'login_failed';
    public const LOGOUT                 = 'logout';
    public const PASSWORD_RESET_REQUEST = 'password_reset_request';
    public const PASSWORD_RESET_DONE    = 'password_reset_complete';
    public const ACCOUNT_LOCKED         = 'account_locked';

    /**
     * Log an auth event.
     *
     * @param string               $event      One of the constants above.
     * @param int|null             $userId     Authenticated user ID (null for failed logins).
     * @param string               $identifier Username or email used in the attempt.
     * @param array<string, mixed> $metadata   Extra context (reason, lockout duration, etc.).
     */
    public static function log(
        string $event,
        ?int $userId = null,
        string $identifier = '',
        array $metadata = [],
    ): void {
        $request = service('request');

        db_connect()->table('auth_audit_log')->insert([
            'user_id'    => $userId,
            'event'      => $event,
            'ip_address' => $request->getIPAddress(),
            'user_agent' => substr((string) $request->getUserAgent(), 0, 512),
            'identifier' => substr($identifier, 0, 255),
            'metadata'   => $metadata ? json_encode($metadata) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}

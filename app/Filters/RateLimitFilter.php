<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rate-limits login and forgot-password endpoints by IP address.
 * Also enforces account lockout after repeated failed login attempts.
 *
 * Thresholds (configurable via filter arguments):
 *  - IP rate limit:      10 requests per 15 minutes (all auth POSTs from one IP)
 *  - Account lockout:    5 failed attempts per 30 minutes (per username/email)
 *  - Lockout duration:   15 minutes (after 5th failure)
 */
class RateLimitFilter implements FilterInterface
{
    /** Max POST requests per IP within the window. */
    protected int $ipMaxAttempts = 10;

    /** IP window in minutes. */
    protected int $ipWindowMinutes = 15;

    /** Max failed logins per identifier before lockout. */
    protected int $lockoutThreshold = 5;

    /** Identifier failure window in minutes. */
    protected int $lockoutWindowMinutes = 30;

    /** How long the account stays locked (minutes). */
    protected int $lockoutDurationMinutes = 15;

    /**
     * @param RequestInterface $request
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Only rate-limit POST requests (form submissions)
        if ($request->getMethod() !== 'POST') {
            return;
        }

        $db = db_connect();
        $ip = $request->getIPAddress();

        // --- 1. IP-based rate limit ---
        $ipSince = date('Y-m-d H:i:s', strtotime("-{$this->ipWindowMinutes} minutes"));

        $ipCount = (int) $db->table('login_attempts')
            ->where('ip_address', $ip)
            ->where('attempted_at >', $ipSince)
            ->countAllResults();

        if ($ipCount >= $this->ipMaxAttempts) {
            log_message('warning', "RateLimit: IP {$ip} exceeded {$this->ipMaxAttempts} attempts in {$this->ipWindowMinutes}min.");

            return $this->tooManyRequestsResponse(
                'Too many requests from your IP address. Please wait and try again.',
                $request
            );
        }

        // --- 2. Account lockout (login endpoints only) ---
        $path = trim($request->getUri()->getPath(), '/');

        if ($this->isLoginEndpoint($path)) {
            $identifier = strtolower(trim(
                (string) ($request->getPost('username') ?? $request->getPost('email') ?? '')
            ));

            if ($identifier !== '') {
                $lockoutSince = date('Y-m-d H:i:s', strtotime("-{$this->lockoutWindowMinutes} minutes"));

                $failedCount = (int) $db->table('login_attempts')
                    ->where('identifier', $identifier)
                    ->where('success', 0)
                    ->where('attempted_at >', $lockoutSince)
                    ->countAllResults();

                if ($failedCount >= $this->lockoutThreshold) {
                    // Check if still within lockout period from last failure
                    $lastFailure = $db->table('login_attempts')
                        ->where('identifier', $identifier)
                        ->where('success', 0)
                        ->orderBy('attempted_at', 'DESC')
                        ->get(1)
                        ->getRowArray();

                    if ($lastFailure) {
                        $lockoutExpires = strtotime($lastFailure['attempted_at'] . " +{$this->lockoutDurationMinutes} minutes");

                        if (time() < $lockoutExpires) {
                            $remainingMin = (int) ceil(($lockoutExpires - time()) / 60);

                            log_message('warning', "RateLimit: Account '{$identifier}' locked out. {$remainingMin}min remaining.");

                            \App\Services\AuthAuditLogger::log(
                                \App\Services\AuthAuditLogger::ACCOUNT_LOCKED,
                                null,
                                $identifier,
                                ['remaining_minutes' => $remainingMin, 'ip' => $ip]
                            );

                            return $this->tooManyRequestsResponse(
                                "Account temporarily locked due to too many failed attempts. Please try again in {$remainingMin} minute(s).",
                                $request
                            );
                        }
                    }
                }
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed.
    }

    /**
     * Record an attempt in the login_attempts table.
     */
    public static function recordAttempt(string $identifier, bool $success): void
    {
        $request = service('request');

        db_connect()->table('login_attempts')->insert([
            'ip_address'   => $request->getIPAddress(),
            'identifier'   => strtolower(trim($identifier)),
            'success'      => $success ? 1 : 0,
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Clear failed attempts for an identifier after successful login.
     */
    public static function clearFailedAttempts(string $identifier): void
    {
        db_connect()->table('login_attempts')
            ->where('identifier', strtolower(trim($identifier)))
            ->where('success', 0)
            ->delete();
    }

    protected function isLoginEndpoint(string $path): bool
    {
        // Match: auth/login, ssau_v2/auth/login (with base path)
        return (bool) preg_match('#(?:^|/)auth/login$#', $path);
    }

    protected function tooManyRequestsResponse(string $message, RequestInterface $request): ResponseInterface
    {
        $response = service('response');

        // AJAX request — return JSON
        if ($request->isAJAX()) {
            return $response
                ->setStatusCode(429)
                ->setJSON(['error' => $message]);
        }

        // Regular request — redirect back with error
        return redirect()
            ->back()
            ->withInput()
            ->with('error', $message);
    }
}

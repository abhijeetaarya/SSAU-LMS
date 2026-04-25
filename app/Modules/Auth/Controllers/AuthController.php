<?php

namespace Modules\Auth\Controllers;

use App\Controllers\BaseController;
use App\Filters\RateLimitFilter;
use App\Services\AuthAuditLogger;
use App\Services\PasswordHistoryService;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\I18n\Time;

class AuthController extends BaseController
{
    /* ============================================================
       Login page
    ============================================================ */
    public function login()
    {
        if (auth()->loggedIn()) {
            return redirect()->to($this->intendedUrl());
        }

        // Capture redirect from query string (?redirect=/leads)
        $ref = $this->request->getGet('redirect');
        if ($ref && $this->isSafeRedirect($ref)) {
            session()->setTempdata('intended_url', (string) $ref, 300);
        }

        return view('\Modules\Auth\Views\auth-login-cover', $this->data);
    }

    /* ============================================================
       Attempt login
    ============================================================ */
    public function attemptLogin()
    {
        if (auth()->loggedIn()) {
            return redirect()->to($this->intendedUrl());
        }

        $data = $this->request->getPost(['username', 'password', 'remember']);

        $rules = [
            'username' => 'required',
            'password' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $credentials = [
            'username' => trim((string) ($data['username'] ?? '')),
            'password' => (string) ($data['password'] ?? ''),
        ];

        $remember = !empty($data['remember']);

        // Capture intended URL BEFORE auth attempt (session regenerate may clear tempdata)
        $redirectUrl = $this->intendedUrl();

        $username = $credentials['username'];

        $result = auth()->remember($remember)->attempt($credentials);

        if (!$result->isOK()) {
            // Record failed attempt for rate limiting
            RateLimitFilter::recordAttempt($username, false);
            AuthAuditLogger::log(AuthAuditLogger::LOGIN_FAILED, null, $username, [
                'reason' => $result->reason(),
            ]);

            // Restore intended URL since login failed
            if ($redirectUrl !== site_url('dashboard')) {
                session()->setTempdata('intended_url', $redirectUrl, 300);
            }
            return redirect()->to(route_to('auth/login'))
                ->withInput()
                ->with('error', $result->reason());
        }

        // Record successful login and clear past failures
        RateLimitFilter::recordAttempt($username, true);
        RateLimitFilter::clearFailedAttempts($username);
        AuthAuditLogger::log(AuthAuditLogger::LOGIN_SUCCESS, (int) auth()->id(), $username);

        // Prevent session fixation
        session()->regenerate();

        return redirect()->to($redirectUrl)
            ->with('message', 'Welcome back!');
    }

    /* ============================================================
       Logout
    ============================================================ */
    public function logout()
    {
        if (auth()->loggedIn()) {
            AuthAuditLogger::log(AuthAuditLogger::LOGOUT, (int) auth()->id(), auth()->user()->username ?? '');
            auth()->logout();
        }

        session()->destroy();

        return redirect()->to(route_to('auth/login'))
            ->with('message', 'You have been logged out.');
    }

    /* ============================================================
       Forgot Password — show form
    ============================================================ */
    public function forgotPassword()
    {
        if (auth()->loggedIn()) {
            return redirect()->to('/');
        }

        return view('\Modules\Auth\Views\auth-forgot-password', $this->data ?? []);
    }

    /* ============================================================
       Forgot Password — process
    ============================================================ */
    public function attemptForgotPassword()
    {
        if (auth()->loggedIn()) {
            return redirect()->to('/');
        }

        $rules = ['email' => 'required|valid_email'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        // Find the identity (email_password type)
        $identity = model(UserIdentityModel::class)
            ->where('type', 'email_password')
            ->where('secret', $email)
            ->first();

        // Always show success to prevent email enumeration
        $successMsg = 'If that email is registered, you will receive a password reset link shortly.';

        if (!$identity) {
            // Record the attempt even for unknown emails (rate limiting still applies)
            RateLimitFilter::recordAttempt($email, false);
            return redirect()->to(site_url('auth/login'))
                ->with('message', $successMsg);
        }

        $userId = (int) $identity->user_id;

        // Log the password reset request
        AuthAuditLogger::log(AuthAuditLogger::PASSWORD_RESET_REQUEST, $userId, $email);
        RateLimitFilter::recordAttempt($email, true);

        // Generate a secure token
        $rawToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+60 minutes'));

        $db = db_connect();

        // Remove any existing tokens for this user
        $db->table('auth_password_resets')
            ->where('user_id', $userId)
            ->delete();

        // Store hashed token
        $db->table('auth_password_resets')->insert([
            'user_id'    => $userId,
            'token'      => $hashedToken,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Build reset link with raw token
        $resetLink = site_url('auth/reset-password?token=' . $rawToken . '&email=' . urlencode($email));

        // Send email
        try {
            $mailer = new \App\Services\PhpMailerService();
            $mailer->send([
                'to'      => [['email' => $email]],
                'subject' => 'Password Reset Request',
                'html'    => $this->buildResetEmailBody($resetLink),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Forgot password email failed: ' . $e->getMessage());
        }

        return redirect()->to(site_url('auth/login'))
            ->with('message', $successMsg);
    }

    /* ============================================================
       Reset Password — show form
    ============================================================ */
    public function resetPassword()
    {
        if (auth()->loggedIn()) {
            return redirect()->to('/');
        }

        $rawToken = (string) $this->request->getGet('token');
        $email    = (string) $this->request->getGet('email');

        if (!$rawToken || !$email) {
            return redirect()->to(site_url('auth/login'))
                ->with('error', 'Invalid password reset link.');
        }

        // Validate token
        $row = $this->findValidResetToken($rawToken, $email);
        if (!$row) {
            return redirect()->to(site_url('auth/login'))
                ->with('error', 'This password reset link has expired or is invalid.');
        }

        $this->data['token'] = $rawToken;
        $this->data['email'] = $email;

        return view('\Modules\Auth\Views\auth-reset-password', $this->data ?? []);
    }

    /* ============================================================
       Reset Password — process
    ============================================================ */
    public function attemptResetPassword()
    {
        if (auth()->loggedIn()) {
            return redirect()->to('/');
        }

        $rules = [
            'token'            => 'required',
            'email'            => 'required|valid_email',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'password' => [
                'min_length' => 'Password must be at least 8 characters.',
            ],
            'password_confirm' => [
                'matches' => 'Passwords do not match.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $rawToken = (string) $this->request->getPost('token');
        $email    = strtolower(trim((string) $this->request->getPost('email')));

        $row = $this->findValidResetToken($rawToken, $email);
        if (!$row) {
            return redirect()->to(site_url('auth/login'))
                ->with('error', 'This password reset link has expired or is invalid.');
        }

        $userId = (int) $row['user_id'];

        // Load user and set new password
        $userModel = auth()->getProvider();
        $user = $userModel->findById($userId);
        if (!$user) {
            return redirect()->to(site_url('auth/login'))
                ->with('error', 'User account not found.');
        }

        $newPassword = (string) $this->request->getPost('password');

        // Check password history
        $history = new PasswordHistoryService();
        if ($history->wasRecentlyUsed($userId, $newPassword)) {
            return redirect()->back()
                ->with('error', 'You cannot reuse a recent password. Please choose a different one.');
        }

        // Record old hash before changing
        $oldIdentity = model(UserIdentityModel::class)
            ->where('user_id', $userId)
            ->where('type', 'email_password')
            ->first();
        if ($oldIdentity && !empty($oldIdentity->secret2)) {
            $history->record($userId, $oldIdentity->secret2);
        }

        $user->setPassword($newPassword);
        $userModel->save($user);

        // Clean up used token
        db_connect()->table('auth_password_resets')
            ->where('user_id', $userId)
            ->delete();

        // Log password reset completion
        AuthAuditLogger::log(AuthAuditLogger::PASSWORD_RESET_DONE, $userId, $email);

        // Destroy all active sessions for this user (password was compromised)
        $sessionMgr = new \App\Services\SessionManagerService();
        $sessionMgr->destroyAllUserSessions($userId);

        return redirect()->to(site_url('auth/login'))
            ->with('message', 'Your password has been reset successfully. All active sessions have been logged out. Please log in.');
    }

    /* ============================================================
       Change Password (forced or voluntary)
    ============================================================ */
    public function changePassword()
    {
        if (!auth()->loggedIn()) {
            return redirect()->to(site_url('auth/login'));
        }

        $this->data['forced'] = !empty(auth()->user()->force_password_reset);

        return view('\Modules\Auth\Views\auth-change-password', $this->data ?? []);
    }

    public function attemptChangePassword()
    {
        if (!auth()->loggedIn()) {
            return redirect()->to(site_url('auth/login'));
        }

        $rules = [
            'current_password' => 'required',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'password' => [
                'min_length' => 'Password must be at least 8 characters.',
            ],
            'password_confirm' => [
                'matches' => 'Passwords do not match.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $user = auth()->user();

        // Get current password hash from identity table
        $identity = model(UserIdentityModel::class)
            ->where('user_id', $user->id)
            ->where('type', 'email_password')
            ->first();

        if (!$identity) {
            return redirect()->back()->with('error', 'Unable to verify your account. Please contact support.');
        }

        $currentHash = $identity->secret2;

        // Verify current password
        $currentPassword = (string) $this->request->getPost('current_password');
        if (!password_verify($currentPassword, $currentHash)) {
            return redirect()->back()->with('error', 'Current password is incorrect.');
        }

        // Prevent reusing the same password or any recent password
        $newPassword = (string) $this->request->getPost('password');
        if (password_verify($newPassword, $currentHash)) {
            return redirect()->back()->with('error', 'New password must be different from your current password.');
        }

        $history = new PasswordHistoryService();
        if ($history->wasRecentlyUsed((int) $user->id, $newPassword)) {
            return redirect()->back()->with('error', 'You cannot reuse a recent password. Please choose a different one.');
        }

        // Record old hash before changing
        $history->record((int) $user->id, $currentHash);

        $userModel = auth()->getProvider();
        $user->setPassword($newPassword);
        $user->force_password_reset = 0;
        $userModel->save($user);

        AuthAuditLogger::log(AuthAuditLogger::PASSWORD_RESET_DONE, (int) $user->id, $user->username ?? '');

        // Destroy all other sessions for this user (security: invalidate compromised sessions)
        $sessionMgr = new \App\Services\SessionManagerService();
        $sessionMgr->destroyOtherSessions((int) $user->id, session_id());

        return redirect()->to(site_url('dashboard'))
            ->with('message', 'Password changed successfully. All other sessions have been logged out.');
    }

    /* ============================================================
       Active Sessions (AJAX)
    ============================================================ */

    /**
     * GET /auth/sessions — list current user's active sessions.
     */
    public function sessions()
    {
        if (!auth()->loggedIn()) {
            return $this->jsonResponse(['error' => 'Unauthorized'], 401);
        }

        $mgr      = new \App\Services\SessionManagerService();
        $sessions = $mgr->getUserSessions((int) auth()->id(), session_id());

        return $this->jsonResponse(['sessions' => $sessions]);
    }

    /**
     * POST /auth/sessions/destroy — destroy a specific session.
     */
    public function destroySession()
    {
        if (!auth()->loggedIn()) {
            return $this->jsonResponse(['error' => 'Unauthorized'], 401);
        }

        $sessionId = (string) $this->request->getPost('session_id');
        if ($sessionId === '') {
            return $this->jsonResponse(['error' => 'Session ID is required.'], 400);
        }

        // Don't allow destroying current session via this endpoint
        if ($sessionId === session_id()) {
            return $this->jsonResponse(['error' => 'Use the logout page to end your current session.'], 400);
        }

        $mgr = new \App\Services\SessionManagerService();
        $mgr->destroySession($sessionId);

        AuthAuditLogger::log(AuthAuditLogger::LOGOUT, (int) auth()->id(), auth()->user()->username ?? '', [
            'type'       => 'remote_session_destroy',
            'session_id' => substr($sessionId, 0, 8) . '...',
        ]);

        return $this->jsonResponse(['message' => 'Session terminated.']);
    }

    /**
     * POST /auth/sessions/destroy-others — destroy all sessions except the current one.
     */
    public function destroyOtherSessions()
    {
        if (!auth()->loggedIn()) {
            return $this->jsonResponse(['error' => 'Unauthorized'], 401);
        }

        $mgr   = new \App\Services\SessionManagerService();
        $count = $mgr->destroyOtherSessions((int) auth()->id(), session_id());

        AuthAuditLogger::log(AuthAuditLogger::LOGOUT, (int) auth()->id(), auth()->user()->username ?? '', [
            'type'              => 'destroy_other_sessions',
            'sessions_destroyed' => $count,
        ]);

        return $this->jsonResponse(['message' => "{$count} other session(s) terminated."]);
    }

    /* ============================================================
       Helpers
    ============================================================ */

    /**
     * Get the URL the user intended to visit before being redirected to login.
     *
     * Priority:
     * 1. Our own ?redirect= param stored as 'intended_url'
     * 2. Shield's 'beforeLoginUrl' set by SessionAuth filter
     * 3. Fallback to /dashboard
     */
    private function intendedUrl(): string
    {
        $blocked = fn($u) => !$u || $u === '/' || str_contains($u, 'auth/') || str_contains($u, 'login') || str_contains($u, 'logout');

        // 1. Our explicit redirect param
        $intended = session()->getTempdata('intended_url');
        if (!$blocked($intended)) {
            session()->removeTempdata('intended_url');
            return site_url(ltrim($intended, '/'));
        }

        // 2. Shield's beforeLoginUrl (full URL saved by SessionAuth filter)
        $shieldUrl = session()->getTempdata('beforeLoginUrl');
        if (!$blocked($shieldUrl)) {
            session()->removeTempdata('beforeLoginUrl');
            // Shield saves full URL - use it directly
            return $shieldUrl;
        }

        // 3. Fallback
        return site_url('dashboard');
    }

    /**
     * Check if a redirect URL is safe (internal, relative path only).
     * Prevents open redirect attacks via ?redirect= param.
     */
    private function isSafeRedirect(?string $url): bool
    {
        if ($url === null || $url === '' || $url === '/') {
            return false;
        }

        // Block absolute URLs, protocol-relative URLs, and data/javascript URIs
        if (preg_match('#^(https?://|//|data:|javascript:)#i', $url)) {
            return false;
        }

        // Must start with / (relative path)
        if ($url[0] !== '/') {
            return false;
        }

        // Block auth-related paths
        $blocked = ['auth/', 'login', 'logout'];
        foreach ($blocked as $path) {
            if (str_contains($url, $path)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validate a password reset token.
     */
    private function findValidResetToken(string $rawToken, string $email): ?array
    {
        $hashedToken = hash('sha256', $rawToken);

        $identity = model(UserIdentityModel::class)
            ->where('type', 'email_password')
            ->where('secret', strtolower($email))
            ->first();

        if (!$identity) return null;

        $row = db_connect()->table('auth_password_resets')
            ->where('user_id', (int) $identity->user_id)
            ->where('token', $hashedToken)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Build the HTML body for the password reset email.
     */
    private function buildResetEmailBody(string $resetLink): string
    {
        $appName = esc($this->data['appConfig']->company_name ?? 'LMS');

        return <<<HTML
        <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;">
            <h2 style="color:#1e293b;margin-bottom:8px;">Password Reset</h2>
            <p style="color:#475569;font-size:14px;line-height:1.6;">
                You requested a password reset for your <strong>{$appName}</strong> account.
                Click the button below to set a new password. This link expires in <strong>60 minutes</strong>.
            </p>
            <p style="text-align:center;margin:28px 0;">
                <a href="{$resetLink}" style="display:inline-block;padding:12px 32px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">
                    Reset Password
                </a>
            </p>
            <p style="color:#94a3b8;font-size:12px;line-height:1.5;">
                If you didn't request this, you can safely ignore this email. Your password will remain unchanged.
            </p>
            <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">
            <p style="color:#cbd5e1;font-size:11px;">This is an automated message from {$appName}.</p>
        </div>
        HTML;
    }
}

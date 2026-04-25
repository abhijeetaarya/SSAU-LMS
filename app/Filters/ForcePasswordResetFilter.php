<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Redirects users with force_password_reset=1 to the change-password page.
 * Allows only the change-password and logout routes while the flag is set.
 */
class ForcePasswordResetFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!auth()->loggedIn()) {
            return;
        }

        $user = auth()->user();

        if (empty($user->force_password_reset)) {
            return;
        }

        $path = trim($request->getUri()->getPath(), '/');

        // Allow change-password page and logout
        $allowed = [
            'auth/change-password',
            'auth/logout',
            'logout',
        ];

        foreach ($allowed as $route) {
            if (str_contains($path, $route)) {
                return;
            }
        }

        return redirect()->to(site_url('auth/change-password'))
            ->with('warning', 'You must change your password before continuing.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed.
    }
}

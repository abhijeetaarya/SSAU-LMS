<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAclFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
	{
		$user = auth()->user();

		if (! $user) {
			return redirect()->to(site_url('login'));
		}

		$arguments = $arguments ?? [];

		// If nothing passed -> default superadmin & manager
		if (empty($arguments)) {
			if (! $user->inGroup('superadmin', 'manager')) {
				session()->setFlashdata('no_access_message', 'Access denied.');
				return redirect()->route('no-access');
			}
			return null;
		}

		// Handle both:
		// 1) ['perm','master.appsetting.view']
		// 2) ['perm:master.appsetting.view']
		$mode = $arguments[0] ?? null;

		// Case: 'perm:xxx' packed in one argument
		if (is_string($mode) && str_starts_with($mode, 'perm:')) {
			$perm = trim(substr($mode, 5));
			if ($perm !== '' && ! $user->can($perm)) {
				session()->setFlashdata('no_access_message', 'You do not have permission.');
				return redirect()->route('no-access');
			}
			return null;
		}

		// Case: ['perm', 'xxx']
		if ($mode === 'perm') {
			$perm = $arguments[1] ?? '';
			$perm = is_string($perm) ? trim($perm) : '';

			if ($perm === '' || ! $user->can($perm)) {
				session()->setFlashdata('no_access_message', 'You do not have permission.');
				return redirect()->route('no-access');
			}
			return null;
		}

		// Case: 'denyperm:xxx'
		if (is_string($mode) && str_starts_with($mode, 'denyperm:')) {
			$perm = trim(substr($mode, 9));
			if ($perm !== '' && $user->can($perm)) {
				session()->setFlashdata('no_access_message', 'You do not have permission.');
				return redirect()->route('no-access');
			}
			return null;
		}

		// Case: ['denyperm', 'xxx']
		if ($mode === 'denyperm') {
			$perm = $arguments[1] ?? '';
			$perm = is_string($perm) ? trim($perm) : '';

			if ($perm !== '' && $user->can($perm)) {
				session()->setFlashdata('no_access_message', 'You do not have permission.');
				return redirect()->route('no-access');
			}
			return null;
		}

		// Case: ['groups','admin','superadmin']
		if ($mode === 'groups') {
			$groups = array_slice($arguments, 1);
			$groups = array_values(array_filter(array_map('trim', $groups)));

			if (!empty($groups) && ! $user->inGroup(...$groups)) {
				session()->setFlashdata('no_access_message', 'Access denied.');
				return redirect()->route('no-access');
			}
			return null;
		}

		return null;
	}

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}

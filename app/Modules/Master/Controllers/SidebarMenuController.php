<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Auth\Models\UserGroupModel;
use App\Services\AclService;
use Config\SidebarMenu;

class SidebarMenuController extends BaseController
{
    protected AclService $acl;
    protected UserGroupModel $groupModel;

    private const SORT_KEY = 'SidebarMenu.sortOrder';

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->acl        = new AclService();
        $this->groupModel = new UserGroupModel();
    }

    public function index()
    {
        $cfg   = config(SidebarMenu::class);
        $roles = $this->groupModel->where('status', 1)->orderBy('display_name', 'ASC')->findAll();

        // Ensure all sidebar permissions exist in ACL
        $menuPerms = $this->collectSidebarPermissions($cfg->items);
        $this->ensurePermissionsExist($menuPerms);

        return view('\Modules\Master\Views\sidebar_menu\index', array_merge($this->data, [
            'title' => 'Sidebar Menu Access',
            'roles' => $roles,
        ]));
    }

    /**
     * AJAX: Load sidebar permissions for a specific role.
     */
    public function loadRole(int $roleId)
    {
        $role = $this->groupModel->find($roleId);
        if (! $role) {
            return $this->response->setJSON(['status' => false, 'message' => 'Role not found']);
        }

        $cfg       = config(SidebarMenu::class);
        $menuPerms = $this->collectSidebarPermissions($cfg->items);
        $matrix    = $this->acl->matrix();
        $rolePerms = $matrix[$role['name']] ?? [];

        $items = [];
        foreach ($menuPerms as $mp) {
            $hasPerm = in_array($mp['perm'], $rolePerms, true);

            if (! $hasPerm) {
                foreach ($rolePerms as $rp) {
                    if (str_ends_with($rp, '.*') && str_starts_with($mp['perm'], rtrim($rp, '.*'))) {
                        $hasPerm = true;
                        break;
                    }
                }
            }

            $mp['checked'] = $hasPerm;
            $items[] = $mp;
        }

        return $this->response->setJSON([
            'status' => true,
            'role'   => $role,
            'items'  => $items,
        ]);
    }

    /**
     * AJAX: Save sidebar permissions for a specific role.
     */
    public function saveRole(int $roleId)
    {
        $role = $this->groupModel->find($roleId);
        if (! $role) {
            return $this->response->setStatusCode(422)->setJSON(['status' => false, 'message' => 'Role not found']);
        }

        $cfg         = config(SidebarMenu::class);
        $allPerms    = $this->collectSidebarPermissions($cfg->items);
        $managedKeys = array_column($allPerms, 'perm');

        $matrix       = $this->acl->matrix();
        $group        = $role['name'];
        $currentPerms = $matrix[$group] ?? [];

        $currentPerms = array_values(array_filter($currentPerms, function ($p) use ($managedKeys) {
            if (in_array($p, $managedKeys, true)) {
                return false;
            }

            // Sidebar access is managed from this screen with explicit item perms.
            // Remove the broad wildcard so unchecked items like Pylon can truly stay hidden.
            if ($p === 'sidebar.*') {
                return false;
            }

            return true;
        }));

        $checked = (array) $this->request->getPost('perms');
        foreach ($checked as $perm) {
            if (in_array($perm, $managedKeys, true)) {
                $currentPerms[] = $perm;
            }
        }

        $matrix[$group] = array_values(array_unique($currentPerms));
        $this->acl->saveMatrix($matrix);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Sidebar access for "' . $role['display_name'] . '" updated. Affected users need to re-login to see the changes.',
        ]);
    }

    /**
     * AJAX: Load sorted menu items for a specific role.
     */
    public function loadSort(int $roleId)
    {
        $role = $this->groupModel->find($roleId);
        if (! $role) {
            return $this->response->setJSON(['status' => false, 'message' => 'Role not found']);
        }

        $cfg         = config(SidebarMenu::class);
        $sortedItems = $this->getSortedItems($cfg->items, $role['name']);

        $items = [];
        foreach ($sortedItems as $item) {
            $key = $item['perm'] ?? $item['label'];
            $items[] = [
                'key'           => $key,
                'label'         => $item['label'],
                'icon'          => $item['icon'] ?? '',
                'childrenCount' => count($item['children'] ?? []),
            ];
        }

        return $this->response->setJSON([
            'status' => true,
            'items'  => $items,
        ]);
    }

    /**
     * AJAX: Save menu sort order for a specific role.
     * Accepts ordered array of perm keys (top-level items only).
     */
    public function saveSort(int $roleId)
    {
        $role = $this->groupModel->find($roleId);
        if (! $role) {
            return $this->response->setStatusCode(422)->setJSON(['status' => false, 'message' => 'Role not found']);
        }

        $order = (array) $this->request->getPost('order');

        // Sanitize — only keep strings
        $order = array_values(array_filter($order, 'is_string'));

        $sortKey = self::SORT_KEY . '.' . $role['name'];
        setting()->set($sortKey, $order);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Menu order saved for "' . $role['display_name'] . '". Affected users need to re-login to see the updated order.',
        ]);
    }

    /**
     * Get sidebar items sorted by the stored sort order for a group.
     * Falls back to global sort order, then config default.
     */
    protected function getSortedItems(array $items, ?string $groupName = null): array
    {
        $order = null;

        // Try group-specific order first
        if ($groupName) {
            $order = setting(self::SORT_KEY . '.' . $groupName);
        }

        // Fall back to global order
        if (! is_array($order) || empty($order)) {
            $order = setting(self::SORT_KEY);
        }

        if (! is_array($order) || empty($order)) {
            return $items;
        }

        // Build a lookup: perm => item
        $lookup = [];
        foreach ($items as $item) {
            $key = $item['perm'] ?? $item['label'];
            $lookup[$key] = $item;
        }

        $sorted = [];

        // First: items in the saved order
        foreach ($order as $key) {
            if (isset($lookup[$key])) {
                $sorted[] = $lookup[$key];
                unset($lookup[$key]);
            }
        }

        // Then: any new items not yet in the saved order (appended at end)
        foreach ($lookup as $item) {
            $sorted[] = $item;
        }

        return $sorted;
    }

    /**
     * Collect all permission codes from sidebar config (parent + children).
     */
    protected function collectSidebarPermissions(array $items): array
    {
        $perms = [];

        foreach ($items as $item) {
            $perm = $item['perm'] ?? null;
            if ($perm) {
                $perms[] = [
                    'label'  => $item['label'],
                    'perm'   => $perm,
                    'icon'   => $item['icon'] ?? '',
                    'parent' => null,
                ];
            }

            foreach ($item['children'] ?? [] as $child) {
                $childPerm = $child['perm'] ?? null;
                if ($childPerm && $childPerm !== $perm) {
                    $perms[] = [
                        'label'  => $child['label'],
                        'perm'   => $childPerm,
                        'icon'   => '',
                        'parent' => $item['label'],
                    ];
                }
            }
        }

        return $perms;
    }

    /**
     * Auto-create sidebar permissions in ACL if they don't exist yet.
     */
    protected function ensurePermissionsExist(array $menuPerms): void
    {
        $existing = $this->acl->permissions();

        foreach ($menuPerms as $mp) {
            if (! isset($existing[$mp['perm']])) {
                $parentLabel = $mp['parent'] ? " ({$mp['parent']})" : '';
                $this->acl->upsertPermission($mp['perm'], 'Sidebar: ' . $mp['label'] . $parentLabel);
            }
        }
    }
}

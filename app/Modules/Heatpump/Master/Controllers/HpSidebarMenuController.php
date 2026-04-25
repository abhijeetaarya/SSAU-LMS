<?php

namespace Modules\Heatpump\Master\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Auth\Models\UserGroupModel;
use App\Services\AclService;
use Config\HpSidebarMenu;

class HpSidebarMenuController extends HpBaseController
{
    protected AclService $acl;
    protected UserGroupModel $groupModel;

    private const SORT_KEY = 'HpSidebarMenu.sortOrder';

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->acl        = new AclService();
        $this->groupModel = new UserGroupModel();
    }

    public function index()
    {
        $cfg   = config(HpSidebarMenu::class);
        $roles = $this->groupModel->where('status', 1)->orderBy('display_name', 'ASC')->findAll();

        $menuPerms = $this->collectSidebarPermissions($cfg->items);
        $this->ensurePermissionsExist($menuPerms);

        $sortedItems = $this->getSortedItems($cfg->items);

        return view('Modules\Heatpump\Master\Views\sidebar_menu', array_merge($this->data, [
            'title'       => 'HP Sidebar Menu Access',
            'roles'       => $roles,
            'sortedItems' => $sortedItems,
        ]));
    }

    public function loadRole(int $roleId)
    {
        $role = $this->groupModel->find($roleId);
        if (! $role) {
            return $this->response->setJSON(['status' => false, 'message' => 'Role not found']);
        }

        $cfg       = config(HpSidebarMenu::class);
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

    public function saveRole(int $roleId)
    {
        $role = $this->groupModel->find($roleId);
        if (! $role) {
            return $this->response->setStatusCode(422)->setJSON(['status' => false, 'message' => 'Role not found']);
        }

        $cfg         = config(HpSidebarMenu::class);
        $allPerms    = $this->collectSidebarPermissions($cfg->items);
        $managedKeys = array_column($allPerms, 'perm');

        $matrix       = $this->acl->matrix();
        $group        = $role['name'];
        $currentPerms = $matrix[$group] ?? [];

        // Remove all HP sidebar perms, then re-add checked ones
        $currentPerms = array_values(array_filter($currentPerms, function ($p) use ($managedKeys) {
            return ! in_array($p, $managedKeys, true);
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
            'message' => 'HP sidebar access for "' . $role['display_name'] . '" updated. Affected users need to re-login to see the changes.',
        ]);
    }

    public function saveSort()
    {
        $order = (array) $this->request->getPost('order');
        $order = array_values(array_filter($order, 'is_string'));

        setting()->set(self::SORT_KEY, $order);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'HP menu order saved. Users need to re-login to see the updated order.',
        ]);
    }

    protected function getSortedItems(array $items): array
    {
        $order = setting(self::SORT_KEY);

        if (! is_array($order) || empty($order)) {
            return $items;
        }

        $lookup = [];
        foreach ($items as $item) {
            $key = $item['perm'] ?? $item['label'];
            $lookup[$key] = $item;
        }

        $sorted = [];
        foreach ($order as $key) {
            if (isset($lookup[$key])) {
                $sorted[] = $lookup[$key];
                unset($lookup[$key]);
            }
        }
        foreach ($lookup as $item) {
            $sorted[] = $item;
        }

        return $sorted;
    }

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

    protected function ensurePermissionsExist(array $menuPerms): void
    {
        $existing = $this->acl->permissions();

        foreach ($menuPerms as $mp) {
            if (! isset($existing[$mp['perm']])) {
                $parentLabel = $mp['parent'] ? " ({$mp['parent']})" : '';
                $this->acl->upsertPermission($mp['perm'], 'HP Sidebar: ' . $mp['label'] . $parentLabel);
            }
        }
    }
}

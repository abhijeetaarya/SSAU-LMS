<?php

namespace Modules\Heatpump\Master\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Auth\Models\UserGroupModel;
use App\Services\AclService;

class HpLeadActionController extends HpBaseController
{
    protected AclService $acl;
    protected UserGroupModel $groupModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->acl        = new AclService();
        $this->groupModel = new UserGroupModel();
    }

    // ─── Main page ───────────────────────────────────────────────

    public function index()
    {
        $actions = $this->hpDb->table('lead_action_master')
            ->orderBy('type', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $roles = $this->groupModel->findAll();

        $allPerms = $this->acl->permissions();
        $hpPerms  = [];
        foreach ($allPerms as $key => $desc) {
            if (str_starts_with($key, 'heatpump.')) {
                $hpPerms[$key] = is_string($desc) ? $desc : $key;
            }
        }

        $listKeys = [
            'all_leads'   => 'All Leads',
            'sales_leads' => 'Sales Leads',
        ];

        return view('Modules\Heatpump\Master\Views\lead_actions', array_merge($this->data, [
            'title'       => 'HP Lead Actions',
            'actions'     => $actions,
            'roles'       => $roles,
            'permissions' => $hpPerms,
            'listKeys'    => $listKeys,
        ]));
    }

    // ─── Create / Update action master ───────────────────────────

    public function saveAction()
    {
        if ($ajax = $this->isAjaxCall()) {
            return $ajax;
        }

        $id         = (int) $this->request->getPost('id');
        $label      = trim((string) $this->request->getPost('label'));
        $type       = trim((string) $this->request->getPost('type'));
        $iconClass  = trim((string) $this->request->getPost('icon_class'));
        $permission = trim((string) $this->request->getPost('permission'));

        // ── Validation ──
        $errors = [];

        if ($label === '' || mb_strlen($label) < 3 || mb_strlen($label) > 100) {
            $errors['label'] = 'Label is required and must be between 3 and 100 characters.';
        }

        if (! in_array($type, ['toolbar', 'row'], true)) {
            $errors['type'] = 'Type must be either "toolbar" or "row".';
        }

        if (! empty($errors)) {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $errors,
            ], 422);
        }

        $table = $this->hpDb->table('lead_action_master');

        if ($id > 0) {
            // ── Update ──
            $existing = $this->hpDb->table('lead_action_master')->where('id', $id)->get()->getRowArray();

            if (! $existing) {
                return $this->jsonResponse([
                    'status'  => false,
                    'message' => 'Action not found.',
                    'errors'  => [],
                ], 404);
            }

            $table->where('id', $id)->update([
                'label'      => $label,
                'type'       => $type,
                'icon_class' => $iconClass,
                'permission' => $permission,
            ]);

            return $this->jsonResponse([
                'status'  => true,
                'message' => 'Action updated successfully.',
                'errors'  => [],
            ]);
        }

        // ── Create ──
        $actionKey = $this->generateActionKey($label);

        $maxSort = $this->hpDb->table('lead_action_master')
            ->selectMax('sort_order', 'max_sort')
            ->get()
            ->getRowArray();

        $sortOrder = ((int) ($maxSort['max_sort'] ?? 0)) + 1;

        $table->insert([
            'action_key' => $actionKey,
            'label'      => $label,
            'type'       => $type,
            'icon_class' => $iconClass,
            'permission' => $permission,
            'sort_order' => $sortOrder,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Action created successfully.',
            'errors'  => [],
        ]);
    }

    // ─── Delete action + role mappings ───────────────────────────

    public function deleteAction()
    {
        if ($ajax = $this->isAjaxCall()) {
            return $ajax;
        }

        $id = (int) $this->request->getPost('id');

        $action = $this->hpDb->table('lead_action_master')->where('id', $id)->get()->getRowArray();

        if (! $action) {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'Action not found.',
            ], 404);
        }

        // Remove role mappings first
        $this->hpDb->table('role_lead_actions')
            ->where('action_key', $action['action_key'])
            ->delete();

        // Remove action master row
        $this->hpDb->table('lead_action_master')
            ->where('id', $id)
            ->delete();

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Action deleted successfully.',
        ]);
    }

    // ─── Bulk sort update ────────────────────────────────────────

    public function saveSort()
    {
        if ($ajax = $this->isAjaxCall()) {
            return $ajax;
        }

        $ids = (array) $this->request->getPost('ids');

        foreach ($ids as $index => $id) {
            $this->hpDb->table('lead_action_master')
                ->where('id', (int) $id)
                ->update(['sort_order' => $index + 1]);
        }

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Sort order updated.',
        ]);
    }

    // ─── Load role + list config ─────────────────────────────────

    public function roleConfig()
    {
        if ($ajax = $this->isAjaxCall()) {
            return $ajax;
        }

        $roleId  = (int) $this->request->getGet('role_id');
        $listKey = trim((string) $this->request->getGet('list_key'));

        if (! $roleId || $listKey === '') {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'role_id and list_key are required.',
            ], 422);
        }

        // All master actions
        $actions = $this->hpDb->table('lead_action_master')
            ->orderBy('type', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        // Role-specific settings for this list
        $roleActions = $this->hpDb->table('role_lead_actions')
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->get()
            ->getResultArray();

        $roleMap = [];
        foreach ($roleActions as $ra) {
            $roleMap[$ra['action_key']] = $ra;
        }

        $result = [];
        foreach ($actions as $action) {
            $key = $action['action_key'];
            $ra  = $roleMap[$key] ?? null;

            $result[] = [
                'id'              => $action['id'],
                'action_key'      => $key,
                'label'           => $action['label'],
                'type'            => $action['type'],
                'icon_class'      => $action['icon_class'],
                'permission'      => $action['permission'],
                'enabled'         => $ra ? (int) $ra['enabled'] : 0,
                'show_in_toolbar' => $ra ? (int) $ra['show_in_toolbar'] : 0,
                'show_in_row'     => $ra ? (int) $ra['show_in_row'] : 0,
                'sort_order'      => $ra ? (int) $ra['sort_order'] : (int) $action['sort_order'],
            ];
        }

        return $this->jsonResponse([
            'status'  => true,
            'actions' => $result,
        ]);
    }

    // ─── Save role + list config ─────────────────────────────────

    public function saveRoleConfig()
    {
        if ($ajax = $this->isAjaxCall()) {
            return $ajax;
        }

        $roleId  = (int) $this->request->getPost('role_id');
        $listKey = trim((string) $this->request->getPost('list_key'));
        $items   = (array) $this->request->getPost('items');

        if (! $roleId || $listKey === '') {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'role_id and list_key are required.',
            ], 422);
        }

        // Remove old config for this role + list
        $this->hpDb->table('role_lead_actions')
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->delete();

        // Insert new rows
        foreach ($items as $index => $item) {
            $this->hpDb->table('role_lead_actions')->insert([
                'role_id'         => $roleId,
                'list_key'        => $listKey,
                'action_key'      => $item['action_key'] ?? '',
                'enabled'         => (int) ($item['enabled'] ?? 0),
                'show_in_toolbar' => (int) ($item['show_in_toolbar'] ?? 0),
                'show_in_row'     => (int) ($item['show_in_row'] ?? 0),
                'sort_order'      => $index + 1,
            ]);
        }

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Role action config saved.',
        ]);
    }

    // ─── Helper: generate unique snake_case action_key ───────────

    protected function generateActionKey(string $label, int $excludeId = 0): string
    {
        // Convert to snake_case
        $key = mb_strtolower(trim($label));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);
        $key = trim($key, '_');

        $base    = $key;
        $counter = 1;

        while (true) {
            $builder = $this->hpDb->table('lead_action_master')->where('action_key', $key);

            if ($excludeId > 0) {
                $builder->where('id !=', $excludeId);
            }

            if ($builder->countAllResults() === 0) {
                break;
            }

            $key = $base . '_' . $counter;
            $counter++;
        }

        return $key;
    }
}

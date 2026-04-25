<?php

namespace Modules\Master\Controllers\LeadsView;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\LeadsView\LeadColumnMasterModel;
use Modules\Master\Models\LeadsView\RoleLeadViewColumnModel;
use Modules\Master\Models\LeadsView\LeadActionMasterModel;
use Modules\Master\Models\LeadsView\RoleLeadActionModel;
use Modules\Auth\Models\UserGroupModel;
use App\Services\AclService;

class LeadConfigController extends BaseController
{
    protected LeadColumnMasterModel $columnModel;
    protected RoleLeadViewColumnModel $roleColModel;
    protected LeadActionMasterModel $actionModel;
    protected RoleLeadActionModel $roleActionModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->columnModel     = new LeadColumnMasterModel();
        $this->roleColModel    = new RoleLeadViewColumnModel();
        $this->actionModel     = new LeadActionMasterModel();
        $this->roleActionModel = new RoleLeadActionModel();
        $this->groupModel      = new UserGroupModel();
    }

    /**
     * GET /master/lead-config — Combined 2-step config page.
     */
    public function index()
    {
        $acl         = new AclService();
        $permissions = $acl->moduleBuckets($acl->permissions());

        $actions  = $this->actionModel->orderBy('type', 'ASC')->orderBy('sort_order', 'ASC')->findAll();
        $roles    = $this->groupModel->orderBy('display_name', 'ASC')->findAll();

        $listKeys = [
            'all_leads'      => 'All Leads',
            'sales_leads'    => 'Sales Leads',
            'followup_leads' => 'Follow-up Leads',
        ];

        return view('\Modules\Master\Views\LeadsView\lead_config', array_merge($this->data, [
            'title'       => 'Lead List Configuration',
            'actions'     => $actions,
            'roles'       => $roles,
            'listKeys'    => $listKeys,
            'permissions' => $permissions['leads'] ?? [],
        ]));
    }

    // ── Step 1: Columns ──

    /**
     * GET /master/lead-config/load-columns/:roleId/:listKey
     */
    public function loadColumns(int $roleId, string $listKey)
    {
        $allCols  = $this->columnModel->where('is_active', 1)->orderBy('id', 'ASC')->findAll();
        $roleCols = $this->roleColModel->getColumnsForRoleList($roleId, $listKey);

        $roleIndex = [];
        foreach ($roleCols as $rc) {
            $roleIndex[$rc['column_key']] = $rc;
        }

        $selectedCols  = [];
        $availableCols = [];

        foreach ($allCols as $c) {
            $key = $c['column_key'];
            if (isset($roleIndex[$key]) && (int) $roleIndex[$key]['visible'] === 1) {
                $c['_position'] = (int) $roleIndex[$key]['position'];
                $selectedCols[] = $c;
            } else {
                $availableCols[] = $c;
            }
        }

        usort($selectedCols, fn($a, $b) => ($a['_position'] ?? 9999) <=> ($b['_position'] ?? 9999));

        $currentSortCol = '';
        $currentSortDir = 'asc';
        foreach ($roleCols as $rc) {
            if (!empty($rc['is_default_sort'])) {
                $currentSortCol = $rc['column_key'];
                $currentSortDir = $rc['sort_direction'];
                break;
            }
        }

        return $this->response->setJSON([
            'selectedCols'   => $selectedCols,
            'availableCols'  => $availableCols,
            'currentSortCol' => $currentSortCol,
            'currentSortDir' => $currentSortDir,
        ]);
    }

    // ── Step 2: Actions ──

    /**
     * GET /master/lead-config/load-actions — AJAX role action config.
     */
    public function loadActions()
    {
        $roleId  = (int) $this->request->getGet('role_id');
        $listKey = (string) ($this->request->getGet('list_key') ?? 'all_leads');

        if ($roleId <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid role']);
        }

        $actions = $this->actionModel->orderBy('type', 'ASC')->orderBy('sort_order', 'ASC')->findAll();

        $rows = $this->roleActionModel
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->findAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['action_key']] = $r;
        }

        $result = [];
        foreach ($actions as $a) {
            $key = $a['action_key'];
            $cfg = $map[$key] ?? null;
            $result[] = [
                'action_key'      => $key,
                'label'           => $a['label'],
                'type'            => $a['type'],
                'icon_class'      => $a['icon_class'],
                'permission'      => $a['permission'],
                'enabled'         => (int)($cfg['enabled']         ?? 0),
                'show_in_toolbar' => (int)($cfg['show_in_toolbar'] ?? ($a['type'] === 'toolbar' ? 1 : 0)),
                'show_in_row'     => (int)($cfg['show_in_row']     ?? ($a['type'] === 'row'     ? 1 : 0)),
                'sort_order'      => (int)($cfg['sort_order']      ?? (int)$a['sort_order']),
            ];
        }

        return $this->response->setJSON(['status' => true, 'actions' => $result]);
    }

    // ── Unified Save ──

    /**
     * POST /master/lead-config/save — Save both columns + actions in one request.
     */
    public function save()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $roleId  = (int) $this->request->getPost('role_id');
        $listKey = (string) $this->request->getPost('list_key');

        if (!$roleId || !$listKey) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Missing role or list key.']);
        }

        // ── Save columns (Step 1) ──
        $cols    = $this->request->getPost('cols') ?? [];
        $sortCol = (string) $this->request->getPost('sort_col');
        $sortDir = (string) $this->request->getPost('sort_dir') ?: 'asc';

        $this->roleColModel->where('role_id', $roleId)->where('list_key', $listKey)->delete();

        foreach ($cols as $columnKey => $c) {
            $position = isset($c['position']) ? (int) $c['position'] : 9999;
            $this->roleColModel->insert([
                'role_id'         => $roleId,
                'list_key'        => $listKey,
                'column_key'      => $columnKey,
                'position'        => $position,
                'visible'         => 1,
                'is_default_sort' => ($sortCol === $columnKey) ? 1 : 0,
                'sort_direction'  => $sortDir,
            ]);
        }

        // ── Save actions (Step 2) ──
        $actionKeys     = (array) $this->request->getPost('action_key');
        $enabled        = (array) $this->request->getPost('enabled');
        $showToolbarArr = (array) $this->request->getPost('show_in_toolbar');
        $showRowArr     = (array) $this->request->getPost('show_in_row');
        $sortOrders     = (array) $this->request->getPost('sort_order');

        $this->roleActionModel->where('role_id', $roleId)->where('list_key', $listKey)->delete();

        foreach ($actionKeys as $k) {
            $k = trim((string) $k);
            if ($k === '') continue;

            $this->roleActionModel->insert([
                'role_id'         => $roleId,
                'list_key'        => $listKey,
                'action_key'      => $k,
                'enabled'         => isset($enabled[$k]) ? 1 : 0,
                'show_in_toolbar' => isset($showToolbarArr[$k]) ? 1 : 0,
                'show_in_row'     => isset($showRowArr[$k]) ? 1 : 0,
                'sort_order'      => isset($sortOrders[$k]) ? (int)$sortOrders[$k] : 0,
            ]);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Configuration saved successfully.']);
    }

    // ── Action Master CRUD (superadmin panel) ──

    /**
     * POST /master/lead-config/save-action
     */
    public function saveAction()
    {
        $id = (int) $this->request->getPost('id');

        $data = [
            'label'      => trim((string) $this->request->getPost('label')),
            'type'       => trim((string) $this->request->getPost('type')),
            'icon_class' => trim((string) $this->request->getPost('icon_class')),
            'permission' => trim((string) $this->request->getPost('permission')),
        ];

        $errors = [];
        if ($data['label'] === '' || mb_strlen($data['label']) < 3) {
            $errors['label'] = 'Label must be at least 3 characters.';
        } elseif (mb_strlen($data['label']) > 100) {
            $errors['label'] = 'Label must not exceed 100 characters.';
        }
        if (!in_array($data['type'], ['toolbar', 'row'], true)) {
            $errors['type'] = 'Invalid type.';
        }
        if (!empty($errors)) {
            return $this->response->setStatusCode(422)->setJSON(['status' => false, 'errors' => $errors]);
        }

        if ($id > 0) {
            $data['id'] = $id;
            $this->actionModel->save($data);
        } else {
            $data['action_key'] = $this->generateActionKey($data['label']);
            $maxSort = (int) $this->actionModel->selectMax('sort_order')->first()['sort_order'];
            $data['sort_order'] = $maxSort + 1;
            $this->actionModel->insert($data);
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Action saved.']);
    }

    /**
     * POST /master/lead-config/delete-action
     */
    public function deleteAction()
    {
        $id = (int) $this->request->getPost('id');
        $action = $this->actionModel->find($id);
        if (!$action) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Not found.']);
        }

        $this->roleActionModel->where('action_key', $action['action_key'])->delete();
        $this->actionModel->delete($id);

        return $this->response->setJSON(['status' => true, 'message' => 'Action deleted.']);
    }

    /**
     * POST /master/lead-config/save-sort
     */
    public function saveSort()
    {
        $ids = (array) $this->request->getPost('ids');
        foreach ($ids as $index => $id) {
            $this->actionModel->update((int) $id, ['sort_order' => $index + 1]);
        }
        return $this->response->setJSON(['status' => true, 'message' => 'Sort updated.']);
    }

    // ── Helpers ──

    protected function generateActionKey(string $label, int $excludeId = 0): string
    {
        $key = strtolower(trim($label));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);
        $key = trim($key, '_');
        if ($key === '') $key = 'action';
        $key = substr($key, 0, 45);

        $baseKey = $key;
        $suffix  = 0;
        while (true) {
            $builder = $this->actionModel->where('action_key', $key);
            if ($excludeId > 0) $builder->where('id !=', $excludeId);
            if ($builder->countAllResults() === 0) break;
            $suffix++;
            $key = $baseKey . '_' . $suffix;
        }
        return $key;
    }
}

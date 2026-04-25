<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use Modules\Master\Models\IndividualStatusModel;
use Modules\Auth\Models\UserGroupModel;

class IndividualStatus extends BaseController
{
    protected IndividualStatusModel $model;
    protected UserGroupModel $groupModel;

    public function __construct()
    {
        $this->model      = new IndividualStatusModel();
        $this->groupModel = new UserGroupModel();
    }

    // ─── Helpers ─────────────────────────────────────────

    private function hasFullAccess(): bool
    {
        return auth()->user()->inGroup('superadmin', 'manager');
    }

    private function userRoleId(): int
    {
        $group = auth()->user()->getGroups()[0] ?? '';
        if (!$group) return 0;

        $row = $this->db->table('groups')
            ->select('id')
            ->where('name', $group)
            ->get()->getRowArray();

        return (int) ($row['id'] ?? 0);
    }

    private function allowedRoleIds(): array
    {
        if ($this->hasFullAccess()) return []; // empty = all
        return [$this->userRoleId()];
    }

    private function canAccessRole(int $roleId): bool
    {
        if ($this->hasFullAccess()) return true;
        return $roleId === $this->userRoleId();
    }

    private function jsonOk(string $message, array $extra = []): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(array_merge([
            'error'            => 'No',
            'message'          => $message,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ], $extra));
    }

    private function jsonErr(string $message, array $errors = []): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON([
            'error'            => 'Yes',
            'message'          => $message,
            'errors'           => $errors,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    // ─── Index (listing page) ────────────────────────────

    public function index()
    {
        $groups = $this->groupModel
            ->where('status', 1)
            ->where('id >', 1)
            ->orderBy('level', 'ASC')
            ->findAll();

        $this->data['title']         = 'Individual Status Management';
        $this->data['groups']        = $groups;
        $this->data['hasFullAccess'] = $this->hasFullAccess();
        $this->data['userRoleId']    = $this->userRoleId();

        return view('Modules\Master\Views\individual_status\index', $this->data);
    }

    // ─── DataTable AJAX ──────────────────────────────────

    public function datatable()
    {
        $draw   = (int) $this->request->getPost('draw');
        $start  = (int) $this->request->getPost('start');
        $length = (int) $this->request->getPost('length');
        $search = trim((string) ($this->request->getPost('search')['value'] ?? ''));
        $roleId = (int) $this->request->getPost('role_id');

        // Enforce role restriction
        $allowed = $this->allowedRoleIds();
        if ($allowed && $roleId && !in_array($roleId, $allowed)) {
            $roleId = $allowed[0];
        }
        if ($allowed && !$roleId) {
            $roleId = $allowed[0];
        }

        $builder = $this->model->datatableQuery($roleId ?: null);

        // Total before filter
        $totalBuilder = clone $builder;
        $recordsTotal = $totalBuilder->countAllResults();

        // Search
        if ($search !== '') {
            $builder->groupStart()
                ->like('s.status_name', $search)
                ->orLike('s.status_code', $search)
                ->orLike('g.display_name', $search)
                ->groupEnd();
        }

        $recordsFiltered = (clone $builder)->countAllResults();

        // Order
        $orderCol  = (int) ($this->request->getPost('order')[0]['column'] ?? 4);
        $orderDir  = strtolower($this->request->getPost('order')[0]['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $colMap    = [0 => 's.id', 1 => 'g.display_name', 2 => 's.status_name', 3 => 's.status_code', 4 => 's.display_order', 5 => 's.is_active'];
        $orderField = $colMap[$orderCol] ?? 's.display_order';
        $builder->orderBy($orderField, $orderDir);

        $rows = $builder->limit($length, $start)->get()->getResultArray();

        $data = [];
        foreach ($rows as $r) {
            $color = esc($r['status_color'] ?? '#6c757d');
            $colorBadge = '<span class="badge" style="background:' . $color . ';color:#fff;">' . esc($r['status_name']) . '</span>';

            $statusBadge = ((int) $r['is_active'] === 1)
                ? '<span class="badge bg-success">Active</span>'
                : '<span class="badge bg-secondary">Inactive</span>';

            $defaultBadge = ((int) $r['is_default'] === 1)
                ? ' <span class="badge bg-warning text-dark">Default</span>'
                : '';

            $flags = [];
            if ((int) $r['is_closure_status']) $flags[] = '<span class="badge bg-label-danger" title="Closure status">Closure</span>';
            if ((int) $r['allow_remark'])      $flags[] = '<span class="badge bg-label-info" title="Remark required">Remark</span>';
            if ((int) $r['send_notification']) $flags[] = '<span class="badge bg-label-primary" title="Sends notification">Notify</span>';

            $actions = '<button class="btn btn-sm btn-icon btn-outline-primary js-edit" data-id="' . (int) $r['id'] . '" title="Edit"><i class="ri-pencil-line"></i></button> ';
            $actions .= '<button class="btn btn-sm btn-icon btn-outline-' . ((int) $r['is_active'] ? 'warning' : 'success') . ' js-toggle" data-id="' . (int) $r['id'] . '" title="Toggle"><i class="ri-' . ((int) $r['is_active'] ? 'pause' : 'play') . '-circle-line"></i></button>';

            $data[] = [
                (int) $r['id'],
                esc($r['role_name'] ?? '-'),
                $colorBadge . $defaultBadge,
                '<code>' . esc($r['status_code'] ?? '-') . '</code>',
                (int) $r['display_order'],
                $statusBadge,
                implode(' ', $flags),
                $actions,
            ];
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    // ─── Get single record (for edit form) ───────────────

    public function get(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) return $this->jsonErr('Status not found.');
        if (!$this->canAccessRole((int) $row['role_id'])) return $this->jsonErr('Access denied.');

        return $this->response->setJSON(['error' => 'No', 'data' => $row]);
    }

    // ─── Save (create or update) ─────────────────────────

    public function save()
    {
        $id     = (int) $this->request->getPost('id');
        $roleId = (int) $this->request->getPost('role_id');

        if (!$this->canAccessRole($roleId)) {
            return $this->jsonErr('You cannot manage statuses for this role.');
        }

        $rules = [
            'role_id'     => 'required|integer',
            'status_name' => 'required|max_length[100]',
            'status_code' => 'permit_empty|max_length[50]|regex_match[/^[a-z0-9_\-]*$/]',
        ];

        $messages = [
            'status_name' => ['required' => 'Status name is required.'],
            'status_code' => ['regex_match' => 'Code must be lowercase letters, numbers, hyphens, or underscores.'],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->jsonErr('Please fix the errors below.', $this->validator->getErrors());
        }

        $statusName = trim($this->request->getPost('status_name'));

        // Unique name within role
        if (!$this->model->isNameUniqueInRole($statusName, $roleId, $id)) {
            return $this->jsonErr('This status name already exists for the selected role.', [
                'status_name' => 'Status name must be unique within the same role.',
            ]);
        }

        $isDefault = (int) ($this->request->getPost('is_default') ?? 0);

        // If setting as default, clear other defaults for this role
        if ($isDefault) {
            $this->model->clearDefaultForRole($roleId, $id);
        }

        $statusCode = trim((string) $this->request->getPost('status_code'));
        if ($statusCode === '') {
            $statusCode = strtolower(url_title($statusName, '-', true));
        }

        $data = [
            'role_id'           => $roleId,
            'status_name'       => $statusName,
            'status_code'       => $statusCode,
            'status_color'      => $this->request->getPost('status_color') ?: '#6c757d',
            'display_order'     => (int) ($this->request->getPost('display_order') ?? 0),
            'is_default'        => $isDefault,
            'is_active'         => (int) ($this->request->getPost('is_active') ?? 1),
            'allow_remark'      => (int) ($this->request->getPost('allow_remark') ?? 0),
            'send_notification' => (int) ($this->request->getPost('send_notification') ?? 0),
            'is_closure_status' => (int) ($this->request->getPost('is_closure_status') ?? 0),
        ];

        if ($id > 0) {
            $existing = $this->model->find($id);
            if (!$existing) return $this->jsonErr('Status not found.');
            if ((int) $existing['is_system_status'] && !$this->hasFullAccess()) {
                return $this->jsonErr('System statuses can only be edited by administrators.');
            }

            if ($data['display_order'] === 0) {
                $data['display_order'] = (int) $existing['display_order'];
            }

            $this->model->update($id, $data);
            return $this->jsonOk('Status updated successfully.');
        }

        if ($data['display_order'] === 0) {
            $data['display_order'] = $this->model->nextOrder($roleId);
        }

        $this->model->insert($data);
        return $this->jsonOk('Status created successfully.');
    }

    // ─── Toggle active/inactive ──────────────────────────

    public function toggle()
    {
        $id  = (int) $this->request->getPost('id');
        $row = $this->model->find($id);

        if (!$row) return $this->jsonErr('Status not found.');
        if (!$this->canAccessRole((int) $row['role_id'])) return $this->jsonErr('Access denied.');
        if ((int) $row['is_system_status'] && !$this->hasFullAccess()) {
            return $this->jsonErr('System statuses cannot be deactivated.');
        }

        $newStatus = ((int) $row['is_active'] === 1) ? 0 : 1;
        $this->model->update($id, ['is_active' => $newStatus]);

        $label = $newStatus ? 'activated' : 'deactivated';
        return $this->jsonOk("Status {$label} successfully.");
    }

    // ─── Update sort order (bulk) ────────────────────────

    public function updateOrder()
    {
        $items = $this->request->getPost('items');
        if (!is_array($items)) return $this->jsonErr('Invalid data.');

        foreach ($items as $item) {
            $id    = (int) ($item['id'] ?? 0);
            $order = (int) ($item['order'] ?? 0);
            if ($id <= 0) continue;

            $row = $this->model->find($id);
            if ($row && $this->canAccessRole((int) $row['role_id'])) {
                $this->model->update($id, ['display_order' => $order]);
            }
        }

        return $this->jsonOk('Sort order updated.');
    }

    // ─── API: Get active statuses for a role (for lead forms) ─

    public function forRole()
    {
        $roleId = (int) $this->request->getGet('role_id');
        if (!$roleId) $roleId = $this->userRoleId();

        $statuses = $this->model->activeForRole($roleId);

        return $this->response->setJSON([
            'error'    => 'No',
            'statuses' => $statuses,
        ]);
    }
}

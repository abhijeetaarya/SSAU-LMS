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

class LeadActionController extends BaseController
{
	protected LeadActionMasterModel $actionModel;
    protected RoleLeadActionModel $roleActionModel;

	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {

		parent::initController($request, $response, $logger);

		$this->actionModel    = new LeadActionMasterModel();
        $this->roleActionModel = new RoleLeadActionModel();
        $this->groupModel 	= new UserGroupModel();

    }

	public function index()
    {
		$acl = new AclService();

		$permissions 		= $acl->moduleBuckets($acl->permissions());

		// all actions
        $actions 	= $this->actionModel->orderBy('type', 'ASC')->orderBy('sort_order', 'ASC')->findAll();
        $roles      = $this->groupModel->orderBy('display_name', 'ASC')->findAll();

        $listKeys = [
            'all_leads'      => 'All Leads',
            'sales_leads'    => 'Sales Leads',
            'followup_leads' => 'Follow-up Leads',
        ];

		return view('\Modules\\Master\\Views\\LeadsView\\LeadsAction\\lead_actions_index', array_merge( $this->data, [
			'title'			=> "Leads view action manager",
            'actions'  		=> $actions,
            'roles'   		=> $roles,
            'listKeys' 		=> $listKeys,
			'permissions'	=> $permissions['leads'] ?? []
        ]));

    }

	/**
	 * Generate a unique action_key from label.
	 */
	protected function generateActionKey(string $label, int $excludeId = 0): string
	{
		// Convert label to snake_case key
		$key = strtolower(trim($label));
		$key = preg_replace('/[^a-z0-9]+/', '_', $key);
		$key = trim($key, '_');

		if ($key === '') {
			$key = 'action';
		}

		// Truncate to 45 chars to leave room for suffix
		$key = substr($key, 0, 45);

		// Check uniqueness
		$baseKey  = $key;
		$suffix   = 0;

		while (true) {
			$builder = $this->actionModel->where('action_key', $key);
			if ($excludeId > 0) {
				$builder->where('id !=', $excludeId);
			}
			if ($builder->countAllResults() === 0) {
				break;
			}
			$suffix++;
			$key = $baseKey . '_' . $suffix;
		}

		return $key;
	}

    /**
     * Save Action Master row (create or update).
     * POST: id?, label, type, icon_class, permission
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

		// -------------------------------------------------
		// Manual validation
		// -------------------------------------------------
		$errors = [];

		// label
		if ($data['label'] === '') {
			$errors['label'] = 'Label is required.';
		} elseif (mb_strlen($data['label']) < 3) {
			$errors['label'] = 'Label must be at least 3 characters.';
		} elseif (mb_strlen($data['label']) > 100) {
			$errors['label'] = 'Label must not exceed 100 characters.';
		}

		// type
		$validTypes = ['toolbar', 'row'];
		if ($data['type'] === '') {
			$errors['type'] = 'Type is required.';
		} elseif (! in_array($data['type'], $validTypes, true)) {
			$errors['type'] = 'Invalid type selected.';
		}

		// If validation failed – stop here
		if (! empty($errors)) {
			return $this->response->setStatusCode(422)->setJSON([
				'status'  => false,
				'message' => 'Please correct the highlighted errors.',
				'errors'  => $errors,
			]);
		}

		// -------------------------------------------------
		// Auto-generate action_key for new actions
		// -------------------------------------------------
		if ($id > 0) {
			// Update — do NOT change the action_key or sort_order
			$data['id'] = $id;
			$ok = $this->actionModel->save($data);
		} else {
			// Create — auto-generate key from label, append to end
			$data['action_key'] = $this->generateActionKey($data['label']);
			$maxSort = (int) $this->actionModel->selectMax('sort_order')->first()['sort_order'];
			$data['sort_order'] = $maxSort + 1;
			$ok = $this->actionModel->insert($data);
		}

		if (! $ok) {
			return $this->response->setStatusCode(422)->setJSON([
				'status'  => false,
				'message' => 'Validation failed while saving action.',
				'errors'  => $this->actionModel->errors(),
			]);
		}

		return $this->response->setJSON([
			'status'  => true,
			'message' => 'Action saved successfully.',
		]);
	}

	/**
	 * Delete an action master row and its role mappings.
	 * POST: id
	 */
	public function deleteAction()
	{
		$id = (int) $this->request->getPost('id');

		if ($id <= 0) {
			return $this->response->setStatusCode(422)->setJSON([
				'status'  => false,
				'message' => 'Invalid action ID.',
			]);
		}

		$action = $this->actionModel->find($id);
		if (! $action) {
			return $this->response->setStatusCode(404)->setJSON([
				'status'  => false,
				'message' => 'Action not found.',
			]);
		}

		// Remove role mappings for this action_key
		$this->roleActionModel
			->where('action_key', $action['action_key'])
			->delete();

		// Remove the master action
		$this->actionModel->delete($id);

		return $this->response->setJSON([
			'status'  => true,
			'message' => 'Action deleted successfully.',
		]);
	}

	/**
	 * Bulk update sort order from drag-and-drop.
	 * POST: ids[] (ordered array of action IDs)
	 */
	public function saveSort()
	{
		$ids = (array) $this->request->getPost('ids');

		if (empty($ids)) {
			return $this->response->setStatusCode(422)->setJSON([
				'status'  => false,
				'message' => 'No items to sort.',
			]);
		}

		foreach ($ids as $index => $id) {
			$this->actionModel->update((int) $id, [
				'sort_order' => $index + 1,
			]);
		}

		return $this->response->setJSON([
			'status'  => true,
			'message' => 'Sort order updated.',
		]);
	}

    /**
     * Load role+list_key config for UI.
     * GET: role_id, list_key
     */
    public function roleConfig()
    {
        $roleId  = (int) $this->request->getGet('role_id');
        $listKey = (string) ($this->request->getGet('list_key') ?? 'all_leads');

        if ($roleId <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid role']);
        }

        // master actions
        $actions = $this->actionModel
            ->orderBy('type', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        // existing mapping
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

        return $this->response->setJSON([
            'status'  => true,
            'actions' => $result,
        ]);
    }

    /**
     * Save role+list_key config.
     *
     * POST:
     *  - role_id
     *  - list_key
     *  - action_key[] (parallel arrays)
     *  - enabled[action_key], show_toolbar[action_key], show_row[action_key], sort_order[action_key]
     */
    public function saveRoleConfig()
    {
        $roleId  = (int) $this->request->getPost('role_id');
        $listKey = (string) ($this->request->getPost('list_key') ?? 'all_leads');

        if ($roleId <= 0) {
            return $this->response->setStatusCode(422)->setJSON(['status' => false, 'message' => 'Invalid role']);
        }

        $actionKeys      = (array) $this->request->getPost('action_key');
        $enabled         = (array) $this->request->getPost('enabled');
        $showToolbarArr  = (array) $this->request->getPost('show_in_toolbar');
        $showRowArr      = (array) $this->request->getPost('show_in_row');
        $sortOrders      = (array) $this->request->getPost('sort_order');

        // remove previous rows for this role+list
        $this->roleActionModel
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->delete();

        foreach ($actionKeys as $k) {
            $k = trim((string) $k);
            if ($k === '') {
                continue;
            }

            $data = [
                'role_id'         => $roleId,
                'list_key'        => $listKey,
                'action_key'      => $k,
                'enabled'         => isset($enabled[$k]) ? 1 : 0,
                'show_in_toolbar' => isset($showToolbarArr[$k]) ? 1 : 0,
                'show_in_row'     => isset($showRowArr[$k]) ? 1 : 0,
                'sort_order'      => isset($sortOrders[$k]) ? (int)$sortOrders[$k] : 0,
            ];

            $this->roleActionModel->insert($data);
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Role actions saved']);
    }

}

<?php

namespace Modules\Master\Controllers\LeadsView;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\LeadsView\LeadColumnMasterModel;
use Modules\Master\Models\LeadsView\RoleLeadViewColumnModel;
use Modules\Auth\Models\UserGroupModel;

class LeadViewController extends BaseController
{
	protected LeadColumnMasterModel $columnModel;
    protected RoleLeadViewColumnModel $roleColModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->columnModel  = new LeadColumnMasterModel();
        $this->roleColModel = new RoleLeadViewColumnModel();
        $this->groupModel 	= new UserGroupModel();
		
    }
	
	public function index()
    {
       
        $roles      = $this->groupModel->findAll();

        $this->data['title'] = 'Lead View Manager';
        $this->data['roles'] = $roles;
		
		return view('\Modules\Master\Views\LeadsView\\index', $this->data);
  
    }

    public function loadRoleView($roleId, $listKey)
    {
        $roleId  = (int) $roleId;
        $listKey = (string) $listKey;

        $allCols  = $this->columnModel->where('is_active', 1)->orderBy('id', 'ASC')->findAll();
        $roleCols = $this->roleColModel->getColumnsForRoleList($roleId, $listKey);

        // Index by column_key
        $roleIndex = [];
        foreach ($roleCols as $rc) {
            $roleIndex[$rc['column_key']] = $rc;
        }

        // Determine selected (visible) and available columns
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

        // Sort selected by position
        usort($selectedCols, function ($a, $b) {
            return ($a['_position'] ?? 9999) <=> ($b['_position'] ?? 9999);
        });

        // Current sort
        $currentSortCol = '';
        $currentSortDir = 'asc';
        foreach ($roleCols as $rc) {
            if (!empty($rc['is_default_sort'])) {
                $currentSortCol = $rc['column_key'];
                $currentSortDir = $rc['sort_direction'];
                break;
            }
        }

        return view('Modules\Master\Views\LeadsView\role_columns_list', [
            'roleId'         => $roleId,
            'listKey'        => $listKey,
            'selectedCols'   => $selectedCols,
            'availableCols'  => $availableCols,
            'currentSortCol' => $currentSortCol,
            'currentSortDir' => $currentSortDir,
        ]);
    }

    public function saveRoleView()
    {
        $roleId  = (int) $this->request->getPost('role_id');
        $listKey = (string) $this->request->getPost('list_key');
        $cols    = $this->request->getPost('cols') ?? [];
        $sortCol = (string) $this->request->getPost('sort_col');
        $sortDir = (string) $this->request->getPost('sort_dir') ?: 'asc';

        if (!$roleId || !$listKey) {
            return $this->response->setJSON([
                'error'   => 'Yes',
                'message' => 'Missing role or list key',
            ]);
        }

        // remove old config
        $this->roleColModel
            ->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->delete();

        // Only selected columns are posted; treat them as visible
        foreach ($cols as $columnKey => $c) {
            $position = isset($c['position']) ? (int) $c['position'] : 9999;

            $this->roleColModel->insert([
                'role_id'        => $roleId,
                'list_key'       => $listKey,
                'column_key'     => $columnKey,
                'position'       => $position,
                'visible'        => 1,
                'is_default_sort'=> ($sortCol === $columnKey) ? 1 : 0,
                'sort_direction' => $sortDir,
            ]);
        }

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'Configuration saved successfully',
        ]);
    }
	
	
}

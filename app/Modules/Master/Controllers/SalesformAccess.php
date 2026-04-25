<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\SalesformAccess\SalesformAccessModel;
use Modules\Master\Models\SalesformAccess\SalesformRoleAccessRuleModel;
use Modules\Master\Models\SalesformAccess\SalesformUserAccessOverrideModel;
use Modules\Master\Models\SalesformAccess\SalesformAccessConditionModel;
use Modules\Auth\Models\UserGroupModel;

class SalesformAccess extends BaseController
{
    protected UserGroupModel $user_group;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->user_group    = new UserGroupModel();
	}
	
	public function index()
    {
        
		$this->data['arGroups'] = $this->user_group->where('status', 1)->orderBy('level', 'ASC')->findAll();
		
        return view('\Modules\Master\Views\Salesform\matrix', $this->data);
    }
	
	public function conditionsUI()
    {
        return view('\Modules\Master\Views\Salesform\conditions_mapping', $this->data );
    }

    public function resources()
    {
        $m = new SalesformAccessModel();
        return $this->response->setJSON([
					'ok' 	=> true,
					'rows' 	=> $m->orderBy('resource_type','ASC')->orderBy('id','ASC')->findAll()
				]);
    }

    public function roleRules()
    {
        $roleId = (int)$this->request->getGet('role_id');
        $m = new SalesformRoleAccessRuleModel();
        $rows = $m->where('role_id',$roleId)->findAll();

        $map = [];
        foreach ($rows as $r) $map[(int)$r['resource_id']] = (int)$r['permission'];

        return $this->response->setJSON(['ok'=>true,'map'=>$map]);
    }

    public function roleSave()
    {
        $roleId = (int)$this->request->getPost('role_id');
        $rules  = $this->request->getPost('rules'); // JSON string
		
		if ($roleId <= 0) return $this->response->setStatusCode(422)->setJSON(['ok'=>false,'msg'=>'role_id required']);
		
        $rules = json_decode((string)$rules, true) ?: [];
        $m = new SalesformRoleAccessRuleModel();

        foreach ($rules as $resourceId => $perm) {
            $resourceId = (int)$resourceId;
            $perm = (int)$perm;

            $existing = $m->where(['role_id'=>$roleId,'resource_id'=>$resourceId])->first();
            if ($existing) {
                $m->update($existing['id'], ['permission'=>$perm]);
            } else {
                $m->insert(['role_id'=>$roleId,'resource_id'=>$resourceId,'permission'=>$perm]);
            }
        }

        return $this->response->setJSON(['ok'=>true]);
    }

    public function userOverrides()
    {
        $userId = (int)$this->request->getGet('user_id');
        $m = new SalesformUserAccessOverrideModel();
        $rows = $m->where('user_id',$userId)->findAll();

        $map = [];
        foreach ($rows as $r) $map[(int)$r['resource_id']] = (int)$r['permission'];

        return $this->response->setJSON(['ok'=>true,'map'=>$map]);
    }

    public function userSave()
	{
		$userId = (int)$this->request->getPost('user_id');
		$rules  = json_decode((string)$this->request->getPost('rules'), true) ?: [];
		
		if ($userId <= 0) return $this->response->setStatusCode(422)->setJSON(['ok'=>false,'msg'=>'user_id required']);
		
		$m = new SalesformUserAccessOverrideModel();

		foreach ($rules as $resourceId => $perm) {

			$resourceId = (int)$resourceId;
			$perm       = (int)$perm;

			if ($perm === -1) {
				$m->where(['user_id' => $userId, 'resource_id' => $resourceId])->delete();
				continue;
			}

			$existing = $m->where(['user_id'=>$userId,'resource_id'=>$resourceId])->first();

			if ($existing) {
				$m->update($existing['id'], ['permission'=>$perm]);
			} else {
				$m->insert(['user_id'=>$userId,'resource_id'=>$resourceId,'permission'=>$perm]);
			}
		}

		return $this->response->setJSON(['ok'=>true]);
	}
	
	public function conditionFields()
    {
        // Adjust this list to your lead/sales table columns
        $rows = [
            [
				'key'	=> 'quotation_approved', 
				'label'	=> 'Quotation approved'
			],
            [	'key'	=> 'overall_status',
				'label'	=> 'Overall status'
			],
            [	'key'	=> 'is_locked',
				'label'	=> 'Is Locked'
			],
        ];

        return $this->response->setJSON(['ok'=>true,'rows'=>$rows]);
    }

    public function conditions()
    {
        $resourceId = (int)$this->request->getGet('resource_id');
        $m = new SalesformAccessConditionModel();

        $rows = $m->where('resource_id', $resourceId)
                  ->orderBy('sort_order', 'ASC')
                  ->orderBy('id', 'ASC')
                  ->findAll();

        return $this->response->setJSON(['ok' => true, 'rows' => $rows]);
    }


    public function conditionsSave()
    {
        $id          = (int)$this->request->getPost('id'); // 0 => insert
        $resourceId  = (int)$this->request->getPost('resource_id');

        $conditionKey = (string)$this->request->getPost('condition_key'); // rule name
        $field        = (string)$this->request->getPost('condition_field');
        $operator     = (string)$this->request->getPost('condition_operator');
        $value        = (string)$this->request->getPost('condition_value');

        $sortOrder   = (int)$this->request->getPost('sort_order');
        $isEnabled   = (int)$this->request->getPost('is_enabled');

        $configJson  = (string)$this->request->getPost('config_json'); // {"effect":"readonly","message":"..."}

        if ($resourceId <= 0) return $this->response->setStatusCode(422)->setJSON(['ok'=>false,'msg'=>'resource_id required']);
        if (!$conditionKey)   $conditionKey = 'rule_' . time();
        if (!$field)          return $this->response->setStatusCode(422)->setJSON(['ok'=>false,'msg'=>'condition_field required']);

        $operator = $operator ?: '=';

        // for empty/not_empty no value needed
        if (in_array($operator, ['empty','not_empty'], true)) $value = null;

        $m = new SalesformAccessConditionModel();
        $data = [
            'resource_id'        => $resourceId,
            'condition_key'      => $conditionKey,
            'condition_field'    => $field,
            'condition_operator' => $operator,
            'condition_value'    => $value,
            'sort_order'         => $sortOrder,
            'is_enabled'         => $isEnabled ? 1 : 0,
            'config_json'        => $configJson ?: null,
        ];

        if ($id > 0) $m->update($id, $data);
        else $m->insert($data);

        return $this->response->setJSON(['ok'=>true]);
    }
	
	public function conditionsDelete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id <= 0) return $this->response->setStatusCode(422)->setJSON(['ok'=>false,'msg'=>'id required']);

        $m = new SalesformAccessConditionModel();
        $m->delete($id);

        return $this->response->setJSON(['ok'=>true]);
    }
	
	public function effective()
	{
		$roleId = (int)$this->request->getGet('role_id');
		$userId = (int)$this->request->getGet('user_id');

		$sql = "SELECT
				  r.id AS resource_id,
				  r.resource_type,
				  r.resource_key,
				  r.label,
				  COALESCE(rr.permission, 0) AS role_perm,
				  u.permission AS user_perm,
				  COALESCE(u.permission, rr.permission, 0) AS effective_perm,
				  CASE WHEN u.permission IS NULL THEN 'role' ELSE 'user' END AS source
				FROM salesform_access_resources r
				LEFT JOIN salesform_role_access_rules rr ON rr.resource_id = r.id AND rr.role_id = ?
				LEFT JOIN salesform_user_access_overrides u ON u.resource_id = r.id AND u.user_id = ?
				ORDER BY r.resource_type, r.id";

		$rows = db_connect()->query($sql, [$roleId, $userId])->getResultArray();

		return $this->response->setJSON(['ok'=>true,'rows'=>$rows]);
	}
	
}

<?php

namespace Modules\Users\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Users\Models\OpenSolarRoleMapModel;

class OpenSolarUsers extends BaseController
{
   
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

    }
	
    public function roleMap()
    {
        $db = db_connect();

        $users = $db->table('users')
            ->select('id, first_name, last_name, alias_name, active')
            ->orderBy('first_name', 'ASC')
            ->get()->getResultArray();

        $os = service('opensolar');
        $rolesResp = $os->listRoles(); // :contentReference[oaicite:7]{index=7}
        $roles = $rolesResp['ok'] ? $rolesResp['data'] : [];
		
        return view('\Modules\Users\Views\opensolar_role_map', array_merge($this->data,[
            'users' => $users,
            'roles' => $roles,
            'error' => $rolesResp['ok'] ? null : ($rolesResp['error'] ?? 'Unable to fetch roles'),
        ]));
    }

    public function saveRoleMap()
    {
        $repId = (int) $this->request->getPost('crm_rep_id');
        $roleUrl = (string) $this->request->getPost('opensolar_role_url');

        if (!$repId || !$roleUrl) {
            return redirect()->back()->with('error', 'Rep and role are required');
        }

        // Try to enrich role data (optional)
        $roleId = null; $roleEmail = null; $roleName = null;
        $os = service('opensolar');
        $rolesResp = $os->listRoles();
        if ($rolesResp['ok']) {
            foreach ($rolesResp['data'] as $r) {
                if (($r['url'] ?? '') === $roleUrl) {
                    $roleId = $r['id'] ?? null;
                    $roleEmail = $r['email'] ?? ($r['user_email'] ?? null);
                    $roleName = trim(($r['first_name'] ?? '') . ' ' . ($r['family_name'] ?? ''));
                    break;
                }
            }
        }

        $m = new OpenSolarRoleMapModel();
        $existing = $m->where('crm_rep_id', $repId)->first();

        $data = [
            'crm_rep_id' => $repId,
            'opensolar_role_url' => $roleUrl,
            'opensolar_role_id' => $roleId,
            'opensolar_role_email' => $roleEmail,
            'opensolar_role_name' => $roleName,
        ];

        if ($existing) $m->update($existing['id'], $data);
        else $m->insert($data);

        return redirect()->to(site_url('users/opensolar/role-map'))->with('success', 'Saved');
    }
	
	
}

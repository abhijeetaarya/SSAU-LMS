<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Salesform\Models\OpenSolarProjectsModel;
use Modules\Users\Models\OpenSolarRoleMapModel;

class OpensolarController extends BaseController
{
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
	}
	
	public function pushLead()
    {
		
		$leadId	= (int) $this->request->getPost('lead_id');
		
		if (!$leadId) {
			return $this->response->setStatusCode(422)->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> ['lead_id' => 'lead_id required'],
				'message' 			=> 'Validation failed',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);
		}
		
		
        $db = db_connect();
        $lead = $db->table('leads')->where('id', $leadId)->get()->getRowArray();
        if (!$lead){
			return $this->response->setStatusCode(404)->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> [],
				'message' 			=> 'Lead not found',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);	
		} 

        $roleUrl = (new OpenSolarRoleMapModel())->getRoleUrlForRep((int)$lead['sales_rep_id']);
        if (!$roleUrl) {
            return $this->response->setStatusCode(422)->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> [],
				'message' 			=> 'No Salesrep -> OpenSolar role mapped for this lead',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
                'rep_id'			=> (int)$lead['sales_rep_id'],
            ]);
        }

        // Build payload for POST /api/orgs/:org_id/projects/
        $payload = [
            'identifier' => (string)$leadId,
            'address'    => (string)($lead['address'] ?? ''),
            'locality'   => (string)($lead['suburb'] ?? ''),
            'state'      => (string)($lead['state'] ?? ''),
            'zip'        => (string)($lead['postcode'] ?? ''),
            'lead_source'=> (string)($lead['lead_source'] ?? ''),
            'notes'      => (string)($lead['remarks'] ?? ''),
            // 'contacts_new' => [[
                // 'first_name'  => (string)$lead['first_name'],
                // 'family_name' => (string)($lead['last_name'] ?? ''),
                // 'email'       => (string)($lead['email'] ?? ''),
                // 'phone'       => (string)($lead['mobile_no'] ?: $lead['phone_no']),
            // ]],
            'assigned_role' => $roleUrl,
        ];

        $os 	= service('opensolar');
        $resp 	= $os->createProject($payload);

        if (!$resp['ok']) {
            return $this->response->setStatusCode($resp['status'])->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> [],
				'message' 			=> $resp['error'],
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash()
            ]);
        }

        $projectId = (int)($resp['data']['id'] ?? 0);
        $projectUrl = (string)($resp['data']['url'] ?? '');

        (new OpenSolarProjectsModel())->upsertByLead($leadId, [
            'opensolar_project_id' => $projectId,
            'opensolar_project_url' => $projectUrl,
            'raw_project_json' => json_encode($resp['data']),
            'last_synced_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
			'error'   					=> 'No',
			'errors'  					=> [],
			'message' 					=> "Project created successfully.",
			'opensolar_project_id' 		=> $projectId,
			'opensolar_project_url' 	=> $projectUrl,
			'csrf_token_name'  			=> csrf_token(),
			'csrf_token_value' 			=> csrf_hash(),
		]);
    }
	
	public function pullLead(int $leadId)
    {
        $mapModel = new OpenSolarProjectsModel();
        $map = $mapModel->where('lead_id', $leadId)->first();
        if (!$map) return $this->response->setStatusCode(404)->setJSON(['ok'=>false,'message'=>'Lead not linked']);

        $os = service('opensolar');

        $p = $os->getProject((int)$map['opensolar_project_id']); // :contentReference[oaicite:11]{index=11}
        if (!$p['ok']) return $this->response->setStatusCode($p['status'])->setJSON(['ok'=>false,'error'=>$p['error']]);

        $sd = $os->getSystemsDetails((int)$map['opensolar_project_id']); // :contentReference[oaicite:12]{index=12}

        $mapModel->update($map['id'], [
            'raw_project_json' => json_encode($p['data']),
            'raw_system_details_json' => $sd['ok'] ? json_encode($sd['data']) : null,
            'last_synced_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['ok'=>true,'systems_details_ok'=>$sd['ok']]);
    }
	
}

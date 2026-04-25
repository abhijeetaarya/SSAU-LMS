<?php 

namespace Modules\Leads\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Config\LeadColumns;
use Hermawan\DataTables\DataTable;
use Modules\Leads\Models\SavedViewModel;
use Modules\Leads\Services\LeadFilterService;
use Modules\Leads\Services\LeadVisibilityService;
use Modules\Leads\Services\LeadOptionsService;
use Modules\Leads\Models\LeadModel;

class LeadApi extends BaseController
{
	protected $leadModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->leadModel = new LeadModel();
		
    }
	
	public function subSources(int $sourceId){
		
        $opt = new LeadOptionsService();
        return $this->response->setJSON([
            'subsources' => $opt->leadSubSources($sourceId)
        ]);
    }
	
	public function agents(){
		
        $ctx = $this->ctx();
        $vendorId = (int) $this->request->getGet('vendor_id');
        $opt = new LeadOptionsService();
        return $this->response->setJSON(['agents' => $opt->agents($ctx, $vendorId ?: null)]);
    }
	
	public function lead_form(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$action 	= $this->request->getPost('action');
		$lead_id 	= (int)$this->request->getPost('lead_id');
		
		$ctx = $this->ctx();
		$opt = new LeadOptionsService();
		
		$this->data['arVendors']    	= $opt->vendors($ctx);
		$this->data['arAgents']     	= $opt->agents($ctx, $ctx['vendor_id'] ?: null);
		$this->data['arSalesreps']  	= $opt->salesReps($ctx, $ctx['vendor_id'] ?: null);
		$this->data['arleadSources']    = $opt->leadSources();
		$this->data['arLeadSubSources']	= [];
		$this->data['arLeadType']     	= $opt->lead_type();
		$this->data['arStates']     	= $opt->states();
		$this->data['arTitles']     	= $opt->titles();
		$this->data['action']     		= $action;
		$this->data['lead_id']     		= $lead_id;
		
		
		$this->data['arInfo'] = [];
		if($action == "Edit"){
			$this->data['arInfo'] = $this->leadModel->find($lead_id);

			// Block editing closed leads
			if (!empty($this->data['arInfo']) && strtolower(trim($this->data['arInfo']['feedback'] ?? '')) === 'close') {
				return '<div class="alert alert-warning mb-0">This lead is closed and cannot be edited.</div>';
			}
		}
		
		return view("\Modules\Leads\Views\\partial\\lead_form", $this->data);
		
    }
	
	public function lead_form_post(){
		
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$ctx     = $this->ctx();                 
		$user    = auth()->user();               
		$role    = $ctx['group_name'] ?? '';     
		$profile = $ctx['profile'] ?? [];        

		$rules = [
			'create_date' => [
				'rules'  => 'required|valid_date[d-M-Y]',
				'errors' => [
					'required'   => 'Create date is required.',
					'valid_date' => 'Create date must be in format DD-MMM-YY (e.g. 17-Dec-25).',
				],
			],
			'lead_cat' => [
				'rules'  => 'required|in_list[Residential,Commercial]',
				'errors' => [
					'required' => 'Please select lead category.',
					'in_list'  => 'Lead category must be Residential or Commercial.',
				],
			],
			'lead_appointment' => [
				'rules'  => 'required|in_list[Lead,Appointment]',
				'errors' => [
					'required' => 'Please select Lead or Appointment.',
					'in_list'  => 'Invalid lead appointment type.',
				],
			],
			'title' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Please select title.',
				],
			],
			'first_name' => [
				'rules'  => 'required|alpha_numeric_space',
				'errors' => [
					'required'            => 'First name is required.',
					'alpha_numeric_space' => 'First name can contain letters and numbers only.',
				],
			],
			'last_name' => [
				'rules'  => 'required|alpha_numeric_space',
				'errors' => [
					'required'            => 'Last name is required.',
					'alpha_numeric_space' => 'Last name can contain letters and numbers only.',
				],
			],
			'phone_no' => [
			  'rules'  => 'required_without[mobile_no]|permit_empty|regex_match[/^(02|03|07|08)\d{8}$/]',
			  'errors' => [
				'required_without' => 'Phone or Mobile number is required.',
				'regex_match'      => 'Phone number must be valid AU landline (02,03,07,08 + 8 digits).',
			  ],
			],

			'mobile_no' => [
			  'rules'  => 'required_without[phone_no]|permit_empty|regex_match[/^04\d{8}$/]',
			  'errors' => [
				'required_without' => 'Phone or Mobile number is required.',
				'regex_match'      => 'Mobile number must be valid AU mobile (04xxxxxxxx).',
			  ],
			],
			'address' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Address is required.',
				],
			],
			'suburb' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Suburb is required.',
				],
			],
			'state' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'State is required.',
				],
			],
			'postcode' => [
				'rules'  => 'required|numeric|exact_length[4]',
				'errors' => [
					'required'     => 'Postcode is required.',
					'numeric'      => 'Postcode must be numeric.',
					'exact_length' => 'Postcode must be exactly 4 digits.',
				],
			],
			'interaction_date' => [
				'rules'  => 'required|valid_date[d-M-Y]',
				'errors' => [
					'required'   => 'Interaction date is required.',
					'valid_date' => 'Interaction date must be in format DD-MMM-YY.',
				],
			],
			'interaction_time' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Interaction time is required.',
				],
			],
			'remarks' => [
				'rules'  => 'required|min_length[5]',
				'errors' => [
					'required'   => 'Remarks are required.',
					'min_length' => 'Remarks must be at least 5 characters long.',
				],
			]
		];
		
		// Role-specific validation
		
		if ( auth()->user()->inGroup('vendor')) {
			$rules['rep_id'] = [
				'rules'  => 'required|integer',
				'errors' => [
					'required' => 'Agent is required.',
					'integer'  => 'Invalid agent selected.',
				],
			];
		}
		
		if ( ! auth()->user()->inGroup('vendor', 'agent')) {
			
			$rules['lead_source'] = [
				'rules'  => 'required|integer',
				'errors' => [
					'required' => 'Please select a lead source.',
					'integer'  => 'Invalid lead source selected.',
				],
			];
			
			$rules['lead_sub_source'] = [
				'rules'  => 'validateSubSource[lead_source]',
				'errors' => [
					'validateSubSource' => 'Please select a valid lead sub-source for the chosen lead source.',
				],
			];
		}
		
		if (! auth()->user()->inGroup('vendor', 'agent', 'salesrep')) {
			$rules['vendor_id'] = [
				'rules'  => 'required|integer',
				'errors' => [
					'required' => 'Vendor is required.',
					'integer'  => 'Invalid vendor selected.',
				],
			];
			$rules['rep_id'] = [
				'rules'  => 'required|integer',
				'errors' => [
					'required' => 'Agent is required.',
					'integer'  => 'Invalid agent selected.',
				],
			];
		}
		
		if (! $this->validate($rules)) {
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => $this->validator->getErrors(),
				'message'          => 'Please provide all required fields.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}

		$input = $this->request->getPost();
		
		$data = [
			'lead_appointment'   => (string)($input['lead_appointment'] ?? ''),
			'lead_cat'           => (string)($input['lead_cat'] ?? ''),
			'company_name'       => (string)($input['company_name'] ?? ''),
			'create_date'        => mysql_date($input['create_date']),
			'title'              => (string)($input['title'] ?? ''),
			'first_name'         => (string)($input['first_name'] ?? ''),
			'last_name'          => (string)($input['last_name'] ?? ''),
			'address'            => (string)($input['address'] ?? ''),
			'suburb'             => (string)($input['suburb'] ?? ''),
			'state'              => (string)($input['state'] ?? ''),
			'postcode'           => (string)($input['postcode'] ?? ''),
			'email'              => !empty($input['email']) ? (string)$input['email'] : null,
			'phone_no'           => !empty($input['phone_no']) ? (string)$input['phone_no'] : null,
			'mobile_no'          => !empty($input['mobile_no']) ? (string)$input['mobile_no'] : null,
			'electricity_bill'   => !empty($input['electricity_bill']) ? (string)$input['electricity_bill'] : null,
			'interaction_date'   => mysql_date($input['interaction_date']),
			'interaction_time'   => mysql_time($input['interaction_time']),
			'interaction_type'   => (string)($input['lead_appointment'] ?? ''),
			'qc_status'          => "QC",
			'remarks'            => (string)($input['remarks'] ?? ''),
			'original_lead_type' => (string)($input['lead_appointment'] ?? ''),
			'created_by'         => $user?->id
		];

		// Role-based overrides (SAFE casting + correct ?? usage)
		if ( auth()->user()->inGroup('vendor')) {
			$data['vendor_id']   = (int)($ctx['vendor_id'] ?? 0);
			$data['rep_id']      = (int)($input['rep_id'] ?? 0);
			$data['lead_source'] = 1;
		}else if ( auth()->user()->inGroup('agent')) {
			$data['vendor_id']   = (int)($ctx['vendor_id'] ?? 0);
			$data['rep_id']      = (int)$user->id;
			$data['lead_source'] = 1; // fixed
		}else if ( auth()->user()->inGroup('salesrep')) {
			$data['vendor_id']   		= (int)($ctx['vendor_id'] ?? 0);
			$data['rep_id']      		= (int)$user->id;
			$data['lead_source'] 		= (int)($input['lead_source'] ?? 0);
			$data['lead_sub_source'] 	= (int)($input['lead_sub_source'] ?? 0);
		}else{
			$data['vendor_id']   = (int)($input['vendor_id'] ?? 0);
			$data['rep_id']      = (int)($input['rep_id'] ?? 0);
			$data['lead_source'] 		= (int)($input['lead_source'] ?? 0);
			$data['lead_sub_source'] 	= (int)($input['lead_sub_source'] ?? 0);
		}
		
		$fullAddress = trim($data['address'] . ', ' . $data['suburb'] . ', ' . $data['state'] . ' ' . $data['postcode']);

		if($input['action'] == "Add"){

			if ( auth()->user()->inGroup('salesrep')) {
				$data['sales_rep_id']      	= (int)$user->id;
			}

			$geo = address_latitude_longitude($fullAddress);
			if (($geo['error'] ?? 'Yes') === 'No') {
				$data['latitude']  = $geo['latitude'];
				$data['longitude'] = $geo['longitude'];
			}

			$lead_id = $this->leadModel->insert($data, true);
			
			if (! $lead_id) {
				return $this->response->setJSON([
					'error'            => 'Yes',
					'message'          => 'Unable to save lead. Please try again.',
					'csrf_token_name'  => csrf_token(),
					'csrf_token_value' => csrf_hash(),
				]);
			}

			// Auto-create followup if interaction date is provided
			$fuDate = $data['interaction_date'] ?? null;
			$fuTime = $data['interaction_time'] ?? null;
			if (!empty($fuDate) && $fuDate !== '0000-00-00') {
				db_connect()->table('tbl_follow_up')->insert([
					'lead_id'          => (int) $lead_id,
					'follow_status'    => 'Open',
					'priority'         => 2,
					'interaction_at'   => date('Y-m-d H:i:s'),
					'next_action_date' => $fuDate,
					'next_action_time' => $fuTime ?: null,
					'remarks'          => 'New lead created',
					'added_by'         => (int) $user->id,
					'added_on'         => date('Y-m-d H:i:s'),
					'is_latest'        => 1,
				]);
			}

			// Fire automation: lead.created
			try { \App\Services\Automation\AutomationEngine::trigger('lead.created', (int)$lead_id, ['user_id' => (int)$user->id]); } catch (\Throwable $e) { log_message('error', 'Automation error: ' . $e->getMessage()); }

			return $this->response->setJSON([
				'error'            => 'No',
				'message'          => 'Lead has been created successfully.',
				'lead_id'          => $lead_id,
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
			
		}else{

			$lead_id = $input['lead_id'];

			// Block updating closed leads
			$existing = $this->leadModel->find($lead_id);
			if (!empty($existing) && strtolower(trim($existing['feedback'] ?? '')) === 'close') {
				return $this->response->setJSON([
					'error'            => 'Yes',
					'message'          => 'This lead is closed and cannot be edited.',
					'csrf_token_name'  => csrf_token(),
					'csrf_token_value' => csrf_hash(),
				]);
			}

			$addressChanged = (
				($existing['address'] ?? '') !== $data['address'] ||
				($existing['suburb'] ?? '')  !== $data['suburb'] ||
				($existing['state'] ?? '')   !== $data['state'] ||
				($existing['postcode'] ?? '') !== $data['postcode']
			);

			if ($addressChanged) {
				$geo = address_latitude_longitude($fullAddress);
				if (($geo['error'] ?? 'Yes') === 'No') {
					$data['latitude']  = $geo['latitude'];
					$data['longitude'] = $geo['longitude'];
				}
			}

			$this->leadModel->update($lead_id, $data);

			// Update followup if interaction date changed
			$fuDate = $data['interaction_date'] ?? null;
			$fuTime = $data['interaction_time'] ?? null;
			$oldDate = $existing['interaction_date'] ?? null;
			$oldTime = $existing['interaction_time'] ?? null;

			if (!empty($fuDate) && $fuDate !== '0000-00-00' && ($fuDate !== $oldDate || $fuTime !== $oldTime)) {
				$db = db_connect();
				$db->table('tbl_follow_up')
					->where('lead_id', (int) $lead_id)
					->where('is_latest', 1)
					->update(['is_latest' => 0]);

				$db->table('tbl_follow_up')->insert([
					'lead_id'          => (int) $lead_id,
					'follow_status'    => 'Open',
					'priority'         => 2,
					'interaction_at'   => date('Y-m-d H:i:s'),
					'next_action_date' => $fuDate,
					'next_action_time' => $fuTime ?: null,
					'remarks'          => 'Interaction date updated',
					'added_by'         => (int) $user->id,
					'added_on'         => date('Y-m-d H:i:s'),
					'is_latest'        => 1,
				]);
			}

			return $this->response->setJSON([
				'error'            => 'No',
				'message'          => 'Lead has been updated successfully.',
				'lead_id'          => $lead_id,
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
			
		}
	}
	
	public function activity_timeline($leadId)
	{
		
		$rows = $this->db->table('lead_activity_logs l')
			->select("l.*, ul.alias_name AS performed_by_name")
			->join('users_list ul', 'ul.id = l.performed_by', 'left')
			->where('l.lead_id', $leadId)
			->orderBy('l.created_at', 'DESC')
			->orderBy('l.id', 'DESC')
			->limit(200)
			->get()->getResultArray();

		foreach ($rows as &$r) {
			$r['meta']     = !empty($r['meta'])     ? json_decode($r['meta'], true)     : [];
			$r['old_data'] = !empty($r['old_data']) ? json_decode($r['old_data'], true) : [];
			$r['new_data'] = !empty($r['new_data']) ? json_decode($r['new_data'], true) : [];
			$r['actor_type'] = $r['actor_type'] ?? ($r['meta']['_actor']['type'] ?? null);
			$r['actor_name'] = $r['actor_name'] ?? ($r['meta']['_actor']['name'] ?? null);
		}
		unset($r);

		return view('Modules\Leads\Views\\partial\\activity_timeline', [
			'leadId' => $leadId,
			'logs'   => $rows,
		]);
	}
	
	
    /**
	 * Normalize selected lead IDs from POST
	 */
	protected function getPostedLeadIds(): array
	{
		$leadIds = $this->request->getPost('lead_ids');

		if (is_string($leadIds)) {
			$decoded = json_decode($leadIds, true);
			if (json_last_error() === JSON_ERROR_NONE) {
				$leadIds = $decoded;
			} else {
				$leadIds = explode(',', $leadIds);
			}
		}

		if (!is_array($leadIds)) {
			return [];
		}

		$leadIds = array_map('intval', $leadIds);
		$leadIds = array_filter($leadIds, static fn ($id) => $id > 0);
		$leadIds = array_values(array_unique($leadIds));

		return $leadIds;
	}

	public function bulk_leads_close()
	{
		if (! $this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Action not allowed'
			]);
		}

		if (! auth()->user()->can('leads.close_leads')) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'You are not authorized to close leads.'
			]);
		}

		$leadIds = $this->getPostedLeadIds();

		if (empty($leadIds)) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Please select at least one lead.'
			]);
		}

		$alreadyClosed = $this->leadModel
			->select('id, first_name, last_name')
			->whereIn('id', $leadIds)
			->groupStart()
				->where('feedback', 'Close')
				->orWhere('output', 1)
			->groupEnd()
			->findAll();

		if (!empty($alreadyClosed)) {
			$names = [];

			foreach ($alreadyClosed as $row) {
				$label = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
				$names[] = $label !== '' ? $label : ('Lead ID ' . $row['id']);
			}

			return $this->jsonResponse([
				'error'                => 'Yes',
				'errors'               => '',
				'message'              => 'Some selected leads are already closed. Please remove them and try again.',
				'already_closed_ids'   => array_column($alreadyClosed, 'id'),
				'already_closed_names' => $names,
			]);
		}

		$this->validation->setRule('output', 'Output', 'required');
		$this->validation->setRule('reason', 'Reason', 'required');
		$this->validation->setRule('remarks', 'Remarks', 'required');

		if (! $this->validation->withRequest($this->request)->run()) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> $this->validation->getErrors(),
				'message'   => 'Please provide all required fields.'
			]);
		}

		$reason  = (int) $this->request->getPost('reason');
		$output  = (int) $this->request->getPost('output');
		$remarks = trim((string) $this->request->getPost('remarks'));

		$arError = [];

		if ($reason === 15) {
			foreach ($leadIds as $lead_id) {
				$isApproved = $this->crud->get_field_value(
					['lead_id' => $lead_id],
					'tbl_sale_lead',
					'quotation_approved'
				);

				if ($isApproved === "No") {
					$arError[] = "LMSID - " . $lead_id . " not approved by customer yet.";
				}
			}
		}

		if (!empty($arError)) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => implode("<br>", $arError)
			]);
		}

		$this->db->transBegin();

		try {
			$fuModel = new \Modules\Followup\Models\FollowupModel();
			$svc     = new \Modules\Followup\Services\FollowUpService($fuModel, $this->db);

			foreach ($leadIds as $lead_id) {
				
				$ok = $this->leadModel->update($lead_id, [
					'output'   => $output,
					'reason'   => $reason,
					'feedback' => 'Close',
				]);
				
				if ($ok === false) {
					$errors = method_exists($this->leadModel, 'errors') ? $this->leadModel->errors() : [];
					throw new \RuntimeException(
						'Failed to update lead ID ' . $lead_id . (!empty($errors) ? ': ' . json_encode($errors) : '')
					);
				}
				
				$fid = $svc->save([
					'lead_id'           => (int) $lead_id,
					'follow_status'     => 'Close',
					'next_action_date'  => null,
					'next_action_time'  => null,
					'output'            => $output,
					'reason'            => $reason,
					'met_status'        => 'No',
					'remarks'           => $remarks,
					'priority'          => 2,
				], user_id());

				if ($fid <= 0) {
					throw new \RuntimeException('Failed to create follow-up for lead ID ' . $lead_id);
				}

				if ( ! auth()->user()->inGroup('superadmin', 'manager')) {
					$inserted = $this->crud->insert( 'tbl_closer_notification', [
						'lead_id'      => (int) $lead_id,
						'closed_by'    => user_id(),
						'closer_date'  => mysql_date(\CodeIgniter\I18n\Time::now()),
						'followup_id'  => $fid
					]);

					if ($inserted === false) {
						throw new \RuntimeException('Failed to insert closer notification for lead ID ' . $lead_id);
					}
				}
			}

			if ($this->db->transStatus() === false) {
				$this->db->transRollback();

				return $this->jsonResponse([
					'error'  	=> 'Yes',
					'errors' 	=> '',
					'message'   => 'Something went wrong.'
				]);
			}

			$this->db->transCommit();

			// Fire automation: status.changed for each closed lead
			try {
				foreach ($leadIds as $_lid) {
					\App\Services\Automation\AutomationEngine::trigger('status.changed', (int)$_lid, [
						'field'     => 'feedback',
						'old_value' => 'Open',
						'new_value' => 'Close',
						'user_id'   => (int)user_id(),
					]);
				}
			} catch (\Throwable $e) { log_message('error', 'Automation error: ' . $e->getMessage()); }

			return $this->jsonResponse([
				'error'  	=> 'No',
				'errors' 	=> '',
				'message'   => 'Selected leads closed successfully.'
			]);

		} catch (\Throwable $e) {
			
			$this->db->transRollback();

			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => $e->getMessage(),
			]);
		}
	}
	
	public function bulk_leads_reopen()
	{
		if (! $this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Action not allowed'
			]);
		}

		if (! auth()->user()->can('leads.reopen')) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'You are not authorized to reopen leads.'
			]);
		}

		$leadIds = $this->getPostedLeadIds();

		if (empty($leadIds)) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Please select at least one lead.'
			]);
		}

		$alreadyOpened = $this->leadModel
			->select('id, first_name, last_name')
			->whereIn('id', $leadIds)
			->groupStart()
				->where('feedback <>', 'Close')
			->groupEnd()
			->findAll();

		if (!empty($alreadyOpened)) {
			$names = [];

			foreach ($alreadyOpened as $row) {
				$label = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
				$names[] = $label !== '' ? $label : ('Lead ID ' . $row['id']);
			}

			return $this->jsonResponse([
				'error'                => 'Yes',
				'errors'               => '',
				'message'              => 'Some selected leads are already open. Please remove them and try again.',
				'already_opened_ids'   => array_column($alreadyOpened, 'id'),
				'already_opened_names' => $names,
			]);
		}
		
		$this->validation->setRule('remarks', 'Remarks', 'required');

		if (! $this->validation->withRequest($this->request)->run()) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> $this->validation->getErrors(),
				'message'   => 'Please provide all required fields.'
			]);
		}

		$remarks = trim((string) $this->request->getPost('remarks'));

		$this->db->transBegin();

		try {
			
			$fuModel = new \Modules\Followup\Models\FollowupModel();
			$svc     = new \Modules\Followup\Services\FollowUpService($fuModel, $this->db);

			foreach ($leadIds as $lead_id) {
				
				$ok = $this->leadModel->update($lead_id, [
					'output'   => 0,
					'reason'   => 0,
					'feedback' => 'Open',
				]);
				
				if ($ok === false) {
					$errors = method_exists($this->leadModel, 'errors') ? $this->leadModel->errors() : [];
					throw new \RuntimeException(
						'Failed to update lead ID ' . $lead_id . (!empty($errors) ? ': ' . json_encode($errors) : '')
					);
				}
				
				$fid = $svc->save([
					'lead_id'           => (int) $lead_id,
					'follow_status'     => 'Open',
					'next_action_date'  => null,
					'next_action_time'  => null,
					'output'            => null,
					'reason'            => null,
					'met_status'        => 'No',
					'remarks'           => $remarks,
					'priority'          => 2,
				], user_id());

				if ($fid <= 0) {
					throw new \RuntimeException('Failed to create follow-up for lead ID ' . $lead_id);
				}
			}

			if ($this->db->transStatus() === false) {
				
				$this->db->transRollback();

				return $this->jsonResponse([
					'error'  	=> 'Yes',
					'errors' 	=> '',
					'message'   => 'Something went wrong.'
				]);
			}

			$this->db->transCommit();

			return $this->jsonResponse([
				'error'  	=> 'No',
				'errors' 	=> '',
				'message'   => 'Selected leads reopend successfully.'
			]);

		} catch (\Throwable $e) {
			
			$this->db->transRollback();

			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => $e->getMessage(),
			]);
		}
	}
	
    /**
     * Bulk assign form offcanvas
     */
    public function bulk_leads_assign_form()
    {
		
		if (! $this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Action not allowed'
			]);
		}

		if (! auth()->user()->can('leads.assign_to_salesrep')) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'You are not authorized to assign leads.'
			]);
		}

        $leadIds = $this->getPostedLeadIds();

        if (empty($leadIds)) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Please select at least one lead.'
			]);
		}
		
		$opt = new LeadOptionsService();
		$ctx     = $this->ctx(); 
		
        $data = [
            'lead_ids' 		=> $leadIds,
            'arSalesreps'   => $opt->salesReps($ctx, $ctx['vendor_id'] ?: null),
            'count'    		=> count($leadIds),
        ];

        return view('Modules\Leads\Views\partial\bulk_leads_assign_form', $data);
    }

    /**
     * Save bulk assign
     */
    public function bulk_leads_assign_save()
    {
        if (! $this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Action not allowed'
			]);
		}

        if (! auth()->user()->can('leads.assign_to_salesrep')) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'You are not authorized to assign leads.'
			]);
		}

        $leadIds = $this->getPostedLeadIds();
        $repId   = (int) $this->request->getPost('sales_rep_id');

        if (empty($leadIds) || $repId <= 0) {
            return $this->jsonResponse([
                'error'  	=> 'Yes',
				'errors' 	=> '',
                'message' 	=> 'Please select valid leads and sales rep.',
            ]);
        }

        try {
			
            $this->leadModel->whereIn('id', $leadIds)->set([
                    'sales_rep_id'      => $repId
				])
                ->update();

            return $this->jsonResponse([
                'error'  	=> 'No',
				'errors' 	=> '',
                'message' 	=> count($leadIds) . ' lead(s) assigned successfully.',
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'error'  	=> 'Yes',
				'errors' 	=> '',
                'message' => 'Unable to assign selected leads.',
            ]);
        }
    }

    /**
     * Bulk email form offcanvas
     */
    public function bulk_leads_email_form()
    {
		
		if (! $this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'Action not allowed'
			]);
		}

        if (! auth()->user()->can('leads.send_bulk_email')) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'errors' 	=> '',
				'message'   => 'You are not authorized to send bulk email.'
			]);
		}
		
        $leadIds = $this->getPostedLeadIds();

        if (empty($leadIds)) {
            return $this->jsonResponse([
                'error'  	=> 'Yes',
				'errors' 	=> '',
                'message' 	=> 'Please select valid leads.',
            ]);
        }

        $leads = $this->leadModel->select('id, first_name, last_name, email')
            ->whereIn('id', $leadIds)
            ->where('email IS NOT NULL', null, false)
            ->where('email !=', '')
            ->findAll();
		
		$templates = $this->db->table('mail_templates')
		->select('*')
		->groupStart()
			->where('is_active', 1)
			->where('scope', 'common')
			->orWhere('owner_id', $this->ctx()['user_id'])
		->groupEnd()
		->orderBy('name', 'ASC')
		->get()
		->getResultArray();
		
        $data = [
            'lead_ids' => $leadIds,
            'leads'    => $leads,
            'count'    => count($leadIds),
			'templates'=> $templates
        ];

        return view('Modules\Leads\Views\partial\bulk_leads_email_form', $data);
    }
	
	public function bulk_leads_email_send()
	{
		if (!$this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => '',
				'msg'    => 'Action not allowed',
			]);
		}

		if (!auth()->user()->can('leads.send_bulk_email')) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => '',
				'msg'    => 'You are not authorized to send bulk email.',
			]);
		}

		$leadIds = $this->getPostedLeadIds();

		if (empty($leadIds)) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => [
					'lead_ids' => 'Please select valid leads.',
				],
				'msg'    => 'Please select valid leads.',
			]);
		}

		$templateCode = trim((string) $this->request->getPost('template_code'));
		$subject      = trim((string) $this->request->getPost('subject'));
		$message      = (string) $this->request->getPost('message');
		$ccEmails     = trim((string) $this->request->getPost('cc_emails'));
		$bccEmails    = trim((string) $this->request->getPost('bcc_emails'));
		$sync         = (int) $this->request->getPost('sync') === 1;

		$errors = [];

		if ($templateCode === '') {
			if ($subject === '') {
				$errors['subject'] = 'Subject is required.';
			}

			if (trim(strip_tags($message)) === '') {
				$errors['message'] = 'Email body is required.';
			}
		}

		if ($ccEmails !== '' && !$this->isValidEmailList($ccEmails)) {
			$errors['cc_emails'] = 'Please enter valid CC email(s).';
		}

		if ($bccEmails !== '' && !$this->isValidEmailList($bccEmails)) {
			$errors['bcc_emails'] = 'Please enter valid BCC email(s).';
		}

		if (!empty($errors)) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => $errors,
				'msg'    => 'Please provide valid input.',
			]);
		}

		$leads = $this->leadModel
			->select('id, first_name, last_name, email')
			->whereIn('id', $leadIds)
			->where('email IS NOT NULL', null, false)
			->where('email !=', '')
			->findAll();

		if (empty($leads)) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => [
					'lead_ids' => 'No valid lead emails found.',
				],
				'msg'    => 'No valid lead emails found.',
			]);
		}

		if ($templateCode !== '') {
			$ctx = $this->ctx();

			$template = $this->db->table('mail_templates')
				->select('id, code, name, is_active')
				->groupStart()
					->groupStart()
						->where('is_active', 1)
						->where('scope', 'common')
						->where('owner_id', 0)
					->groupEnd()
					->orGroupStart()
						->where('is_active', 1)
						->where('scope', 'individual')
						->where('owner_id', (int) ($ctx['user_id'] ?? 0))
					->groupEnd()
				->groupEnd()
				->where('code', $templateCode)
				->get()
				->getRowArray();

			if (!$template) {
				return $this->jsonResponse([
					'error'  => 'Yes',
					'errors' => [
						'template_code' => 'Selected template is invalid or inactive.',
					],
					'msg'    => 'Selected template is invalid or inactive.',
				]);
			}
		}

		$attachments = [];
		$files = $this->request->getFiles();
		$mailFiles = $files['attachments'] ?? null;

		if ($mailFiles) {
			if (!is_array($mailFiles)) {
				$mailFiles = [$mailFiles];
			}

			$uploadPath = WRITEPATH . 'uploads/temp_mail_attachments/';

			if (!is_dir($uploadPath)) {
				@mkdir($uploadPath, 0775, true);
			}

			foreach ($mailFiles as $file) {
				if (!$file || !$file->isValid() || $file->hasMoved()) {
					continue;
				}

				$storedName = $file->getRandomName();
				$file->move($uploadPath, $storedName);

				$attachments[] = [
					'path' => $uploadPath . $storedName,
					'name' => $file->getClientName(),
				];
			}
		}

		$mailService     = new \App\Services\MailService();
		$mailDataService = new \App\Services\MailDataService();

		$sentCount   = 0;
		$failedCount = 0;
		$failedLeads = [];

		foreach ($leads as $row) {
			$leadId = (int) ($row['id'] ?? 0);
			$email  = trim((string) ($row['email'] ?? ''));

			if ($email === '') {
				$failedCount++;
				$failedLeads[] = [
					'lead_id' => $leadId,
					'email'   => '',
					'reason'  => 'Lead email is empty.',
				];
				continue;
			}

			try {
				$vars = $mailDataService->forLead($leadId);

				if (!is_array($vars) || empty($vars)) {
					$vars = [];
				}

				// Optional fallback keys for simpler placeholders
				$vars['lead_id']        = $leadId;
				$vars['customer_email'] = $email;
				$vars['customer_name']  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));

				$salesRepEmail = '';
				if (!empty($vars['salesrep']['sales_rep_email'])) {
					$salesRepEmail = (string) $vars['salesrep']['sales_rep_email'];
				}

				$payload = [
					'customer_email' => $email,
					'sales_rep_email'=> $salesRepEmail,
					'cc'             => $ccEmails,
					'bcc'            => $bccEmails,
					'attachments'    => $attachments,
					'vars'           => $vars,
					'sync'           => $sync,
				];

				if ($templateCode !== '') {
					$payload['template_code'] = $templateCode;

					// Runtime override allowed
					if ($subject !== '') {
						$payload['subject'] = $subject;
					}

					if (trim(strip_tags($message)) !== '') {
						$payload['body_html'] = $message;
						$payload['body_text'] = trim(strip_tags($message));
					}
				} else {
					$payload['to']        = [$email];
					$payload['subject']   = $subject;
					$payload['body_html'] = $message;
					$payload['body_text'] = trim(strip_tags($message));
				}

				$result = $mailService->send($payload);

				if (!empty($result['success'])) {
					$sentCount++;
				} else {
					$failedCount++;
					$failedLeads[] = [
						'lead_id' => $leadId,
						'email'   => $email,
						'reason'  => (string) ($result['error'] ?? 'Unknown error'),
					];
				}
			} catch (\Throwable $e) {
				$failedCount++;
				$failedLeads[] = [
					'lead_id' => $leadId,
					'email'   => $email,
					'reason'  => $e->getMessage(),
				];
			}
		}

		if ($sentCount <= 0) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => [
					'send'         => 'No emails were processed successfully.',
					'failed_leads' => $failedLeads,
				],
				'msg'    => 'No emails were processed successfully.',
			]);
		}

		$msg = $sync
			? $sentCount . ' email(s) sent successfully.'
			: $sentCount . ' email(s) queued successfully.';

		if ($failedCount > 0) {
			$msg .= ' ' . $failedCount . ' failed.';
		}

		return $this->jsonResponse([
			'error'  => 'No',
			'errors' => $failedCount > 0 ? ['failed_leads' => $failedLeads] : '',
			'msg'    => $msg,
		]);
	}

	/**
	 * Validate comma/semicolon/space separated email list.
	 */
	private function isValidEmailList(string $emails): bool
	{
		$parts = preg_split('/[\s,;]+/', $emails) ?: [];

		foreach ($parts as $email) {
			$email = trim((string) $email);
			if ($email === '') {
				continue;
			}

			if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
				return false;
			}
		}

		return true;
	}

    /**
     * Bulk SMS form offcanvas
     */
    public function bulk_leads_sms_form()
	{
		if (!$this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Action not allowed',
			]);
		}

		if (!auth()->user()->can('leads.send_bulk_sms')) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'You are not authorized to send bulk SMS.',
			]);
		}

		$leadIds = $this->getPostedLeadIds();

		if (empty($leadIds)) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Please select valid leads.',
			]);
		}

		$leads = $this->leadModel
			->select('id, first_name, last_name, phone_no, mobile_no')
			->whereIn('id', $leadIds)
			->findAll();

		$ctx = $this->ctx();

		$templates = $this->db->table('sms_templates')
			->select('id, name, code, body')
			->groupStart()
				->groupStart()
					->where('is_active', 1)
					->where('template_type', 'common')
					->where('owner_user_id', 0)
				->groupEnd()
				->orGroupStart()
					->where('is_active', 1)
					->where('template_type', 'individual')
					->where('owner_user_id', (int) ($ctx['user_id'] ?? 0))
				->groupEnd()
			->groupEnd()
			->orderBy('name', 'ASC')
			->get()
			->getResultArray();
		
		$data = [
			'lead_ids'  => array_values(array_unique(array_map('intval', $leadIds))),
			'leads'     => $leads,
			'count'     => count($leads),
			'templates' => $templates,
		];

		return view('Modules\Leads\Views\partial\bulk_leads_sms_form', $data);
	}
	
	public function bulk_leads_sms_send()
	{
		if (!$this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => '',
				'msg'    => 'Action not allowed',
			]);
		}

		if (!auth()->user()->can('leads.send_bulk_sms')) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => '',
				'msg'    => 'You are not authorized to send bulk SMS.',
			]);
		}

		$leadIds = $this->getPostedLeadIds();

		if (empty($leadIds)) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => [
					'lead_ids' => 'Please select valid leads.',
				],
				'msg'    => 'Please select valid leads.',
			]);
		}

		$templateCode = trim((string) $this->request->getPost('template_code'));
		$message      = trim((string) $this->request->getPost('message'));

		$errors = [];

		if ($templateCode === '' && $message === '') {
			$errors['message'] = 'SMS message is required.';
		}

		if (!empty($errors)) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => $errors,
				'msg'    => 'Please provide valid input.',
			]);
		}

		$leads = $this->leadModel
			->select('id, first_name, last_name, phone_no, mobile_no')
			->whereIn('id', $leadIds)
			->findAll();

		if (empty($leads)) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => [
					'lead_ids' => 'No valid leads found.',
				],
				'msg'    => 'No valid leads found.',
			]);
		}

		if ($templateCode !== '') {
			$ctx = $this->ctx();

			$template = $this->db->table('sms_templates')
				->select('id, code, name, is_active')
				->groupStart()
					->groupStart()
						->where('is_active', 1)
						->where('template_type', 'common')
						->where('owner_user_id', 0)
					->groupEnd()
					->orGroupStart()
						->where('is_active', 1)
						->where('template_type', 'individual')
						->where('owner_user_id', (int) ($ctx['user_id'] ?? 0))
					->groupEnd()
				->groupEnd()
				->where('code', $templateCode)
				->get()
				->getRowArray();

			if (!$template) {
				return $this->jsonResponse([
					'error'  => 'Yes',
					'errors' => [
						'template_code' => 'Selected SMS template is invalid or inactive.',
					],
					'msg'    => 'Selected SMS template is invalid or inactive.',
				]);
			}
		}

		$smsService      = new \App\Services\SMSService();
		$mailDataService = new \App\Services\MailDataService();

		$sentCount   = 0;
		$failedCount = 0;
		$failedLeads = [];

		foreach ($leads as $row) {
			$leadId = (int) ($row['id'] ?? 0);

			$phone = trim((string) ($row['mobile_no'] ?? ''));
			if ($phone === '') {
				$phone = trim((string) ($row['phone_no'] ?? ''));
			}

			if ($phone === '') {
				$failedCount++;
				$failedLeads[] = [
					'lead_id' => $leadId,
					'phone'   => '',
					'reason'  => 'Lead phone number is empty.',
				];
				continue;
			}

			try {
				$vars = $mailDataService->forLead($leadId);

				if (!is_array($vars) || empty($vars)) {
					$vars = [];
				}

				// Optional simple fallback keys
				$vars['lead_id']       = $leadId;
				$vars['customer_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
				$vars['phone_no']      = $phone;

				$payload = [
					'to_phone'      => $phone,
					'lead_id'       => $leadId,
					'user_id'       => function_exists('user_id') ? (int) user_id() : null,
					'vars'          => $vars,
				];

				if ($templateCode !== '') {
					$payload['template_code'] = $templateCode;

					// Runtime override allowed
					if ($message !== '') {
						$payload['body'] = $message;
					}
				} else {
					$payload['body'] = $message;
				}

				$result = $smsService->send($payload);

				if (!empty($result['success'])) {
					$sentCount++;
				} else {
					$failedCount++;
					$failedLeads[] = [
						'lead_id' => $leadId,
						'phone'   => $phone,
						'reason'  => (string) ($result['error'] ?? 'Unknown error'),
					];
				}
			} catch (\Throwable $e) {
				$failedCount++;
				$failedLeads[] = [
					'lead_id' => $leadId,
					'phone'   => $phone,
					'reason'  => $e->getMessage(),
				];
			}
		}

		if ($sentCount <= 0) {
			return $this->jsonResponse([
				'error'  => 'Yes',
				'errors' => [
					'send'         => 'No SMS were processed successfully.',
					'failed_leads' => $failedLeads,
				],
				'msg'    => 'No SMS were processed successfully.',
			]);
		}

		$msg = $sentCount . ' SMS processed successfully.';

		if ($failedCount > 0) {
			$msg .= ' ' . $failedCount . ' failed.';
		}

		return $this->jsonResponse([
			'error'  => 'No',
			'errors' => $failedCount > 0 ? ['failed_leads' => $failedLeads] : '',
			'msg'    => $msg,
		]);
	}
	
	
	public function duplicate_leads(){
		
		if (!$this->request->isAJAX() || strtoupper($this->request->getMethod()) !== 'POST') {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Action not allowed',
			]);
		}
		
		$lead_id = (int) $this->request->getPost('lead_id');
		
		$arDuplicateLeads = (new LeadModel())->duplicate_lead($lead_id, 'list' );
		
		return view('Modules\Leads\Views\partial\duplicate_leads_detail', [
			'arDuplicateLeads' => $arDuplicateLeads
		]);
		
	}
	
	public function copy_to_clipboard()
	{
		if (!$this->request->isAJAX()) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'message' 	=> 'Invalid request'
			]);
		}

		$leadId = (int) $this->request->getPost('lead_id');

		if ($leadId <= 0) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'message' 	=> 'Invalid Lead ID'
			]);
		}
		
		$arLead = $this->leadModel->lead_info( $leadId );
		
		if (!$arLead) {
			return $this->jsonResponse([
				'error'  	=> 'Yes',
				'message' => 'Lead not found'
			]);
		}

		return $this->jsonResponse([
			'error'  	=> 'No',
			'data'   	=> $arLead
		]);
	}
	
}

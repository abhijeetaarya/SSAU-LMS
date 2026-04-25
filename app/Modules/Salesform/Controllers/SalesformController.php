<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Leads\Services\LeadOptionsService;
use Config\MasterMeta;
use Modules\Master\Services\SalesformAccessService;
use Modules\Master\Services\SalesformAccessPolicy;
use App\Services\DynamicFormService;
use Modules\Master\Models\CustomField\CustomFieldModel;
use Modules\Consent\Models\ConsentFormModel;
use Modules\Consent\Models\ConsentInstanceModel;
use Modules\Salesform\Models\PaymentModel;
use Modules\Salesform\Models\LeadTaskReminderModel;

class SalesformController extends BaseController
{
	protected $leads_model;
	protected $salesform_model;
	protected $leads_system_model;
	protected $leads_product_model;
	protected $product_model_model;
	protected $opt;
	protected $validate_form;
	
	protected array $sectionOrder = [
		'sale_detail',
        'customer_detail',
        'consent',
        'electricity_detail',
		'system_specification',
        'installation_detail',
        'payment_detail',
		'pre_approval',
		'supplier_installer_detail',
		'invoice_detail',
		'pv_stc_detail',
		'bty_stc_detail',
		'grid_connection',
		'tasks',
		'remarks_for_all',
		'self_remarks',
		'ipp_remarks',
		'managers_corner',
		'document_reposetory',
		'salesrep_commission',
		'customer_complaint'
    ];

	protected array $sectionViews = [
		'sale_detail'        	=> '\Modules\Salesform\Views\salesform_section\sale_detail',
        'customer_detail'      	=> '\Modules\Salesform\Views\salesform_section\customer_detail',
        'consent'      			=> '\Modules\Salesform\Views\salesform_section\customer_consent',
        'system_specification' 	=> '\Modules\Salesform\Views\salesform_section\system_specification',
        'installation_detail'  	=> '\Modules\Salesform\Views\salesform_section\installation_detail',
        'electricity_detail'   	=> '\Modules\Salesform\Views\salesform_section\electricity_detail',
        'pricing_detail'       	=> '\Modules\Salesform\Views\salesform_section\pricing_detail',
        'payment_detail'       	=> '\Modules\Salesform\Views\salesform_section\payment_detail',
        'pre_approval'       	=> '\Modules\Salesform\Views\salesform_section\pre_approval',
        'supplier_installer_detail'  	=> '\Modules\Salesform\Views\salesform_section\supplier_installer_detail',
        'pv_stc_detail'       	=> '\Modules\Salesform\Views\salesform_section\pv_stc_detail',
        'bty_stc_detail'       	=> '\Modules\Salesform\Views\salesform_section\bty_stc_detail',
        'grid_connection'       => '\Modules\Salesform\Views\salesform_section\grid_connection',
		'tasks'          	 	=> '\Modules\Salesform\Views\salesform_section\tasks',
        'remarks_for_all'       => '\Modules\Salesform\Views\salesform_section\remarks_for_all',
        'self_remarks'      	=> '\Modules\Salesform\Views\salesform_section\self_remarks',
        'ipp_remarks'       	=> '\Modules\Salesform\Views\salesform_section\ipp_remarks',
        'managers_corner'       => '\Modules\Salesform\Views\salesform_section\managers_corner',
        'document_reposetory'   => '\Modules\Salesform\Views\salesform_section\document_reposetory',
		'invoice_detail'        => '\Modules\Salesform\Views\salesform_section\invoices',
		'customer_complaint'    => '\Modules\Salesform\Views\salesform_section\complaint',
		'salesrep_commission'   => '\Modules\Salesform\Views\salesform_section\salesrep_commission',
    ];
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->leads_model 			= model('\Modules\Leads\Models\LeadModel', true, $this->db);
		$this->salesform_model 		= model('\Modules\Salesform\Models\SalesformModel', true, $this->db);
		$this->leads_system_model 	= model('\Modules\Salesform\Models\LeadSystemModel', true, $this->db);
		$this->leads_product_model 	= model('\Modules\Salesform\Models\LeadProductModel', true, $this->db);
		$this->product_model_model 	= model('\Modules\Master\Models\Product\ProductModelModel', true, $this->db);
		$this->opt 					= new LeadOptionsService();
		
	}
	
	private function dropdown_values(){
		
		$this->data['arTitles'] 		= $this->opt->titles();
		$this->data['arStates'] 		= $this->opt->states();
		$this->data['arBusinessType'] 	= $this->opt->business_type();
		$this->data['arLeadType'] 		= $this->opt->lead_type();
		$this->data['arSolarRebate'] 	= $this->opt->solar_rebate();
		$this->data['arSolarVICStatus'] = $this->opt->solarvic_status();
		$this->data['arEleDistributor'] = $this->opt->electricity_distributor();
		$this->data['arEleRetailer'] 	= $this->opt->electricity_retailer();
		$this->data['arOfficeUsers'] 	= $this->opt->officeUsers();
		
	}
	
    public function index(int $leadId){
		
        $this->data['lead_id'] = $leadId;
		
		// $svc = new \App\Services\TaskAssignmentService($this->db);
		// $svc->handleEvent($leadId, 'status_change', (int) user_id());
		// echo "HI";die;
		
        $userId = (int) user_id();
        $roleId = (int) user_group_id($this->userGroup);

        $this->dropdown_values();

        $sale 	= (array) ($this->salesform_model->lead_information($leadId) ?? []);
		
        $base   = new SalesformAccessService($userId, $roleId, $this->userGroup);
        $policy = new SalesformAccessPolicy($base, $sale);

        $sections 	= [];
        $perm 		= [];
        foreach ($this->sectionOrder as $k) {
            $lvl = $policy->sectionLevel($k);
			if ($lvl < 1) {
				continue; // no view access → skip completely
			}
			$sections[] = $k;
            $perm[$k] = [
                'view'  => true,
				'edit'  => $lvl === 2,
				'level' => $lvl,
            ];
        }

        $this->data['arInfo']       = $sale;
		//echo "<pre>";print_r($this->data['arInfo']);die;
        $this->data['base']         = $base;
        $this->data['policy']       = $policy;
        $this->data['sections'] 	= $sections;
        $this->data['sectionsPerm'] = $perm;

        $this->data['phptojs'] = $this->phptojs->put([]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view("\Modules\Salesform\Views\salesform", $this->data);
    }
	
	/**
     * GET /salesform/section/{leadId}/{sectionKey}
     * Returns ONLY that section HTML (AJAX)
     */
    public function section(int $leadId, string $sectionKey)
    {
        if (!in_array($sectionKey, $this->sectionOrder, true)) {
            return $this->response->setStatusCode(404)->setBody('Invalid section');
        }
		
		$phptojs	= [];
        $userId 	= (int) user_id();
        $roleId 	= (int) user_group_id($this->userGroup);
		
		
		
        $this->dropdown_values();

        $sale 	= (array) ($this->salesform_model->lead_information($leadId) ?? []);
		//echo "<pre>";print_r($sale);die;
        $base   = new SalesformAccessService($userId, $roleId, $this->userGroup);
        $policy = new SalesformAccessPolicy($base, $sale);

        if (!$policy->canReadSection($sectionKey)) {
            return $this->response->setStatusCode(403)->setBody('Access denied');
        }
		
		$canEdit = $policy->canWriteSection($sectionKey);
		
		$phptojs['lead_id'] = $leadId;
		$phptojs['canEdit'] = $canEdit;
		$phptojs['baseURL'] = base_url();
		
		
		if( $sectionKey == "sale_detail"){

			$this->data['arCaseStatus'] = $this->db->table('tbl_case_status')
				->select('id, case_status')
				->where('status', 1)
				->orderBy('id')
				->get()->getResultArray();

			$this->data['arSalesReps'] 	= $this->opt->officeUsers();
			$this->data['arPitUsers'] 	= $this->opt->PITUsers();

			// Department dropdown: groups that have individual statuses
			$this->data['arDeptGroups'] = $this->db->table('groups g')
				->distinct()
				->select('g.id, g.display_name')
				->join('individual_status s', 's.role_id = g.id AND s.is_active = 1')
				->orderBy('g.display_name')
				->get()->getResultArray();

			// Individual status per role
			$currentRoleId = (int) user_group_id($this->userGroup);
			$indStatusModel = new \Modules\Master\Models\IndividualStatusModel();
			$this->data['arIndividualStatus'] = $indStatusModel->activeForRole($currentRoleId);
			$this->data['currentRoleId'] = $currentRoleId;
			$this->data['isManager'] = in_array($this->userGroup, ['superadmin', 'manager']);

			// Current user's individual status on this lead
			$myStatus = $this->db->table('tbl_lead_individual_status')
				->select('status_id')
				->where(['lead_id' => $leadId, 'role_id' => $currentRoleId])
				->get()->getRow();
			$this->data['myCurrentStatusId'] = $myStatus ? (int) $myStatus->status_id : 0;

			// All roles' current statuses for this lead (for manager badge display)
			if ($this->data['isManager']) {
				$this->data['leadRoleStatuses'] = $this->db->table('tbl_lead_individual_status lis')
					->select('lis.role_id, lis.status_id, s.status_name, s.status_color, g.display_name as role_name, u.alias_name as updated_by_name, lis.updated_at')
					->join('individual_status s', 's.id = lis.status_id', 'left')
					->join('groups g', 'g.id = lis.role_id', 'left')
					->join('users_list u', 'u.id = lis.updated_by', 'left')
					->where('lis.lead_id', $leadId)
					->orderBy('g.display_name')
					->get()->getResultArray();
			}

		}else if( $sectionKey == "system_specification"){

			$this->data['arSystem'] = $this->leads_system_model->lead_system_detail( $leadId );

			// Load Pylon design data if integrated
			$this->data['pylonDesign'] = null;
			if (($this->data['appConfig']->pylon_integrated ?? '') === 'Yes') {
				$pylonProject = (new \Modules\Pylon\Models\PylonProjectModel())->where('lead_id', $leadId)->first();
				if ($pylonProject && !empty($pylonProject['pylon_project_id'])) {
					$pylonDesigns = (new \Modules\Pylon\Models\PylonSolarDesignModel())->getByProjectId($pylonProject['pylon_project_id']);
					$this->data['pylonDesign'] = [
						'project' => $pylonProject,
						'designs' => $pylonDesigns,
					];
				}
			}

		}else if( $sectionKey == "installation_detail"){

			$formService 					= new DynamicFormService();
			$stageId   						= $this->leads_product_model->unique_product_ids( $leadId ) ?? [];

			$this->data['customFormHtml'] 	= $formService->renderInstallationFields('installation_detail', $stageId, $leadId, $effectiveDate=null);

		}else if( $sectionKey == "supplier_installer_detail"){

			$this->data['installers'] = $this->db->table('tbl_installer')
				->select('id, alias_name, accreditation_no, license_no')
				->where('status', 1)
				->orderBy('alias_name')
				->get()->getResultArray();

			$this->data['suppliers'] = $this->db->table('tbl_suppliers')
				->select('id, name')
				->where('status', 1)
				->orderBy('name')
				->get()->getResultArray();

			$this->data['supplierRows'] = $this->db->table('tbl_lead_supplier_detail sd')
				->select('sd.*, s.name as supplier_name, u.alias_name as added_by_name')
				->join('tbl_suppliers s', 's.id = sd.supplier_id', 'left')
				->join('users_list u', 'u.id = sd.added_by', 'left')
				->where('sd.lead_id', $leadId)
				->orderBy('sd.id', 'DESC')
				->get()->getResultArray();

			$this->data['electricians'] = [];
			if (!empty($sale['installer_id'])) {
				if ($this->db->tableExists('tbl_installer_employee')) {
					$this->data['electricians'] = $this->db->table('tbl_installer_employee')
						->select('id, CONCAT_WS(" ", first_name, last_name) as name')
						->where('installer_id', (int)$sale['installer_id'])
						->where('status', 1)
						->orderBy('first_name')
						->get()->getResultArray();
				}
			}

			// Inverter serial numbers
			$this->data['serialNumbers'] = $this->db->table('tbl_lead_inverter_serial sn')
				->select('sn.*, u.alias_name as added_by_name')
				->join('users_list u', 'u.id = sn.added_by', 'left')
				->where('sn.lead_id', $leadId)
				->orderBy('sn.id', 'DESC')
				->get()->getResultArray();

			// BS API sent-by user name
			$this->data['bsApiSentByName'] = '';
			if (!empty($sale['bs_api_sent_by'])) {
				$u = $this->db->table('users_list')->select('alias_name')->where('id', (int)$sale['bs_api_sent_by'])->get()->getRow();
				$this->data['bsApiSentByName'] = $u->alias_name ?? '';
			}

			// Active integration accounts
			$this->data['integrationAccounts'] = $this->db->table('integration_accounts')
				->where('is_active', 1)
				->orderBy('id', 'ASC')
				->get()->getResultArray();
		
		}else if( $sectionKey == "consent"){
			
			$module = "leads";
			
			$instances = (new ConsentInstanceModel())->consent_by_lead( $leadId );

			$forms = (new ConsentFormModel())->where('status','published')->orderBy('title')->findAll();
			
			$this->data = array_merge($this->data, compact('module','instances','forms'));
			
		}else if( $sectionKey == "payment_detail"){
			
			$this->data['arPaymentDetail']	= ( new PaymentModel())->payment_detail( $leadId );
			
		}else if( $sectionKey == "remarks_for_all"){
			
			$this->data['arRemarks']	= $this->salesform_model->remarks_list($leadId, $type="remarks_for_all");
			
		}else if( $sectionKey == "self_remarks"){
			
			$this->data['arRemarks']	= $this->salesform_model->remarks_list($leadId, $type="self_remarks");
			
		}else if( $sectionKey == "ipp_remarks"){
			
			$this->data['arRemarks']	= $this->salesform_model->remarks_list($leadId, $type="ipp_remarks");
			
		}else if( $sectionKey == "managers_corner"){
			
			$this->data['arRemarks']	= $this->salesform_model->remarks_list($leadId, $type="managers_corner");
			
		}else if( $sectionKey == "document_reposetory"){
			
			$docCats = $this->opt->getDocCategory();

			if (empty($docCats)) {
				$docCats = [];
			}

			if (isset($docCats[0]) && is_array($docCats[0]) && array_key_exists('id', $docCats[0])) {
				$this->data['arDocCat'] = $docCats;
			} else {
				$tmp = [];
				foreach ((array)$docCats as $id => $name) {
					$tmp[] = [
						'id'     => (int)$id,
						'name'   => (string)$name,
						'status' => 1,
					];
				}
				$this->data['arDocCat'] = $tmp;
			}

			$access = new \App\Services\DocAccessService($this->db);

			// Collect all active cat IDs and preload permissions in 2 queries
			$allCatIds = [];
			foreach ($this->data['arDocCat'] as $r) {
				$catId = (int)($r['id'] ?? 0);
				if ($catId && (!isset($r['status']) || (int)$r['status'] === 1)) {
					$allCatIds[] = $catId;
				}
			}
			$access->preloadPermissions($allCatIds, $userId);

			$allowedView   = [];
			$allowedUpload = [];
			$allowedDelete = [];

			foreach ($allCatIds as $catId) {
				if ($access->canView($catId, $userId)) {
					$allowedView[] = $catId;
				}
				if ($access->canUpload($catId, $userId)) {
					$allowedUpload[] = $catId;
				}
				if ($access->canDelete($catId, $userId)) {
					$allowedDelete[] = $catId;
				}
			}
			
			$this->data['allowedDocTypesView']   = $allowedView;
			$this->data['allowedDocTypesUpload'] = $allowedUpload;
			$this->data['allowedDocTypesDelete'] = $allowedDelete;

			$svc = new \App\Services\LeadDocumentService(
				$this->db,
				new \Modules\Salesform\Models\LeadFileModel(),
				$access,
				service('s3')
			);

			$this->data['arFiles'] = $svc->listLeadFiles($leadId, $userId, $allowedView);
			
			$sid = 0;
			if (isset($sale['selected_system'])) {
				$sid = (int)$sale['selected_system'];
			}
			if (!$sid) {
				$row = $this->db->table('tbl_sale_lead')
					->select('selected_system')
					->where('lead_id', $leadId)
					->get()->getRowArray();
				$sid = (int)($row['selected_system'] ?? 0);
			}

			$docProdSvc = new \App\Services\DocCategoryProduct($this->db);

			// if $sid==0 => lead-only, else lead+sid (handled inside service)
			$check = $docProdSvc->requiredChecklist($leadId, $sid, $allowedView, 3);

			$this->data['requiredDocs'] = $check['requiredDocs'];
			$this->data['requiredDocsByGroup'] = $check['groups'];
			$this->data['selected_sid'] = $sid;
			
			$phptojs['arDocCat']             = $this->data['arDocCat'];
			$phptojs['allowedDocTypesUpload']= $allowedUpload;
			$phptojs['allowedDocTypesDelete']= $allowedDelete;
			
		}else if( $sectionKey == "tasks"){
			
			
			$builder = $this->db->table('tbl_lead_tasks lt')
				->select('
					lt.*,
					tm.task_name,
					tm.task_desc,
					tm.default_due_days,
					tm.sort_order,
					u.alias_name as completed_by
				')
				->join('tbl_task_master tm', 'tm.id = lt.task_id', 'inner')
				->join('users_list u', 'u.id = lt.completed_by', 'LEFT OUTER')
				->join(
					'tbl_task_master_groups tmg',
					'tmg.task_id = tm.id AND tmg.user_group_id = ' . (int) $roleId,
					'left'
				)
				->where('lt.lead_id', $leadId)
				->where('tm.is_active', 1)
				->groupStart()
					->where('tm.is_default_all_leads', 1)
					->orWhere('tmg.id IS NOT NULL', null, false)
				->groupEnd()
				->orderBy('lt.status', 'ASC')
				->orderBy('tm.sort_order', 'ASC')
				->orderBy('lt.id', 'ASC');

			$rows = $builder->get()->getResultArray();

			// ------------------------------
			// Reminder flags per lead_task_id
			// ------------------------------
			$reminderModel = new LeadTaskReminderModel();
			$userId        = (int) user_id();

			// [lead_task_id => true] if this user sees any reminder (their own or public)
			$reminderFlags = $reminderModel->getVisibleReminderFlagsForLead($leadId, $userId);

			$openTasks   = [];
			$closedTasks = [];

			foreach ($rows as $row) {

				$ltId = (int) $row['id'];

				// Attach has_reminder flag for UI (bell icon)
				$row['has_reminder'] = !empty($reminderFlags[$ltId]) ? 1 : 0;

				// completed / skipped / cancelled => closed
				if (in_array($row['status'], ['completed', 'skipped', 'cancelled'], true)) {
					$closedTasks[] = $row;
				} else {
					$openTasks[] = $row; // pending / in_progress
				}
			}

			$this->data['tasksOpen']   = $openTasks;
			$this->data['tasksClosed'] = $closedTasks;

		}else if( $sectionKey == "customer_complaint"){

			$ticketModel = new \Modules\Complaint\Models\TicketModel();
			$this->data['tickets'] = $ticketModel->filteredList(['search' => '', 'status' => 'all', 'sales_rep_id' => null]);
			// Filter to this lead only
			$leadTickets = [];
			foreach ($this->data['tickets'] as $t) {
				if ((int)($t['lead_id'] ?? 0) === $leadId) {
					$leadTickets[] = $t;
				}
			}
			$this->data['tickets'] = $leadTickets;

			$this->data['sources']  = (new \Modules\Complaint\Services\TicketService())->getSources();
			$this->data['purposes'] = (new \Modules\Complaint\Services\TicketService())->getPurposes();
			$this->data['statuses'] = (new \Modules\Complaint\Services\TicketService())->getStatuses();
			$this->data['users']    = $this->db->table('users_list')->select('id, alias_name')->where('active', 1)->orderBy('alias_name')->get()->getResultArray();

			$officeRoles = ['superadmin','manager','admin','account','installer'];
			$this->data['isOffice'] = in_array($this->userGroup, $officeRoles, true);

		}else if( $sectionKey == "invoice_detail"){

			// All invoices for this lead
			$this->data['invoices'] = $this->db->table('tbl_lead_payment_detail p')
				->select("p.*, s.name as supplier_name, i.alias_name as installer_name, e.name as extras_name, u.alias_name as created_by_name")
				->join('tbl_suppliers s', 's.id = p.supplier_id', 'left')
				->join('tbl_installer i', 'i.id = p.installer_id', 'left')
				->join('tbl_invoice_extras e', 'e.id = p.extras_id', 'left')
				->join('users_list u', 'u.id = p.created_by', 'left')
				->where('p.lead_id', $leadId)
				->orderBy('p.id', 'DESC')
				->get()->getResultArray();

			$this->data['inv_suppliers']  = $this->db->table('tbl_suppliers')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();
			$this->data['inv_installers'] = $this->db->table('tbl_installer')->select('id, alias_name')->where('status', 1)->orderBy('alias_name')->get()->getResultArray();
			$this->data['inv_extras']     = $this->db->table('tbl_invoice_extras')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();
			$this->data['inv_methods']    = $this->db->table('tbl_payment_method')->select('id, payment_method')->where('status', 1)->orderBy('display_order')->get()->getResultArray();

		}else if( $sectionKey == "pv_stc_detail" || $sectionKey == "bty_stc_detail"){

			$stcType = ($sectionKey === 'pv_stc_detail') ? 'panel' : 'battery';
			$this->data['stcType'] = $stcType;
			$this->data['stcData'] = $this->db->table('tbl_lead_stc_detail')
				->where('lead_id', $leadId)
				->where('stc_type', $stcType)
				->get()->getRowArray() ?? [];
			$this->data['suppliers'] = $this->db->table('tbl_suppliers')
				->where('status', 1)
				->orderBy('name')
				->get()->getResultArray();

			// Get STC counts from system detail
			$sys = $this->db->table('tbl_lead_system_detail')
				->select($stcType === 'panel' ? 'no_stc, stc_rate, stc_price' : 'no_battery_stc, battery_stc_rate, battery_stc_price')
				->where('lead_id', $leadId)
				->limit(1)
				->get()->getRowArray();
			$this->data['systemStc'] = $sys ?? [];

		}else if ($sectionKey == 'salesrep_commission') {

			$db = db_connect();
			$payments = $db->table('tbl_sales_rep_payment p')
				->select('p.*, u.alias_name as added_by_name')
				->join('users_list u', 'u.id = p.added_by', 'left')
				->where('p.lead_id', $leadId)
				->orderBy('p.id', 'DESC')
				->get()->getResultArray();

			$commissionAmount = (float) ($sale['commission_amount'] ?? 0);
			$totalPaid = 0;
			foreach ($payments as $p) {
				$totalPaid += (float) ($p['paid_amount'] ?? 0);
			}

			$this->data['payments'] = $payments;
			$this->data['summary']  = [
				'commission' => $commissionAmount,
				'ttl_paid'   => $totalPaid,
				'balance'    => $commissionAmount - $totalPaid,
			];

		}

		$this->data['phptojs'] = $this->phptojs->put($phptojs);
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
        // return section view (your existing section file)
        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setBody(view($this->sectionViews[$sectionKey], array_merge($this->data, [
                'lead_id'   => $leadId,
                'arInfo'    => $sale,
                'base'      => $base,
                'policy'    => $policy,
                'canEdit'   => $canEdit,
            ])));
    }
	
	public function salesform_post(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$leadId     			= (int) $this->request->getPost('lead_id');
		$action 				= $this->request->getPost('action');
		$this->validate_form 	= (bool)$this->request->getPost('validate_form');
		
		
		if (!$leadId) {
			return $this->response->setStatusCode(422)->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> ['lead_id' => 'lead_id required'],
				'message' 			=> 'Validation failed',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);
		}
		
		// load lead info (used by conditions engine)
		$sale 	= (array) ($this->salesform_model->lead_information($leadId) ?? []);

		// Capture old values for automation triggers
		$_oldFeedback = $sale['feedback'] ?? '';
		$_oldStatus   = $sale['status'] ?? '';

		$userId = (int) user_id();
        $roleId = (int) user_group_id($this->userGroup);

		$base   = new \Modules\Master\Services\SalesformAccessService($userId, $roleId);
		$policy = new \Modules\Master\Services\SalesformAccessPolicy($base, $sale);
		
		$rules 		= [];
		$messages 	= [];
		
		if ( $policy->canWriteSection('customer_detail')) {
			
			$rules['title'] = [
				'label'  => 'Title',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['first_name'] = [
				'label'  => 'First name',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['last_name'] = [
				'label'  => 'Last name',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
		
			$rules['phone_no'] = [
				'label'  => 'Last name',
				'rules'  => ($this->validate_form ? 'required_without[mobile_no]' : 'permit_empty'),
				'errors' => [
					'required' 			=> '{field} is required',
					"required_without" 	=> "Phone No. OR Mobile No. is required"
				],
			];
			
			$rules['mobile_no'] = [
				'label'  => 'Last name',
				'rules'  => ($this->validate_form ? 'required_without[phone_no]' : 'permit_empty'),
				'errors' => [
					'required' 			=> '{field} is required',
					"required_without" 	=> "Phone No. OR Mobile No. is required"
				],
			];
			
			if( $this->request->getPost('email') != "" ){
				$rules['email'] = [
					'label'  => 'Email',
					'rules'  => ($this->validate_form ? 'valid_emails' : 'permit_empty'),
					'errors' => [
						'valid_emails' => '{field} field must contain all valid email addresses',
					],
				];
			}
			
			$rules['address'] = [
				'label'  => 'Address',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['suburb'] = [
				'label'  => 'suburb',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['state'] = [
				'label'  => 'state',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['postcode'] = [
				'label'  => 'Postcode',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			// $rules['name_to_printed'] = [
				// 'label'  => 'Name on paperwork',
				// 'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				// 'errors' => [
					// 'required' => '{field} is required',
				// ],
			// ];
			
			if( $this->request->getPost('copy_address') != "Yes" ){
				
				$rules['install_address'] = [
					'label'  => 'Install address',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['install_suburb'] = [
					'label'  => 'Install suburb',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['install_state'] = [
					'label'  => 'Install state',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['install_postcode'] = [
					'label'  => 'Install postcode',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
			
			}
			
			$rules['system_type'] = [
				'label'  => 'System type',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
		
			if($this->request->getPost('system_type') == "Commercial"){
				
				$rules['business_name'] = [
					'label'  => 'Business name',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['trading_as'] = [
					'label'  => 'Trading as',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['abn'] = [
					'label'  => 'ABN',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['business_type'] = [
					'label'  => 'Business type',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
			}
			
			$rules['is_existing_system'] = [
				'label'  => 'Is this system',
				'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			if($this->request->getPost('is_existing_system') == "Yes"){
				
				$rules['existing_system_size'] = [
					'label'  => 'Existing system size',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['existing_no_panels'] = [
					'label'  => 'No. of panels',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['existing_inverter_size'] = [
					'label'  => 'Existing inverter size',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['existing_battery_size'] = [
					'label'  => 'Existing battery size',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['old_system_action'] = [
					'label'  => 'Add/Remove existing system',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
			}
			
			if($this->request->getPost('rebate_applied') == "Yes"){
				
				$rules['solar_rebate'] = [
					'label'  => 'Rebate type',
					'rules'  => ($this->validate_form ? 'required' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
			}
			
		}
		
		if ( $policy->canWriteSection('electricity_detail')) {
			
			$rules['nmi_no'] = [
				'label'  => 'NMI No.',
				'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['meter_no'] = [
				'label'  => 'Meter No.',
				'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['meter_phase'] = [
				'label'  => 'Meter phase',
				'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['ele_retailer'] = [
				'label'  => 'Electricity retailer',
				'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			$rules['ele_distributor'] = [
				'label'  => 'Electricity distributor',
				'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
		}
		
		if ( $this->validate_form && $policy->canWriteSection('installation_detail')) {

			$formService = new DynamicFormService();

			$moduleKey   = 'installation_detail';
			$stageIds    = [1, 2, 3];
			$postData    = $this->request->getPost();
			$effectiveDate   = $postData['quotation_date'] ?? date('Y-m-d');

			$installation = $formService->getValidationRulesWithMessages(
				$moduleKey,
				$stageIds,
				$postData,
				$effectiveDate
			);

			$rules    = array_merge($rules, $installation['rules']);
			$messages = array_merge($messages, $installation['messages'] ?? []);

		}
		
		if ( $policy->canWriteSection('pre_approval')) {
			
			$rules['pre_approval_applied'] = [
				'label'  => 'Is applied',
				'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
				'errors' => [
					'required' => '{field} is required',
				],
			];
			
			if($this->request->getPost('pre_approval_applied') == "Yes"){
				
				$rules['pre_approval_no'] = [
					'label'  => 'Pre-approval No.',
					'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['pre_approval_apply_date'] = [
					'label'  => 'Applied date',
					'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['pre_approval_expiry_date'] = [
					'label'  => 'Valid upto',
					'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
				$rules['pre_approval_applied_by'] = [
					'label'  => 'Applied by',
					'rules'  => ($this->validate_form ? 'required|trim' : 'permit_empty'),
					'errors' => [
						'required' => '{field} is required',
					],
				];
				
			}
			
		}
		
		if(!empty($rules)){
			$this->validation->setRules($rules, $messages);
			if (! $this->validation->withRequest($this->request)->run()) {
				return $this->jsonResponse([
					'error'   => 'Yes',
					'errors'  => $this->validation->getErrors(),
					'message' => 'Form not saved. Please check and provide all required fields',
				]);
			}
		}		
		
		$arLeadInfo = [];
		$arSaleInfo = [];
		if ( $policy->canWriteSection('customer_detail')) {
			
			$arLeadInfo['title'] 			= $this->request->getPost('title');
			$arLeadInfo['first_name'] 		= clean_data($this->request->getPost('first_name'));
			$arLeadInfo['last_name'] 		= clean_data($this->request->getPost('last_name'));
			$arLeadInfo['email']			= clean_data($this->request->getPost('email'));
			$arLeadInfo['phone_no']			= clean_data($this->request->getPost('phone_no'));
			$arLeadInfo['mobile_no']		= clean_data($this->request->getPost('mobile_no'));
			$arLeadInfo['address']			= clean_data($this->request->getPost('address'));
			$arLeadInfo['suburb']			= clean_data($this->request->getPost('suburb'));
			$arLeadInfo['state']			= clean_data($this->request->getPost('state'));
			$arLeadInfo['postcode']			= clean_data($this->request->getPost('postcode'));
			$arLeadInfo['lead_cat']			= $this->request->getPost('system_type');
			if($this->request->getPost('sales_rep_id') != ""){
				$arLeadInfo['sales_rep_id']		= $this->request->getPost('sales_rep_id');
			}
			$arSaleInfo['address_copied'] 		= clean_data($this->request->getPost('copy_address'));
			$arSaleInfo['name_to_printed'] 		= clean_data($this->request->getPost('name_to_printed'));
			$arSaleInfo['install_address'] 		= clean_data($this->request->getPost('install_address'));
			$arSaleInfo['install_suburb'] 		= clean_data($this->request->getPost('install_suburb'));
			$arSaleInfo['install_state'] 		= clean_data($this->request->getPost('install_state'));
			$arSaleInfo['install_postcode'] 	= clean_data($this->request->getPost('install_postcode'));
			$arSaleInfo['system_type'] 			= clean_data($this->request->getPost('system_type'));
			$arSaleInfo['business_name'] 		= clean_data($this->request->getPost('business_name'));
			$arSaleInfo['trading_as'] 			= clean_data($this->request->getPost('trading_as'));
			$arSaleInfo['abn'] 					= clean_data($this->request->getPost('abn'));
			$arSaleInfo['business_type'] 		= clean_data($this->request->getPost('business_type'));
			$arSaleInfo['rebate_applied'] 		= clean_data($this->request->getPost('rebate_applied'));
			$arSaleInfo['solar_rebate'] 		= clean_data($this->request->getPost('solar_rebate'));
			$arSaleInfo['solar_vic_id'] 		= clean_data($this->request->getPost('solar_vic_id'));
			$arSaleInfo['date_uploaded'] 		= mysql_date($this->request->getPost('date_uploaded'));
			$arSaleInfo['rebate_approved_date'] = mysql_date($this->request->getPost('rebate_approved_date'));
			$arSaleInfo['rebate_expiry_date'] 	= mysql_date($this->request->getPost('rebate_expiry_date'));
			$arSaleInfo['solarvic_status'] 		= clean_data($this->request->getPost('solarvic_status'));
			$arSaleInfo['is_existing_system'] 	= clean_data($this->request->getPost('is_existing_system'));
			$arSaleInfo['existing_system_size'] 	= clean_data($this->request->getPost('existing_system_size'));
			$arSaleInfo['existing_no_panels'] 		= clean_data($this->request->getPost('existing_no_panels'));
			$arSaleInfo['existing_inverter_size'] 	= clean_data($this->request->getPost('existing_inverter_size'));
			$arSaleInfo['existing_battery_size'] 	= clean_data($this->request->getPost('existing_battery_size'));
			$arSaleInfo['old_system_action'] 		= clean_data($this->request->getPost('old_system_action'));
			
		}
		
		if ( $policy->canWriteSection('electricity_detail')) {
			$arSaleInfo['nmi_no'] 			= clean_data($this->request->getPost('nmi_no'));
			$arSaleInfo['meter_no'] 		= clean_data($this->request->getPost('meter_no'));
			$arSaleInfo['meter_phase'] 		= clean_data($this->request->getPost('meter_phase'));
			$arSaleInfo['ele_retailer'] 	= clean_data($this->request->getPost('ele_retailer'));
			$arSaleInfo['ele_distributor'] 	= clean_data($this->request->getPost('ele_distributor'));
		}
		
		$this->db->transStart();
		
		if ( $policy->canWriteSection('installation_detail')) {
			
			$formService = new DynamicFormService();
			
			$moduleKey   = 'installation_detail';
			$stageIds    = [1, 2, 3];
			$postData    = $this->request->getPost();
			$quoteDate   = $postData['quotation_date'] ?? date('Y-m-d');
			
			$formService->saveValues(
				$moduleKey,
				$leadId,
				$postData,
				$stageIds,
				user_id(),
				$quoteDate
			);
			
		}
		
		if ( $policy->canWriteSection('sale_detail')) {

			$arSaleInfo['sale_date']					= mysql_date($this->request->getPost('sale_date'));
			$arSaleInfo['welcome_call_date']			= mysql_date($this->request->getPost('welcome_call_date'));
			$arSaleInfo['paper_work_date']				= mysql_date($this->request->getPost('paper_work_date'));
			$arSaleInfo['quotation_no']				= $this->request->getPost('quotation_no');
			$arSaleInfo['agree_no']					= $this->request->getPost('agree_no');
			$arSaleInfo['status']						= (int) $this->request->getPost('case_status');
			$arSaleInfo['scheduled_install_date']		= mysql_date($this->request->getPost('scheduled_install_date'));
			$arSaleInfo['install_date']				= mysql_date($this->request->getPost('install_date'));
			$arLeadInfo['sales_rep_id']				= (int) $this->request->getPost('sales_rep_id');
		}

		if ( $policy->canWriteSection('pre_approval')) {

			$arSaleInfo['pre_approval_applied'] 		= $this->request->getPost('pre_approval_applied');
			if($this->request->getPost('pre_approval_applied') == "Yes"){
				$arSaleInfo['pre_approval_no']				= $this->request->getPost('pre_approval_no');
				$arSaleInfo['pre_approval_apply_date']		= mysql_date($this->request->getPost('pre_approval_apply_date'));
				$arSaleInfo['pre_approval_expiry_date']		= mysql_date($this->request->getPost('pre_approval_expiry_date'));
				$arSaleInfo['pre_approval_approved_size']	= $this->request->getPost('pre_approval_approved_size');
				$arSaleInfo['pre_approval_export_limit']	= $this->request->getPost('pre_approval_export_limit');
				$arSaleInfo['pre_approval_applied_by']		= $this->request->getPost('pre_approval_applied_by');
			}
		}
		
		if ( $policy->canWriteSection('grid_connection')) {
			
			$arSaleInfo['service_order_no'] 			= $this->request->getPost('service_order_no');
			$arSaleInfo['grid_applied_date']			= mysql_date($this->request->getPost('grid_applied_date'));
			$arSaleInfo['grid_completed_date']			= mysql_date($this->request->getPost('grid_completed_date'));
			$arSaleInfo['retailer_rejection_received']	= $this->request->getPost('retailer_rejection_received');
			$arSaleInfo['rejection_comment']			= $this->request->getPost('rejection_comment');
			$arSaleInfo['confirmation_email_uploaded']	= $this->request->getPost('confirmation_email_uploaded');
			$arSaleInfo['thanku_doc_sent_date']			= mysql_date($this->request->getPost('thanku_doc_sent_date'));
			$arSaleInfo['install_paper_rec_date']		= mysql_date($this->request->getPost('install_paper_rec_date'));
			
		}
		
		
		if(!empty($arLeadInfo)){
			$this->crud->update('leads', $arLeadInfo, [
				'id' => $leadId
			]);
		}
		
		if(!empty($arSaleInfo)){
			if( $this->crud->is_exist(['lead_id' => $leadId], 'tbl_sale_lead')){
				$this->crud->update('tbl_sale_lead', $arSaleInfo, [
					'lead_id' => $leadId
				]);
			}else{
				$arSaleInfo['lead_id'] = $leadId;
				$this->crud->insert( 'tbl_sale_lead', $arSaleInfo);
			}
		}
		
		$this->db->transComplete();

		if ( $this->db->transStatus() === FALSE)
		{
			$this->db->transRollback();
			
			return $this->jsonResponse([
				'error' 	=> 'Yes',
				'errors'	=> '',
				'message' 	=> "Something went wrong",
			]);
		
		}else{
			
			$this->db->transCommit();

			// Fire automation triggers
			try {
				$_newLead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray() ?? [];
				$_newFeedback = $_newLead['feedback'] ?? '';

				// Always fire field.updated
				\App\Services\Automation\AutomationEngine::trigger('field.updated', $leadId, [
					'user_id' => (int)user_id(),
				]);

				// Fire status.changed if feedback changed
				if ($_oldFeedback !== $_newFeedback) {
					\App\Services\Automation\AutomationEngine::trigger('status.changed', $leadId, [
						'field'     => 'feedback',
						'old_value' => $_oldFeedback,
						'new_value' => $_newFeedback,
						'user_id'   => (int)user_id(),
					]);
				}
			} catch (\Throwable $e) {
				log_message('error', 'Automation trigger error: ' . $e->getMessage());
			}

			return $this->jsonResponse([
				'error' 			=> 'No',
				'errors'			=> '',
				'message' 			=> "Salesform has been updated successfully",
			]);
		}
		
	}
	
}

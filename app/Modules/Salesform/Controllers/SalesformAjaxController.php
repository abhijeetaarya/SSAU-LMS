<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Salesform\Controllers\SalesformController;
use Modules\Consent\Services\ConsentService;
use Modules\Consent\Models\ConsentInstanceModel;
use Modules\Master\Services\SalesformAccessService;
use Modules\Master\Services\SalesformAccessPolicy;
use Modules\Salesform\Models\LeadTaskModel;
use Modules\Salesform\Models\LeadTaskLogModel;
use Modules\Salesform\Models\LeadTaskReminderModel;
use App\Services\TaskAssignmentService;

class SalesformAjaxController extends SalesformController
{
	
	protected $taskLogModel;
	protected $leadTaskModel;
	protected $leadTaskReminderMod ;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->taskLogModel 		= new LeadTaskLogModel();
		$this->leadTaskModel 		= new LeadTaskModel();
		$this->leadTaskReminderMod  = new LeadTaskReminderModel();
		
	}
	
	public function create_new_system()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadId = (int) $this->request->getPost('lead_id');

		if ($leadId <= 0) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => ['lead_id' => 'Invalid lead id'],
				'message' => 'Invalid request',
			], 400);
		}
		
		try {
			$service = new \Modules\Salesform\Services\LeadSystemService();
			$sid     = (int) $service->createSystem($leadId);

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => 'System created successfully',
				'data'    => [
					'lead_id' => $leadId,
					'sid'     => $sid,
				],
			]);

		} catch (\Throwable $e) {

			log_message('error', 'create_new_system failed. lead_id={leadId} user_id={userId} err={err}', [
				'leadId' => $leadId,
				'userId' => function_exists('user_id') ? user_id() : null,
				'err'    => $e->getMessage(),
			]);

			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'System creation failed. Please try again.',
			], 500);
		}
	}

	public function delete_system()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$lead_id = (int)$this->request->getPost('lead_id');
		$sid     = (int)$this->request->getPost('sid');

		if ($lead_id <= 0 || $sid <= 0) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead_id or sid',
			], 400);
		}

		try {
			$service = new \Modules\Salesform\Services\LeadSystemService($this->db);
			$service->deleteSystem($lead_id, $sid);

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => 'System has been deleted successfully.',
			]);
		} catch (\Throwable $e) {

			log_message('error', 'delete_system failed. lead_id={leadId} sid={sid} user_id={userId} err={err}', [
				'leadId' => $lead_id,
				'sid'    => $sid,
				'userId' => function_exists('user_id') ? user_id() : null,
				'err'    => $e->getMessage(),
			]);

			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Something went wrong.',
			], 500);
		}
	}
	
	public function clone_system()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadId = (int) $this->request->getPost('lead_id');
		$sid    = (int) $this->request->getPost('sid');

		if ($leadId <= 0 || $sid <= 0) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead_id or sid',
			], 400);
		}

		try {
			$service = new \Modules\Salesform\Services\LeadSystemService($this->db);
			$newSid  = $service->cloneSystem($leadId, $sid);

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => 'System cloned successfully as System #' . $newSid,
				'data'    => [
					'lead_id' => $leadId,
					'sid'     => $newSid,
				],
			]);

		} catch (\Throwable $e) {

			log_message('error', 'clone_system failed. lead_id={leadId} sid={sid} user_id={userId} err={err}', [
				'leadId' => $leadId,
				'sid'    => $sid,
				'userId' => function_exists('user_id') ? user_id() : null,
				'err'    => $e->getMessage(),
			]);

			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Failed to clone system. Please try again.',
			], 500);
		}
	}

	public function system_product_log(){

		if ( $this->request->isAJAX() ) {

			$lead_id	= (int)$this->request->getPost('lead_id');
			$sid		= (int)$this->request->getPost('sid');
			
			$product_log_model		= model('\Modules\Salesform\Models\ProductHistoryModel', true, $this->db);
			$this->data['arData']	= $product_log_model->product_history( $lead_id, $sid );
			
			return view("\Modules\Salesform\Views\\partial\\system_product_log", $this->data);
			
		}else{
			return $this->jsonResponse([
				'error' 	=> 'No',
				'errors'	=> '',
				'message' 	=> "Direct access is not allowed"
			]);
		}
		
	}
	
	public function check_product_dependencies()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadId = (int)($this->request->getPost('lead_id') ?? 0);
		$sid    = (int)($this->request->getPost('sid') ?? 0);

		$items = $this->request->getPost('items');
		if (is_string($items)) {
			$items = json_decode($items, true);
		}
		if (!is_array($items)) $items = [];

		try {
			
			$service     = new \Modules\Salesform\Services\LeadSystemService($this->db);
			$violations  = $service->checkProductDependencies($items);

			return $this->jsonResponse([
				'error'      => 'No',
				'violations' => $violations,
				'csrf'       => csrf_hash(),
			]);

		} catch (\Throwable $e) {

			log_message('error', 'check_product_dependencies failed. lead_id={leadId} sid={sid} user_id={userId} err={err}', [
				'leadId' => $leadId,
				'sid'    => $sid,
				'userId' => function_exists('user_id') ? user_id() : null,
				'err'    => $e->getMessage(),
			]);

			return $this->jsonResponse([
				'error'      => 'Yes',
				'violations' => [],
				'message'    => 'Dependency check failed.',
				'csrf'       => csrf_hash(),
			], 500);
		}
	}

	public function product_form(){
		
		$this->data['lead_id'] 		= (int)$this->request->getPost('lead_id');
		$this->data['sid'] 			= (int)$this->request->getPost('sid');
		
		$this->data['arData'] 		= $this->leads_product_model->where([
			'lead_id' 	=> $this->data['lead_id'],
			'sid' 		=> $this->data['sid'],
		])->findAll();
		
		$this->data['arProduct'] 	= array_key_id($this->opt->products(), 'id');
		$this->data['arBrands'] 	= array_by_key($this->opt->product_brand(), 'pid');
		$this->data['arSize'] 		= array_by_key($this->opt->product_size(), 'pbid');
		$this->data['arModel'] 		= array_by_key($this->opt->product_model(), 'psid');
		
		$this->data['phptojs'] = $this->phptojs->put(array(
			'arProduct' => $this->data['arProduct'],
			'arBrands' 	=> $this->data['arBrands'],
			'arSize' 	=> $this->data['arSize'],
			'arModel' 	=> $this->data['arModel'],
			'arData' 	=> $this->data['arData'],
		));
		
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
		return view("\Modules\Salesform\Views\\partial\\system_product_form", $this->data);
		
	}
	
	public function product_form_inline()
	{
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

		$this->data['lead_id'] 	= (int)$this->request->getPost('lead_id');
		$this->data['sid'] 		= (int)$this->request->getPost('sid');

		$this->data['arData'] 	= $this->leads_product_model->where([
			'lead_id' => $this->data['lead_id'],
			'sid'     => $this->data['sid'],
		])->findAll();

		$this->data['arProduct'] = array_key_id($this->opt->products(), 'id');
		$this->data['arBrands']  = array_by_key($this->opt->product_brand(), 'pid');
		$this->data['arSize']    = array_by_key($this->opt->product_size(), 'pbid');
		$this->data['arModel']   = array_by_key($this->opt->product_model(), 'psid');

		$this->data['phptojs'] = $this->phptojs->put([
			'arProduct' => $this->data['arProduct'],
			'arBrands'  => $this->data['arBrands'],
			'arSize'    => $this->data['arSize'],
			'arModel'   => $this->data['arModel'],
			'arData'    => $this->data['arData'],
		]);
		$this->data['phptojs'] = $this->phptojs->getJsVars();

		return view('\Modules\Salesform\Views\partial\system_product_form_inline', $this->data);
	}

	public function pricing_form_inline()
	{
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

		$this->data['lead_id'] 			= (int)$this->request->getGetPost('lead_id');
		$this->data['sid']     			= (int)$this->request->getGetPost('sid');
		$this->data['arFinanceCompany']	= $this->opt->finance_company();
		$this->data['arSolarRebate']	= $this->opt->solar_rebate();

		$system_type = $this->crud->get_field_value(['id' => $this->data['lead_id']], 'leads', 'lead_cat');

		$this->data['gst_percent'] = 0;
		if ($system_type == 'Residential') {
			$this->data['gst_percent'] = $this->data['appConfig']->residential_gst;
		} elseif ($system_type == 'Commercial') {
			$this->data['gst_percent'] = $this->data['appConfig']->commercial_gst;
		}

		$rebate_applied = $this->crud->get_field_value(['lead_id' => $this->data['lead_id']], 'tbl_sale_lead', 'rebate_applied');

		$this->data['arSystemData']     = $this->leads_system_model->system_detail($this->data['lead_id'], $this->data['sid']);
		$this->data['arProductSummary'] = $this->leads_system_model->system_product_summary($this->data['lead_id'], $this->data['sid']);

		$this->data['stc_rate']         = !empty($this->data['arSystemData']) ? $this->data['arSystemData']['stc_rate'] : ($this->data['appConfig']->stc_rate ?? 0);
		$this->data['battery_stc_rate'] = !empty($this->data['arSystemData']) ? $this->data['arSystemData']['battery_stc_rate'] : ($this->data['appConfig']->battery_stc_rate ?? 0);

		return view('\Modules\Salesform\Views\partial\system_pricing_form_inline', array_merge($this->data, [
			'rebate_applied' => $rebate_applied,
		]));
	}

	public function product_form_post()
	{
		$prow       = (array)$this->request->getPost('prow');
		$erow       = (array)$this->request->getPost('erow');
		$leadId     = (int)$this->request->getPost('lead_id');
		$sid        = (int)$this->request->getPost('sid');

		// build validation rules (only when adding/editing rows, not delete-only)
		$allRows = array_merge($prow, $erow);
		if (!empty($allRows)) {
			foreach ($allRows as $row) {
				$this->validation->setRule("pid_$row", 'product', 'required');
				$this->validation->setRule("pbid_$row", 'brand', 'required');
				$this->validation->setRule("psid_$row", 'size', 'required');
				$this->validation->setRule("pmid_$row", 'model', 'required');
				$this->validation->setRule("product_no_$row", 'product no.', 'required|integer');
				$this->validation->setRule("system_size_$row", 'system size', 'required');
			}

			if (! $this->validation->withRequest($this->request)->run()) {
				return $this->jsonResponse([
					'error'   => 'Yes',
					'errors'  => $this->validation->getErrors(),
					'message' => 'Please provide all required fields.',
				]);
			}
		}

		if ($leadId <= 0 || $sid <= 0) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead_id or sid',
			], 400);
		}

		try {
			$service = new \Modules\Salesform\Services\LeadSystemService($this->db);

			$service->saveSystemProducts(
				$leadId,
				$sid,
				(array)$this->request->getPost(),
				(int)user_id(),
				[
					'default_stc_rate'          => (float)($this->data['appConfig']->stc_rate ?? 0),
					'default_battery_stc_rate'  => (float)($this->data['appConfig']->battery_stc_rate ?? 0),
				]
			);

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => 'Product(s) has been updated successfully',
			]);

		} catch (\Throwable $e) {

			log_message('error', 'product_form_post failed. lead_id={leadId} sid={sid} user_id={userId} err={err}', [
				'leadId' => $leadId,
				'sid'    => $sid,
				'userId' => function_exists('user_id') ? user_id() : null,
				'err'    => $e->getMessage(),
			]);

			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Something went wrong while saving product(s).',
			], 500);
		}
	}
	
	
	public function system_pricing_detail()
	{
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$this->data['lead_id'] 			= (int) $this->request->getGetPost('lead_id');
		$this->data['sid']     			= (int) $this->request->getGetPost('sid');
		$userId 						= (int) user_id();
        $roleId 						= (int) user_group_id($this->userGroup);
		$sectionKey						= "pricing_detail";
		
		if (!$this->data['lead_id']) {
			return $this->jsonResponse([
				'error'  			=> 'Yes',
				'message' 			=> 'Missing lead_id',
			]);
		}
		
		$sale 	= (array) ($this->salesform_model->lead_information($this->data['lead_id']) ?? []);

        $base   = new SalesformAccessService($userId, $roleId, $this->userGroup);
        $policy = new SalesformAccessPolicy($base, $sale);
		
		$this->data['canEdit'] 		= $policy->canWriteSection($sectionKey);
		
		$this->data['arSystemData']     = $this->leads_system_model->system_detail( $this->data['lead_id'], $this->data['sid'] );
		$this->data['arProductSummary'] = $this->leads_system_model->system_product_summary( $this->data['lead_id'], $this->data['sid'] );

		return view('\Modules\Salesform\Views\salesform_section\system_pricing_detail', array_merge($this->data, [
			'rebate_applied' 		=> $sale['rebate_applied'],
			'quotation_approved'	=> $sale['quotation_approved'],
		]) );
		
	}
	
	public function system_pricing_form()
	{
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$this->data['lead_id'] 			= (int) $this->request->getGetPost('lead_id');
		$this->data['sid']     			= (int) $this->request->getGetPost('sid');
		$this->data['arFinanceCompany']	= $this->opt->finance_company();
		$this->data['arSolarRebate']	= $this->opt->solar_rebate();
		
		$system_type = $this->crud->get_field_value([
			'id' => $this->data['lead_id']
		], 'leads', 'lead_cat');
		
		$this->data['gst_percent'] = 0;
		if($system_type == "Residential"){
			$this->data['gst_percent'] 		= $this->data['appConfig']->residential_gst;
		}else if($system_type == "Commercial"){
			$this->data['gst_percent'] 		= $this->data['appConfig']->commercial_gst;
		}
		
		$rebate_applied = $this->crud->get_field_value([
			'lead_id' => $this->data['lead_id']
		], 'tbl_sale_lead', 'rebate_applied');
		
		$this->data['arSystemData'] = $this->leads_system_model->system_detail( $this->data['lead_id'], $this->data['sid']);
		
		$otherCostData = array_group_by($this->data['arSystemData']['otherCostData'], ['type']);
		
		$this->data['stc_rate'] 		= (!empty($this->data['arSystemData']) ? $this->data['arSystemData']['stc_rate'] : $this->data['appConfig']->stc_rate);
		$this->data['battery_stc_rate'] = (!empty($this->data['arSystemData']) ? $this->data['arSystemData']['battery_stc_rate'] : $this->data['appConfig']->battery_stc_rate);
		
		$this->data['arProductSummary']	= $this->leads_system_model->system_product_summary( $this->data['lead_id'], $this->data['sid'] );
		
		
		$this->data['phptojs'] = $this->phptojs->put(array(
			'lead_id' 			=> $this->data['lead_id'],
			'sid' 				=> $this->data['sid'],
			'gst_percent'		=> $this->data['gst_percent'],
			'no_stc'			=> ( !empty($this->data['arSystemData']) ? $this->data['arSystemData']['no_stc'] : 0 ),
			'stc_rate'			=> $this->data['stc_rate'] ,
			'stc_price'			=> ( !empty($this->data['arSystemData']) ? $this->data['arSystemData']['stc_price'] : 0 ),
			'no_battery_stc'	=> ( !empty($this->data['arSystemData']) ? $this->data['arSystemData']['no_battery_stc'] : 0 ),
			'battery_stc_rate'	=> $this->data['battery_stc_rate'],
			'battery_stc_price'	=> ( !empty($this->data['arSystemData']) ? $this->data['arSystemData']['battery_stc_price'] : 0 ),
			'existing_extras'	=> (!empty($otherCostData) && array_key_exists("extras", $otherCostData) ? $otherCostData['extras'] : []),
			'existing_discount'	=> (!empty($otherCostData) && array_key_exists("discount", $otherCostData) ? $otherCostData['discount'] : []),
			'existing_rebates'	=> $this->data['arSystemData']['rebateCostData'],
			'arRebates'				=> $this->data['arSolarRebate'],
		));
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
		return view('\Modules\Salesform\Views\partial\system_pricing_form', array_merge($this->data, [
			'rebate_applied' => $rebate_applied
		]) );
		
	}
	
	public function pricing_form_post()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$lead_id = (int) $this->request->getPost('lead_id');
		$sid     = (int) $this->request->getPost('sid');
		$userId  = (int) user_id();

		if (!$lead_id || !$sid) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead_id or sid',
			]);
		}

		// Delegate persistence to service (keeps controller thin)
		$service = new \Modules\Salesform\Services\PricingService($this->db);

		try {
			$result = $service->saveBeforeSalePricing(
				$lead_id,
				$sid,
				(array) $this->request->getPost(),
				$userId
			);

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => $result['message'] ?? 'Saved',
				'data'    => $result['data'] ?? [],
			]);
		} catch (\Modules\Salesform\Services\PricingValidationException $e) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => $e->errors,     // ✅ field-wise errors
				'message' => $e->getMessage()
			]);
		} catch (\Throwable $e) {
			log_message('error', 'Pricing save failed: {msg}', ['msg' => $e->getMessage()]);
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'Something went wrong'
			]);
		}
	}
	
	public function system_pricing_log()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$lead_id = (int) $this->request->getPost('lead_id');
		$sid     = (int) $this->request->getPost('sid');

		$service = new \Modules\Salesform\Services\PricingService($this->db);

		$this->data['arData'] = $service->getSystemPricingLogViewData($lead_id, $sid);

		return view("\Modules\Salesform\Views\\partial\\system_pricing_log", $this->data);
	}
	
	public function after_sale_pricing_form()
	{
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$this->data['lead_id'] 			= (int) $this->request->getGetPost('lead_id');
		$this->data['arSolarRebate']	= $this->opt->solar_rebate();
		
		$leadInfo = $this->crud->getRow('tbl_sale_lead', [
			'lead_id' => $this->data['lead_id']
		], 'rebate_applied, selected_system');
		
		
		$arAfterSaleData 	= $this->crud->getResult('tbl_lead_cost_detail', [
			'lead_id' 		=> $this->data['lead_id'],
			'before_sale' 	=> 0,
		]);
		
		if(!empty($arAfterSaleData)){
			$arAfterSaleData = array_group_by($arAfterSaleData,['type']);
		}
		
		
		$this->data['phptojs'] = $this->phptojs->put(array(
			'lead_id' 			=> $this->data['lead_id'],
			'arRebates'			=> $this->data['arSolarRebate'],
			'existing_extras'	=> (!empty($arAfterSaleData) && array_key_exists("extras", $arAfterSaleData) ? $arAfterSaleData['extras'] : []),
			'existing_discount'	=> (!empty($arAfterSaleData) && array_key_exists("discount", $arAfterSaleData) ? $arAfterSaleData['discount'] : []),
		));
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
		return view('\Modules\Salesform\Views\partial\after_sale_pricing_form', array_merge($this->data, [
			'rebate_applied' 	=> $leadInfo['rebate_applied'],
			'sid'				=> $leadInfo['selected_system']
		]) );
		
	}
	
	function after_sale_pricing_form_post()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$lead_id = (int) $this->request->getPost('lead_id');
		$userId  = (int) user_id();

		if (!$lead_id) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead_id',
			]);
		}

		$service = new \Modules\Salesform\Services\PricingService($this->db);

		try {
			$result = $service->saveAfterSalePricing(
				$lead_id,
				(array) $this->request->getPost(),
				$userId,
				$this->crud // used to read selected_system safely
			);

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => $result['message'] ?? 'Saved',
				'data'    => $result['data'] ?? [],
			]);
		} catch (\Modules\Salesform\Services\PricingValidationException $e) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => $e->errors,     // ✅ field-wise errors
				'message' => $e->getMessage()
			]);
		} catch (\Throwable $e) {
			log_message('error', 'Pricing save failed: {msg}', ['msg' => $e->getMessage()]);
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'Something went wrong'
			]);
		}
	}
	
	public function consent_form(){
		
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}
		
		$this->data['lead_id'] 			= (int)$this->request->getPost('lead_id');
		$this->data['arConsentForms'] 	= $this->opt->consent_form();
		
		return view("\Modules\Salesform\Views\\partial\\consent_form", $this->data);
		
	}
	
	public function consent_form_post()
	{
		$formId   = (int) $this->request->getPost('consent_form_id');
		$leadId   = (int) $this->request->getPost('lead_id');
		$module   = (string) $this->request->getPost('module');
		$sendOver = (string) $this->request->getPost('send_over'); // email|sms|both (or however you use it)

		// -----------------------------
		// Validation
		// -----------------------------
		$this->validation->setRule('consent_form_id', 'consent type', 'required|is_natural_no_zero');
		$this->validation->setRule('lead_id', 'lead', 'required|is_natural_no_zero');
		$this->validation->setRule('module', 'module', 'required|min_length[2]');
		$this->validation->setRule('send_over', 'send over', 'required|in_list[email,sms,both]');

		if (! $this->validation->withRequest($this->request)->run()) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => $this->validation->getErrors(),
				'message' => 'Please provide all required fields.',
			]);
		}

		try {
			// -----------------------------
			// Check for existing active consent
			// -----------------------------
			$activeStatuses = ['draft', 'sent', 'opened', 'submitted'];
			$existing = db_connect()->table('consent_instances')
				->where('consent_form_id', $formId)
				->where('module', $module)
				->where('record_id', $leadId)
				->whereIn('status', $activeStatuses)
				->orderBy('id', 'DESC')
				->get()->getRowArray();

			if ($existing) {
				return $this->jsonResponse([
					'error'   => 'Yes',
					'message' => 'This consent has already been sent to the customer (Status: ' . ucfirst($existing['status']) . '). Please expire the existing one before creating a new one.',
				]);
			}

			// -----------------------------
			// Create consent instance
			// -----------------------------
			$inst = (new \Modules\Consent\Services\ConsentService())
				->createInstance($formId, $module, $leadId, (int) user_id());

			// -----------------------------
			// Load template vars
			// -----------------------------
			$dataService = new \App\Services\MailDataService();
			$vars        = $dataService->forLead($leadId);

			// Guard: required contact details
			$leadEmail = $vars['leads']['email']     ?? '';
			$leadPhone = $vars['leads']['mobile_no'] ?? '';

			// Build consent link (make available to SMS + Email)
			$vars['leads']['consent_link'] = site_url('customer-consent/' . ($inst['token'] ?? ''));

			if (empty($inst['token'])) {
				return $this->jsonResponse([
					'error'   => 'Yes',
					'errors'  => '',
					'message' => 'Consent token generation failed.',
				]);
			}

			// -----------------------------
			// Send SMS / Email based on send_over
			// -----------------------------
			$smsResp  = null;
			$mailResp = null;

			// SMS
			if (in_array($sendOver, ['sms', 'both'], true)) {
				if (empty($leadPhone)) {
					return $this->jsonResponse([
						'error'   => 'Yes',
						'errors'  => ['mobile_no' => 'Lead mobile number is missing.'],
						'message' => 'Cannot send SMS without a mobile number.',
					]);
				}

				$sms = new \App\Services\SMSService();
				$smsResp = $sms->send([
					'template_code' => 'CONSENT_SMS',
					'to_phone'      => $leadPhone,
					'lead_id'       => $leadId,
					'user_id'       => (int) user_id(),
					'vars'          => $vars,
				]);
			}

			// Email
			if (in_array($sendOver, ['email', 'both'], true)) {
				if (empty($leadEmail)) {
					return $this->jsonResponse([
						'error'   => 'Yes',
						'errors'  => ['email' => 'Lead email is missing.'],
						'message' => 'Cannot send email without an email address.',
					]);
				}

				$mail = new \App\Services\MailService();

				// If you want sync true only for email, you can decide here
				$mailResp = $mail->send([
					'sync'          => true,
					'template_code' => 'CUSTOMER_CONSENT',
					'to'            => [$leadEmail],
					'lead_id'       => $leadId,
					'sent_by'       => (int) user_id(),
					'vars'          => $vars,
					'options'       => [
						'replyTo'   => [
							'email' => $vars['sender']['email'] ?? 'info@startsolar.com.au',
							'name'  => $vars['sender']['name']  ?? 'Start Solar',
						],
						'fromEmail' => $vars['sender']['email'] ?? 'info@startsolar.com.au',
						'fromName'  => $vars['sender']['name']  ?? 'Start Solar',
						'headers'   => ['X-App' => 'Start Solar'],
					],
				]);
			}

			return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => '',
				'message' => 'Consent form created successfully.',
				'data'    => [
					'token'        => $inst['token'],
					'consent_link' => $vars['leads']['consent_link'],
					'sms'          => $smsResp,
					'email'        => $mailResp,
				],
			]);

		} catch (\Throwable $e) {
			// Log it (recommended)
			log_message('error', 'Consent send failed: {msg} in {file}:{line}', [
				'msg'  => $e->getMessage(),
				'file' => $e->getFile(),
				'line' => $e->getLine(),
			]);

			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Something went wrong. ' . $e->getMessage(),
			]);
		}
	}

	public function mark_consent_expired( $id ){
		
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}
		
		try {
		
			(new ConsentInstanceModel())->update($id, ['status'=>'expired','locked_at'=>date('Y-m-d H:i:s')]);
        
		} catch (\Throwable $e) {
			
			return $this->jsonResponse([
				'error'   			=> 'Yes',
				'errors'  			=> '',
				'message' 			=> 'Something went wrong.'.$e->getMessage(),
			]);
		}
		
		return $this->jsonResponse([
			'error'   			=> 'No',
			'errors'  			=> '',
			'message' 			=> 'Consent marked as expired successfully.',
		]);
		
	}
	
	public function remarks_form()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$this->data['lead_id']		= (int) $this->request->getPost('lead_id');
		$this->data['remarks_type']	= (string) $this->request->getPost('remarks_type');
		
		return view("\Modules\Salesform\Views\\partial\\remarks_form", $this->data);
	}
	
	
	public function remarks_form_post()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}
		
		$lead_id 		= (int)$this->request->getPost('lead_id');
		$remarks_type 	= (string) $this->request->getPost('remarks_type');
		$remarks 		= (string) $this->request->getPost('remarks');
		
		if( $remarks == "" ){
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Remarks is missing',
			]);
		}
		
		$this->db->transStart();
		
		$this->crud->insert( 'tbl_lead_remarks', [
			'lead_id' 	=> $lead_id,	
			'type' 		=> $remarks_type,
			'remarks' 	=> $this->request->getPost('remarks'),
			'added_by'	=> user_id()
		]);
		
		$this->db->transComplete();
				
		if ($this->db->transStatus() === FALSE)
		{
			$this->db->transRollback();
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'message' 	=> "Something went wrong."
			]);
			
		}else{
			
			$this->db->transCommit();
			return $this->response->setJSON([
				'error' 	=> 'No',
				'message' 	=> 'Remarks added successfully.'
			]);
			
		}
	}
	
	public function task_complete()
	{
		
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadTaskId = (int) $this->request->getPost('task_id');
		$leadId     = (int) $this->request->getPost('lead_id');

		if ($leadTaskId <= 0 || $leadId <= 0) {
			
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead or task id',
			]);
			
		}

		$lt = $this->db->table('tbl_lead_tasks')
			->where('id', $leadTaskId)
			->where('lead_id', $leadId)
			->get()->getRowArray();

		if (!$lt) {
			
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Task not found for this lead',
			]);
			
		}

		if ($lt['status'] === 'completed') {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Task already completed',
			]);
		}

		$taskId = (int) $lt['task_id'];

		// -----------------------------
		// Dependency check
		// -----------------------------
		$pendingDeps = $this->db->table('tbl_task_dependencies td')
			->select('tm.task_name, lt_dep.status')
			->join('tbl_task_master tm', 'tm.id = td.depends_on_task_id', 'left')
			->join(
				'tbl_lead_tasks lt_dep',
				'lt_dep.lead_id = ' . $leadId . ' AND lt_dep.task_id = td.depends_on_task_id',
				'left'
			)
			->where('td.task_id', $taskId)
			->groupStart()
				->where('lt_dep.id IS NULL', null, false)
				->orWhere('lt_dep.status <>', 'completed')
			->groupEnd()
			->get()->getResultArray();

		if (!empty($pendingDeps)) {
			$names = [];
			foreach ($pendingDeps as $pd) {
				$names[] = $pd['task_name'] ?: 'Task';
			}
			
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'You must complete dependent tasks first: ' . implode(', ', $names),
			]);
			
		}

		// -----------------------------
		// Completion date (from modal)
		// -----------------------------
		$completedDate = trim((string) $this->request->getPost('completed_on')); // 'YYYY-MM-DD' from input[type=date]
		if ($completedDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $completedDate)) {
			// Use selected date with current time
			$completedOn = $completedDate . ' ' . date('H:i:s');
		} else {
			// Fallback to now
			$completedOn = date('Y-m-d H:i:s');
		}

		$userId = (int) user_id();

		$this->db->table('tbl_lead_tasks')
			->where('id', $leadTaskId)
			->update([
				'status'       => 'completed',
				'completed_on' => $completedOn,
				'completed_by' => $userId,
				'updated_at'   => date('Y-m-d H:i:s'),
				'updated_by'   => $userId,
			]);
		
		// --- Task log entry ---
		$this->taskLogModel->insert([
			'lead_task_id' => $lt['id'],
			'lead_id'      => $leadId,
			'task_id'      => $taskId,
			'action'       => 'completed',
			'old_status'   => $lt['status'],
			'new_status'   => 'completed',
			'log_note'     => 'Marked as completed.',
			'log_at'       => $completedOn,
			'log_by'       => $userId,
		]);
		
		// ----------------------------------------
		// 🔁 Trigger task transitions automation
		// ----------------------------------------
		$taskService = new TaskAssignmentService($this->db);
		$taskService->handleTaskCompleted($leadId, $taskId, $userId);
		
		return $this->jsonResponse([
			'error'   => 'No',
			'errors'  => '',
			'message' => 'Task marked as completed',
		]);
		
	}
	
	public function task_reopen()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadTaskId = (int) $this->request->getPost('task_id');
		$leadId     = (int) $this->request->getPost('lead_id');

		if ($leadTaskId <= 0 || $leadId <= 0) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead or task id',
			]);
		}

		$lt = $this->db->table('tbl_lead_tasks')
			->where('id', $leadTaskId)
			->where('lead_id', $leadId)
			->get()->getRowArray();

		if (!$lt) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Task not found for this lead',
			]);
		}

		// only allow re-open if it was closed
		if (!in_array($lt['status'], ['completed','skipped','cancelled'], true)) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Only closed tasks can be reopened.',
			]);
		}

		$userId = (int) user_id();
		$now    = date('Y-m-d H:i:s');

		$this->db->table('tbl_lead_tasks')
			->where('id', $leadTaskId)
			->update([
				'status'       => 'pending',
				'completed_on' => null,
				'completed_by' => null,
				'updated_at'   => $now,
				'updated_by'   => $userId,
			]);

		// log it
		$this->taskLogModel->insert([
			'lead_task_id' => $lt['id'],
			'lead_id'      => $leadId,
			'task_id'      => (int) $lt['task_id'],
			'action'       => 'reopened',
			'old_status'   => $lt['status'],
			'new_status'   => 'pending',
			'log_note'     => 'Task reopened.',
			'log_at'       => $now,
			'log_by'       => $userId,
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'errors'  => '',
			'message' => 'Task reopened and moved back to open tasks.',
		]);
	}
	
	public function task_log()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadTaskId = (int) $this->request->getPost('task_id');
		$leadId     = (int) $this->request->getPost('lead_id');

		$lt = $this->db->table('tbl_lead_tasks lt')
			->select('lt.*, tm.task_name')
			->join('tbl_task_master tm', 'tm.id = lt.task_id', 'left')
			->where('lt.id', $leadTaskId)
			->where('lt.lead_id', $leadId)
			->get()->getRowArray();

		if (!$lt) {
			return $this->response->setStatusCode(404)->setBody('Task not found');
		}

		// NOTE: adjust "users" / "username" if your user table uses different names
		$logs = $this->db->table('tbl_lead_task_log l')
			->select('l.*, u.alias_name AS actor_name')
			->join('users_list u', 'u.id = l.log_by', 'left')
			->where('l.lead_task_id', $leadTaskId)
			->orderBy('l.log_at', 'DESC')
			->get()->getResultArray();

		return view('\Modules\Salesform\Views\partial\task_log', [
			'task' => $lt,
			'logs' => $logs,
		]);
	}
	
	public function lead_task_log()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadId = (int) $this->request->getPost('lead_id');

		if (!$leadId) {
			return $this->response->setStatusCode(400)->setBody('Missing lead_id');
		}

		// All logs for this lead, newest first
		$logs = $this->db->table('tbl_lead_task_log l')
			->select('
				l.*,
				tm.task_name,
				lt.id AS lead_task_id,
				u.alias_name AS actor_name
			')
			->join('tbl_task_master tm', 'tm.id = l.task_id', 'left')
			->join('tbl_lead_tasks lt',  'lt.id = l.lead_task_id', 'left')
			->join('users_list u',       'u.id = l.log_by', 'left')
			->where('l.lead_id', $leadId)
			->orderBy('l.log_at', 'DESC')
			->orderBy('l.id', 'DESC')
			->get()->getResultArray();

		return view('\Modules\Salesform\Views\partial\lead_task_log', [
			'lead_id' => $leadId,
			'logs'    => $logs,
		]);
	}
	
	public function task_reminder()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}
		
		$leadId     = (int) $this->request->getPost('lead_id');
		$leadTaskId = (int) $this->request->getPost('task_id');

		if (!$leadId || !$leadTaskId) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead or task id',
			]);
		}

		$leadTaskModel       = new LeadTaskModel();
		$leadTaskReminderMod = new LeadTaskReminderModel();

		$userId = (int) user_id();

		// current task (for which popup opened)
		$leadTask = $leadTaskModel->findTaskForLead($leadTaskId, $leadId);
		if (!$leadTask) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Task not found for this lead',
			]);
		}

		// all tasks on this lead
		$allTasks = $leadTaskModel->getTasksForLead($leadId);

		// current user’s reminder for this task
		$currentReminder = $leadTaskReminderMod->getUserReminderForTask($leadTaskId, $leadId, $userId);

		// current user’s reminders for all tasks on this lead (map by lead_task_id)
		$userRemindersByTask = $leadTaskReminderMod->getUserRemindersForLead($leadId, $userId);

		// public reminders for this lead (map by lead_task_id)
		$publicRemindersByTask = $leadTaskReminderMod->getPublicRemindersForLead($leadId);

		// all reminders for this task (we’ll show only: my private + everyone’s public)
		$allTaskReminders = $leadTaskReminderMod->getRemindersForTaskWithUser($leadTaskId);
		$visibleTaskReminders = [];
		foreach ($allTaskReminders as $r) {
			if ((int)$r['user_id'] === $userId || (int)$r['is_public'] === 1) {
				$visibleTaskReminders[] = $r;
			}
		}

		return view('\Modules\Salesform\Views\partial\task_reminder', [
			'lead_id'              => $leadId,
			'lead_task'            => $leadTask,
			'tasks'                => $allTasks,
			'currentReminder'      => $currentReminder,
			'userRemindersByTask'  => $userRemindersByTask,
			'publicRemindersByTask'=> $publicRemindersByTask,
			'taskReminders'        => $visibleTaskReminders,
		]);
	}
	
	public function task_reminder_save()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadId     = (int) $this->request->getPost('lead_id');
		$leadTaskId = (int) $this->request->getPost('lead_task_id');
		$remRaw     = trim((string) $this->request->getPost('reminder_at'));
		$visibility = (string) $this->request->getPost('visibility');
		$remarks    = trim((string) $this->request->getPost('remarks'));

		if (!$leadId || !$leadTaskId) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Missing lead or task id',
			]);
		}

		if ($remRaw === '') {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Please select reminder date & time',
			]);
		}

		$isPublic = ($visibility === 'public') ? 1 : 0;

		$leadTaskModel       = new LeadTaskModel();
		$leadTaskReminderMod = new LeadTaskReminderModel();

		$lt = $leadTaskModel->findTaskForLead($leadTaskId, $leadId);
		if (!$lt) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Task not found for this lead',
			]);
		}

		$reminderAt = mysql_date($remRaw);
		$userId     = (int) user_id();
		$now        = date('Y-m-d H:i:s');

		// existing reminder for THIS user on THIS task
		$existing = $leadTaskReminderMod->getUserReminderForTask($leadTaskId, $leadId, $userId);
		$action   = $existing ? 'reminder_updated' : 'reminder_set';

		if ($existing) {
			$leadTaskReminderMod->update((int)$existing['id'], [
				'reminder_at' => $reminderAt,
				'is_public'   => $isPublic,
				'remarks'     => $remarks,
				'is_done'     => 0,
				'updated_at'  => $now,
				'updated_by'  => $userId,
			]);
		} else {
			$leadTaskReminderMod->insert([
				'lead_task_id' => $leadTaskId,
				'lead_id'      => $leadId,
				'task_id'      => (int)$lt['task_id'],
				'user_id'      => $userId,
				'reminder_at'  => $reminderAt,
				'is_public'    => $isPublic,
				'remarks'     => $remarks,
				'is_done'      => 0,
				'created_at'   => $now,
				'created_by'   => $userId,
			]);
		}

		// Log in task log
		$visLabel = $isPublic ? 'Public' : 'Private';
		$noteParts = [];
		$noteParts[] = ($action === 'reminder_updated') ? 'Reminder updated.' : 'Reminder set.';
		$noteParts[] = $visLabel . ' reminder at: ' . $remRaw;
		if ($remarks !== '') {
			$noteParts[] = 'Remarks: ' . $remarks;
		}

		$this->taskLogModel->insert([
			'lead_task_id' => $lt['id'],
			'lead_id'      => $leadId,
			'task_id'      => (int) $lt['task_id'],
			'action'       => $action,
			'old_status'   => $lt['status'],
			'new_status'   => $lt['status'],
			'log_note'     => implode(' | ', $noteParts),
			'log_at'       => $now,
			'log_by'       => $userId,
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'errors'  => '',
			'message' => 'Reminder saved successfully.',
		]);
	}

	/**
	 * POST /salesform-api/save_stc_data
	 */
	public function change_department()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId    = (int) $this->request->getPost('lead_id');
		$deptRoleId = (int) $this->request->getPost('dept_role_id');
		$userId    = (int) user_id();

		if ($leadId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		// Get the current individual status for the target department's role
		$deptStatusId = null;
		$statusName = '';
		$statusColor = '';
		$deptName = '';

		if ($deptRoleId > 0) {
			// Department name
			$grp = $this->db->table('groups')->select('display_name')->where('id', $deptRoleId)->get()->getRow();
			$deptName = $grp->display_name ?? '';

			// Auto-fill dept status from that role's current individual status on this lead
			$lis = $this->db->table('tbl_lead_individual_status lis')
				->select('lis.status_id, s.status_name, s.status_color')
				->join('individual_status s', 's.id = lis.status_id', 'left')
				->where(['lis.lead_id' => $leadId, 'lis.role_id' => $deptRoleId])
				->get()->getRow();

			if ($lis) {
				$deptStatusId = (int) $lis->status_id;
				$statusName = $lis->status_name ?? '';
				$statusColor = $lis->status_color ?? '';
			}
		}

		// Update tbl_sale_lead
		if ($this->crud->is_exist(['lead_id' => $leadId], 'tbl_sale_lead')) {
			$this->crud->update('tbl_sale_lead', [
				'dept_role_id'  => $deptRoleId ?: null,
				'dept_status_id' => $deptStatusId,
			], ['lead_id' => $leadId]);
		}

		Events::trigger('lead.activity', [[
			'lead_id'      => $leadId,
			'module'       => 'salesform',
			'action'       => 'department_changed',
			'actor_type'   => 'staff',
			'actor_id'     => $userId,
			'description'  => 'Department changed to ' . ($deptName ?: 'None'),
			'meta'         => [
				'department' => $deptName ?: null,
				'source'     => 'staff_action',
			],
		]]);

		return $this->response->setJSON([
			'error'        => 'No',
			'message'      => 'Department updated to ' . ($deptName ?: 'None'),
			'dept_name'    => $deptName,
			'status_name'  => $statusName,
			'status_color' => $statusColor,
		]);
	}

	public function dept_status_log()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		if ($leadId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'rows' => []]);
		}

		$rows = $this->db->table('lead_activity_logs l')
			->select('l.action, l.description, l.created_at, IFNULL(u.alias_name, "System") as user_name')
			->join('users_list u', 'u.id = l.performed_by', 'left')
			->where('l.lead_id', $leadId)
			->whereIn('l.action', ['department_changed', 'individual_status_changed'])
			->orderBy('l.id', 'DESC')
			->limit(30)
			->get()->getResultArray();

		return $this->response->setJSON(['error' => 'No', 'rows' => $rows]);
	}

	public function dept_status_options()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$deptRoleId = (int) $this->request->getPost('dept_role_id');
		$leadId     = (int) $this->request->getPost('lead_id');

		if ($deptRoleId <= 0) {
			return $this->response->setJSON(['error' => 'No', 'statuses' => [], 'selected_id' => 0]);
		}

		$statuses = $this->db->table('individual_status')
			->select('id, status_name, status_color, allow_remark')
			->where(['role_id' => $deptRoleId, 'is_active' => 1])
			->orderBy('display_order')
			->orderBy('status_name')
			->get()->getResultArray();

		// Current status for this role on this lead
		$selectedId = 0;
		if ($leadId > 0) {
			$lis = $this->db->table('tbl_lead_individual_status')
				->select('status_id')
				->where(['lead_id' => $leadId, 'role_id' => $deptRoleId])
				->get()->getRow();
			if ($lis) $selectedId = (int) $lis->status_id;
		}

		return $this->response->setJSON([
			'error'       => 'No',
			'statuses'    => $statuses,
			'selected_id' => $selectedId,
		]);
	}

	public function save_individual_status()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId   = (int) $this->request->getPost('lead_id');
		$statusId = (int) $this->request->getPost('status_id');
		$remark   = trim((string) $this->request->getPost('remark'));
		$roleId   = (int) user_group_id($this->userGroup);
		$userId   = (int) user_id();

		// Manager/superadmin can save for any role
		$targetRoleId = (int) $this->request->getPost('role_id');
		if ($targetRoleId > 0 && in_array($this->userGroup, ['superadmin', 'manager'])) {
			$roleId = $targetRoleId;
		}

		if ($leadId <= 0 || $statusId <= 0 || $roleId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid parameters.']);
		}

		// Validate status belongs to target role
		$status = $this->db->table('individual_status')
			->where(['id' => $statusId, 'role_id' => $roleId, 'is_active' => 1])
			->get()->getRow();

		if (!$status) {
			return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid status for your role.']);
		}

		// Upsert into junction table
		$this->db->query(
			"INSERT INTO tbl_lead_individual_status (lead_id, role_id, status_id, updated_by, updated_at)
			 VALUES (?, ?, ?, ?, NOW())
			 ON DUPLICATE KEY UPDATE status_id = VALUES(status_id), updated_by = VALUES(updated_by), updated_at = NOW()",
			[$leadId, $roleId, $statusId, $userId]
		);

		// Auto-sync dept_status_id if department matches this role
		$sale = $this->db->table('tbl_sale_lead')->select('dept_role_id')->where('lead_id', $leadId)->get()->getRow();
		if ($sale && (int) $sale->dept_role_id === $roleId) {
			$this->crud->update('tbl_sale_lead', ['dept_status_id' => $statusId], ['lead_id' => $leadId]);
		}

		Events::trigger('lead.activity', [[
			'lead_id'      => $leadId,
			'module'       => 'salesform',
			'action'       => 'individual_status_changed',
			'actor_type'   => 'staff',
			'actor_id'     => $userId,
			'description'  => ucfirst($this->userGroup) . ' status changed to: ' . $status->status_name . ($remark !== '' ? ' - ' . $remark : ''),
			'meta'         => [
				'status_name' => $status->status_name ?? null,
				'role_id'     => $roleId,
				'remark'      => $remark !== '' ? $remark : null,
				'source'      => 'staff_action',
			],
		]]);
		if (false) {
		$this->db->table('lead_activity_logs')->insert([
			'lead_id'      => $leadId,
			'performed_by' => $userId,
			'action'       => 'individual_status_changed',
			'description'  => ucfirst($this->userGroup) . ' status changed to: ' . $status->status_name . ($remark !== '' ? ' — ' . $remark : ''),
			'created_at'   => date('Y-m-d H:i:s'),
		]);
		}

		// Log to status history
		$this->db->table('tbl_status_history')->insert([
			'lead_id'      => $leadId,
			'case_status'  => null,
			'dept_id'      => null,
			'admin_status' => ($roleId == 11) ? $statusId : null,
			'installer_status' => ($roleId == 12) ? $statusId : null,
			'account_status'   => ($roleId == 13) ? $statusId : null,
			'date'         => date('Y-m-d'),
			'user_id'      => $userId,
		]);

		// Send notification if flag is set
		if ((int) $status->send_notification) {
			try {
				$lead = $this->db->table('leads')
					->select("id, CONCAT_WS(' ', first_name, last_name) as customer_name, email")
					->where('id', $leadId)->get()->getRow();
				$userName = $this->db->table('users')->select('alias_name, email')->where('id', $userId)->get()->getRow();

				if ($lead && $userName) {
					$to = config('SiteConfig')->admin_email ?? '';
					$subject = 'Lead #' . $leadId . ' — ' . ucfirst($this->userGroup) . ' status: ' . $status->status_name;
					$body = '<p><strong>' . esc($userName->alias_name) . '</strong> changed ' . ucfirst($this->userGroup) . ' status to <strong>' . esc($status->status_name) . '</strong> for lead <strong>#' . $leadId . ' - ' . esc($lead->customer_name) . '</strong>.</p>'
						. ($remark !== '' ? '<p><strong>Remark:</strong> ' . esc($remark) . '</p>' : '')
						. '<p><a href="' . site_url('salesform/' . $leadId) . '">View Salesform</a></p>';

					$email = \Config\Services::email();
					$email->setFrom($userName->email ?: 'noreply@startsolar.com.au', $userName->alias_name);
					$email->setTo($to);
					$email->setSubject($subject);
					$email->setMessage($body);
					$email->send(false);
				}
			} catch (\Throwable $e) {
				log_message('error', 'Individual status notification error: ' . $e->getMessage());
			}
		}

		return $this->response->setJSON([
			'error'   => 'No',
			'message' => 'Status updated to ' . $status->status_name,
			'status_name'  => $status->status_name,
			'status_color' => $status->status_color,
		]);
	}

	public function change_case_status()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$status = (int) $this->request->getPost('status');
		$reason = trim((string) $this->request->getPost('reason'));
		$userId = (int) user_id();

		if ($leadId <= 0 || $status <= 0) {
			return $this->response->setJSON([
				'error' => 'Yes',
				'message' => 'Invalid lead or status.',
			]);
		}

		// Update tbl_sale_lead.status
		if ($this->crud->is_exist(['lead_id' => $leadId], 'tbl_sale_lead')) {
			$this->crud->update('tbl_sale_lead', ['status' => $status], ['lead_id' => $leadId]);
		} else {
			$this->crud->insert('tbl_sale_lead', ['lead_id' => $leadId, 'status' => $status]);
		}

		// Log to tbl_status_history
		$this->crud->insert('tbl_status_history', [
			'lead_id'     => $leadId,
			'case_status' => $status,
			'date'        => date('Y-m-d'),
			'user_id'     => $userId,
		]);

		// Log to tbl_hold_cancel_status
		$this->crud->insert('tbl_hold_cancel_status', [
			'lead_id'     => $leadId,
			'user_id'     => $userId,
			'status'      => $status,
			'reason'      => $reason,
			'reason_date' => date('Y-m-d'),
			'sys_date'    => date('Y-m-d'),
		]);

		// Fire automation
		try {
			\App\Services\Automation\AutomationEngine::trigger('status.changed', $leadId, [
				'user_id' => $userId,
				'status'  => $status,
			]);
		} catch (\Throwable $e) {
			log_message('error', 'Automation error on status change: ' . $e->getMessage());
		}

		// Get status label for response
		$statusRow = $this->db->table('tbl_case_status')
			->select('case_status')
			->where('id', $status)
			->get()->getRow();

		return $this->response->setJSON([
			'error'   => 'No',
			'message' => 'Status changed to ' . ($statusRow->case_status ?? $status),
		]);
	}

	public function status_history()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		if ($leadId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'rows' => []]);
		}

		$rows = $this->db->table('tbl_hold_cancel_status h')
			->select('h.*, IFNULL(u.alias_name, "System") AS user_name, cs.case_status')
			->join('users_list u', 'u.id = h.user_id', 'left')
			->join('tbl_case_status cs', 'cs.id = h.status', 'left')
			->where('h.lead_id', $leadId)
			->orderBy('h.id', 'DESC')
			->limit(20)
			->get()->getResultArray();

		return $this->response->setJSON(['error' => 'No', 'rows' => $rows]);
	}

	public function add_status_remark()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$reason = trim((string) $this->request->getPost('reason'));
		$userId = (int) user_id();

		if ($leadId <= 0 || $reason === '') {
			return $this->response->setJSON([
				'error'   => 'Yes',
				'message' => 'Lead ID and reason are required.',
			]);
		}

		// Get current status
		$sale = $this->db->table('tbl_sale_lead')
			->select('status')
			->where('lead_id', $leadId)
			->get()->getRow();

		$status = $sale ? (int) $sale->status : 0;

		$this->crud->insert('tbl_hold_cancel_status', [
			'lead_id'     => $leadId,
			'user_id'     => $userId,
			'status'      => $status,
			'reason'      => $reason,
			'reason_date' => date('Y-m-d'),
			'sys_date'    => date('Y-m-d'),
		]);

		return $this->response->setJSON([
			'error'   => 'No',
			'message' => 'Remark added successfully.',
		]);
	}

	// ── Post-Installer Team (PIT) ──

	public function pit_assign()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$pitUserId = (int) $this->request->getPost('post_installer_id');
		$userId = (int) user_id();

		if ($leadId <= 0 || $pitUserId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'message' => 'Lead and PIT user are required.']);
		}

		$this->db->transStart();

		// Update tbl_sale_lead
		$this->crud->update('tbl_sale_lead', [
			'post_installer_id' => $pitUserId,
			'post_installer_completed' => 0,
		], ['lead_id' => $leadId]);

		// Close any active PIT log
		$this->db->table('tbl_pit_log')
			->where('lead_id', $leadId)
			->where('completed_on IS NULL', null, false)
			->set('completed_on', date('Y-m-d H:i:s'))
			->update();

		// Create new PIT log
		$this->db->table('tbl_pit_log')->insert([
			'lead_id' => $leadId,
			'assigned_by' => $userId,
		]);

		$pitName = $this->db->table('users')->select('alias_name')->where('id', $pitUserId)->get()->getRow()->alias_name ?? 'Unknown';
		Events::trigger('lead.activity', [[
			'lead_id'      => $leadId,
			'module'       => 'salesform',
			'action'       => 'pit_assigned',
			'actor_type'   => 'staff',
			'actor_id'     => $userId,
			'description'  => 'Assigned to post installer: ' . $pitName,
			'meta'         => [
				'assignee_name' => $pitName,
				'source'        => 'staff_action',
			],
		]]);

		$this->db->transComplete();

		return $this->response->setJSON([
			'error' => $this->db->transStatus() ? 'No' : 'Yes',
			'message' => $this->db->transStatus() ? 'Assigned to ' . $pitName : 'Failed to assign.',
		]);
	}

	public function pit_unassign()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$userId = (int) user_id();

		if ($leadId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'message' => 'Lead ID required.']);
		}

		$this->db->transStart();

		// Get current PIT user for log
		$current = $this->db->table('tbl_sale_lead')->select('post_installer_id')->where('lead_id', $leadId)->get()->getRow();
		$pitName = '';
		if ($current && $current->post_installer_id > 0) {
			$pitName = $this->db->table('users')->select('alias_name')->where('id', $current->post_installer_id)->get()->getRow()->alias_name ?? '';
		}

		// Clear assignment
		$this->crud->update('tbl_sale_lead', [
			'post_installer_id' => 0,
			'post_installer_completed' => 0,
		], ['lead_id' => $leadId]);

		// Delete active PIT log
		$this->db->table('tbl_pit_log')
			->where('lead_id', $leadId)
			->where('completed_on IS NULL', null, false)
			->delete();

		Events::trigger('lead.activity', [[
			'lead_id'      => $leadId,
			'module'       => 'salesform',
			'action'       => 'pit_unassigned',
			'actor_type'   => 'staff',
			'actor_id'     => $userId,
			'description'  => 'Unassigned from post installer' . ($pitName ? ': ' . $pitName : ''),
			'meta'         => [
				'assignee_name' => $pitName ?: null,
				'source'        => 'staff_action',
			],
		]]);

		$this->db->transComplete();

		return $this->response->setJSON([
			'error' => $this->db->transStatus() ? 'No' : 'Yes',
			'message' => 'Unassigned from post installer.',
		]);
	}

	public function pit_mark_completed()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$userId = (int) user_id();

		if ($leadId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'message' => 'Lead ID required.']);
		}

		$this->db->transStart();

		// Mark completed
		$this->crud->update('tbl_sale_lead', [
			'post_installer_completed' => 1,
		], ['lead_id' => $leadId]);

		// Close active PIT log
		$this->db->table('tbl_pit_log')
			->where('lead_id', $leadId)
			->where('completed_on IS NULL', null, false)
			->set('completed_on', date('Y-m-d H:i:s'))
			->update();

		Events::trigger('lead.activity', [[
			'lead_id'      => $leadId,
			'module'       => 'salesform',
			'action'       => 'pit_completed',
			'actor_type'   => 'staff',
			'actor_id'     => $userId,
			'description'  => 'Post-install work marked as completed',
			'meta'         => [
				'source' => 'staff_action',
			],
		]]);

		$this->db->transComplete();

		// Email notification
		try {
			$lead = $this->db->table('leads l')
				->select("l.id, CONCAT_WS(' ', l.first_name, l.last_name) as customer_name, l.address, l.suburb, l.state, l.postcode, l.phone_no, l.mobile_no, l.email")
				->where('l.id', $leadId)->get()->getRow();

			$userName = $this->db->table('users')->select('alias_name, email')->where('id', $userId)->get()->getRow();

			if ($lead && $userName) {
				$to = config('SiteConfig')->admin_email ?? '';
				$subject = $leadId . ' : marked as completed by PIT - ' . ($lead->customer_name ?? '');
				$body = '<p>Lead <strong>#' . $leadId . '</strong> - <strong>' . esc($lead->customer_name) . '</strong> has been marked as completed by <strong>' . esc($userName->alias_name) . '</strong>.</p>'
					. '<p><strong>Address:</strong> ' . esc(trim($lead->address . ' ' . $lead->suburb . ' ' . $lead->state . ' ' . $lead->postcode)) . '</p>'
					. '<p><strong>Phone:</strong> ' . esc($lead->phone_no ?: $lead->mobile_no) . '</p>'
					. '<p><a href="' . site_url('salesform/' . $leadId) . '">View Salesform</a></p>';

				$email = \Config\Services::email();
				$email->setFrom($userName->email ?: 'noreply@startsolar.com.au', $userName->alias_name);
				$email->setTo($to);
				$email->setSubject($subject);
				$email->setMessage($body);
				$email->send(false);
			}
		} catch (\Throwable $e) {
			log_message('error', 'PIT completion email error: ' . $e->getMessage());
		}

		return $this->response->setJSON([
			'error' => $this->db->transStatus() ? 'No' : 'Yes',
			'message' => 'Marked as completed.',
		]);
	}

	public function pit_log()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		if ($leadId <= 0) {
			return $this->response->setJSON(['error' => 'Yes', 'rows' => []]);
		}

		$rows = $this->db->table('tbl_pit_log p')
			->select('p.*, IFNULL(u.alias_name, "System") AS assigned_by_name')
			->join('users_list u', 'u.id = p.assigned_by', 'left')
			->where('p.lead_id', $leadId)
			->orderBy('p.id', 'DESC')
			->limit(20)
			->get()->getResultArray();

		return $this->response->setJSON(['error' => 'No', 'rows' => $rows]);
	}

	public function save_stc_data()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$stcType = $this->request->getPost('stc_type');

		if (!$leadId || !in_array($stcType, ['panel', 'battery'], true)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid data.']);
		}

		$data = [
			'lead_id'            => $leadId,
			'stc_type'           => $stcType,
			'submitted_to'       => ((int)$this->request->getPost('submitted_to')) ?: null,
			'customer_type'      => trim($this->request->getPost('customer_type') ?? ''),
			'submitted_date'     => $this->request->getPost('submitted_date') ?: null,
			'no_of_stc'          => (int)$this->request->getPost('no_of_stc'),
			'todays_stc_price'   => (float)$this->request->getPost('todays_stc_price'),
			'stc_price_we_get'   => (float)$this->request->getPost('stc_price_we_get'),
			'gst'                => $this->request->getPost('gst') ?? 'No',
			'expected_price'     => (float)$this->request->getPost('expected_price'),
			'pvd_number'         => trim($this->request->getPost('pvd_number') ?? ''),
			'bulk_upload_id'     => trim($this->request->getPost('bulk_upload_id') ?? ''),
			'audit_fee_paid_date' => $this->request->getPost('audit_fee_paid_date') ?: null,
			'stc_sold_date'      => $this->request->getPost('stc_sold_date') ?: null,
			'receipt_id'         => trim($this->request->getPost('receipt_id') ?? ''),
			'received_date'      => $this->request->getPost('received_date') ?: null,
			'amount'             => (float)$this->request->getPost('amount'),
			'gst_amount'         => (float)$this->request->getPost('gst_amount'),
			'total_amount'       => (float)$this->request->getPost('total_amount'),
		];

		$db = db_connect();
		$exists = $db->table('tbl_lead_stc_detail')
			->where('lead_id', $leadId)
			->where('stc_type', $stcType)
			->get()->getRowArray();

		if ($exists) {
			$db->table('tbl_lead_stc_detail')
				->where('lead_id', $leadId)
				->where('stc_type', $stcType)
				->update($data);
		} else {
			$data['added_by'] = (int)user_id();
			$db->table('tbl_lead_stc_detail')->insert($data);
		}

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => ucfirst($stcType) . ' STC data saved.',
		]);
	}

	/**
	 * POST /salesform-api/approve_manually_systems
	 * Returns list of systems for the lead (used in approval dialog)
	 */
	public function approve_manually_systems()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		$systems = $this->leads_system_model->lead_system_detail($leadId);

		$result = [];
		foreach ($systems as $sys) {
			$sid     = (int)$sys['sid'];
			$summary = $sys['product_summary'] ?? [];
			$pvSize  = $summary['pv_size'] ?? 0;
			$invSize = $summary['inverter_size'] ?? 0;
			$batSize = $summary['battery_size'] ?? 0;

			// Build a human-readable label from products
			$products = $sys['products'] ?? [];
			$labels = [];
			foreach ($products as $p) {
				$parts = array_filter([
					$p['product'] ?? '',
					$p['brand'] ?? '',
					$p['size'] ?? '',
					$p['model'] ?? '',
					($p['product_no'] ?? '') ? ('×' . $p['product_no']) : '',
				]);
				$name = implode(' ', $parts);
				if ($name) $labels[] = $name;
			}

			$result[] = [
				'sid'      => $sid,
				'pv_size'  => (float)$pvSize,
				'inv_size' => (float)$invSize,
				'bat_size' => (float)$batSize,
				'label'    => $labels ? implode(', ', $labels) : ('System ' . $sid),
				'summary'  => ($pvSize ? $pvSize . 'kW PV' : '')
					. ($invSize ? ($pvSize ? ' + ' : '') . $invSize . 'kW Inv' : '')
					. ($batSize ? ' + ' . $batSize . 'kWh Bat' : ''),
			];
		}

		return $this->jsonResponse([
			'error'   => 'No',
			'systems' => $result,
			'count'   => count($result),
		]);
	}

	/**
	 * POST /salesform-api/approve_manually
	 * Manually approve quotation — sets quotation_approved, sale_date, selected_system
	 */
	public function approve_manually()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		// Only superadmin, manager, admin can approve manually
		$userGroup = auth()->user()->getGroups()[0] ?? '';
		if (!in_array($userGroup, ['superadmin', 'manager', 'admin', 'salesrep'], true)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'You do not have permission to approve manually.']);
		}

		$leadId    = (int)$this->request->getPost('lead_id');
		$saleDate  = trim($this->request->getPost('sale_date') ?? '');
		$remarks   = trim($this->request->getPost('remarks') ?? '');
		$selectedSystem = (int)$this->request->getPost('selected_system');

		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		if (!$saleDate) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Sale date is required.']);
		}

		// Verify the lead exists and is not already approved
		$db   = db_connect();
		$lead = $db->table('tbl_sale_lead')
			->select('lead_id, quotation_approved, quotation_status')
			->where('lead_id', $leadId)
			->get()->getRowArray();

		if (!$lead) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
		}

		if (($lead['quotation_approved'] ?? '') === 'Yes' || ($lead['quotation_status'] ?? '') === 'approved') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'This quotation is already approved.']);
		}

		// If multiple systems exist, selected_system is required
		$systemCount = (int)$db->table('tbl_lead_system_detail')
			->where('lead_id', $leadId)
			->countAllResults();

		if ($systemCount > 1 && $selectedSystem <= 0) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Please select a system to approve.']);
		}

		// If only 1 system, auto-select it
		if ($systemCount === 1 && $selectedSystem <= 0) {
			$onlySys = $db->table('tbl_lead_system_detail')
				->select('sid')
				->where('lead_id', $leadId)
				->get()->getRowArray();
			$selectedSystem = (int)($onlySys['sid'] ?? 1);
		}

		// Validate selected system exists for this lead
		if ($selectedSystem > 0) {
			$sysExists = $db->table('tbl_lead_system_detail')
				->where('lead_id', $leadId)
				->where('sid', $selectedSystem)
				->countAllResults();
			if (!$sysExists) {
				return $this->jsonResponse(['error' => 'Yes', 'message' => 'Selected system not found.']);
			}
		}

		// Parse sale date
		$parsedDate = date('Y-m-d', strtotime($saleDate));
		if (!$parsedDate || $parsedDate === '1970-01-01') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid sale date format.']);
		}

		// Update tbl_sale_lead
		$approverName = $db->table('users_list')->select('alias_name')->where('id', (int) user_id())->get()->getRowArray();
		$db->table('tbl_sale_lead')
			->where('lead_id', $leadId)
			->update([
				'sale_date'               => $parsedDate,
				'quotation_approved'      => 'Yes',
				'quotation_approved_date' => $parsedDate,
				'customer_signature'      => 'Manually',
				'name_to_printed'         => $approverName['alias_name'] ?? auth()->user()->username ?? 'Admin',
				'quotation_status'        => 'approved',
				'selected_system'         => $selectedSystem,
			]);

		// Mark products as post-install for the selected system
		$db->table('tbl_lead_product_detail')
			->where('lead_id', $leadId)
			->where('sid', $selectedSystem)
			->update(['post_install_product' => 1]);

		// Save remarks if provided
		if ($remarks !== '') {
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'    => $leadId,
				'type'       => 'remarks_for_all',
				'remarks'    => '[Manual Approval] ' . $remarks,
				'added_by'   => (int)user_id()
			]);
		}

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Quotation approved manually' . ($selectedSystem ? ' (System ' . $selectedSystem . ')' : '') . '.',
		]);
	}

	/**
	 * POST /salesform-api/revoke_approval
	 * Revoke a quotation approval (superadmin/manager only).
	 */
	public function revoke_approval()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$userGroup = auth()->user()->getGroups()[0] ?? '';
		if (!in_array($userGroup, ['superadmin', 'manager'], true)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Only managers can revoke approvals.']);
		}

		$leadId = (int) $this->request->getPost('lead_id');
		$reason = trim($this->request->getPost('reason') ?? '');

		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}
		if ($reason === '') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Reason is required.']);
		}

		$db = db_connect();
		$saleLead = $db->table('tbl_sale_lead')
			->select('lead_id, quotation_approved')
			->where('lead_id', $leadId)
			->get()->getRowArray();

		if (!$saleLead || ($saleLead['quotation_approved'] ?? '') !== 'Yes') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'This quotation is not approved.']);
		}

		// Reset tbl_sale_lead approval fields
		$db->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
			'quotation_approved'      => 'No',
			'quotation_approved_date' => null,
			'quotation_status'        => 'sent',
			'customer_signature'      => null,
			'name_to_printed'         => null,
		]);

		// Reset leads table
		$db->table('leads')->where('id', $leadId)->update([
			'feedback' => 'Open',
			'output'   => null,
			'reason'   => null,
		]);

		// Log remark
		$userName = auth()->user()->username ?? 'Admin';
		$db->table('tbl_lead_remarks')->insert([
			'lead_id'  => $leadId,
			'type'     => 'remarks_for_all',
			'remarks'  => "[Approval Revoked] by {$userName} — {$reason}",
			'added_by' => (int) user_id(),
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Quotation approval has been revoked.',
		]);
	}

	// ─── Commission Endpoints ────────────────────────────

	public function save_commission()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$amount = (float) $this->request->getPost('commission_amount');

		if (!$leadId) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);

		db_connect()->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
			'commission_amount' => $amount,
		]);

		return $this->jsonResponse(['error' => 'No', 'message' => 'Commission saved.']);
	}

	public function save_commission_payment()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int) $this->request->getPost('lead_id');
		$amount = trim($this->request->getPost('paid_amount') ?? '');
		$method = trim($this->request->getPost('paid_method') ?? '');
		$date   = trim($this->request->getPost('paid_date') ?? '');
		$action = trim($this->request->getPost('action') ?? 'Add');
		$id     = (int) $this->request->getPost('id');

		if (!$leadId || $amount === '' || $method === '' || $date === '') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Amount, method, and date are required.']);
		}

		$db   = db_connect();
		$data = [
			'lead_id'     => $leadId,
			'paid_amount' => (float) $amount,
			'paid_date'   => function_exists('mysql_date') ? mysql_date($date) : $date,
			'paid_method' => $method,
		];

		if ($action === 'Edit' && $id > 0) {
			$data['updated_by'] = (int) user_id();
			$data['updated_on'] = date('Y-m-d H:i:s');
			$db->table('tbl_sales_rep_payment')->where('id', $id)->update($data);
		} else {
			$data['added_by'] = (int) user_id();
			$data['added_on'] = date('Y-m-d H:i:s');
			$db->table('tbl_sales_rep_payment')->insert($data);
		}

		return $this->jsonResponse(['error' => 'No', 'message' => 'Payment saved.']);
	}

	public function delete_commission_payment()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$id = (int) $this->request->getPost('id');
		if ($id <= 0) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid ID.']);

		db_connect()->table('tbl_sales_rep_payment')->where('id', $id)->delete();

		return $this->jsonResponse(['error' => 'No', 'message' => 'Payment deleted.']);
	}

	public function get_commission_payment()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$id = (int) $this->request->getPost('id');
		$row = db_connect()->table('tbl_sales_rep_payment')->where('id', $id)->get()->getRowArray();

		if (!$row) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found.']);

		$row['paid_date'] = !empty($row['paid_date']) && function_exists('date_display') ? date_display($row['paid_date']) : ($row['paid_date'] ?? '');

		return $this->jsonResponse(array_merge(['error' => 'No'], $row));
	}

	/**
	 * POST /salesform-api/send_document_request
	 * Send document upload request to customer via Email/SMS/Both
	 */
	public function send_document_request()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId  = (int)$this->request->getPost('lead_id');
		$sendOver = trim($this->request->getPost('send_over') ?? '');

		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}
		if (!in_array($sendOver, ['Email', 'SMS', 'Both'], true)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Please select how to send.']);
		}

		helper('security_helper');

		$db   = db_connect();
		$lead = $db->table('leads l')
			->select('l.id, l.first_name, l.last_name, l.email, l.mobile_no, l.phone_no, l.sales_rep_id')
			->where('l.id', $leadId)
			->get()->getRowArray();

		if (!$lead) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
		}

		$email    = $lead['email'] ?? '';
		$mobile   = $lead['mobile_no'] ?? $lead['phone_no'] ?? '';
		$custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));

		// Validate contact availability
		if (in_array($sendOver, ['Email', 'Both']) && empty($email)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Customer email is missing.']);
		}
		if (in_array($sendOver, ['SMS', 'Both']) && empty($mobile)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Customer mobile number is missing.']);
		}

		$portalLink = site_url('upload-document/' . encrypt_url($leadId));
		$sent = [];

		// Send Email
		if (in_array($sendOver, ['Email', 'Both'])) {
			try {
				$mailData = (new \App\Services\MailDataService())->forLead($leadId);
				(new \App\Services\MailService())->send([
					'template_code' => 'DOCUMENT_REQUEST',
					'to'            => [$email],
					'vars'          => $mailData,
					'lead_id'       => $leadId,
					'sync'          => true,
				]);
				$sent[] = 'Email';
			} catch (\Throwable $e) {
				log_message('error', 'Document request email failed: ' . $e->getMessage());
			}
		}

		// Send SMS
		if (in_array($sendOver, ['SMS', 'Both'])) {
			try {
				$smsService = new \App\Services\SMSService();
				$smsBody = "Hi {$custName}, please upload your documents here: {$portalLink}";
				$smsService->send($mobile, $smsBody);
				$sent[] = 'SMS';
			} catch (\Throwable $e) {
				log_message('error', 'Document request SMS failed: ' . $e->getMessage());
			}
		}

		// Log remark
		if (!empty($sent)) {
			$senderName = auth()->user()->alias_name ?? 'System';
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'    => $leadId,
				'type'       => 'remarks_for_all',
				'remarks'    => 'Document request sent by ' . $senderName . ' via ' . implode(' & ', $sent) . '.',
				'added_by'   => (int)user_id(),
				'created_at' => date('Y-m-d H:i:s'),
			]);
		}

		if (empty($sent)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to send document request.']);
		}

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Document request sent via ' . implode(' & ', $sent) . '.',
		]);
	}

	/* ═══════════════════════════════════════════
	 * SUPPLIER & INSTALLER MANAGEMENT
	 * ═══════════════════════════════════════════ */

	/**
	 * POST /salesform-api/save_supplier
	 */
	public function save_supplier()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId     = (int)$this->request->getPost('lead_id');
		$supplierId = (int)$this->request->getPost('supplier_id');
		$invoiceNo  = trim($this->request->getPost('invoice_no') ?? '');
		$orderDate  = trim($this->request->getPost('order_date') ?? '');

		if (!$leadId || !$supplierId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead and supplier are required.']);
		}

		$db = db_connect();
		$db->table('tbl_lead_supplier_detail')->insert([
			'lead_id'     => $leadId,
			'supplier_id' => $supplierId,
			'invoice_no'  => $invoiceNo,
			'order_date'  => $orderDate ?: null,
			'added_by'    => (int)user_id(),
			'created_at'  => date('Y-m-d H:i:s'),
		]);

		return $this->jsonResponse(['error' => 'No', 'message' => 'Supplier detail saved.']);
	}

	/**
	 * POST /salesform-api/delete_supplier
	 */
	public function delete_supplier()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$id     = (int)$this->request->getPost('id');
		$leadId = (int)$this->request->getPost('lead_id');

		if (!$id || !$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		db_connect()->table('tbl_lead_supplier_detail')
			->where('id', $id)
			->where('lead_id', $leadId)
			->delete();

		return $this->jsonResponse(['error' => 'No', 'message' => 'Supplier detail deleted.']);
	}

	/**
	 * POST /salesform-api/supplier_list
	 * Returns HTML table of suppliers for this lead
	 */
	public function supplier_list()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$db     = db_connect();

		$rows = $db->table('tbl_lead_supplier_detail sd')
			->select('sd.*, s.name as supplier_name, u.alias_name as added_by_name')
			->join('tbl_suppliers s', 's.id = sd.supplier_id', 'left')
			->join('users_list u', 'u.id = sd.added_by', 'left')
			->where('sd.lead_id', $leadId)
			->orderBy('sd.id', 'DESC')
			->get()->getResultArray();

		return $this->jsonResponse(['error' => 'No', 'rows' => $rows]);
	}

	/**
	 * POST /salesform-api/get_installer_employees
	 * Returns employees/electricians for a given installer
	 */
	public function get_installer_employees()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$installerId = (int)$this->request->getPost('installer_id');
		if (!$installerId) {
			return $this->jsonResponse(['error' => 'No', 'employees' => []]);
		}

		$db = db_connect();

		// Check if tbl_installer_employee exists
		if (!$db->tableExists('tbl_installer_employee')) {
			return $this->jsonResponse(['error' => 'No', 'employees' => []]);
		}

		$rows = $db->table('tbl_installer_employee')
			->select('id, CONCAT_WS(" ", first_name, last_name) as name')
			->where('installer_id', $installerId)
			->where('status', 1)
			->orderBy('first_name')
			->get()->getResultArray();

		return $this->jsonResponse(['error' => 'No', 'employees' => $rows]);
	}

	/**
	 * POST /salesform-api/save_installer_detail
	 * Save installer assignment + scheduling fields
	 */
	public function save_installer_detail()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		$data = [
			'installer_id'              => ((int)$this->request->getPost('installer_id')) ?: null,
			'electrician_id'            => ((int)$this->request->getPost('electrician_id')) ?: null,
			'scheduled_install_date'    => $this->request->getPost('scheduled_install_date') ?: null,
			'scheduled_install_time'    => $this->request->getPost('scheduled_install_time') ?: null,
			'stock_delivered_date'      => $this->request->getPost('stock_delivered_date') ?: null,
			'installation_type'         => $this->request->getPost('installation_type') ?: null,
			'connection_type'           => $this->request->getPost('connection_type') ?: null,
			'green_deal_ref'            => trim($this->request->getPost('green_deal_ref') ?? ''),
			'visible_to_installer'      => (int)($this->request->getPost('visible_to_installer') ?? 0),
			'battery_integration_type'  => $this->request->getPost('battery_integration_type') ?: null,
			'battery_install_type'      => $this->request->getPost('battery_install_type') ?: null,
			'battery_install_location'  => $this->request->getPost('battery_install_location') ?: null,
			'additional_capacity'       => trim($this->request->getPost('additional_capacity') ?? ''),
		];

		db_connect()->table('tbl_sale_lead')
			->where('lead_id', $leadId)
			->update($data);

		return $this->jsonResponse(['error' => 'No', 'message' => 'Installer details saved.']);
	}

	/**
	 * POST /salesform-api/get_job_detail
	 * Returns formatted job detail text for clipboard copy
	 */
	public function get_job_detail()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$db     = db_connect();

		$lead = $db->table('leads l')
			->select("l.id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.address, l.suburb, l.state, l.postcode,
					  sl.installer_id, sl.electrician_id, sl.scheduled_install_date, sl.scheduled_install_time,
					  CONCAT_WS(' ', i.first_name, i.last_name) as installer_name, i.contact_number as installer_phone")
			->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
			->join('tbl_installer i', 'i.id = sl.installer_id', 'left')
			->where('l.id', $leadId)
			->get()->getRowArray();

		if (!$lead) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
		}

		$custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
		$address  = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));
		$contact  = implode(' / ', array_filter([$lead['phone_no'] ?? '', $lead['mobile_no'] ?? '']));
		$schedDate = !empty($lead['scheduled_install_date']) ? date('d M Y', strtotime($lead['scheduled_install_date'])) : '';
		$schedTime = $lead['scheduled_install_time'] ?? '';

		$text = "LMS ID: #{$lead['id']}\n"
			. "Customer: {$custName}\n"
			. "Address: {$address}\n"
			. "Contact: {$contact}\n"
			. ($lead['installer_name'] ? "Installer: {$lead['installer_name']}" . ($lead['installer_phone'] ? " ({$lead['installer_phone']})" : '') . "\n" : '')
			. ($schedDate ? "Install Date: {$schedDate}" . ($schedTime ? " {$schedTime}" : '') . "\n" : '');

		return $this->jsonResponse(['error' => 'No', 'text' => trim($text)]);
	}

	/**
	 * POST /salesform-api/save_serial_number
	 */
	public function save_serial_number()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId   = (int)$this->request->getPost('lead_id');
		$serialNo = trim($this->request->getPost('serial_no') ?? '');
		$dateInst = trim($this->request->getPost('date_installed') ?? '');

		if (!$leadId || !$serialNo) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead and serial number are required.']);
		}

		db_connect()->table('tbl_lead_inverter_serial')->insert([
			'lead_id'        => $leadId,
			'serial_no'      => $serialNo,
			'date_installed' => $dateInst ?: null,
			'added_by'       => (int)user_id(),
			'created_at'     => date('Y-m-d H:i:s'),
		]);

		return $this->jsonResponse(['error' => 'No', 'message' => 'Serial number saved.']);
	}

	/**
	 * POST /salesform-api/save_serial_numbers_bulk
	 */
	public function save_serial_numbers_bulk()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$rows   = $this->request->getPost('rows') ?? [];

		if (!$leadId || empty($rows)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data to save.']);
		}

		$db = db_connect();
		$saved = 0;
		foreach ($rows as $row) {
			$sn = trim($row['serial_no'] ?? '');
			if (!$sn) continue;
			$db->table('tbl_lead_inverter_serial')->insert([
				'lead_id'        => $leadId,
				'serial_no'      => $sn,
				'date_installed' => !empty($row['date_installed']) ? $row['date_installed'] : null,
				'added_by'       => (int)user_id(),
				'created_at'     => date('Y-m-d H:i:s'),
			]);
			$saved++;
		}

		return $this->jsonResponse(['error' => 'No', 'message' => $saved . ' serial number(s) saved.']);
	}

	/**
	 * POST /salesform-api/save_suppliers_bulk
	 */
	public function save_suppliers_bulk()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$rows   = $this->request->getPost('rows') ?? [];

		if (!$leadId || empty($rows)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data to save.']);
		}

		$db = db_connect();
		$saved = 0;
		foreach ($rows as $row) {
			$supplierId = (int)($row['supplier_id'] ?? 0);
			if (!$supplierId) continue;
			$db->table('tbl_lead_supplier_detail')->insert([
				'lead_id'     => $leadId,
				'supplier_id' => $supplierId,
				'invoice_no'  => trim($row['invoice_no'] ?? ''),
				'order_date'  => !empty($row['order_date']) ? $row['order_date'] : null,
				'added_by'    => (int)user_id(),
				'created_at'  => date('Y-m-d H:i:s'),
			]);
			$saved++;
		}

		return $this->jsonResponse(['error' => 'No', 'message' => $saved . ' supplier detail(s) saved.']);
	}

	/**
	 * POST /salesform-api/delete_serial_number
	 */
	public function delete_serial_number()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$id     = (int)$this->request->getPost('id');
		$leadId = (int)$this->request->getPost('lead_id');

		if (!$id || !$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		db_connect()->table('tbl_lead_inverter_serial')
			->where('id', $id)
			->where('lead_id', $leadId)
			->delete();

		return $this->jsonResponse(['error' => 'No', 'message' => 'Serial number deleted.']);
	}

	/**
	 * POST /salesform-api/upload_panel_layout
	 */
	public function upload_panel_layout()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$sid    = (int)$this->request->getPost('sid');
		$files  = $this->request->getFileMultiple('panel_files');

		if (!$leadId || !$sid || empty($files)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Missing data.']);
		}

		$db      = db_connect();
		$saleLead = $db->table('tbl_sale_lead')->select('quotation_approved')->where('lead_id', $leadId)->get()->getRowArray();
		if (($saleLead['quotation_approved'] ?? '') === 'Yes') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Panel layout cannot be changed after quotation approval.']);
		}

		$s3      = service('s3');
		$allowed = ['image/jpg', 'image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
		$saved   = 0;

		foreach ($files as $file) {
			if (!$file->isValid() || $file->hasMoved()) continue;
			if (!in_array($file->getClientMimeType(), $allowed)) continue;

			$folder   = "uploads/panel_layout/{$leadId}";
			$tmpDir   = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . $folder;
			if (!is_dir($tmpDir)) mkdir($tmpDir, 0775, true);

			$newName = $file->getRandomName();
			$file->move($tmpDir, $newName);
			$localPath = $tmpDir . DIRECTORY_SEPARATOR . $newName;

			$uploaded = $s3->upload_file_aws_s3([
				'filename'      => $newName,
				'filepath'      => $tmpDir,
				'upload_folder' => $folder,
				'extension'     => $file->getClientExtension(),
				'file'          => $localPath,
			]);

			@unlink($localPath);

			if (($uploaded['error'] ?? 'Yes') !== 'No') continue;

			$db->table('tbl_lead_panel_layout')->insert([
				'lead_id'    => $leadId,
				'sid'        => $sid,
				'file_name'  => $file->getClientName(),
				'file_url'   => $uploaded['file_url'] ?? '',
				'file_size'  => $file->getSize(),
				'added_by'   => (int)user_id(),
				'created_at' => date('Y-m-d H:i:s'),
			]);
			$saved++;
		}

		if ($saved === 0) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No valid files uploaded. Allowed: jpg, png, webp, pdf.']);
		}

		return $this->jsonResponse(['error' => 'No', 'message' => "{$saved} panel layout(s) uploaded."]);
	}

	/**
	 * POST /salesform-api/delete_panel_layout
	 */
	public function delete_panel_layout()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$id     = (int)$this->request->getPost('id');
		$leadId = (int)$this->request->getPost('lead_id');

		if (!$id || !$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db = db_connect();
		$saleLead = $db->table('tbl_sale_lead')->select('quotation_approved')->where('lead_id', $leadId)->get()->getRowArray();
		if (($saleLead['quotation_approved'] ?? '') === 'Yes') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Panel layout cannot be changed after quotation approval.']);
		}

		$db->table('tbl_lead_panel_layout')
			->where('id', $id)
			->where('lead_id', $leadId)
			->delete();

		return $this->jsonResponse(['error' => 'No', 'message' => 'Panel layout deleted.']);
	}

	/**
	 * POST /salesform-api/save_designed_layout
	 * Save panel layout from the map-based designer (base64 PNG → S3)
	 */
	public function save_designed_layout()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$sid    = (int)$this->request->getPost('sid');
		$image  = $this->request->getPost('image');

		if (!$leadId || !$sid || !$image) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Missing data.']);
		}

		$db = db_connect();
		$saleLead = $db->table('tbl_sale_lead')->select('quotation_approved')->where('lead_id', $leadId)->get()->getRowArray();
		if (($saleLead['quotation_approved'] ?? '') === 'Yes') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Panel layout cannot be changed after quotation approval.']);
		}

		$imageData = preg_replace('#^data:image/\w+;base64,#i', '', $image);
		$imageData = base64_decode($imageData);
		if (!$imageData) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid image data.']);
		}

		$tmpFile = tempnam(sys_get_temp_dir(), 'pld_');
		file_put_contents($tmpFile, $imageData);

		$fileName = 'panel_design_' . time() . '.png';
		$s3Key    = "uploads/panel_layout/{$leadId}/{$fileName}";
		$s3       = service('s3');
		$result   = $s3->upload_file_aws_s3([
			'file'        => $tmpFile,
			's3_key'      => $s3Key,
			'contentType' => 'image/png',
		]);
		@unlink($tmpFile);

		if (($result['error'] ?? 'Yes') !== 'No') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Upload failed.']);
		}

		$fileUrl = $result['file_url'] ?? '';

		$db->table('tbl_lead_panel_layout')->insert([
			'lead_id'    => $leadId,
			'sid'        => $sid,
			'file_name'  => $fileName,
			'file_url'   => $fileUrl,
			'file_size'  => strlen($imageData),
			'added_by'   => (int)user_id(),
			'created_at' => date('Y-m-d H:i:s'),
		]);

		return $this->jsonResponse(['error' => 'No', 'message' => 'Panel layout saved.', 'file_url' => $fileUrl]);
	}

	/**
	 * POST /salesform-api/get_lead_coordinates
	 * Returns lat/lng for a lead, geocodes if missing.
	 */
	public function get_lead_coordinates()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['lat' => 0, 'lng' => 0]);
		}

		$db   = db_connect();
		$lead = $db->table('leads')
			->select('latitude, longitude, address, suburb, state, postcode')
			->where('id', $leadId)
			->get()->getRowArray();

		$lat = (float)($lead['latitude'] ?? 0);
		$lng = (float)($lead['longitude'] ?? 0);

		if (($lat == 0 || $lng == 0) && !empty($lead['address'])) {
			helper('global');
			$addr = trim(($lead['address'] ?? '') . ' ' . ($lead['suburb'] ?? '') . ' ' . ($lead['state'] ?? '') . ' ' . ($lead['postcode'] ?? ''));
			if (function_exists('address_latitude_longitude')) {
				$coords = address_latitude_longitude($addr);
				if (!empty($coords['latitude']) && !empty($coords['longitude'])) {
					$lat = (float)$coords['latitude'];
					$lng = (float)$coords['longitude'];
					$db->table('leads')->where('id', $leadId)->update([
						'latitude' => $lat, 'longitude' => $lng,
					]);
				}
			}
		}

		return $this->jsonResponse(['lat' => $lat, 'lng' => $lng]);
	}

	/**
	 * POST /salesform-api/fetch_solar_roi
	 * Fetch Google Solar data and compute ROI for a system.
	 */
	public function fetch_solar_roi()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$sid    = (int)$this->request->getPost('sid');

		if (!$leadId || !$sid) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Missing lead or system ID.']);
		}

		$db = db_connect();

		// Get API key
		$config = $db->table('tbl_app_config')->select('google_solar_api_enabled, google_solar_api_key')->where('id', 1)->get()->getRow();
		$isGoogleSolarEnabled = (($config->google_solar_api_enabled ?? (!empty($config->google_solar_api_key) ? 'Yes' : 'No')) === 'Yes');
		if (!$isGoogleSolarEnabled) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Google Solar API is disabled in app settings.']);
		}
		if (empty($config->google_solar_api_key)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Google Solar API key not configured in app settings.']);
		}

		// Get lead coordinates
		helper('global');
		$lead = $db->table('leads')->select('latitude, longitude, address, suburb, state, postcode')->where('id', $leadId)->get()->getRowArray();
		$saleLead = $db->table('tbl_sale_lead')->select('quotation_approved')->where('lead_id', $leadId)->get()->getRowArray();
		if (($saleLead['quotation_approved'] ?? '') === 'Yes') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Solar ROI cannot be fetched after quotation approval.']);
		}

		$lat = (float)($lead['latitude'] ?? 0);
		$lng = (float)($lead['longitude'] ?? 0);

		if (($lat == 0 || $lng == 0) && !empty($lead['address'])) {
			if (function_exists('address_latitude_longitude')) {
				$coords = address_latitude_longitude(trim($lead['address'] . ' ' . ($lead['suburb'] ?? '') . ' ' . ($lead['state'] ?? '') . ' ' . ($lead['postcode'] ?? '')));
				if (!empty($coords['latitude']) && !empty($coords['longitude'])) {
					$lat = (float)$coords['latitude'];
					$lng = (float)$coords['longitude'];
					$db->table('leads')->where('id', $leadId)->update(['latitude' => $lat, 'longitude' => $lng]);
				}
			}
		}

		if ($lat == 0 || $lng == 0) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Could not determine coordinates for this address.']);
		}

		// Fetch from Google Solar API
		$svc = new \App\Services\GoogleSolarService($config->google_solar_api_key);
		$result = $svc->getBuildingInsights($lat, $lng);

		if (!$result['success']) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => $result['error'] ?? 'API call failed.']);
		}

		$metrics = $svc->extractMetrics($result['data']);

		// Cache in tbl_google_solar_insights
		$cached = $db->table('tbl_google_solar_insights')->where('lead_id', $leadId)->get()->getRowArray();
		$cacheData = [
			'lead_id' => $leadId, 'lat' => $lat, 'lng' => $lng,
			'max_panels' => $metrics['max_panels'], 'max_sunshine_hours' => $metrics['max_sunshine_hours'],
			'max_roof_area_m2' => $metrics['max_roof_area_m2'], 'yearly_energy_dc_kwh' => $metrics['yearly_dc_kwh'],
			'panel_capacity_watts' => $metrics['panel_capacity_w'], 'per_panel_kwh' => $metrics['per_panel_kwh'],
			'raw_json' => json_encode($result['data']), 'fetched_at' => date('Y-m-d H:i:s'),
		];
		if ($cached) $db->table('tbl_google_solar_insights')->where('lead_id', $leadId)->update($cacheData);
		else $db->table('tbl_google_solar_insights')->insert($cacheData);

		// Get system products & pricing for ROI
		$products = $db->table('lead_product_detail')->where(['lead_id' => $leadId, 'sid' => $sid, 'pid' => 1])->get()->getRowArray();
		$system = $db->table('tbl_lead_system_detail')->where(['lead_id' => $leadId, 'sid' => $sid])->get()->getRowArray();

		$panelCount = (int)($products['product_no'] ?? 0);
		$systemKw   = (float)($products['system_size'] ?? 0);
		$pocketCost  = (float)($system['pocket_cost'] ?? 0);
		$chargedCost = (float)($system['charged_to_customer'] ?? 0);
		$totalCost   = (float)($system['total_inc_gst_cost'] ?? 0);
		$systemCost  = ($pocketCost > 100) ? $pocketCost : (($chargedCost > 100) ? $chargedCost : $totalCost);

		if ($panelCount <= 0) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No panels found in this system. Add panels first.']);
		}

		$roi = $svc->computeRoi($metrics, [
			'panel_count' => $panelCount, 'system_kw' => $systemKw,
			'system_cost' => $systemCost, 'system_cost_fallback' => $totalCost,
			'import_rate' => 0.38, 'feed_in_rate' => 0.10,
			'self_consumption_pct' => 0.50,
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Solar data fetched successfully.',
			'metrics' => $metrics,
			'roi'     => $roi,
		]);
	}

	/**
	 * POST /salesform-api/push_bs_api
	 * Push lead to backend system (Start Solar / Green Deal)
	 */
	public function push_bs_api()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$system = trim($this->request->getPost('system') ?? '');

		if (!$leadId || !$system) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db       = db_connect();
		$userName = auth()->user()->alias_name ?? 'Unknown';

		// Validate account exists and is active
		$account = $db->table('integration_accounts')
			->where('account_key', $system)
			->where('is_active', 1)
			->get()->getRowArray();

		if (!$account) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Integration account not found or inactive.']);
		}

		$label    = $account['account_name'] ?? $system;
		$provider = $account['provider'] ?? '';

		try {
			$jobId   = '';
			$message = '';

			if ($provider === 'bridgeselect') {
				$bs = new \App\Services\BridgeSelectService();
				$bs->setAccount($system);
				$result = $bs->createOrEditJobFromLead($leadId);

				if (($result['error'] ?? 'Yes') !== 'No') {
					return $this->jsonResponse(['error' => 'Yes', 'message' => $result['msg'] ?? 'Bridge Select API failed.']);
				}

				$jobId   = $result['bselectid'] ?? '';
				$message = $result['msg'] ?? 'Job pushed successfully.';
				if ($jobId) $message .= ' (BS ID: ' . $jobId . ')';

			} elseif ($provider === 'greendeal') {
				$gd = new \App\Services\GreenDealService();
				$result = $gd->createJob($leadId);

				if (($result['error'] ?? 'Yes') !== 'No') {
					return $this->jsonResponse(['error' => 'Yes', 'message' => $result['message'] ?? 'Green Deal API failed.']);
				}

				$jobId   = $result['green_deal_id'] ?? '';
				$message = $result['message'] ?? 'Job pushed successfully.';

				if ($jobId) {
					$db->table('tbl_sale_lead')->where('lead_id', $leadId)->update(['green_deal_ref' => $jobId]);
				}

			} elseif ($provider === 'pylon') {
				// Pylon integration — placeholder for future API implementation
				$message = "Job registered with {$label}. API integration coming soon.";
			}

			// Save job ID + mark as sent
			$db->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
				'bs_api_system'  => $system,
				'bs_job_id'      => $jobId ?: null,
				'bs_api_sent_by' => (int)user_id(),
				'bs_api_sent_at' => date('Y-m-d H:i:s'),
			]);

			// Log remark
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'    => $leadId,
				'type'       => 'remarks_for_all',
				'remarks'    => "Job pushed to {$label} by {$userName}.",
				'added_by'   => (int)user_id(),
			]);

			return $this->jsonResponse([
				'error'   => 'No',
				'message' => $message,
			]);

		} catch (\Throwable $e) {
			log_message('error', "BS API push failed ({$system}): " . $e->getMessage());
			return $this->jsonResponse(['error' => 'Yes', 'message' => $e->getMessage()]);
		}
	}

	/**
	 * POST /salesform-api/remove_bs_api
	 */
	public function remove_bs_api()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		db_connect()->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
			'bs_api_system'  => null,
			'bs_api_sent_by' => null,
			'bs_api_sent_at' => null,
		]);

		return $this->jsonResponse(['error' => 'No', 'message' => 'Backend system mapping removed.']);
	}

	/**
	 * POST /salesform-api/notify_installer
	 * Send job detail + scheduler link to installer via Email/SMS/Both
	 */
	public function notify_installer()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId   = (int)$this->request->getPost('lead_id');
		$sendOver = trim($this->request->getPost('send_over') ?? '');

		if (!$leadId || !in_array($sendOver, ['Email', 'SMS', 'Both'], true)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db   = db_connect();
		$lead = $db->table('leads l')
			->select("l.id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.address, l.suburb, l.state, l.postcode,
					  sl.installer_id, sl.scheduled_install_date, sl.scheduled_install_time")
			->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
			->where('l.id', $leadId)
			->get()->getRowArray();

		if (!$lead || empty($lead['installer_id'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No installer assigned to this lead.']);
		}

		$installer = $db->table('tbl_installer')
			->select('id, alias_name, email, contact_number, unique_url, url_status')
			->where('id', (int)$lead['installer_id'])
			->get()->getRowArray();

		if (!$installer) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Installer not found.']);
		}

		$instEmail = $installer['email'] ?? '';
		$instPhone = $installer['contact_number'] ?? '';

		if (in_array($sendOver, ['Email', 'Both']) && empty($instEmail)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Installer email is not available.']);
		}
		if (in_array($sendOver, ['SMS', 'Both']) && empty($instPhone)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Installer phone is not available.']);
		}

		$custName   = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
		$address    = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));
		$contact    = implode(' / ', array_filter([$lead['phone_no'] ?? '', $lead['mobile_no'] ?? '']));
		$schedDate  = !empty($lead['scheduled_install_date']) ? date('d M Y', strtotime($lead['scheduled_install_date'])) : 'Not scheduled';
		$schedTime  = $lead['scheduled_install_time'] ?? '';
		$instName   = $installer['alias_name'] ?? '';

		// Job scheduler link
		$schedulerLink = '';
		if (!empty($installer['unique_url']) && ($installer['url_status'] ?? '') === 'active') {
			$schedulerLink = site_url('job-schedule/' . $installer['unique_url']);
		}

		$appConfig   = model('\Modules\Master\Models\AppSettingModel')->find(1);
		$companyName = $appConfig->company_name ?? 'Start Solar';
		$sent = [];

		// Email
		if (in_array($sendOver, ['Email', 'Both'])) {
			try {
				$mailData = (new \App\Services\MailDataService())->forLead($leadId);
				$mailData['installer'] = [
					'name'           => $instName,
					'schedule'       => $schedDate . ($schedTime ? " {$schedTime}" : ''),
					'scheduler_link' => $schedulerLink,
				];

				(new \App\Services\MailService())->send([
					'template_code' => 'INSTALLER_JOB_NOTIFICATION',
					'to'            => [$instEmail],
					'vars'          => $mailData,
					'lead_id'       => $leadId,
					'sync'          => true,
				]);
				$sent[] = 'Email';
			} catch (\Throwable $e) {
				log_message('error', 'Installer notify email failed: ' . $e->getMessage());
			}
		}

		// SMS
		if (in_array($sendOver, ['SMS', 'Both'])) {
			try {
				$smsBody = "Hi {$instName}, new job assigned:\n"
					. "LMS #{$leadId}\n"
					. "{$custName}\n"
					. "{$address}\n"
					. "Contact: {$contact}\n"
					. "Schedule: {$schedDate}" . ($schedTime ? " {$schedTime}" : '') . "\n";
				if ($schedulerLink) {
					$smsBody .= "Job Scheduler: {$schedulerLink}\n";
				}
				$smsBody .= "- {$companyName}";

				$smsService = new \App\Services\SMSService();
				$smsService->send([
					'to_phone' => $instPhone,
					'body'     => $smsBody,
					'lead_id'  => $leadId,
				]);
				$sent[] = 'SMS';
			} catch (\Throwable $e) {
				log_message('error', 'Installer notify SMS failed: ' . $e->getMessage());
			}
		}

		if (!empty($sent)) {
			$senderName = auth()->user()->alias_name ?? 'System';
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'    => $leadId,
				'type'       => 'remarks_for_all',
				'remarks'    => "Installer ({$instName}) notified via " . implode(' & ', $sent) . " by {$senderName}.",
				'added_by'   => (int)user_id(),
				'created_at' => date('Y-m-d H:i:s'),
			]);
		}

		if (empty($sent)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to notify installer.']);
		}

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => "Installer notified via " . implode(' & ', $sent) . ".",
		]);
	}

	/**
	 * POST /salesform-api/push_gosolar
	 * Push lead to GoSolar backend system
	 */
	public function push_gosolar()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		$db       = db_connect();
		$userName = auth()->user()->alias_name ?? 'Unknown';

		$db->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
			'bs_api_system'  => 'gosolar',
			'bs_api_sent_by' => (int)user_id(),
			'bs_api_sent_at' => date('Y-m-d H:i:s'),
		]);

		$db->table('tbl_lead_remarks')->insert([
			'lead_id'    => $leadId,
			'type'       => 'remarks_for_all',
			'remarks'    => "Job pushed to GoSolar BS by {$userName}.",
			'added_by'   => (int)user_id(),
			'created_at' => date('Y-m-d H:i:s'),
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Job pushed to GoSolar BS successfully.',
		]);
	}

	/* ═══════════════════════════════════════════
	 * PYLON PUSH
	 * ═══════════════════════════════════════════ */

	/**
	 * POST /salesform-api/push_pylon
	 * Create or update a Pylon project for a lead
	 */
	public function push_pylon()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db   = db_connect();
		$lead = $db->table('leads')->where('id', $leadId)->get()->getRowArray();

		if (!$lead) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
		}

		$userName     = auth()->user()->alias_name ?? 'Unknown';
		$projectModel = new \Modules\Pylon\Models\PylonProjectModel($db);

		// Check if lead already has a Pylon project
		$existing = $projectModel->where('lead_id', $leadId)
			->where('push_direction', 'push')
			->first();

		if ($existing && !empty($existing['pylon_project_id'])) {
			return $this->jsonResponse([
				'error'            => 'No',
				'message'          => 'Pylon project already exists for this lead. (ID: ' . $existing['pylon_project_id'] . ')',
				'pylon_project_id' => $existing['pylon_project_id'],
			]);
		}

		try {
			// Build JSON:API payload
			$customerName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));

			$longitude = !empty($lead['longitude']) ? (float)$lead['longitude'] : null;
			$latitude  = !empty($lead['latitude'])  ? (float)$lead['latitude']  : null;

			// Geocode if coordinates are missing
			if ($longitude === null || $latitude === null) {
				$fullAddress = implode(', ', array_filter([
					$lead['address'] ?? '',
					$lead['suburb'] ?? '',
					($lead['state'] ?? '') . ' ' . ($lead['postcode'] ?? ''),
					'Australia',
				]));

				$geo = getGooglePlaceUrl($fullAddress);

				if (empty($geo['status']) || empty($geo['data']['lat']) || empty($geo['data']['lng'])) {
					return $this->jsonResponse(['error' => 'Yes', 'message' => 'Could not geocode address. Please verify the address.']);
				}

				$longitude = (float)$geo['data']['lng'];
				$latitude  = (float)$geo['data']['lat'];

				// Store coordinates in leads table for future use
				$db->table('leads')->where('id', $leadId)->update([
					'longitude' => $longitude,
					'latitude'  => $latitude,
				]);
			}

			// Build Pylon deep link URL
			$pylonParams = http_build_query(array_filter([
				'customer_name'    => $customerName,
				'customer_email'   => (string)($lead['email'] ?? ''),
				'customer_phone'   => (string)($lead['mobile_no'] ?: ($lead['phone_no'] ?? '')),
				'reference_number' => (string)($lead['ref_no'] ?? $leadId),
			]));

			$pylonUrl = "https://app.getpylon.com/map/at/{$latitude},{$longitude}"
				. ($pylonParams ? '?' . $pylonParams : '');

			// Store locally
			$projectModel->upsertByLead($leadId, [
				'project_name'     => $customerName,
				'customer_name'    => $customerName,
				'customer_email'   => $lead['email'] ?? null,
				'customer_phone'   => $lead['phone_no'] ?? null,
				'customer_mobile'  => $lead['mobile_no'] ?? null,
				'site_address'     => $lead['address'] ?? null,
				'site_latitude'    => $latitude,
				'site_longitude'   => $longitude,
				'push_direction'   => 'push',
				'synced_at'        => date('Y-m-d H:i:s'),
			]);

			// Log remark
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'    => $leadId,
				'type'       => 'remarks_for_all',
				'remarks'    => "Pylon job opened by {$userName}.",
				'added_by'   => (int)user_id(),
			]);

			return $this->jsonResponse([
				'error'     => 'No',
				'message'   => 'Pylon job link generated successfully.',
				'pylon_url' => $pylonUrl,
			]);

		} catch (\Throwable $e) {
			log_message('error', 'Pylon push failed: ' . $e->getMessage());
			return $this->jsonResponse(['error' => 'Yes', 'message' => $e->getMessage()]);
		}
	}

	/* ═══════════════════════════════════════════
	 * PYLON — STATUS / MAP / SYNC
	 * ═══════════════════════════════════════════ */

	/**
	 * POST /salesform-api/pylon_status
	 * Returns the current Pylon state for a lead
	 */
	public function pylon_status()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db = db_connect();
		$project = $db->table('pylon_projects')
			->where('lead_id', $leadId)
			->orderBy('id', 'DESC')
			->get()->getRowArray();

		if (!$project) {
			return $this->jsonResponse(['error' => 'No', 'status' => 'none']);
		}

		$status = !empty($project['project_json']) ? 'synced' : 'linked';

		return $this->jsonResponse([
			'error'            => 'No',
			'status'           => $status,
			'pylon_project_id' => $project['pylon_project_id'] ?? '',
			'project_name'     => $project['project_name'] ?? '',
			'project_status'   => $project['project_status'] ?? '',
			'web_proposal_url' => $project['web_proposal_url'] ?? '',
			'synced_at'        => $project['synced_at'] ?? '',
			'push_direction'   => $project['push_direction'] ?? '',
		]);
	}

	/**
	 * POST /salesform-api/map_pylon
	 * Map an existing Pylon project to a lead and sync data
	 */
	public function map_pylon()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId    = (int)$this->request->getPost('lead_id');
		$projectId = trim((string)$this->request->getPost('pylon_project_id'));

		if (!$leadId || $projectId === '') {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead ID and Pylon Project ID are required.']);
		}

		$db = db_connect();

		// Check if this pylon project is already linked to another lead
		$existing = $db->table('pylon_projects')
			->where('pylon_project_id', $projectId)
			->where('lead_id !=', $leadId)
			->get()->getRowArray();

		if ($existing) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'message' => 'This Pylon project is already linked to Lead #' . $existing['lead_id'] . '.',
			]);
		}

		try {
			$userId   = function_exists('auth') && auth()->user() ? auth()->id() : null;
			$userName = auth()->user()->alias_name ?? 'Unknown';

			$syncService = new \Modules\Pylon\Services\PylonLeadSyncService($db);
			$result = $syncService->syncProjectToLead($projectId, [
				'vendor_id'          => 0,
				'rep_id'             => $userId ?? 0,
				'lead_source'        => 0,
				'lead_cat'           => 'Solar',
				'feedback'           => 'Open',
				'original_lead_type' => 'Pylon',
				'created_by'         => $userId,
			]);

			if (empty($result['status'])) {
				return $this->jsonResponse(['error' => 'Yes', 'message' => $result['message'] ?? 'Sync failed.']);
			}

			// If sync created a new lead instead of matching our lead, update the pylon_projects record
			$syncedLeadId = (int)($result['lead']['lead_id'] ?? 0);
			if ($syncedLeadId && $syncedLeadId !== $leadId) {
				$db->table('pylon_projects')
					->where('pylon_project_id', $projectId)
					->update(['lead_id' => $leadId]);
			}

			// Log remark
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'  => $leadId,
				'type'     => 'remarks_for_all',
				'remarks'  => "Pylon project {$projectId} mapped by {$userName}.",
				'added_by' => (int)user_id(),
			]);

			return $this->jsonResponse([
				'error'   => 'No',
				'message' => 'Pylon project mapped and synced successfully.',
			]);

		} catch (\Throwable $e) {
			log_message('error', 'Pylon map failed: ' . $e->getMessage());
			return $this->jsonResponse(['error' => 'Yes', 'message' => $e->getMessage()]);
		}
	}

	/**
	 * POST /salesform-api/sync_pylon
	 * Re-sync an already linked Pylon project
	 */
	public function sync_pylon()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db = db_connect();
		$project = $db->table('pylon_projects')
			->where('lead_id', $leadId)
			->orderBy('id', 'DESC')
			->get()->getRowArray();

		if (!$project || empty($project['pylon_project_id'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No Pylon project linked to this lead.']);
		}

		try {
			$userId   = function_exists('auth') && auth()->user() ? auth()->id() : null;
			$userName = auth()->user()->alias_name ?? 'Unknown';

			$syncService = new \Modules\Pylon\Services\PylonLeadSyncService($db);
			$result = $syncService->syncProjectToLead($project['pylon_project_id'], [
				'vendor_id'          => 0,
				'rep_id'             => $userId ?? 0,
				'lead_source'        => 0,
				'lead_cat'           => 'Solar',
				'feedback'           => 'Open',
				'original_lead_type' => 'Pylon',
				'created_by'         => $userId,
			]);

			if (empty($result['status'])) {
				return $this->jsonResponse(['error' => 'Yes', 'message' => $result['message'] ?? 'Sync failed.']);
			}

			// Log remark
			$db->table('tbl_lead_remarks')->insert([
				'lead_id'  => $leadId,
				'type'     => 'remarks_for_all',
				'remarks'  => "Pylon project re-synced by {$userName}.",
				'added_by' => (int)user_id(),
			]);

			// Get updated project data for response
			$updated = $db->table('pylon_projects')
				->where('lead_id', $leadId)
				->orderBy('id', 'DESC')
				->get()->getRowArray();

			return $this->jsonResponse([
				'error'            => 'No',
				'message'          => 'Pylon project synced successfully.',
				'pylon_project_id' => $updated['pylon_project_id'] ?? '',
				'project_name'     => $updated['project_name'] ?? '',
				'project_status'   => $updated['project_status'] ?? '',
				'web_proposal_url' => $updated['web_proposal_url'] ?? '',
				'synced_at'        => $updated['synced_at'] ?? '',
			]);

		} catch (\Throwable $e) {
			log_message('error', 'Pylon sync failed: ' . $e->getMessage());
			return $this->jsonResponse(['error' => 'Yes', 'message' => $e->getMessage()]);
		}
	}

	/**
	 * POST /salesform-api/pylon_unlinked_projects
	 * Fetch unlinked Pylon projects for dropdown selection
	 */
	public function pylon_unlinked_projects()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$search = trim((string)$this->request->getPost('search'));
		$db = db_connect();

		$builder = $db->table('pylon_projects')
			->select('pylon_project_id, project_name, customer_name, project_status')
			->where('lead_id IS NULL')
			->orderBy('id', 'DESC');

		if ($search !== '') {
			$builder->groupStart()
				->like('pylon_project_id', $search)
				->orLike('project_name', $search)
				->orLike('customer_name', $search)
				->groupEnd();
		}

		$rows = $builder->get(20)->getResultArray();

		return $this->jsonResponse([
			'error'    => 'No',
			'projects' => $rows,
		]);
	}

	/**
	 * POST /salesform-api/apply_pylon_pricing
	 * Auto-fill system pricing from Pylon design data
	 */
	public function apply_pylon_pricing()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		$sid    = (int)$this->request->getPost('sid');

		if (!$leadId || !$sid) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead ID and System ID are required.']);
		}

		$db = db_connect();

		// Get Pylon project for this lead
		$project = $db->table('pylon_projects')
			->where('lead_id', $leadId)
			->orderBy('id', 'DESC')
			->get()->getRowArray();

		if (!$project || empty($project['pylon_project_id'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No Pylon project linked to this lead.']);
		}

		// Get primary design
		$design = $db->table('pylon_solar_designs')
			->where('pylon_project_id', $project['pylon_project_id'])
			->orderBy('is_primary', 'DESC')
			->orderBy('id', 'ASC')
			->get()->getRowArray();

		if (!$design) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No Pylon designs found for this project.']);
		}

		$pricing   = json_decode($design['pricing_json'] ?? '{}', true) ?: [];
		$lineItems = json_decode($design['line_items_json'] ?? '[]', true) ?: [];

		// Convert cents to dollars
		$chargedToCustomer = isset($pricing['total']) ? round((float)$pricing['total'] / 100, 2) : 0;

		// Extract STC data from line items
		$noStc    = 0;
		$stcRate  = 0;
		$stcPrice = 0;
		foreach ($lineItems as $item) {
			if (stripos($item['description'] ?? '', 'STC') !== false && ($item['total_amount'] ?? 0) < 0) {
				$noStc    = abs((int)($item['quantity'] ?? 0));
				$stcRate  = round(abs((float)($item['unit_amount'] ?? 0)) / 100, 2);
				$stcPrice = round(abs((float)($item['total_amount'] ?? 0)) / 100, 2);
				break;
			}
		}

		// Check if system exists
		$systemExists = $db->table('tbl_lead_system_detail')
			->where('lead_id', $leadId)
			->where('sid', $sid)
			->countAllResults();

		if (!$systemExists) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'System ' . $sid . ' not found for this lead.']);
		}

		// Update pricing
		$updateData = [
			'charged_to_customer' => $chargedToCustomer,
		];

		if ($noStc > 0) {
			$updateData['no_stc']    = $noStc;
			$updateData['stc_rate']  = $stcRate;
			$updateData['stc_price'] = $stcPrice;
		}

		$db->table('tbl_lead_system_detail')
			->where('lead_id', $leadId)
			->where('sid', $sid)
			->update($updateData);

		// Log remark
		$userName = auth()->user()->alias_name ?? 'Unknown';
		$db->table('tbl_lead_remarks')->insert([
			'lead_id'  => $leadId,
			'type'     => 'remarks_for_all',
			'remarks'  => "Pylon pricing applied to System {$sid} by {$userName}. (Total: \${$chargedToCustomer}" . ($noStc ? ", STCs: {$noStc}" : '') . ")",
			'added_by' => (int)user_id(),
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Pylon pricing applied to System ' . $sid . '. (Total: $' . number_format($chargedToCustomer, 2) . ')',
		]);
	}

	/* ═══════════════════════════════════════════
	 * REBATE SMS NOTIFICATIONS
	 * ═══════════════════════════════════════════ */

	/**
	 * POST /salesform-api/send_rebate_update_sms
	 * Notify sales rep that quote has been uploaded to SolarVIC portal
	 */
	public function send_rebate_update_sms()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		$db   = db_connect();
		$lead = $db->table('leads l')
			->select("l.id, l.first_name, l.last_name, l.address, l.suburb, l.state, l.postcode, l.phone_no, l.mobile_no, l.sales_rep_id, sl.solar_vic_id")
			->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
			->where('l.id', $leadId)
			->get()->getRowArray();

		if (!$lead) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
		}

		if (empty($lead['sales_rep_id'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No sales rep assigned to this lead.']);
		}

		$rep = $db->table('users_list')
			->select('id, alias_name, phone_no')
			->where('id', (int)$lead['sales_rep_id'])
			->get()->getRowArray();

		if (!$rep || empty($rep['phone_no'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Sales rep phone number not available.']);
		}

		$custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
		$address  = implode(' ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));
		$contact  = trim(($lead['phone_no'] ?? '') . ' ' . ($lead['mobile_no'] ?? ''));

		$body = "Hi {$rep['alias_name']},\n\n"
			. "Quote has been uploaded on SolarVIC portal for the following customer:\n\n"
			. "LMS ID: {$lead['id']}\n"
			. "{$custName}\n"
			. "{$address}\n"
			. "{$contact}\n\n"
			. "Regards,\n"
			. ($db->table('tbl_app_config')->select('company_name')->get()->getRow()->company_name ?? 'Start Solar');

		try {
			$smsService = new \App\Services\SMSService();
			$result = $smsService->send([
				'to_phone' => $rep['phone_no'],
				'body'     => $body,
				'lead_id'  => $leadId,
			]);

			if (!empty($result['success'])) {
				// Log remark
				$solarVicId = $lead['solar_vic_id'] ?? '';
				$db->table('tbl_lead_remarks')->insert([
					'lead_id'    => $leadId,
					'type'       => 'remarks_for_all',
					'remarks'    => "Quote uploaded" . ($solarVicId ? " ({$solarVicId})" : "") . " and SMS sent to {$rep['alias_name']}.",
					'added_by'   => (int)user_id(),
					'created_at' => date('Y-m-d H:i:s'),
				]);

				return $this->jsonResponse(['error' => 'No', 'message' => "Rebate update SMS sent to {$rep['alias_name']}."]);
			}

			return $this->jsonResponse(['error' => 'Yes', 'message' => 'SMS send failed: ' . ($result['error'] ?? 'Unknown error')]);
		} catch (\Throwable $e) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'SMS failed: ' . $e->getMessage()]);
		}
	}

	/**
	 * POST /salesform-api/send_rebate_status_sms
	 * Notify sales rep that SolarVIC status has been updated
	 */
	public function send_rebate_status_sms()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId = (int)$this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead.']);
		}

		$db   = db_connect();
		$lead = $db->table('leads l')
			->select("l.id, l.first_name, l.last_name, l.address, l.suburb, l.state, l.postcode, l.phone_no, l.mobile_no, l.sales_rep_id, sl.solarvic_status")
			->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
			->where('l.id', $leadId)
			->get()->getRowArray();

		if (!$lead) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
		}

		if (empty($lead['sales_rep_id'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'No sales rep assigned to this lead.']);
		}

		// Get status name
		$statusName = '';
		if (!empty($lead['solarvic_status'])) {
			$statusRow = $db->table('tbl_solarvic_status')
				->select('solarvic_status')
				->where('id', (int)$lead['solarvic_status'])
				->get()->getRowArray();
			$statusName = $statusRow['solarvic_status'] ?? '';
		}

		if (empty($statusName)) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'SolarVIC status is not set.']);
		}

		$rep = $db->table('users_list')
			->select('id, alias_name, phone_no')
			->where('id', (int)$lead['sales_rep_id'])
			->get()->getRowArray();

		if (!$rep || empty($rep['phone_no'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Sales rep phone number not available.']);
		}

		$custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
		$address  = implode(' ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));
		$contact  = trim(($lead['phone_no'] ?? '') . ' ' . ($lead['mobile_no'] ?? ''));

		$body = "Hi {$rep['alias_name']},\n\n"
			. "SolarVIC status has been updated to {$statusName} for the following customer.\n\n"
			. "LMS ID: {$lead['id']}\n"
			. "{$custName}\n"
			. "{$address}\n"
			. "{$contact}\n\n"
			. "Regards,\n"
			. ($db->table('tbl_app_config')->select('company_name')->get()->getRow()->company_name ?? 'Start Solar');

		try {
			$smsService = new \App\Services\SMSService();
			$result = $smsService->send([
				'to_phone' => $rep['phone_no'],
				'body'     => $body,
				'lead_id'  => $leadId,
			]);

			if (!empty($result['success'])) {
				$db->table('tbl_lead_remarks')->insert([
					'lead_id'    => $leadId,
					'type'       => 'remarks_for_all',
					'remarks'    => "SolarVIC status {$statusName} was sent via SMS to {$rep['alias_name']}.",
					'added_by'   => (int)user_id(),
					'created_at' => date('Y-m-d H:i:s'),
				]);

				return $this->jsonResponse(['error' => 'No', 'message' => "Status update SMS sent to {$rep['alias_name']}."]);
			}

			return $this->jsonResponse(['error' => 'Yes', 'message' => 'SMS send failed: ' . ($result['error'] ?? 'Unknown error')]);
		} catch (\Throwable $e) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'SMS failed: ' . $e->getMessage()]);
		}
	}

	/* ═══════════════════════════════════════════
	 * FORM LOCKING — Concurrent edit prevention
	 * ═══════════════════════════════════════════ */

	private const LOCK_STALE_SECONDS = 60;

	/**
	 * POST /salesform-api/lock-acquire
	 */
	public function lock_acquire()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId   = (int)$this->request->getPost('lead_id');
		$tabToken = trim($this->request->getPost('tab_token') ?? '');
		$userId   = (int)user_id();
		$userName = auth()->user()->alias_name ?? 'Unknown';

		if (!$leadId || !$tabToken) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db  = db_connect();
		$now = date('Y-m-d H:i:s');

		// Clean stale locks first
		$db->table('tbl_salesform_locks')
			->where('last_heartbeat <', date('Y-m-d H:i:s', time() - self::LOCK_STALE_SECONDS))
			->delete();

		$existing = $db->table('tbl_salesform_locks')
			->where('lead_id', $leadId)
			->get()->getRowArray();

		if ($existing) {
			// Same user, same tab — refresh
			if ((int)$existing['user_id'] === $userId && $existing['tab_token'] === $tabToken) {
				$db->table('tbl_salesform_locks')->where('lead_id', $leadId)->update([
					'last_heartbeat' => $now,
				]);
				return $this->jsonResponse(['error' => 'No', 'locked' => false]);
			}

			// Locked by someone else (or same user different tab)
			return $this->jsonResponse([
				'error'      => 'No',
				'locked'     => true,
				'locked_by'  => $existing['user_name'],
				'locked_at'  => date('h:i A', strtotime($existing['locked_at'])),
				'user_id'    => (int)$existing['user_id'],
			]);
		}

		// No lock exists — acquire
		$db->table('tbl_salesform_locks')->insert([
			'lead_id'        => $leadId,
			'user_id'        => $userId,
			'user_name'      => $userName,
			'tab_token'      => $tabToken,
			'locked_at'      => $now,
			'last_heartbeat' => $now,
		]);

		return $this->jsonResponse(['error' => 'No', 'locked' => false]);
	}

	/**
	 * POST /salesform-api/lock-heartbeat
	 */
	public function lock_heartbeat()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId   = (int)$this->request->getPost('lead_id');
		$tabToken = trim($this->request->getPost('tab_token') ?? '');
		$userId   = (int)user_id();

		if (!$leadId || !$tabToken) {
			return $this->jsonResponse(['error' => 'Yes']);
		}

		$db  = db_connect();
		$now = date('Y-m-d H:i:s');

		// Clean stale locks
		$db->table('tbl_salesform_locks')
			->where('last_heartbeat <', date('Y-m-d H:i:s', time() - self::LOCK_STALE_SECONDS))
			->delete();

		$lock = $db->table('tbl_salesform_locks')
			->where('lead_id', $leadId)
			->get()->getRowArray();

		if (!$lock) {
			// Lock was released or expired — re-acquire
			$db->table('tbl_salesform_locks')->insert([
				'lead_id'        => $leadId,
				'user_id'        => $userId,
				'user_name'      => auth()->user()->alias_name ?? '',
				'tab_token'      => $tabToken,
				'locked_at'      => $now,
				'last_heartbeat' => $now,
			]);
			return $this->jsonResponse(['error' => 'No', 'status' => 'reacquired']);
		}

		// This user's lock — update heartbeat
		if ((int)$lock['user_id'] === $userId && $lock['tab_token'] === $tabToken) {
			$db->table('tbl_salesform_locks')->where('lead_id', $leadId)->update([
				'last_heartbeat' => $now,
			]);
			return $this->jsonResponse(['error' => 'No', 'status' => 'ok']);
		}

		// Someone else took over — notify this user
		return $this->jsonResponse([
			'error'     => 'No',
			'status'    => 'taken_over',
			'taken_by'  => $lock['user_name'],
		]);
	}

	/**
	 * POST /salesform-api/lock-release
	 */
	public function lock_release()
	{
		$leadId   = (int)($this->request->getPost('lead_id') ?? 0);
		$tabToken = trim($this->request->getPost('tab_token') ?? '');
		$userId   = (int)user_id();

		if (!$leadId) {
			return $this->jsonResponse(['error' => 'Yes']);
		}

		$db = db_connect();
		$db->table('tbl_salesform_locks')
			->where('lead_id', $leadId)
			->where('user_id', $userId)
			->where('tab_token', $tabToken)
			->delete();

		return $this->jsonResponse(['error' => 'No']);
	}

	/**
	 * POST /salesform-api/lock-takeover
	 * Any user can force-take the lock
	 */
	public function lock_takeover()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$leadId   = (int)$this->request->getPost('lead_id');
		$tabToken = trim($this->request->getPost('tab_token') ?? '');
		$userId   = (int)user_id();
		$userName = auth()->user()->alias_name ?? 'Unknown';

		if (!$leadId || !$tabToken) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid request.']);
		}

		$db  = db_connect();
		$now = date('Y-m-d H:i:s');

		// Delete existing lock and insert new one
		$db->table('tbl_salesform_locks')->where('lead_id', $leadId)->delete();
		$db->table('tbl_salesform_locks')->insert([
			'lead_id'        => $leadId,
			'user_id'        => $userId,
			'user_name'      => $userName,
			'tab_token'      => $tabToken,
			'locked_at'      => $now,
			'last_heartbeat' => $now,
		]);

		return $this->jsonResponse([
			'error'   => 'No',
			'message' => 'Lock acquired.',
		]);
	}

}

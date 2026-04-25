<?php

namespace Modules\Migration\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Services\DynamicFormService;
use Modules\Master\Models\CustomField\CustomFieldModel;
use Modules\Master\Models\CustomField\CustomFieldValueModel;

class CustomForm extends BaseController
{
	
	protected $formService;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->db 			= db_connect();
		$this->formService 	= new DynamicFormService();
    }
	
	public function index(){
		
		$this->data['page_title'] 		= "Extract customer information";
		$this->data['page_sub_title'] 	= "";
		
		$stageId   						= [1,2,3];
		$this->data['customFormHtml'] 	= $this->formService->renderForm('installation_detail', $stageId, $lead_id="12", $effectiveDate=null);
		
		return view("\Modules\Migration\Views\\dynamic_form", $this->data);
	}
	
	public function save()
	{
		$moduleKey = 1;
		$userId    = user_id();

		$fieldModel = new CustomFieldModel();
		$valueModel = new CustomFieldValueModel();

		$post   = $this->request->getPost();
		$rows = $fieldModel->getFieldsWithConditions($moduleKey);

		$fields = [];

		foreach ($rows as $r) {

			$id = $r['id'];

			if (!isset($fields[$id])) {
				$fields[$id] = $r;
				$fields[$id]['conditions'] = [];
			}

			if (!empty($r['condition_field_id'])) {
				$fields[$id]['conditions'][] = [
					'condition_field_id'   => $r['condition_field_id'],
					'condition_field_name' => $r['condition_field_name'],
					'operator'             => $r['operator'],
					'compare_value'        => $r['compare_value'],
				];
			}
		}

		$fields = array_values($fields);

		$rules = $this->formService->buildConditionalValidationRules($fields, $post);

		if (!$this->validate($rules)) {
			
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => $this->validator->getErrors(),
				'message'          => 'Please provide all required fields.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}

		foreach ($fields as $field) {

			$name = $field['name'];

			if (!array_key_exists($name, $post)) {
				continue;
			}

			$raw 		= $this->request->getPost($name);
			$lead_id 	= $this->request->getPost('lead_id');

			// normalize
			if (is_array($raw)) {
				$raw = json_encode($raw);
			}

			$valueModel->upsert([
				'module_key' => $moduleKey,
				'record_id'  => $lead_id,
				'field_id'   => $field['id'],
				'value'      => $raw,
				'updated_by' => $userId,
			]);
		}
		
		return $this->response->setJSON([
			'error'            => 'No',
			'errors'           => [],
			'message'          => 'Customer information saved',
			'csrf_token_name'  => csrf_token(),
			'csrf_token_value' => csrf_hash(),
		]);
	
	}
	
}

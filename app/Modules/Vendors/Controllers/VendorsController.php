<?php

namespace Modules\Vendors\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class VendorsController extends BaseController
{
	
	protected $vendor_model;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->vendor_model		= model('\Modules\Vendors\Models\VendorsModel');
		
    }
	
    public function index()
    {
		$this->data['title']      = 'List of all vendors';
		
        return view("\Modules\Vendors\Views\index", $this->data);
    }
	
	public function load_form()
    {
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$action = $this->request->getPost('action');
		$id 	= (int)$this->request->getPost('id');
		
		$data['arInfo'] = [];
		if($action == "Edit"){
			$data['arInfo'] = $this->vendor_model->find($id);
		}
		
		return view("\Modules\Vendors\Views\\form", $data);
		
    }
	
	public function form_post(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$action 			= $this->request->getPost('action');
		$allowed_to_export 	= $this->request->getPost('allowed_to_export');
		
		$this->validation->setRule('name', 'name', 'required');
		$this->validation->setRule('city', 'city', 'required');
		$this->validation->setRule('api_access', 'api access', 'required');
		$this->validation->setRule('allowed_to_export', 'allowed to export', 'required');
		
		if($allowed_to_export == "Yes"){
			$this->validation->setRule('export_days_limit', 'Required', 'required',[
				"required" => "Export days limit is required"
			]);
		}
		
		$is_valid = $this->validation->withRequest($this->request)->run();
		if(!$is_valid){
			
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => $this->validation->getErrors(),
				'message'          => 'Please provide all required fields.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);	
		}
		

		$leadTypes = (array) $this->request->getPost('lead_type');

		$data = [
			'name'              => $this->request->getPost('name'),
			'city'              => $this->request->getPost('city'),
			'lead_type'         => ! empty($leadTypes) ? implode(',', $leadTypes) : '',
			'api_access'        => $this->request->getPost('api_access'),
			'allowed_to_export' => $allowed_to_export,
			'export_days_limit' => $allowed_to_export === 'Yes'
				? $this->request->getPost('export_days_limit')
				: null,
		];

		
		$this->db->transStart();

		if ($action === 'Add') {
			$this->vendor_model->insert($data);
			$successMessage = 'Successfully added new vendor';
		} elseif ($action === 'Edit') {
			$id = (int) $this->request->getPost('id');
			if ($id <= 0) {
				return $this->response->setJSON([
					'error'   => 'Yes',
					'errors'  => '',
					'message' => 'Invalid vendor.',
				]);
			}

			$this->vendor_model->update($id, $data);
			$successMessage = 'Successfully updated vendor info';
		} else {
			return $this->response->setJSON([
				'error'   => 'Yes',
				'errors'  => '',
				'message' => 'Invalid action.',
			]);
		}

		$this->db->transComplete();

		if ($this->db->transStatus() === false) {
			$this->db->transRollback();

			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => '',
				'message'          => 'Something went wrong.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}

		$this->db->transCommit();

		return $this->response->setJSON([
			'error'  => 'No',
			'errors' => '',
			'message'=> $successMessage,
			'csrf_token_name'  => csrf_token(),
			'csrf_token_value' => csrf_hash(),
		]);
		
	}
	
	public function vendors_list(){

		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

		return $this->vendor_model->vendors_list();

	}

	/**
	 * POST /vendors/datatable — plain JSON rows for client-side rendering.
	 */
	public function datatable()
	{
		if ($resp = $this->isAjaxCall()) return $resp;

		$search = trim((string) $this->request->getPost('search'));
		$status = $this->request->getPost('status');

		$builder = $this->db->table('vendor')
			->select('id, name, city, lead_type, api_access, allowed_to_export, export_days_limit, status, created_at')
			->where('deleted_at IS NULL', null, false);

		if ($search !== '') {
			$builder->groupStart()
				->like('name', $search)
				->orLike('city', $search)
			->groupEnd();
		}

		if ($status !== null && $status !== '') {
			$builder->where('status', (int)$status);
		}

		$rows = $builder->orderBy('name', 'ASC')->get()->getResultArray();

		return $this->response->setJSON([
			'error' => 'No',
			'rows'  => $rows,
			csrf_token() => csrf_hash(),
		]);
	}
	
	public function change_status(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$id 	= (int)$this->request->getPost('id');
		$status = (int)$this->request->getPost('status');
		
		$response = $this->vendor_model->update([
			'id' => $id
		], array('status' => ($status == 1 ? 0 : 1)));
		
		if($response){
			return $this->response->setJSON([
				'error' 			=> 'No',
				'message' 			=> 'Vendor '.($status == 1 ? 'deactivated' : 'activated').' successfully !!!',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);
		}else{
			return $this->response->setJSON([
				'error' 			=> 'Yes',
				'message' 			=> 'Something went wrong',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);
		}
	}
	
}

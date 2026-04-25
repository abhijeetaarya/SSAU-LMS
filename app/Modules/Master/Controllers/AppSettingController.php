<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Services\S3Service;

class AppSettingController extends BaseController
{
	private $validation_rules = [
		'company_name' 		=> 'required|string',
		'alias_name' 		=> 'required|string',
		'address' 			=> 'required|string',
		'phone_no' 			=> 'required|string',
		'email' 			=> 'required|valid_email',
		'logo_url' 			=> 'uploaded[logo_url]|is_image[logo_url]|mime_in[logo_url,image/jpg,image/jpeg,image/png]',
		'residential_gst' 	=> 'required',
		'commercial_gst'	=> 'required',
		'website' 			=> 'required',
		'abn' 				=> 'required',
		'currency' 			=> 'required',
		'stc_rate' 			=> 'required',
	];
	
	private $error_messages = [
		'company_name' => [
			'required' => 'Company name is required',
		],
		'alias_name' => [
			'required' => 'Company alias is required',
		],
		'phone_no' => [
			'required' => 'Phone No. is required',
		],
		'mobile_no' => [
			'required' => 'Mobile No. is required',
		],
		'logo_url'	=> [
			'uploaded' => 'Please select logo ',
			'is_image' => 'Not a valid file. only jpg,jpeg & png allowed',
		],
		'stc_rate' => [
			'required' => 'PV STC rate is required',
		],
	];
	
	
	protected $app_model;
	protected $tnc_model;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->app_model	= model('\Modules\Master\Models\AppSettingModel');
		$this->tnc_model	= model('\Modules\Master\Models\TNCModel');
	}
	
    public function index(){
		
        $this->data['arResult'] = $this->app_model->orderBy('alias_name', 'DESC')->findAll();
		
		return view("\Modules\Master\Views\\app_setting\list", $this->data);	
    }
	
	public function view_detail( $id ){
	
        $this->data['arInfo'] = $this->app_model->where('id', $id)->first();
		
		$this->data['page_title'] 		= $this->data['arInfo']->alias_name;
		$this->data['page_sub_title'] 	= "";
		
		return view("\Modules\Master\Views\\app_setting\infoView", $this->data);	
	}
	
	public function update_info(){
		
		if ($this->request->isAJAX()) {
		
			if ($this->request->getMethod() == "POST") {
				
				$logo_url = $this->request->getFile('logo_url');
				
				if($logo_url->getName() == ""){
					unset($this->validation_rules['logo_url']);
				}
				
				$action = $this->request->getPost('action');
				$id 	= (int)$this->request->getPost('id');
				
				$this->validation->setRules($this->validation_rules, $this->error_messages);
				$is_valid = $this->validation->withRequest($this->request)->run();
				
				if(!$is_valid){
					
					return $this->response->setJSON([
						'error' 	=> 'Yes',
						'errors'	=> $this->validation->getErrors(),
						'message' 	=> "Please provide all required fields."
					]);
					
				}else{
					
					$data = [
						'company_name' 			=> $this->request->getPost('company_name'),
						'alias_name' 			=> $this->request->getPost('alias_name'),
						'address' 				=> $this->request->getPost('address'),
						'phone_no' 				=> $this->request->getPost('phone_no'),
						'mobile_no' 			=> $this->request->getPost('mobile_no'),
						'email' 				=> $this->request->getPost('email'),
						'admin_email' 			=> $this->request->getPost('admin_email'),
						'account_email' 		=> $this->request->getPost('account_email'),
						'installer_email' 		=> $this->request->getPost('installer_email'),
						'website' 				=> $this->request->getPost('website'),
						'abn' 					=> $this->request->getPost('abn'),
						'residential_gst' 		=> $this->request->getPost('residential_gst'),
						'commercial_gst' 		=> $this->request->getPost('commercial_gst'),
						'currency' 				=> $this->request->getPost('currency'),
						'bsb' 					=> $this->request->getPost('bsb'),
						'acc_no' 				=> $this->request->getPost('acc_no'),
						'bank' 					=> $this->request->getPost('bank'),
						'acc_name' 				=> $this->request->getPost('acc_name'),
						'pno_length' 			=> $this->request->getPost('pno_length'),
						'mno_length' 			=> $this->request->getPost('mno_length'),
						'finance_surcharge' 	=> $this->request->getPost('finance_surcharge'),
						'stc_rate' 				=> $this->request->getPost('stc_rate'),
						'battery_stc_rate' 		=> $this->request->getPost('battery_stc_rate'),
						'opensolar_integrated' 	=> $this->request->getPost('opensolar_integrated'),
						'opensolar_orgid' 		=> $this->request->getPost('opensolar_orgid'),
						'opensolar_token' 		=> $this->request->getPost('opensolar_token'),
						'pylon_integrated' 		=> $this->request->getPost('pylon_integrated'),
						'design_panel_layout'	=> $this->request->getPost('design_panel_layout') ?? 'No',
						'google_solar_api_enabled' => $this->request->getPost('google_solar_api_enabled') ?? 'No',
						'google_solar_api_key'	=> $this->request->getPost('google_solar_api_key'),
						's3_bucket' 			=> $this->request->getPost('s3_bucket'),
						's3_region' 			=> $this->request->getPost('s3_region'),
						's3_key' 				=> $this->request->getPost('s3_key'),
						's3_secret' 			=> $this->request->getPost('s3_secret'),
						'quote_valid_days' 		=> $this->request->getPost('quote_valid_days'),
					];
					
					$logo_url = $this->request->getFile('logo_url');
					
					if($logo_url != ""){
						$logo_response = $this->upload_file( $logo_url );
						
						if( $logo_response['error'] == "No"){
							$data['logo_url'] = $logo_response['file_url'];
						}
					}
					//echo "<pre>";print_r($data);die;
					$this->db->transBegin();
					$this->app_model->update($id, $data);
					
					if ($this->app_model->db->transStatus() === false) {
						$this->db->transRollback();
						return $this->response->setJSON([
							'error' 	=> 'Yes',
							'errors'	=> "",
							'message' 	=> "Something went wrong."
						]);
					}else{
						$this->db->transCommit();
						$updatedConfig = $this->app_model->find($id);
						if ($updatedConfig !== null) {
							$this->session->set('appConfig', $updatedConfig);
						}
						return $this->response->setJSON([
							'error' 	=> 'No',
							'errors'	=> "",
							'message' 	=> 'Info updated successfully.'
						]);
					}
				}
				
			}else{
				
				return $this->response->setJSON([
					'error' 	=> 'No',
					'errors'	=> "",
					'message' 	=> 'Action not allowed'
				]);
			}
		
		}else{
			
			return $this->response->setJSON([
					'error' 	=> 'No',
					'errors'	=> "",
					'message' 	=> 'Action not allowed'
				]);
		}
		
	}
	
	private function upload_file( $file ){
		
		$upload_response = [];
		
		if($file != ""){
						
			if ($file->isValid() && !$file->hasMoved())
			{
				$upload_folder 	= 'uploads/temp/';
				$filePath 		= WRITEPATH.$upload_folder;
				if( ! is_dir($filePath)){
					mkdir($filePath, 0755, TRUE);
				}
				
				$file->move($filePath);
				
				$filename = $file->getName();
				
				$s3 = service('s3');
				
				$uploaded = $s3->upload_file_aws_s3( [
					'filename' 		=> $filename,
					'filepath' 		=> $filePath,
					'upload_folder' => $upload_folder,
					'extension' 	=> $file->getClientExtension(),
					'file'			=> $filePath.'/'.$filename
				]);
				
				if( $uploaded['error'] == 'No'){
					
					$upload_response = [
						'error' 	=> 'No',
						'file_url' 	=> $uploaded['file_url'],
						'msg'		=> "File uploaded successfully."
					];
					
					gc_collect_cycles();
					unlink($filePath.'/'.$filename);
					
				}else{
					
					$upload_response = [
						'error' 	=> 'Yes',
						'file_url' 	=> "",
						'msg'		=> "Error while uploading cancellation form : ".$uploaded['message']
					];
				}
				
			}else{
				
				$upload_response = [
					'error' 	=> 'Yes',
					'file_url' 	=> "",
					'msg'		=> "Error while uploading cancellation form."
				];
			}
		}
		
		return $upload_response;
		
	}
	
	public function tnc_detail( $rid, $type ){
		
        $this->data['info'] 			= $this->app_model->where('id', $rid)->first();	
		$this->data['title'] 			= $this->data['info']->alias_name;
		$this->data['type'] 			= $type;
		
		$this->data['tnc'] = $this->tnc_model->where([
			'status' 		=> 1,
			'system_type' 	=> $type
		])->first();
		
		return view("\Modules\Master\Views\\app_setting\\tncView", $this->data);	
	}
	
	public function update_tnc(){

		if (! $this->request->isAJAX()) {
			show_error("Action not allowed");
		}

		$type   = $this->request->getPost('type');
		$prevId = $this->request->getPost('id');
		$userId = function_exists('user_id') ? (int) user_id() : 0;

		$db = $this->tnc_model->db;
		$db->transBegin();

		if (! empty($prevId)) {
			$this->tnc_model->update($prevId, [
				'status' => 0
			]);
		}

		$maxRow = $this->tnc_model->selectMax('version_no')
			->where('system_type', $type)
			->first();
		$nextVersion = (int) ($maxRow['version_no'] ?? 0) + 1;

		$this->tnc_model->insert([
			'system_type' 	=> $type,
			'tnc' 			=> $this->request->getPost('tnc'),
			'status' 		=> 1,
			'version_no'	=> $nextVersion,
			'created_by'	=> $userId ?: null,
		]);

		if ($db->transStatus() === false) {

			$db->transRollback();
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'errors'	=> "",
				'message' 	=> "Something went wrong."
			]);

		}else{

			$db->transCommit();
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> "",
				'message' 	=> 'T&Cs updated successfully.'
			]);
		}

	}

	public function tnc_history( $type ){

		if (! in_array($type, ['Residential', 'Commercial'], true)) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		$db = $this->tnc_model->db;

		$this->data['versions'] = $db->table('tbl_tnc t')
			->select('t.id, t.system_type, t.status, t.version_no, t.created_at, t.created_by, u.alias_name AS created_by_name')
			->join('users_list u', 'u.id = t.created_by', 'left')
			->where('t.system_type', $type)
			->orderBy('t.version_no', 'DESC')
			->get()
			->getResultArray();

		$this->data['type']  = $type;
		$this->data['title'] = $type . ' Terms & Conditions — Version History';

		return view("\Modules\Master\Views\\app_setting\\tncHistory", $this->data);
	}

	public function tnc_version_view( $id ){

		$db = $this->tnc_model->db;

		$row = $db->table('tbl_tnc t')
			->select('t.*, u.alias_name AS created_by_name')
			->join('users_list u', 'u.id = t.created_by', 'left')
			->where('t.id', (int) $id)
			->get()
			->getRowArray();

		if (empty($row)) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		$this->data['version'] = $row;
		$this->data['type']    = $row['system_type'];
		$this->data['title']   = $row['system_type'] . ' T&C — Version ' . $row['version_no'];

		return view("\Modules\Master\Views\\app_setting\\tncVersionView", $this->data);
	}

}

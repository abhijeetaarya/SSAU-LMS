<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Salesform\Controllers\SalesformController;

class AlternateContactController extends SalesformController
{
	protected $alternate_contact_model;
	
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->alternate_contact_model	= model( '\Modules\Salesform\Models\AlternateContactModel', true, $this->db );
		
	}
	
	public function alternate_contact_form(){
		
		$this->data['lead_id'] 	= (int)$this->request->getPost('lead_id');
		$this->data['action'] 	= $this->request->getPost('action');
		$this->data['id'] 		= $this->request->getPost('id');
		
		$this->data['arInfo']	= [];
		if($this->data['action'] == "Edit"){
			$this->data['arInfo'] = $this->alternate_contact_model->find( $this->data['id'] );
		}
		
		return view("\Modules\Salesform\Views\alternate_contact\\form_view", $this->data);
	}
	
	public function form_post(){
		
		if ( $this->request->isAJAX() ) {
			
			$action 	= $this->request->getPost('action');
			$lead_id 	= (int)$this->request->getPost('lead_id');
			$id	 		= (int)$this->request->getPost('id');
			
			$this->validation->setRule('title', 'title', 'required');
			$this->validation->setRule('first_name', 'first name', 'required');
			$this->validation->setRule('last_name', 'last name', 'required');
			$this->validation->setRule('phone_no', 'phone no', 'required_without[mobile_no]');
			$this->validation->setRule('mobile_no', 'mobile no', 'required_without[phone_no]');
			$this->validation->setRule('email', 'email', 'valid_emails');
			$this->validation->setRule('contact_type', 'contact type', 'required');
			
			$is_valid = $this->validation->withRequest($this->request)->run();
			if(!$is_valid){
				
				return $this->response->setJSON([
					'error' 	=> 'Yes',
					'errors'	=> $this->validation->getErrors(),
					'message' 	=> "Please provide all required fields."
				]);
				
			}else{
				
				$this->db->transStart();
				
				$data = [
					'lead_id' 			=> $lead_id,
					'title' 			=> $this->request->getPost('title'),
					'first_name' 		=> $this->request->getPost('first_name'),
					'last_name' 		=> $this->request->getPost('last_name'),
					'phone_no'			=> $this->request->getPost('phone_no'),
					'mobile_no' 		=> $this->request->getPost('mobile_no'),
					'email' 			=> $this->request->getPost('email'),
					'contact_type'		=> $this->request->getPost('contact_type'),
					'added_by'			=> user_id()
				];
				
				if( $action == "Add"){
						
					$this->alternate_contact_model->insert( $data );
				}
				
				if( $action == "Edit"){
					
					unset($data['added_by']);
					$this->alternate_contact_model->update( $id, $data);
					
				}
				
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
						'message' 	=> 'Contact has been '.$action.' successfully.'
					]);
				}
				
			}
			
			
		}else{
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> '',
				'message' 	=> "Direct access is not allowed"
			]);
		}
		
	}
	
	public function contact_list(){
		
		if ( $this->request->isAJAX() ) {
			
			$lead_id 	= (int)$this->request->getPost('lead_id');
			$this->data['arData'] = $this->alternate_contact_model->where('lead_id', $lead_id)->findAll();
			
			return view("\Modules\Salesform\Views\alternate_contact\\list_view", $this->data);
			
		}else{
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> '',
				'message' 	=> "Direct access is not allowed"
			]);
		}
		
	}
	
}
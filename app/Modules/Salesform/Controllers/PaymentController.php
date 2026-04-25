<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Salesform\Controllers\SalesformController;
use App\Services\S3Service;
use Modules\Salesform\Services\PaymentService;
use Modules\Salesform\Services\PaymentValidationException;

class PaymentController extends SalesformController
{
	
	protected PaymentService $paymentService;
	protected $payment_model;

	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->paymentService 	= new PaymentService($this->db);
		$this->payment_model	= model('\Modules\Salesform\Models\PaymentModel', true, $this->db);
		
    }
	
    public function payment_form(){
		
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}
		
		$this->data['action']	 		= $this->request->getPost('action');
		$this->data['lead_id'] 			= (int)$this->request->getPost('lead_id');
		$this->data['id'] 				= (int)$this->request->getPost('id');
		
		$this->data['arPaymentType']	= $this->payment_model->valid_payment_types( $this->data['lead_id'] );
		$this->data['arPaymentMethod'] 	= $this->opt->payment_method();

		// Assigned suppliers for "Pay To" dropdown
		$this->data['leadSuppliers'] = $this->db->table('tbl_lead_supplier_detail sd')
			->select('sd.supplier_id, s.name as supplier_name')
			->join('tbl_suppliers s', 's.id = sd.supplier_id', 'left')
			->where('sd.lead_id', $this->data['lead_id'])
			->groupBy('sd.supplier_id')
			->get()->getResultArray();

		// Installer for "Pay To"
		$sale = $this->db->table('tbl_sale_lead')
			->select('installer_id')
			->where('lead_id', $this->data['lead_id'])
			->get()->getRowArray();
		$this->data['leadInstaller'] = null;
		if (!empty($sale['installer_id'])) {
			$this->data['leadInstaller'] = $this->db->table('tbl_installer')
				->select('id, alias_name')
				->where('id', (int)$sale['installer_id'])
				->get()->getRowArray();
		}
		
		if($this->data['action'] == "Edit"){
			$this->data['rdata'] = $this->paymentService->getPaymentRow( $this->data['lead_id'], $this->data['id'] );
		}
		
		$this->data['phptojs'] = $this->phptojs->put(array(
			
		));
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
        return view("\Modules\Salesform\Views\\partial\\payment_form", $this->data);
    }
	
	public function payment_form_post()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$action = (string)$this->request->getPost('action');
		$leadId = (int)$this->request->getPost('lead_id');

		try {
			$file = $this->request->getFile('payment_evidence'); 

			$resp = $this->paymentService->savePayment(
				$action,
				$leadId,
				$this->request->getPost(),
				($file && $file->isValid()) ? $file : null,
				(int) user_id()
			);

			return $this->jsonResponse($resp);
			
		} catch (PaymentValidationException $e) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'message' => $e->getMessage(),
				'errors'  => $e->errors,
			]);
		} catch (\Throwable $e) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'message' => 'Something went wrong.',
			]);
		}
	}
	
	public function delete_payment_data()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$id     = (int)$this->request->getPost('id');
		$leadId = (int)$this->request->getPost('lead_id');

		return $this->jsonResponse(
			$this->paymentService->deletePayment($leadId, $id)
		);
	}
	
	public function boi_reminder_from(){
		
		if ( $this->request->isAJAX() ) {
			
			$lead_id 	= (int)$this->request->getPost('lead_id');
			$this->data['info'] 		= $this->crud->get_row_data([
				'lead_id' => $lead_id
			], 'boi_customer_list');
			
			
			$this->data['arReminders'] = $this->crud->get_result_data([
				'lead_id' => $lead_id
			], 'tbl_boi_follow_up');
			
			return view("\Modules\Leads\Views\\boi_leads\partial\boi_reminder_form", $this->data);
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'message' 	=> "Direct access is not allowed"
			]);
			
		}
		
	}
	
	public function reminder_from_post(){
		
		if ( $this->request->isAJAX() ) {
			
			$lead_id 	= (int)$this->request->getPost('lead_id');
			
			$this->validation->setRule('reminder_date', 'Reminder date', 'trim|required');
			$this->validation->setRule('remarks', 'Required', 'trim|required');
			$is_valid = $this->validation->withRequest($this->request)->run();
			
			if(!$is_valid){
				
				return $this->response->setJSON([
					'error' 	=> 'Yes',
					'errors'	=> $this->validation->getErrors(),
					'message' 	=> "Please provide all required fields."
				]);
				
			}else{
				
				$this->db->transStart();
				
				$this->crud->add_data([ 	
					'lead_id'			=>	$lead_id,
					'reminder_date'		=>	mysql_date($this->request->getPost('reminder_date')),
					'remarks'			=>	$this->request->getPost('remarks'),
					'follow_by'			=>	$this->user->id,
				], 'tbl_boi_follow_up');
				
				$this->crud->add_data([
					'lead_id' 	=> $lead_id,
					'remarks'	=> "<b>BOI Comment</b> - ".$this->request->getPost('remarks'),
					'added_by'	=> $this->user->id,
				], 'tbl_lead_remarks');
				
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
						'message' 	=> 'BOI reminder has been added successfully'
					]);
					
				}
				
			}
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'message' 	=> "Direct access is not allowed"
			]);
			
		}
		
	}
	
	public function boi_reminder_detail(){
		
		if ( $this->request->isAJAX() ) {
			
			$lead_id 	= (int)$this->request->getPost('lead_id');
			$arReminders = $this->crud->get_result_data([
				'lead_id' => $lead_id
			], 'tbl_boi_follow_up');
			
			$list = "";
			if( !empty( $arReminders )){
				$sno =1;
				
				foreach($arReminders as $reminder){
					$list.="<tr>";
					$list.="<td>".$sno."</td>";
					$list.="<td>".date_display($reminder['reminder_date'])."</td>";
					$list.="<td>".$reminder['remarks']."</td>";
					$list.="<td>".user_alias_name($reminder['follow_by'])."</td>";
					$list.="<td><span class='btn btn-sm btn-danger delete_boi_reminder' data-lead_id=".$reminder['lead_id']." data-id=".$reminder['id']."><i class='fa fa-trash'></i></span></td>";
					$list.="</tr>";
					$sno++;
				}
				
			}else{
				$list.="<tr><td colspan='5'>No records found.</td></tr>";
			}
			
			echo $list;die;
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'message' 	=> "Direct access is not allowed"
			]);
			
		}
		
	}
	
	public function delete_boi_reminder(){
		
		if ( $this->request->isAJAX() ) {
			
			$id	 		= (int)$this->request->getPost('id');
			
			$this->db->transStart();
			
			$this->crud->delete_data([
				'id'		=> $id, 
			], 'tbl_boi_follow_up');
			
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
					'message' 	=> 'Deleted successfully'
				]);
				
			}
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'message' 	=> "Direct access is not allowed"
			]);
			
		}
		
	}

	
}

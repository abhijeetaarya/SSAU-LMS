<?php

namespace App\Validation;
use CodeIgniter\HTTP\ResponseInterface;

class CustomRules {
	
    protected $request;
    protected $db;
	
    public function __construct(){
    	
		$this->request 	= service('request');
		$this->db 		= db_connect();
    }
	
	public function validateAusMobileNo(string $value, string $params, array $data, ?string &$error = null): bool
	{
		$mobile_no = trim((string)$value);

		if ($mobile_no === '') {
			return true; // permit_empty use-case
		}

		$mobile = preg_replace('/[\s\-\(\)]/', '', $mobile_no);

		if (!preg_match('/^\d{10}$/', $mobile)) {
			$error = 'Mobile No. must be 10 digits.';
			return false;
		}

		if (!preg_match('/^04\d{8}$/', $mobile)) {
			$error = 'Mobile No. not valid. Must start with 04.';
			return false;
		}

		return true;
	}

	public function validateAusPhoneNo(string $value, string $params, array $data, ?string &$error = null): bool
	{
		$phone_no = trim((string)$value);

		if ($phone_no === '') {
			return true; // permit_empty use-case
		}

		$phone = preg_replace('/[\s\-\(\)]/', '', $phone_no);

		if (!preg_match('/^\d{10}$/', $phone)) {
			$error = 'Phone No. must be 10 digits.';
			return false;
		}

		if (!preg_match('/^(02|03|04|07|08)\d{8}$/', $phone)) {
			$error = 'Phone No. not valid. Must start with 02, 03, 04, 07, or 08.';
			return false;
		}

		return true;
	}

	public function validateSubSource($str, string $field, array $data, &$error=null ): bool
	{
		if (empty($data['lead_source'])) {
			return true;
		}
		
		$hasSubSources = $this->db->table('tbl_lead_sub_source')
		->where('lead_source_id', $data['lead_source'])
		->countAllResults() > 0;
		
		if ($hasSubSources && empty($data['lead_sub_source'])) {
			$error = 'Lead sub source is required';
			return false;
		}else{
			return true;
		}
	}
	
    public function validatePaymentAmount($str, string $field, array $data, &$error=null ): bool
    {

		$this->salesform_model	= model('\Modules\Salesform\Models\SalesformModel', true, $this->db);
		
		$lead_id 			= (int)$this->request->getPost('lead_id');
		$payment_type 		= (int)$this->request->getPost('payment_type');
		$payment_amount 	= $this->request->getPost('payment_amount');
		$old_amount 		= $this->request->getPost('old_amount');
		$fee 				= $this->request->getPost('fee');
		
		$data = $this->salesform_model->payment_detail($lead_id);
		
		if( $payment_type > 0 ){
			
			if( in_array($payment_type, array(1,2,5))){
			
				$net_balance  = ( $data['net_payable_by_customer'] - ( $data['paid_by_customer'] - $old_amount));
				
				if( (double)$payment_amount > (double)$net_balance ){
					
					$error = 'Amount must be <= '.amount_with_currency($net_balance);
					return false;
				
				}else{
					return true;
				}
			}else if( in_array($payment_type, array(4))){
				
				if( (double)$payment_amount != (double)$data['rebate_amount'] ){
					
					$error = 'Rebate received amount must be = '.amount_with_currency($data['rebate_amount']);
					return false;
				
				}else{
					return true;
				}
			}else if( in_array($payment_type, array(3))){
				
				$financed_received_amt 	= (double)$payment_amount + (double)$fee;
				$financed_amt 			= (double)$data['financed_amount'] + (double)$data['finance_fee'];
				
				if( (double)$financed_amt != (double)$financed_received_amt ){
					
					$error = 'Finance received amount must be = '.amount_with_currency($financed_amt);
					return false;
				
				}else{
					return true;
				}
			}
			
		}else{
			
			$error = 'Payment type is required field.';
			return false;
		}
    }
	
	/**
     * Validates that end_date is greater than or equal to start_date
     * Usage: end_date_valid[start_date_field]
     */
    public function end_date_valid(string $endDate, string $startDateField, array $data): bool
    {
        $startDate = $data[$startDateField] ?? null;

        if (!$startDate || !$endDate) {
            return false; // invalid if either is missing
        }

        return strtotime($endDate) >= strtotime($startDate);
    }
	
}
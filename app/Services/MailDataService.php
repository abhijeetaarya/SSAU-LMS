<?php

namespace App\Services;

use Modules\Leads\Models\LeadModel;
use Modules\Users\Models\UserModelLite;
use Modules\Master\Models\AppSettingModel;


class MailDataService
{
    /**
     * Get ALL possible email variables for a given lead.
     * This is the single source of truth for all email placeholders.
     */
    public function forLead(int $leadId): array
    {
		
		helper('security_helper');
		
        $leadModel     = new LeadModel();
        $userModel     = new UserModelLite();
        $companyModel  = new AppSettingModel();
       
        // ----- Lead -----
        $leads = $leadModel->lead_info($leadId);
        if (!$leads) {
            return [];
        }
		
		$leads['unique_reference']		= $this->lead_unique_reference($leads);
		$leads['consent_link']  		    = site_url("customer-consent/".encrypt_url($leadId));
		$leads['proposal_link'] 		    = site_url("customer/approval/".encrypt_url($leadId));
		$leads['repository_link'] 		    = site_url("customer/approval/".encrypt_url($leadId));
		$leads['portal_link']  			    = site_url("customer/portal/".encrypt_url($leadId));
		$leads['document_request_link']     = site_url("upload-document/".encrypt_url($leadId));
		$leads['salesform_link']            = site_url("salesform/{$leadId}");
		$leads['feedback_link']             = site_url("customer/portal/".encrypt_url($leadId));
		$leads['feedback_office_link']      = site_url("salesform/{$leadId}");
		
        // ----- Sales Rep  -----
        $salesrep['sales_rep'] 		= "";
		$salesrep['sales_rep_no'] 		= "";
		$salesrep['sales_rep_email'] 	= "";
        if (!empty($leads['sales_rep_id'])) {
			$repRow = $userModel->find($leads['sales_rep_id']);
			if ($repRow) {
				$salesrep['sales_rep']       = $repRow['alias_name'] ?? '';
				$salesrep['sales_rep_no']    = $repRow['phone_no'] ?? '';
				$salesrep['sales_rep_email'] = $repRow['email'] ?? '';
			}
		}
		
		$sender['name'] 		= "";
		$sender['phone_no'] 	= "";
		$sender['email'] 		= "";
		if( auth()->loggedIn()) {
			
			$sender['name'] 	= auth()->user()->alias_name;
			$sender['phone_no'] = auth()->user()->phone_no;
			$sender['email'] 	= auth()->user()->email;
			
		}
		
        // ----- Company Info  -----
        $companyRow = $companyModel->first();
		
        $company = [
            'company_name'		=> $companyRow->company_name ?? 'Start Solar',
            'alias_name'    	=> $companyRow->company_name ?? 'Start Solar',
            'phone_no'   		=> $companyRow->phone_no ?? '',
            'mobile_no'  		=> $companyRow->mobile_no ?? '',
            'email'   			=> $companyRow->email ?? '',
            'address' 			=> $companyRow->address ?? '',
            'website' 			=> $companyRow->website ?? '',
            'abn' 				=> $companyRow->abn ?? '',
            'bsb' 				=> $companyRow->bsb ?? '',
            'acc_no' 			=> $companyRow->acc_no ?? '',
            'acc_name' 			=> $companyRow->acc_name ?? '',
            'bank' 				=> $companyRow->bank ?? '',
            'fb_link' 			=> $companyRow->fb_link ?? '',
            't_link' 			=> $companyRow->t_link ?? '',
            'l_link' 			=> $companyRow->l_link ?? '',
            'i_link' 			=> $companyRow->i_link ?? '',
            'logo' 				=> $companyRow->logo_url ?? '',
        ];

        // ---- Final combined structured payload for placeholder engine --
        return [
            'leads' 	=> $leads,
            'company'  	=> $company,
            'salesrep'  => $salesrep,
			'sender'	=> $sender
        ];
    }
	
	/**
	 * Generate unique reference for a lead
	 *
	 * Logic:
	 * - lead_id
	 * - first 1–2 words of first_name
	 * - first digit of phone_no or mobile_no (whichever is available)
	 * - lowercase, no spaces
	 *
	 * @param array $ldata     lead data with lead_id, first_name, phone_no, mobile_no
	 * @return string
	 */
	function lead_unique_reference(array $lead): string
	{
		$unique = '';

		// 1) Lead ID
		if (!empty($lead['lead_id'])) {
			$unique .= (string) $lead['lead_id'];
		}

		// 2) First name (use first 2 parts)
		if (!empty($lead['first_name'])) {
			$parts = preg_split('/\s+/', trim($lead['first_name']));
			$unique .= $parts[0] ?? '';
			$unique .= $parts[1] ?? '';
		}

		// 3) Contact number (phone_no → fallback to mobile_no)
		$contact = '';

		if (!empty($lead['phone_no'])) {
			$contact = $lead['phone_no'];
		} elseif (!empty($lead['mobile_no'])) {
			$contact = $lead['mobile_no'];
		}

		if (!empty($contact)) {
			$digits = preg_replace('/\D/', '', $contact); // keep only digits
			$unique .= ($contact ?? '');               // first digit
		}

		// 4) Normalize
		return strtolower(str_replace(' ', '', $unique));
	}
	
}

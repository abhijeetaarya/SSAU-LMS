<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SalesformModel extends BaseModel
{
	
	protected $table      = 'tbl_sale_lead';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
		
    ];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
		helper('security_helper');
    }
	
	public function lead_information( $lead_id ){
		
		$builder = $this->db->table('leads l');
		$builder->select("l.id as lead_id, l.ref_no, l.sales_rep_id, sr.alias_name as sales_rep, l.feedback, l.title, l.first_name, l.last_name, CONCAT_WS(' ', l.title, l.first_name, l.last_name) as customer_name, l.phone_no, l.mobile_no, l.email, l.address, l.suburb, l.state, l.postcode, l.lead_cat, 
		l.is_optout, l.optout_on, l.consent_provided, l.consent_provided_on, 
		sl.address_copied, sl.name_to_printed, sl.install_address, sl.install_suburb, sl.install_state, sl.install_postcode, sl.system_type, sl.business_name,
		sl.is_existing_system, sl.existing_system_size, sl.existing_no_panels, sl.existing_inverter_size, sl.existing_battery_size, sl.old_system_action,
		sl.trading_as, sl.abn, sl.business_type, sl.rebate_applied, sl.solar_rebate, sl.solar_vic_id, sl.date_uploaded, sl.rebate_approved_date, sl.rebate_expiry_date,  sl.solarvic_status,  
		sl.nmi_no, sl.meter_no, sl.meter_phase, sl.ele_retailer, sl.ele_distributor, 
		sl.quotation_sent_on, sl.quotation_approved, sl.quotation_approved_date, IFNULL(sl.quotation_no,1) as quotation_no, sl.quotation_status, sl.selected_system,
		sl.sale_date, a.total_attention, a.open_attention, a.closed_attention, 
		sl.install_date, sl.installer_id, CONCAT_WS(' ',i.first_name, i.last_name) as installer, i.accreditation_no,
		sl.pre_approval_applied, sl.pre_approval_no, sl.pre_approval_apply_date, sl.pre_approval_expiry_date, sl.pre_approval_approved_size, sl.pre_approval_export_limit, sl.pre_approval_applied_by,
		sl.service_order_no, sl.grid_applied_date, sl.grid_completed_date, sl.retailer_rejection_received, sl.rejection_comment, sl.confirmation_email_uploaded, sl.thanku_doc_sent_date, sl.install_paper_rec_date, sl.status,
		sl.post_installer_id, sl.post_installer_completed, sl.post_installer_status, IFNULL(pit_user.alias_name,'') as post_installer_name,
		sl.welcome_call_date, sl.paper_work_date, sl.agree_no, sl.scheduled_install_date,
		sl.commission_amount, sl.visible_to_installer,
		sl.bs_api_system, sl.bs_job_id, sl.bs_api_sent_at, sl.bs_api_sent_by,
		sl.dept_role_id, sl.dept_status_id,
		IFNULL(dept_g.display_name,'') as dept_name,
		IFNULL(dept_s.status_name,'') as dept_status_name,
		IFNULL(dept_s.status_color,'') as dept_status_color
		");
		$builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'LEFT OUTER');
		$builder->join('users_list sr', 'sr.id = l.sales_rep_id', 'LEFT OUTER');
		$builder->join('tbl_installer i', 'i.id = sl.installer_id', 'LEFT OUTER');
		$builder->join('users_list pit_user', 'pit_user.id = sl.post_installer_id', 'LEFT OUTER');
		$builder->join('groups dept_g', 'dept_g.id = sl.dept_role_id', 'LEFT OUTER');
		$builder->join('individual_status dept_s', 'dept_s.id = sl.dept_status_id', 'LEFT OUTER');
		$builder->join('tbl_power_dis d', 'd.id = sl.ele_distributor', 'LEFT OUTER');
		$builder->join('(
			SELECT lead_id, COUNT(*) as total_attention, 
				SUM(IF(is_active = 1, 1,0)) as open_attention, 
				SUM(IF(is_active = 0, 1,0)) as closed_attention 
			FROM tbl_attention GROUP BY lead_id
		) a', 'a.lead_id = l.id', 'LEFT OUTER');
		$builder->join('(
			SELECT lead_id, COUNT(*) as no_of_invoice
			FROM tbl_customer_invoice_log GROUP BY lead_id
		) il', 'il.lead_id = l.id', 'LEFT OUTER');
		
		$builder->where('l.id', $lead_id);
		$query = $builder->get();
		$data = $query->getRowArray();
		
		$data['quotation_approved']	= ($data['quotation_approved'] == "" ? "No" : $data['quotation_approved']);
		$data['quotation_no'] 		= $data['lead_id']."/".sprintf('%02s', $data['quotation_no']);
		$data['customer_portal_url'] = base_url('customer/portal/'.encrypt_url($data['lead_id']));
		$data['shareddocument_url']	= base_url('shareddocument/'.encrypt_url($data['lead_id']));
		$data['system_type']		= ($data['system_type'] == "" ? $data['lead_cat'] : $data['system_type']);
		return $data;
	
	}
	
	
	public function getSystemSummary(int $leadId, int $sid): array
	{
		$builder = $this->db->table('leads l');
		$builder->select("
			l.postcode,
			l.id AS lead_id,
			{$sid} AS sid,
			IFNULL(lsd.no_stc, 0) AS no_stc,
			IFNULL(lsd.stc_rate, 0) AS stc_rate,
			IFNULL(lsd.stc_price, 0) AS stc_price,
			IFNULL(lsd.no_battery_stc, 0) AS no_battery_stc,
			IFNULL(lsd.battery_stc_rate, 0) AS battery_stc_rate,
			IFNULL(lsd.battery_stc_price, 0) AS battery_stc_price,
			IFNULL(SUM(CASE WHEN lpd.pid = 1 THEN lpd.system_size ELSE 0 END), 0) AS pv_size,
			IFNULL(SUM(CASE WHEN lpd.pid = 2 THEN lpd.system_size ELSE 0 END), 0) AS inverter_size,
			IFNULL(SUM(CASE WHEN lpd.pid = 3 THEN lpd.system_size ELSE 0 END), 0) AS battery_size
		");
		$builder->join(
			'tbl_lead_product_detail lpd',
			'lpd.lead_id = l.id AND lpd.sid = ' . (int)$sid,
			'left'
		);
		$builder->join(
			'tbl_lead_system_detail lsd',
			'lsd.lead_id = l.id AND lsd.sid = ' . (int)$sid,
			'left'
		);
		$builder->where('l.id', $leadId);
		$builder->groupBy(['l.id']);

		$row = $builder->get()->getRowArray();
		return $row ?? [];
	}
	
	public function remarks_list(int $leadId, string $type): array
	{
		$builder = $this->db->table('tbl_lead_remarks r');
		$builder->select("r.*, u.alias_name as added_by");
		$builder->join('users_list u', 'u.id = r.added_by');
		$builder->where('r.lead_id', $leadId);
		$builder->where('r.type', $type);
		if($type == "self_remarks"){
			$builder->where('r.added_by', user_id());
		}
		$builder->orderBy('r.id','DESC');
		$result = $builder->get()->getResultArray();
		return $result ?? [];
	}

}

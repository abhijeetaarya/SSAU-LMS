<?php 

namespace Modules\Leads\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use Modules\Leads\Models\Traits\LeadActivityTrait;
use Modules\Leads\Services\LeadVisibilityService;

class LeadModel extends BaseModel
{
	use LeadActivityTrait;
	
    protected $table            = 'leads';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['ref_no', 'vendor_id', 'rep_id', 'create_date', 'title', 'first_name', 'last_name', 'address', 'suburb', 'state', 'postcode', 'email', 'phone_no', 'mobile_no', 'lead_appointment', 'lead_source', 'lead_sub_source', 'lead_cat', 'electricity_bill', 'company_name', 'interaction_type', 'interaction_date', 'interaction_time', 'feedback', 'output', 'reason', 'sales_rep_id', 'qc_status', 'remarks', 'address_component', 'original_lead_type', 'latitude', 'longitude', 'created_by', 'created_at', 'updated_by', 'updated_at'];
	
	protected string $activityModuleName = 'leads';
	
	protected function initialize(): void
    {
        parent::initialize();

        // IMPORTANT: register trait callbacks
        $this->bootLeadActivityTrait();
    }
	
	public function lead_info( $lead_id ){
		
		$builder = $this->db->table('leads l');
		$builder->select("l.id, l.id as lead_id, l.create_date, l.first_name, l.last_name, CONCAT_WS(' ', l.first_name, l.last_name) as customer_name, l.phone_no, l.mobile_no, l.email, l.address, l.suburb, l.state, l.postcode, CONCAT_WS(' ', l.address, l.suburb, l.state, l.postcode) as customer_address, l.lead_cat, l.feedback, v.name as vendor, ur.alias_name as agent, sr.alias_name as sales_rep, CONCAT_WS(' ', l.interaction_date, l.interaction_time) as interaction_date_time, l.feedback, l.output, l.reason, ls.name as lead_source, lss.name as lead_sub_source");
		$builder->join('vendor v', 'v.id = l.vendor_id', 'LEFT');
		$builder->join('users_list ur', ' ur.id = l.rep_id', 'LEFT');
		$builder->join('users_list sr', ' sr.id = l.sales_rep_id', 'LEFT');
		$builder->join('tbl_lead_source ls', ' ls.id = l.lead_source', 'LEFT');
		$builder->join('tbl_lead_sub_source lss', ' lss.id = l.lead_sub_source', 'LEFT');
		$builder->where('l.id', $lead_id);
		$query = $builder->get();
		$data = $query->getRowArray();
		
		if(!empty($data)){
			
			$data['contact_no'] = merge_contact_no($data['phone_no'], $data['phone_no'], ' ,');
		}
		return $data;
		
	}
	
	public function duplicate_lead($lead_id, string $return_type = 'count', array $ctx = [])
	{
		
		$ctx = $this->ctx();
		
		$arLead = $this->lead_info( $lead_id );
		
		$numbers = [];

		if (!empty($arLead['phone_no'])) {
			$numbers[] = $this->db->escapeLikeString($arLead['phone_no']);
		}

		if (!empty($arLead['mobile_no'])) {
			$numbers[] = $this->db->escapeLikeString($arLead['mobile_no']);
		}

		$numbers = array_unique(array_filter($numbers));

		$builder = $this->db->table('leads l');

		if ($return_type === 'count') {
			$builder->select('COUNT(*) AS total_leads');
		} else {
			$builder->select('
				l.id AS lead_id,
				l.ref_no,
				l.create_date,
				CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name,
				l.phone_no,
				l.mobile_no,
				CONCAT_WS(" ", l.address, l.suburb, l.state, l.postcode) AS address,
				l.email,
				l.feedback,
				l.output,
				cr.reason AS closer_reason
			');
			$builder->join('tbl_output_reason cr', 'cr.id = l.reason', 'left');
		}

		if (!empty($numbers)) {
			$builder->groupStart();
			foreach ($numbers as $number) {
				$builder->orLike('l.phone_no', $number, 'both');
				$builder->orLike('l.mobile_no', $number, 'both');
			}
			$builder->groupEnd();
		}
		
		(new \Modules\Leads\Services\LeadVisibilityService())->apply($builder, $ctx);

		$query = $builder->get();

		if ($return_type === 'count') {
			$row = $query->getRowArray();
			return (int)($row['total_leads'] ?? 0);
		}
		// $sql = $builder->getCompiledSelect();
		// echo $sql;die;
		return $query->getResultArray();
	}
	
}

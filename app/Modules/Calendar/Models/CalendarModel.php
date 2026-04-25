<?php

namespace Modules\Calendar\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use CodeIgniter\I18n\Time;
use Modules\Leads\Services\LeadVisibilityService;

class CalendarModel extends BaseModel
{
	protected $fCond;

	protected function initialize(): void
    {
        parent::initialize();
    }

	public function get_appt_list(array $ctx = []){

		$this->filter_condition();

		$builder = $this->db->table('leads l');
		$builder->distinct();
		$builder->select("l.id,
			CONCAT_WS(' - ', CONCAT_WS(' ', l.first_name,l.last_name)) as title,
			CONCAT_WS(' - ', CONCAT_WS(' ', l.address,l.suburb, state, postcode)) as address,
			CONCAT(l.interaction_date,' ',l.interaction_time) as start ,
			CONCAT(l.interaction_date,' ',l.interaction_time) as end,
			IFNULL(sr.alias_name, '') as salesrep,
			l.feedback,
			l.output,
			'qc_leads' as lead_type"
		);
		$builder->join('users_list sr', 'sr.id = l.sales_rep_id', 'LEFT OUTER');
		if(!empty($this->fCond)){
			$builder->where(implode(" AND ", $this->fCond));
		}

		// Apply role-based lead visibility
		if (!empty($ctx)) {
			(new LeadVisibilityService())->apply($builder, $ctx);
		}
		$builder->groupBy('l.id');
		$query = $builder->get();
		$data = $query->getResultArray();
		return $data;
	}
	
	private function filter_condition(){
		
		$start_date = Time::parse( $this->request->getPost('start'), 'Australia/Sydney')->toDateString();
		$end_date 	= Time::parse( $this->request->getPost('end'), 'Australia/Sydney')->toDateString();
		
		if($start_date != "" && $end_date != ""){
			$this->fCond[] = "( l.interaction_date >= '".$start_date."' AND l.interaction_date <= '".$end_date."' )";
		}
	}
	
}

<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use Modules\Leads\Models\Traits\LeadActivityTrait;

class LeadProductModel extends BaseModel
{
	use LeadActivityTrait;
	
	protected $table      		= 'tbl_lead_product_detail';
    protected $primaryKey 		= 'id';
    protected $returnType 		= 'array';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
	
    protected $allowedFields = [
		'lead_id', 'sid', 'pid', 'pbid', 'psid', 'pmid', 'product_no', 'system_size', 'added_by', 'post_install_product'
	];

    protected $useTimestamps 		= true;
    protected bool $autoUserstamp 	= false;
	
	protected string $activityModuleName = 'leads_product';
	
	protected function initialize(): void
    {
        parent::initialize();

        $this->bootLeadActivityTrait();
    }
	
	protected function getActivityIgnoreFields(): array
    {
        return [
            'updated_at',
            'created_at',
            'deleted_at',
            'added_by',
        ];
    }
	
	public function unique_product_ids( $lead_id ){
		
		$pids = $this->db->table('tbl_lead_product_detail')
			->select('pid')
			->where('lead_id', $lead_id)
			->groupBy('pid')
			->get()
			->getResultArray();
		
		$productIds = array_column($pids, 'pid');
		return $productIds;
	}
	
}

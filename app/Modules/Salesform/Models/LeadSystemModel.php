<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use Modules\Leads\Models\Traits\LeadActivityTrait;

class LeadSystemModel extends BaseModel
{
	use LeadActivityTrait;
	
	protected $table      		= 'tbl_lead_system_detail';
    protected $primaryKey 		= 'id';
    protected $returnType 		= 'array';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
	
    protected $allowedFields = [
		'lead_id', 'sid', 'opensolar_pid', 'opensolar_system_data', 'system_design_comment', 'cash_amount_display', 'no_battery_stc', 'battery_stc_rate', 'battery_stc_price', 'no_stc', 'stc_rate', 'stc_price', 'system_cost_comment', 'initial_deposit_required', 'initial_deposit_amount', 'finance_applied', 'finance_company', 'financed_amount', 'finance_fee', 'finance_installment_amount', 'finance_period', 'finance_term'
	];

    protected $useTimestamps 		= true;
    protected bool $autoUserstamp 	= false;
	
	protected string $activityModuleName = 'leads_system';
	
	protected function initialize(): void
    {
        parent::initialize();

        $this->bootLeadActivityTrait();
    }
	
	public function system_detail( $lead_id, $sid ){
		
		$builder = $this->db->table('tbl_lead_system_detail');
		$builder->select("*");
		$builder->where(['lead_id' => $lead_id, 'sid' => $sid]);
		$query = $builder->get();
		$arSystem = $query->getRowArray() ?? [];
		
		if(!empty($arSystem)){
			$arSystem['otherCostData'] 	= $this->lead_cost_detail( $lead_id, $sid );
			$arSystem['rebateCostData'] = $this->lead_rebate_detail( $lead_id, $sid );
		}
		
		return $arSystem ?? [];
		
	}
	
	public function lead_cost_detail( $lead_id, $sid ){
		
		$builder = $this->db->table('tbl_lead_cost_detail');
		$builder->select("*");
		$builder->where(['lead_id' => $lead_id, 'sid' => $sid]);
		$builder->orderBy('type');
		$query = $builder->get();
		$arResult = $query->getResultArray() ?? [];
		
		return $arResult ?? [];
		
	}
	
	public function lead_rebate_detail( $lead_id, $sid ){
		
		$builder = $this->db->table('tbl_lead_applied_rebate ar');
		$builder->select("ar.*, r.rebate_label");
		$builder->join("tbl_rebate_type r", "r.id = ar.rebate_type");
		$builder->where(['ar.lead_id' => $lead_id, 'ar.sid' => $sid]);
		$query = $builder->get();
		$arResult = $query->getResultArray() ?? [];
		
		return $arResult ?? [];
		
	}
	
	public function lead_system_detail( $lead_id ){

		$builder = $this->db->table('tbl_lead_system_detail');
		$builder->select("*");
		$builder->where(['lead_id' => $lead_id]);
		$query = $builder->get();
		$arSystem = $query->getResultArray() ?? [];

		if(empty($arSystem)){
			return $arSystem;
		}

		// Batch-load all products for this lead in ONE query (fixes N+1)
		$allProducts = $this->db->table('lead_product_detail')
			->select('*')
			->where('lead_id', $lead_id)
			->get()
			->getResultArray();

		// Batch-load all product documents for these products in ONE query
		$pmids = array_unique(array_filter(array_column($allProducts, 'pmid')));
		$allDocs = [];
		if (!empty($pmids)) {
			$docRows = $this->db->table('tbl_product_documents')
				->select('*')
				->whereIn('pmid', $pmids)
				->where('status', 1)
				->get()
				->getResultArray();
			foreach ($docRows as $doc) {
				$allDocs[(int) $doc['pmid']][] = $doc;
			}
		}

		// Attach docs to products
		foreach ($allProducts as &$product) {
			$product['doc'] = $allDocs[(int) $product['pmid']] ?? [];
		}
		unset($product);

		// Group products by sid
		$productsBySid = [];
		foreach ($allProducts as $product) {
			$productsBySid[(int) $product['sid']][] = $product;
		}

		// Batch-load all product summaries in ONE query
		$allSummaries = $this->db->table('lead_product_detail lpd')
			->select("lpd.sid,
				ROUND(SUM(IF(lpd.pid=1, lpd.system_size,0)),2) as pv_size,
				ROUND(SUM(IF(lpd.pid=2, lpd.system_size,0)),2) as inverter_size,
				ROUND(SUM(IF(lpd.pid=3, lpd.system_size,0)),2) as battery_size")
			->where('lpd.lead_id', $lead_id)
			->groupBy('lpd.sid')
			->get()
			->getResultArray();

		$summaryBySid = [];
		foreach ($allSummaries as $summary) {
			$summaryBySid[(int) $summary['sid']] = $summary;
		}

		// Batch-load panel layouts
		$allLayouts = $this->db->table('tbl_lead_panel_layout pl')
			->select('pl.*, u.alias_name as added_by_name')
			->join('users_list u', 'u.id = pl.added_by', 'left')
			->where('pl.lead_id', $lead_id)
			->orderBy('pl.id', 'ASC')
			->get()
			->getResultArray();

		$layoutsBySid = [];
		foreach ($allLayouts as $layout) {
			$layoutsBySid[(int) $layout['sid']][] = $layout;
		}

		// Batch-load cost details (extras/discounts) for all systems
		$allCosts = $this->db->table('tbl_lead_cost_detail')
			->where('lead_id', $lead_id)
			->orderBy('type')
			->get()
			->getResultArray();

		$costsBySid = [];
		foreach ($allCosts as $cost) {
			$costsBySid[(int) $cost['sid']][] = $cost;
		}

		// Batch-load rebates for all systems
		$allRebates = $this->db->table('tbl_lead_applied_rebate ar')
			->select('ar.*, r.rebate_label')
			->join('tbl_rebate_type r', 'r.id = ar.rebate_type')
			->where('ar.lead_id', $lead_id)
			->get()
			->getResultArray();

		$rebatesBySid = [];
		foreach ($allRebates as $rebate) {
			$rebatesBySid[(int) $rebate['sid']][] = $rebate;
		}

		// Attach products, summaries, layouts, costs and rebates to each system
		foreach($arSystem as $key => $system){
			$sid = (int) $system['sid'];
			$arSystem[$key]['products'] 		= $productsBySid[$sid] ?? [];
			$arSystem[$key]['product_summary'] 	= $summaryBySid[$sid] ?? [];
			$arSystem[$key]['panel_layouts']     = $layoutsBySid[$sid] ?? [];
			$arSystem[$key]['otherCostData']     = $costsBySid[$sid] ?? [];
			$arSystem[$key]['rebateCostData']    = $rebatesBySid[$sid] ?? [];
		}

		return $arSystem;

	}

	/**
	 * Get products for a specific system (single system query — used by AJAX)
	 */
	public function system_product_detail( int $lead_id, int $sid ) : array
	{
		$arProduct = $this->db->table('lead_product_detail')
			->select('*')
			->where(['lead_id' => $lead_id, 'sid' => $sid])
			->get()
			->getResultArray();

		if(!empty($arProduct)){
			// Batch-load documents for all products in this system
			$pmids = array_unique(array_filter(array_column($arProduct, 'pmid')));
			$docMap = [];
			if (!empty($pmids)) {
				$docs = $this->db->table('tbl_product_documents')
					->select('*')
					->whereIn('pmid', $pmids)
					->where('status', 1)
					->get()
					->getResultArray();
				foreach ($docs as $doc) {
					$docMap[(int) $doc['pmid']][] = $doc;
				}
			}
			foreach($arProduct as $key => $product){
				$arProduct[$key]['doc'] = $docMap[(int) $product['pmid']] ?? [];
			}
		}

		return $arProduct;

	}

	public function product_document( int $pmid ){

		return $this->db->table('tbl_product_documents')
			->select('*')
			->where(['pmid' => $pmid, 'status' => 1])
			->get()
			->getResultArray() ?? [];

	}

	public function system_product_summary(int $lead_id, int $sid): array
	{

		return $this->db->table('lead_product_detail lpd')
			->select("lpd.lead_id, lpd.sid,
				ROUND(SUM(IF(lpd.pid=1, lpd.system_size,0)),2) as pv_size,
				ROUND(SUM(IF(lpd.pid=2, lpd.system_size,0)),2) as inverter_size,
				ROUND(SUM(IF(lpd.pid=3, lpd.system_size,0)),2) as battery_size")
			->where(['lpd.lead_id' => $lead_id, 'lpd.sid' => $sid])
			->groupBy('lead_id, sid')
			->get()
			->getRowArray() ?? [];

	}
	
}

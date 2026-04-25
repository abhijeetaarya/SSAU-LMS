<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use Modules\Leads\Models\Traits\LeadActivityTrait;

class PaymentModel extends BaseModel
{
	
	use LeadActivityTrait;
	
	protected $table      		= 'tbl_lead_deposit_detail';
    protected $primaryKey 		= 'id';
    protected $returnType 		= 'array';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
	
    protected $allowedFields = [
		'lead_id', 'receipt_no', 'payment_type', 'payment_amount', 'fee', 'payment_method', 'payment_date', 'next_payment_date', 'payment_evidence', 'added_by', 'added_on'
	];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected string $activityModuleName = 'leads_payment';
	
	protected function initialize(): void
    {
        parent::initialize();
		
		$this->bootLeadActivityTrait();
		 
    }
	
	public function valid_payment_types( $lead_id ){

		$builder = $this->db->table('leads l');
		$builder->select("sl.rebate_applied, lsd.finance_applied");
		$builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id');
		$builder->join('tbl_lead_system_detail lsd', 'lsd.lead_id = l.id AND lsd.sid = sl.selected_system', 'LEFT OUTER');
		$builder->where('l.id', $lead_id);
		$query = $builder->get();
		$info = $query->getRowArray();

		$builder = $this->db->table('tbl_payment_type');
		$builder->select("id, payment_type");
		$builder->where('status', 1);

		if (auth()->user()->inGroup('salesrep')) {
			$builder->whereIn('id', [1, 2, 5]);
		} else {
			$excludeTypes = [];
			if (!empty($info) && $info['rebate_applied'] === 'No') {
				$excludeTypes[] = 4;
			}
			if (!empty($info) && $info['finance_applied'] === 'No') {
				$excludeTypes[] = 3;
			}
			if (!empty($excludeTypes)) {
				$builder->whereNotIn('id', $excludeTypes);
			}
		}

		$builder->orderBy('display_order', 'ASC');
		return $builder->get()->getResultArray();

	}
	
	public function payment_detail( $lead_id ){

		$data = $this->fetchPaymentSummary($lead_id);

		if(empty($data)){
			// No sale_lead record — return empty structure
			$data = [
				'lead_id' => $lead_id,
				'charged_to_customer' => 0, 'pocket_cost' => 0,
				'total_sale_price' => 0, 'balance_amount' => 0,
				'net_payable_by_customer' => 0, 'paid_by_customer' => 0, 'paid_by_customer_net' => 0,
				'refund_amount' => 0, 'balance_form_customer' => 0,
				'before_sale_total_discount' => 0, 'before_sale_total_extras' => 0,
				'after_sale_total_discount' => 0, 'after_sale_total_extras' => 0,
				'stc_price' => 0, 'battery_stc_price' => 0,
				'rebate_applied' => 'No', 'rebate_amount' => 0, 'rebate_received' => 0, 'rebate_balance_amount' => 0,
				'finance_applied' => 'No', 'financed_amount' => 0, 'finance_fee' => 0,
				'finance_received' => 0, 'finance_fee_received' => 0, 'finance_balance' => 0,
				'total_paid_amount' => 0,
			];
		} else {
			$data = $this->calculateBalances($data);
		}

		$sid = (int)($data['selected_system'] ?? 0);
		$data['arAfterSaleData'] = $this->fetchAfterSaleCosts($lead_id);
		$data['arAllCostData']   = $this->fetchAllCostDetails($lead_id, $sid);
		$data['arPayments']      = $this->fetchPaymentRecords($lead_id);
		$data['arRebates']       = $this->fetchRebateDetails($lead_id, $sid);

		return $data;

	}

	/**
	 * Core payment summary query — system costs, STC, rebates, payments aggregated
	 */
	protected function fetchPaymentSummary(int $lead_id): ?array
	{
		$builder = $this->db->table('leads l');
		$builder->select("
			sl.lead_id, sl.selected_system,
			lsd.no_stc, lsd.stc_rate,
			IFNULL(lsd.stc_price, 0) as stc_price,
			lsd.no_battery_stc, lsd.battery_stc_rate,
			IFNULL(lsd.battery_stc_price, 0) as battery_stc_price,
			lsd.total_inc_gst_cost, lsd.total_gst_cost,
			IFNULL(lsd.charged_to_customer, 0) as charged_to_customer,
			lsd.finance_applied,
			IFNULL(lsd.financed_amount, 0) as financed_amount,
			IFNULL(lsd.finance_fee, 0) as finance_fee,
			IFNULL(pd.finance_received, 0) as finance_received,
			IFNULL(pd.finance_fee_received, 0) as finance_fee_received,
			IFNULL(bscd.total_discount, 0) as before_sale_total_discount,
			IFNULL(bscd.total_extras, 0) as before_sale_total_extras,
			IFNULL(ascd.total_discount, 0) as after_sale_total_discount,
			IFNULL(ascd.total_extras, 0) as after_sale_total_extras,
			IFNULL(pd.paid_by_customer, 0) as paid_by_customer,
			IFNULL(pd.refund_amount, 0) as refund_amount,
			sl.rebate_applied,
			IFNULL(r.rebate_amount, 0) as rebate_amount,
			IFNULL(pd.rebate_received, 0) as rebate_received,
			(IFNULL(r.rebate_amount, 0) - IFNULL(pd.rebate_received, 0)) as rebate_balance_amount,
			((IFNULL(lsd.financed_amount, 0) + IFNULL(lsd.finance_fee, 0)) - IFNULL(pd.finance_received, 0) - IFNULL(pd.finance_fee_received, 0)) as finance_balance,
			IFNULL(pd.total_paid_amount, 0) as total_paid_amount
		");
		$builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id');
		$builder->join('tbl_lead_system_detail lsd', 'lsd.lead_id = l.id AND lsd.sid = sl.selected_system', 'LEFT OUTER');

		// Before-sale costs (at time of approval)
		$builder->join('(
			SELECT lead_id, sid,
				SUM(IF(type = "discount", cost_inc_gst, 0)) as total_discount,
				SUM(IF(type = "extras", cost_inc_gst, 0)) as total_extras
			FROM tbl_lead_cost_detail WHERE before_sale=1 GROUP BY lead_id, sid
		) bscd', 'bscd.lead_id = l.id AND bscd.sid = lsd.sid', 'LEFT OUTER');

		// After-sale costs (post-approval adjustments)
		$builder->join('(
			SELECT lead_id, sid,
				SUM(IF(type = "discount", cost_inc_gst, 0)) as total_discount,
				SUM(IF(type = "extras", cost_inc_gst, 0)) as total_extras
			FROM tbl_lead_cost_detail WHERE before_sale=0 GROUP BY lead_id, sid
		) ascd', 'ascd.lead_id = l.id AND ascd.sid = lsd.sid', 'LEFT OUTER');

		// Rebates
		$builder->join('(
			SELECT lead_id, sid, SUM(rebate_amount) as rebate_amount
			FROM tbl_lead_applied_rebate GROUP BY lead_id, sid
		) r', 'r.lead_id = l.id AND r.sid = lsd.sid', 'LEFT OUTER');

		// Payment totals by type
		$builder->join('(
			SELECT lead_id,
				SUM(IF(payment_type != 6, payment_amount + IFNULL(fee, 0), 0)) - SUM(IF(payment_type = 6, payment_amount, 0)) as total_paid_amount,
				SUM(IF(payment_type IN (1,2,5), payment_amount, 0)) as paid_by_customer,
				SUM(IF(payment_type = 6, payment_amount, 0)) as refund_amount,
				SUM(IF(payment_type = 4, payment_amount, 0)) as rebate_received,
				SUM(IF(payment_type = 3, payment_amount, 0)) as finance_received,
				SUM(IF(payment_type = 3, fee, 0)) as finance_fee_received
			FROM tbl_lead_deposit_detail GROUP BY lead_id
		) pd', 'pd.lead_id = l.id', 'LEFT OUTER');

		$builder->where('l.id', $lead_id);

		return $builder->get()->getRowArray();
	}

	/**
	 * Calculate derived balance fields from the payment summary
	 */
	protected function calculateBalances(array $data): array
	{
		$charged       = (float) ($data['charged_to_customer'] ?? 0);
		$bsDiscount    = (float) ($data['before_sale_total_discount'] ?? 0);
		$bsExtras      = (float) ($data['before_sale_total_extras'] ?? 0);
		$asDiscount    = (float) ($data['after_sale_total_discount'] ?? 0);
		$asExtras      = (float) ($data['after_sale_total_extras'] ?? 0);
		$rebateAmt     = (float) ($data['rebate_amount'] ?? 0);
		$stcPrice      = (float) ($data['stc_price'] ?? 0);
		$btyStcPrice   = (float) ($data['battery_stc_price'] ?? 0);
		$finAmount     = (float) ($data['financed_amount'] ?? 0);
		$finFee        = (float) ($data['finance_fee'] ?? 0);

		// System pricing (at approval) — before-sale items only
		// Pocket cost (e) = charged(a) + before_discount(b) + rebates(c) + before_extras(d)
		$pocketCost = $charged + $bsDiscount + $rebateAmt + $bsExtras;
		$data['pocket_cost'] = $pocketCost;

		// Sub total inc GST (h) = pocket(e) + bty_stc(f) + pv_stc(g)
		$subTotalIncGst = $pocketCost + $btyStcPrice + $stcPrice;
		$data['total_sale_price'] = $subTotalIncGst;

		// Balance on install = sub total + after-sale adjustments - total paid
		$data['balance_amount'] = ($subTotalIncGst + $asExtras - $asDiscount) - (float) ($data['total_paid_amount'] ?? 0);

		// Payable by customer = pocket(e) - rebates(c) - finance(j) + after-sale adjustments
		$netPayable = $pocketCost - $rebateAmt + $asExtras - $asDiscount;
		if (($data['finance_applied'] ?? '') === 'Yes') {
			$netPayable -= ($finAmount + $finFee);
		}
		$data['net_payable_by_customer'] = $netPayable;

		// Net paid by customer = payments received - refunds issued
		$netPaidByCustomer = (float) ($data['paid_by_customer'] ?? 0) - (float) ($data['refund_amount'] ?? 0);
		$data['paid_by_customer_net'] = $netPaidByCustomer;
		$data['balance_form_customer'] = $netPayable - $netPaidByCustomer;

		return $data;
	}

	/**
	 * Fetch after-sale cost detail rows with user names
	 */
	protected function fetchAfterSaleCosts(int $lead_id): array
	{
		return $this->db->table('tbl_lead_cost_detail lcd')
			->select("lcd.*, u.alias_name as last_updated_by")
			->join('users_list u', 'u.id = lcd.last_updated_by', 'LEFT OUTER')
			->where('lcd.lead_id', $lead_id)
			->where('lcd.before_sale', 0)
			->orderBy('lcd.type', 'ASC')
			->get()
			->getResultArray() ?? [];
	}

	/**
	 * Fetch individual payment records with type/method names
	 */
	protected function fetchPaymentRecords(int $lead_id): array
	{
		return $this->db->table('tbl_lead_deposit_detail pd')
			->select("pd.*, pd.payment_type as payment_type_id, u.alias_name as added_by, pt.payment_type, pm.payment_method")
			->join('users_list u', 'u.id = pd.added_by', 'LEFT OUTER')
			->join('tbl_payment_type pt', 'pt.id = pd.payment_type')
			->join('tbl_payment_method pm', 'pm.id = pd.payment_method')
			->where('pd.lead_id', $lead_id)
			->get()
			->getResultArray() ?? [];
	}

	/**
	 * Fetch ALL cost detail rows (discounts + extras, before + after sale)
	 */
	protected function fetchAllCostDetails(int $lead_id, int $sid): array
	{
		if (!$sid) return [];

		return $this->db->table('tbl_lead_cost_detail lcd')
			->select("lcd.*, u.alias_name as last_updated_by")
			->join('users_list u', 'u.id = lcd.last_updated_by', 'LEFT OUTER')
			->where('lcd.lead_id', $lead_id)
			->where('lcd.sid', $sid)
			->orderBy('lcd.type', 'ASC')
			->orderBy('lcd.before_sale', 'DESC')
			->get()
			->getResultArray() ?? [];
	}

	/**
	 * Fetch individual rebate rows with labels
	 */
	protected function fetchRebateDetails(int $lead_id, int $sid): array
	{
		if (!$sid) return [];

		return $this->db->table('tbl_lead_applied_rebate ar')
			->select('ar.rebate_amount, r.rebate_label')
			->join('tbl_rebate_type r', 'r.id = ar.rebate_type')
			->where(['ar.lead_id' => $lead_id, 'ar.sid' => $sid])
			->get()
			->getResultArray() ?? [];
	}

}

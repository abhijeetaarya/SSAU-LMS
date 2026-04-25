<?php

namespace Modules\Salesform\Services;

use CodeIgniter\Database\BaseConnection;

class PricingValidationException extends \RuntimeException
{
    public array $errors = [];

    public function __construct(string $message, array $errors = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }
}

class PricingService
{
	/** @var BaseConnection */
	protected $db;

	public function __construct(BaseConnection $db)
	{
		$this->db = $db;
	}

	public function saveBeforeSalePricing(int $leadId, int $sid, array $post, int $userId): array
	{
		return $this->savePricing($leadId, $sid, $post, $userId, 1, true);
	}

	public function saveAfterSalePricing(int $leadId, array $post, int $userId, $crud): array
	{
		$sid = (int) ($crud->get_field_value(['lead_id' => $leadId], 'tbl_sale_lead', 'selected_system') ?? 0);
		if ($sid <= 0) {
			throw new \RuntimeException('Selected system (sid) not found for this lead.');
		}

		return $this->savePricing($leadId, $sid, $post, $userId, 0, false);
	}

	protected function savePricing(int $leadId, int $sid, array $post, int $userId, int $beforeSale, bool $updateSystemDetail): array
	{
		$db  = $this->db;
		$now = date('Y-m-d H:i:s');

		$db->transStart();

		$changes = [
			'extras'   => [],
			'discount' => [],
			'rebates'  => [],
			'system'   => [],
			'_meta'    => [
				'before_sale' => $beforeSale,
			],
		];

		$action = 'Update';

		// -------------------------
		// 1) System detail (before-sale only)
		// -------------------------
		if ($updateSystemDetail) {

			$financeApplied = (string) ($post['finance_applied'] ?? '');

			$sysData = [
				'no_stc'                 => $this->toFloat($post['no_stc'] ?? null),
				'stc_rate'               => $this->toFloat($post['stc_rate'] ?? null),
				'stc_price'              => $this->toFloat($post['stc_price'] ?? null),

				'no_battery_stc'         => $this->toFloat($post['no_battery_stc'] ?? null),
				'battery_stc_rate'       => $this->toFloat($post['battery_stc_rate'] ?? null),
				'battery_stc_price'      => $this->toFloat($post['battery_stc_price'] ?? null),

				'charged_to_customer'    => (string)($post['charged_to_customer'] ?? ''),
				'total_inc_gst_cost'     => $this->toFloat($post['total_inc_gst_cost'] ?? null),
				'total_gst_cost'         => $this->toFloat($post['total_gst_cost'] ?? null),
				'pocket_cost'            => $this->toFloat($post['pocket_cost'] ?? null),
				'system_cost_comment'    => (string)($post['system_cost_comment'] ?? ''),

				'initial_deposit_required' => (string)($post['initial_deposit_required'] ?? ''),
				'initial_deposit_amount'   => $this->toFloat($post['initial_deposit_amount'] ?? null),

				'finance_applied'           => $financeApplied,
				'finance_company'           => ($financeApplied === 'Yes' ? (string)($post['finance_company'] ?? '') : null),
				'financed_amount'           => ($financeApplied === 'Yes' ? $this->toFloat($post['financed_amount'] ?? null) : null),
				'finance_fee'               => ($financeApplied === 'Yes' ? $this->toFloat($post['finance_fee'] ?? null) : null),
				'finance_installment_amount'=> ($financeApplied === 'Yes' ? $this->toFloat($post['finance_installment_amount'] ?? null) : null),
				'finance_period'            => ($financeApplied === 'Yes' ? (string)($post['finance_period'] ?? '') : null),
				'finance_term'              => ($financeApplied === 'Yes' ? (string)($post['finance_term'] ?? '') : null),
			];

			$existing = $db->table('tbl_lead_system_detail')
				->select('id')
				->where('lead_id', $leadId)
				->where('sid', $sid)
				->get()->getRowArray();

			if ($existing) {
				$db->table('tbl_lead_system_detail')
					->where('id', (int)$existing['id'])
					->update($sysData);
				$action = 'Update';
			} else {
				$sysData['lead_id'] = $leadId;
				$sysData['sid']     = $sid;

				$db->table('tbl_lead_system_detail')->insert($sysData);
				$action = 'Add';
			}

			$changes['system'] = $sysData;
		}

		// -------------------------
		// 2) Safe deletes (discount/extras/rebates)
		// -------------------------
		$discountDeleteIds = $this->csvToIds((string)($post['existing_row_delete_ids'] ?? ''));
		if (!empty($discountDeleteIds)) {
			$db->table('tbl_lead_cost_detail')
				->where('lead_id', $leadId)->where('sid', $sid)
				->where('type', 'discount')
				->whereIn('id', $discountDeleteIds)
				->delete();
		}

		$extrasDeleteIds = $this->csvToIds((string)($post['extras_delete_ids'] ?? ''));
		if (!empty($extrasDeleteIds)) {
			$db->table('tbl_lead_cost_detail')
				->where('lead_id', $leadId)->where('sid', $sid)
				->where('type', 'extras')
				->whereIn('id', $extrasDeleteIds)
				->delete();
		}

		$rebateDeleteIds = $this->csvToIds((string)($post['rebate_delete_ids'] ?? ''));
		if (!empty($rebateDeleteIds)) {
			$db->table('tbl_lead_applied_rebate')
				->where('lead_id', $leadId)->where('sid', $sid)
				->whereIn('id', $rebateDeleteIds)
				->delete();
		}

		// -------------------------
		// 3) Upserts (with validation)
		// -------------------------
		$extras_rows   = (array)($post['extras_rows'] ?? []);
		$discount_rows = (array)($post['discount_rows'] ?? []);
		$rebates_rows  = (array)($post['rebates_rows'] ?? []);

		$arExtras = $this->upsertLeadCostDetailRows(
			$db, $leadId, $sid, 'extras', $extras_rows,
			'extras', 'extras_reason_', 'charged_to_cust_E', 'extras_inc_gst_cost_E', 'extras_id_',
			$userId, $now, $beforeSale, $post
		);

		$arDiscount = $this->upsertLeadCostDetailRows(
			$db, $leadId, $sid, 'discount', $discount_rows,
			'discount', 'discount_reason_', 'charged_to_cust_D', 'discount_inc_gst_cost_D', 'discount_id_',
			$userId, $now, $beforeSale, $post
		);

		$arRebates = $this->upsertLeadRebateRows($db, $leadId, $sid, $rebates_rows, $userId, $now, $post);

		$changes['extras']   = $arExtras;
		$changes['discount'] = $arDiscount;
		$changes['rebates']  = $arRebates;

		// -------------------------
		// 4) Log
		// -------------------------
		$db->table('tbl_lead_system_pricing_log')->insert([
			'lead_id'    => $leadId,
			'sid'        => $sid,
			'action'     => $action,
			'changed_by' => $userId,
			'changes'    => json_encode($changes),
			'changed_at' => $now, // ✅ important (your output shows this field)
		]);

		$db->transComplete();

		if ($db->transStatus() === false) {
			throw new \RuntimeException('Pricing save transaction failed.');
		}

		return [
			'message' => 'Pricing saved successfully',
			'data'    => [
				'lead_id' => $leadId,
				'sid'     => $sid,
				'action'  => $action,
			],
		];
	}

	/**
	 * Upsert extras/discount rows into tbl_lead_cost_detail.
	 * ✅ FIXED: row-level errors no longer break next rows.
	 */
	protected function upsertLeadCostDetailRows(
		$db,
		int $lead_id,
		int $sid,
		string $type,
		array $rows,
		string $actionPrefix,
		string $reasonPrefix,
		string $radioPrefix,
		string $amountPrefix,
		string $idPrefix,
		int $userId,
		string $now,
		int $before_sale,
		array $post
	): array {
		$tbl    = $db->table('tbl_lead_cost_detail');
		$out    = [];
		$errors = [];

		if (empty($rows)) return $out;

		foreach ($rows as $row) {
			$row = (int) $row;

			$action  = (string)($post[$actionPrefix . '_action_' . $row] ?? 'add');

			$reasonField = $reasonPrefix . $row;
			$radioField  = $radioPrefix . $row;
			$amtField    = $amountPrefix . $row;

			$reason  = trim((string)($post[$reasonField] ?? ''));
			$charged = (string)($post[$radioField] ?? 'No');

			$rowErrors = [];

			if ($reason === '') {
				$rowErrors[$reasonField] = ucfirst($type) . ' reason is required';
			}

			$amount = 0.00;
			if ($charged === 'Yes') {
				$amount = $this->toFloat($post[$amtField] ?? null);
				if ($amount <= 0) {
					$rowErrors[$amtField] = 'Amount is required';
				}
			}

			if (!empty($rowErrors)) {
				$errors = array_merge($errors, $rowErrors);
				continue; // ✅ only skip this row
			}

			$rowData = [
				'lead_id'             => $lead_id,
				'sid'                 => $sid,
				'before_sale'         => $before_sale,
				'type'                => $type,
				'reason'              => $reason,
				'charged_to_customer' => $charged,
				'cost_inc_gst'        => $amount,
				'last_updated_on'     => $now,
				'last_updated_by'     => $userId,
			];

			if ($action === 'update') {
				$id = (int)($post[$idPrefix . $row] ?? 0);

				if ($id > 0) {
					$tbl->where('id', $id)
						->where('lead_id', $lead_id)
						->where('sid', $sid)
						->where('type', $type)
						->update($rowData);
				} else {
					$tbl->insert($rowData);
				}
			} else {
				$tbl->insert($rowData);
			}

			$out[] = $rowData;
		}

		if (!empty($errors)) {
			throw new PricingValidationException('Please fix the highlighted fields.', $errors);
		}

		return $out;
	}

	/**
	 * Upsert rebates into tbl_lead_applied_rebate.
	 * ✅ Added validations (type & amount)
	 */
	protected function upsertLeadRebateRows($db, int $lead_id, int $sid, array $rows, int $userId, string $now, array $post): array
	{
		$tbl = $db->table('tbl_lead_applied_rebate');
		$out = [];
		$errors = [];

		if (empty($rows)) return $out;

		foreach ($rows as $row) {
			$row = (int)$row;

			$action = (string)($post['rebate_action_' . $row] ?? 'add');

			$typeField = 'rebate_type_' . $row;
			$amtField  = 'rebate_amount_R' . $row;

			$rebateType   = (int)($post[$typeField] ?? 0);
			$rebateAmount = $this->toFloat($post[$amtField] ?? null);

			$rowErrors = [];

			if ($rebateType <= 0) {
				$rowErrors[$typeField] = 'Rebate type is required';
			}
			if ($rebateAmount <= 0) {
				$rowErrors[$amtField] = 'Rebate amount is required';
			}

			if (!empty($rowErrors)) {
				$errors = array_merge($errors, $rowErrors);
				continue;
			}

			$rowData = [
				'lead_id'       => $lead_id,
				'sid'           => $sid,
				'rebate_type'   => $rebateType,
				'rebate_amount' => $rebateAmount,
			];

			if ($action === 'update') {
				$id = (int)($post['rebate_id_' . $row] ?? 0);

				$rowData['updated_by'] = $userId;
				$rowData['updated_on'] = $now;

				if ($id > 0) {
					$tbl->where('id', $id)
						->where('lead_id', $lead_id)
						->where('sid', $sid)
						->update($rowData);
				} else {
					$rowData['added_by'] = $userId;
					$rowData['added_on'] = $now;
					$tbl->insert($rowData);
				}
			} else {
				$rowData['added_by'] = $userId;
				$rowData['added_on'] = $now;
				$tbl->insert($rowData);
			}

			$out[] = $rowData;
		}

		if (!empty($errors)) {
			throw new PricingValidationException('Please fix the highlighted rebate fields.', $errors);
		}

		return $out;
	}

	protected function csvToIds(string $csv): array
	{
		$csv = trim($csv);
		if ($csv === '') return [];

		$parts = preg_split('/[^0-9]+/', $csv);
		$ids = [];
		foreach ($parts as $p) {
			$p = (int) $p;
			if ($p > 0) $ids[$p] = $p;
		}
		return array_values($ids);
	}

	protected function toFloat($val): float
	{
		if ($val === null) return 0.0;
		if (is_float($val) || is_int($val)) return (float) $val;

		$s = (string) $val;
		$s = str_replace([',', ' '], '', $s);
		$s = preg_replace('/[^0-9\.\-]/', '', $s);
		if ($s === '' || $s === '-' || $s === '.') return 0.0;

		return (float) $s;
	}

	// ============================================================
	// LOG VIEW DATA + DIFF
	// ============================================================

	public function getSystemPricingLogViewData(int $leadId, int $sid): array
	{
		$rows = $this->db->table('tbl_lead_system_pricing_log')
			->where('lead_id', $leadId)
			->where('sid', $sid)
			->orderBy('changed_at', 'ASC')
			->get()->getResultArray();

		$rebateMap = $this->getRebateTypeMap();

		$out = [];
		$prev = null;

		foreach ($rows as $r) {
			$info = json_decode($r['changes'] ?? '{}', true);
			if (!is_array($info)) $info = [];

			$system = $info['system'] ?? [];

			$systemKeys = [
				'no_stc','stc_rate','stc_price',
				'no_battery_stc','battery_stc_rate','battery_stc_price',
				'charged_to_customer','total_inc_gst_cost','total_gst_cost','pocket_cost',
				'system_cost_comment','initial_deposit_required','initial_deposit_amount',
				'finance_applied','finance_company','financed_amount','finance_fee',
				'finance_installment_amount','finance_period','finance_term'
			];
			foreach ($systemKeys as $k) {
				if (!array_key_exists($k, $system) && array_key_exists($k, $info)) {
					$system[$k] = $info[$k];
				}
			}

			$stc = $info['stc'] ?? [
				'no_stc'            => $system['no_stc'] ?? 0,
				'stc_rate'          => $system['stc_rate'] ?? 0,
				'stc_price'         => $system['stc_price'] ?? 0,
				'no_battery_stc'    => $system['no_battery_stc'] ?? 0,
				'battery_stc_rate'  => $system['battery_stc_rate'] ?? 0,
				'battery_stc_price' => $system['battery_stc_price'] ?? 0,
			];

			$extras   = is_array($info['extras'] ?? null) ? $info['extras'] : [];
			$discount = is_array($info['discount'] ?? null) ? $info['discount'] : [];
			$rebates  = is_array($info['rebates'] ?? null) ? $info['rebates'] : [];

			// prefer meta flag if exists
			$beforeSale = (int)($info['_meta']['before_sale'] ?? 0);
			$isBeforeSale = ($beforeSale === 1) || !empty($system);
			$flowLabel = $isBeforeSale ? 'Before-sale' : 'After-sale';

			$cur = [
				'id'         => (int)$r['id'],
				'lead_id'    => (int)$r['lead_id'],
				'sid'        => (int)$r['sid'],
				'action'     => (string)$r['action'],
				'changed_by' => (int)$r['changed_by'],
				'changed_at' => (string)$r['changed_at'],

				'flow'     => $flowLabel,
				'system'   => $system,
				'stc'      => $stc,
				'extras'   => $extras,
				'discount' => $discount,
				'rebates'  => $rebates,

				'_rebateMap' => $rebateMap,
			];

			$cur['diff'] = $this->buildPricingLogDiff($prev, $cur);

			$out[] = $cur;
			$prev = $cur;
		}

		return array_reverse($out);
	}

	protected function buildPricingLogDiff(?array $prev, array $cur): array
	{
		$diff = [
			'system_changed' => [],
			'stc_changed'    => [],
			'items'          => [],
			'rebates'        => [],
		];

		$diff['_snap'] = [
			'prev_system' => $prev['system'] ?? [],
			'cur_system'  => $cur['system'] ?? [],
			'prev_stc'    => $prev['stc'] ?? [],
			'cur_stc'     => $cur['stc'] ?? [],
		];

		$rebateMap = $cur['_rebateMap'] ?? [];

		if ($prev === null) {
			$diff['system_changed'] = $this->diffAll($cur['system'] ?? []);
			$diff['stc_changed']    = $this->diffAll($cur['stc'] ?? []);

			$diff['items'] = array_merge(
				$this->diffAllItems('extras', $cur['extras'] ?? []),
				$this->diffAllItems('discount', $cur['discount'] ?? [])
			);

			// ✅ include labels for first snapshot too
			$diff['rebates'] = $this->diffAllRebates($cur['rebates'] ?? [], $rebateMap);

			return $diff;
		}

		$sysFields = [
			'total_inc_gst_cost','total_gst_cost','charged_to_customer','pocket_cost',
			'initial_deposit_required','initial_deposit_amount',
			'finance_applied','finance_company','financed_amount','finance_fee',
			'finance_installment_amount','finance_period','finance_term',
			'system_cost_comment',
		];

		foreach ($sysFields as $k) {
			$old = $prev['system'][$k] ?? null;
			$new = $cur['system'][$k] ?? null;
			if ((string)$old !== (string)$new) {
				$diff['system_changed'][$k] = ['old' => $old, 'new' => $new];
			}
		}

		$stcFields = ['no_stc','stc_rate','stc_price','no_battery_stc','battery_stc_rate','battery_stc_price'];
		foreach ($stcFields as $k) {
			$old = $prev['stc'][$k] ?? null;
			$new = $cur['stc'][$k] ?? null;
			if ((string)$old !== (string)$new) {
				$diff['stc_changed'][$k] = ['old' => $old, 'new' => $new];
			}
		}

		$diff['items'] = array_merge(
			$this->diffItems('extras', $prev['extras'] ?? [], $cur['extras'] ?? []),
			$this->diffItems('discount', $prev['discount'] ?? [], $cur['discount'] ?? [])
		);

		$diff['rebates'] = $this->diffRebates($prev['rebates'] ?? [], $cur['rebates'] ?? [], $rebateMap);

		return $diff;
	}

	protected function diffAll(array $arr): array
	{
		$out = [];
		foreach ($arr as $k => $v) {
			$out[$k] = ['old' => null, 'new' => $v];
		}
		return $out;
	}

	protected function diffAllItems(string $type, array $items): array
	{
		$out = [];
		foreach ($items as $it) {
			$label = trim((string)($it['reason'] ?? ''));
			$out[] = [
				'type'   => $type,
				'status' => 'added',
				'label'  => ($label !== '' ? $label : '—'),
				'old'    => null,
				'new'    => $it,
			];
		}
		return $out;
	}

	protected function diffItems(string $type, array $oldItems, array $newItems): array
	{
		$mapOld = [];
		foreach ($oldItems as $o) {
			$k = trim((string)($o['reason'] ?? ''));
			$mapOld[$k] = $o;
		}
		$mapNew = [];
		foreach ($newItems as $n) {
			$k = trim((string)($n['reason'] ?? ''));
			$mapNew[$k] = $n;
		}

		$out = [];

		foreach ($mapOld as $k => $o) {
			if (!array_key_exists($k, $mapNew)) {
				$out[] = ['type'=>$type,'status'=>'removed','label'=>($k!==''?$k:'—'),'old'=>$o,'new'=>null];
			}
		}

		foreach ($mapNew as $k => $n) {
			if (!array_key_exists($k, $mapOld)) {
				$out[] = ['type'=>$type,'status'=>'added','label'=>($k!==''?$k:'—'),'old'=>null,'new'=>$n];
				continue;
			}
			$o = $mapOld[$k];
			$oldKey = (string)($o['charged_to_customer'] ?? '') . '|' . (string)($o['cost_inc_gst'] ?? '');
			$newKey = (string)($n['charged_to_customer'] ?? '') . '|' . (string)($n['cost_inc_gst'] ?? '');
			if ($oldKey !== $newKey) {
				$out[] = ['type'=>$type,'status'=>'changed','label'=>($k!==''?$k:'—'),'old'=>$o,'new'=>$n];
			}
		}

		return $out;
	}

	protected function diffAllRebates(array $rebates, array $rebateMap = []): array
	{
		$labelFor = function(int $typeId) use ($rebateMap) {
			$label = $rebateMap[$typeId] ?? '';
			return trim($label) !== '' ? $label : ('Rebate type #' . $typeId);
		};

		$out = [];
		foreach ($rebates as $r) {
			$typeId = (int)($r['rebate_type'] ?? 0);
			$out[] = [
				'status'       => 'added',
				'rebate_type'  => $typeId,
				'rebate_label' => $labelFor($typeId),
				'old'          => null,
				'new'          => $r,
			];
		}
		return $out;
	}

	protected function diffRebates(array $oldRebates, array $newRebates, array $rebateMap = []): array
	{
		$old = [];
		foreach ($oldRebates as $r) $old[(int)($r['rebate_type'] ?? 0)] = $r;

		$new = [];
		foreach ($newRebates as $r) $new[(int)($r['rebate_type'] ?? 0)] = $r;

		$out = [];

		$labelFor = function(int $typeId) use ($rebateMap) {
			$label = $rebateMap[$typeId] ?? '';
			return trim($label) !== '' ? $label : ('Rebate type #' . $typeId);
		};

		foreach ($old as $k => $o) {
			if (!isset($new[$k])) {
				$out[] = [
					'status'       => 'removed',
					'rebate_type'  => $k,
					'rebate_label' => $labelFor($k),
					'old'          => $o,
					'new'          => null
				];
			}
		}

		foreach ($new as $k => $n) {
			if (!isset($old[$k])) {
				$out[] = [
					'status'       => 'added',
					'rebate_type'  => $k,
					'rebate_label' => $labelFor($k),
					'old'          => null,
					'new'          => $n
				];
				continue;
			}

			$o = $old[$k];
			if ((string)($o['rebate_amount'] ?? '') !== (string)($n['rebate_amount'] ?? '')) {
				$out[] = [
					'status'       => 'changed',
					'rebate_type'  => $k,
					'rebate_label' => $labelFor($k),
					'old'          => $o,
					'new'          => $n
				];
			}
		}

		return $out;
	}

	/**
	 * Rebate type master map
	 * Your table: tbl_rebate_type (id, rebate_label)
	 */
	protected function getRebateTypeMap(): array
	{
		$map = [];

		if ($this->db->tableExists('tbl_rebate_type')) {
			$rows = $this->db->table('tbl_rebate_type')
				->select('id, rebate_label')
				->get()->getResultArray();

			foreach ($rows as $r) {
				$map[(int)$r['id']] = (string)($r['rebate_label'] ?? '');
			}
		}

		return $map;
	}
}

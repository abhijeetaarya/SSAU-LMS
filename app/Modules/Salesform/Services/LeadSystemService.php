<?php

namespace Modules\Salesform\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * LeadSystemService
 *
 * Central place for "System" business rules:
 * - Create/Delete system (sid) for a lead
 * - Add/Update/Delete system products + history logging
 * - Update PV STC and Battery STC derived fields when system products change
 * - Validate product dependencies (parent model -> required/allowed child models)
 *
 * NOTE:
 * This service intentionally uses query builder directly to keep it decoupled
 * from controller-specific helpers ($this->crud, $this->data, etc).
 */
class LeadSystemService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Create a new system row for a lead and return the newly allocated sid.
     * Uses a retry loop to handle concurrent inserts (unique lead_id+sid).
     */
    public function createSystem(int $leadId): int
    {
        $maxRetries = 3;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            $this->db->transBegin();

            try {
                $row = $this->db->table('tbl_lead_system_detail')
                    ->select('COALESCE(MAX(sid), 0) AS max_sid', false)
                    ->where('lead_id', $leadId)
                    ->get()
                    ->getRowArray();

                $sid = ((int)($row['max_sid'] ?? 0)) + 1;

                $ok = $this->db->table('tbl_lead_system_detail')->insert([
                    'lead_id' => $leadId,
                    'sid'     => $sid,
                ]);

                if (!$ok) {
                    $this->db->transRollback();
                    throw new \RuntimeException('System creation failed (insert returned false)');
                }

                $this->db->transCommit();
                return $sid;

            } catch (\Throwable $e) {
                // Always rollback current attempt
                $this->db->transRollback();

                $err = $this->db->error();
                $isDuplicate = isset($err['code']) && (int)$err['code'] === 1062;

                if ($isDuplicate && $attempt < $maxRetries) {
                    // retry
                    continue;
                }

                $msg = $e->getMessage();
                if (!empty($err['message'])) {
                    $msg .= ' | DB: ' . $err['message'];
                }

                throw new \RuntimeException($msg, 0, $e);
            }
        }

        throw new \RuntimeException('System creation failed after retries');
    }

    /**
     * Clone an existing system: create a new sid and copy all products.
     */
    public function cloneSystem(int $leadId, int $fromSid): int
    {
        $newSid = $this->createSystem($leadId);

        // Copy products
        $products = $this->db->table('tbl_lead_product_detail')
            ->select('pid, pbid, psid, pmid, product_no, system_size, added_by, post_install_product')
            ->where(['lead_id' => $leadId, 'sid' => $fromSid])
            ->get()
            ->getResultArray();

        foreach ($products as $p) {
            $p['lead_id'] = $leadId;
            $p['sid']     = $newSid;
            $this->db->table('tbl_lead_product_detail')->insert($p);
        }

        // Copy system-level fields (STC, pricing, etc.)
        $source = $this->db->table('tbl_lead_system_detail')
            ->select('system_design_comment, no_stc, stc_rate, stc_price, no_battery_stc, battery_stc_rate, battery_stc_price')
            ->where(['lead_id' => $leadId, 'sid' => $fromSid])
            ->get()
            ->getRowArray();

        if (!empty($source)) {
            $this->db->table('tbl_lead_system_detail')
                ->where(['lead_id' => $leadId, 'sid' => $newSid])
                ->update($source);
        }

        return $newSid;
    }

    /**
     * Delete a system (tbl_lead_system_detail) and related system tables.
     * Mirrors the previous controller behavior.
     */
    public function deleteSystem(int $leadId, int $sid): void
    {
        $this->db->transBegin();

        try {
            // main system row
            $this->db->table('tbl_lead_system_detail')
                ->where(['lead_id' => $leadId, 'sid' => $sid])
                ->delete();

            // related rows
            $related = [
                'tbl_lead_product_detail',
                'tbl_lead_product_history',
            ];

            foreach ($related as $table) {
                $this->db->table($table)
                    ->where(['lead_id' => $leadId, 'sid' => $sid])
                    ->delete();
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Save system products from the posted payload.
     *
     * Expected keys in $post (same as existing UI):
     * - prow[] (new rows temp keys)
     * - erow[] (existing row ids)
     * - delete_item (comma separated ids)
     * - pid_X, pbid_X, psid_X, pmid_X, product_no_X, system_size_X for each row
     *
     * @param array $defaults
     *   - default_stc_rate (float)
     *   - default_battery_stc_rate (float)
     */
    public function saveSystemProducts(int $leadId, int $sid, array $post, int $userId, array $defaults = []): void
    {
        $prow       = isset($post['prow']) ? (array)$post['prow'] : [];
        $erow       = isset($post['erow']) ? (array)$post['erow'] : [];
        $deleteItem = isset($post['delete_item']) ? (string)$post['delete_item'] : '';

        $this->db->transBegin();

        try {
            // Determine quotation approved -> post_install_product
            $sale = $this->db->table('tbl_sale_lead')
                ->select('quotation_approved')
                ->where('lead_id', $leadId)
                ->get()
                ->getRowArray();

            $isApproved = (string)($sale['quotation_approved'] ?? '');

            // Insert new rows
            foreach ($prow as $rowKey) {
                $rowKey = (string)$rowKey;

                $data = [
                    'lead_id'              => $leadId,
                    'sid'                  => $sid,
                    'pid'                  => $post['pid_' . $rowKey] ?? null,
                    'pbid'                 => $post['pbid_' . $rowKey] ?? null,
                    'psid'                 => $post['psid_' . $rowKey] ?? null,
                    'pmid'                 => $post['pmid_' . $rowKey] ?? null,
                    'product_no'           => $post['product_no_' . $rowKey] ?? null,
                    'system_size'          => $post['system_size_' . $rowKey] ?? null,
                    'added_by'             => $userId,
                    'post_install_product' => ($isApproved === 'Yes' ? 1 : 0),
                ];

                $newId = $this->db->table('tbl_lead_product_detail')->insert($data, true);
                if (!$newId) {
                    throw new \RuntimeException('Failed to insert product row');
                }

                $this->db->table('tbl_lead_product_history')->insert([
                    'lead_id'        => $leadId,
                    'sid'            => $sid,
                    'product_detail' => serialize($data),
                    'action'         => 'A',
                    'added_by'       => $userId,
                ]);
            }

            // Update existing rows
            foreach ($erow as $rowId) {
                $rowId = (int)$rowId;
                if ($rowId <= 0) continue;

                $data = [
                    'pid'         => $post['pid_' . $rowId] ?? null,
                    'pbid'        => $post['pbid_' . $rowId] ?? null,
                    'psid'        => $post['psid_' . $rowId] ?? null,
                    'pmid'        => $post['pmid_' . $rowId] ?? null,
                    'product_no'  => $post['product_no_' . $rowId] ?? null,
                    'system_size' => $post['system_size_' . $rowId] ?? null,
                ];

                // Capture "before" for diff-friendly history
                $before = $this->db->table('tbl_lead_product_detail')
                    ->select('*')
                    ->where('id', $rowId)
                    ->get()
                    ->getRowArray();

                // Use merged array as "after" (avoids another DB round-trip)
                $after = is_array($before) ? array_merge($before, $data) : $data;

                // If nothing materially changed, skip both UPDATE + history insert
                if (!$this->hasMaterialChangeOnKeys($before ?? [], $after ?? [], array_keys($data))) {
                    continue;
                }

                // Persist changes
                $this->db->table('tbl_lead_product_detail')
                    ->where('id', $rowId)
                    ->update($data);

                // Store both before/after in product_detail for updates
                $this->db->table('tbl_lead_product_history')->insert([
                    'lead_id'        => $leadId,
                    'sid'            => $sid,
                    'product_detail' => serialize(['before' => $before, 'after' => $after]),
                    'action'         => 'U',
                    'added_by'       => $userId,
                ]);
            }

            // Delete rows
            if ($deleteItem !== '') {
                $ids = array_filter(array_map('intval', array_unique(explode(',', $deleteItem))));

                foreach ($ids as $id) {
                    $product = $this->db->table('tbl_lead_product_detail')
                        ->where('id', (int)$id)
                        ->get()
                        ->getRowArray();

                    if (!$product) continue;

                    $this->db->table('tbl_lead_product_detail')->where('id', (int)$id)->delete();

                    $this->db->table('tbl_lead_product_history')->insert([
                        'lead_id'        => $leadId,
                        'sid'            => $sid,
                        'product_detail' => serialize($product),
                        'action'         => 'D',
                        'added_by'       => $userId,
                    ]);
                }
            }

            // Summary + derived updates (STC)
            $summary = $this->getSystemSummary($leadId, $sid);

            $this->updateLeadStc(
                $leadId,
                $sid,
                $summary,
                (float)($defaults['default_stc_rate'] ?? 0)
            );

            $this->updateBatteryStc(
                $leadId,
                $sid,
                $summary,
                (float)($defaults['default_battery_stc_rate'] ?? 0)
            );

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Compute pv/inverter/battery sizes (system summary) and bring rates from system table.
     */
    private function getSystemSummary(int $leadId, int $sid): array
    {
        $sumRow = $this->db->table('tbl_lead_product_detail lpd')
            ->select("
                lpd.lead_id, lpd.sid,
                ROUND(SUM(IF(lpd.pid=1, lpd.system_size,0)),2) as pv_size,
                ROUND(SUM(IF(lpd.pid=2, lpd.system_size,0)),2) as inverter_size,
                ROUND(SUM(IF(lpd.pid=3, lpd.system_size,0)),2) as battery_size
            ", false)
            ->where(['lpd.lead_id' => $leadId, 'lpd.sid' => $sid])
            ->groupBy('lpd.lead_id, lpd.sid')
            ->get()
            ->getRowArray() ?? [];

        $systemRow = $this->db->table('tbl_lead_system_detail')
            ->select('stc_rate, battery_stc_rate')
            ->where(['lead_id' => $leadId, 'sid' => $sid])
            ->get()
            ->getRowArray() ?? [];

        return array_merge($sumRow, $systemRow);
    }

    /**
     * Update PV STC fields in tbl_lead_system_detail.
     * Matches previous controller logic.
     */
    private function updateLeadStc(int $leadId, int $sid, array $system, float $defaultRate): void
    {
        $pvSize = isset($system['pv_size']) ? (float)$system['pv_size'] : 0.0;
        if ($pvSize <= 0) {
            return;
        }

        // postcode from leads table
        $lead = $this->db->table('leads')
            ->select('postcode')
            ->where('id', $leadId)
            ->get()
            ->getRowArray();

        $postcode = (string)($lead['postcode'] ?? '');

        // helper: no_stc(postcode, pvSize)
        $noStc = function_exists('no_stc') ? (int)no_stc($postcode, $pvSize) : 0;

        $rate = 0.0;
        if (isset($system['stc_rate']) && $system['stc_rate'] !== '' && (float)$system['stc_rate'] > 0) {
            $rate = (float)$system['stc_rate'];
        } else {
            $rate = (float)$defaultRate;
        }

        $this->db->table('tbl_lead_system_detail')
            ->where(['lead_id' => $leadId, 'sid' => $sid])
            ->update([
                'no_stc'    => $noStc,
                'stc_rate'  => $rate,
                'stc_price' => $rate * $noStc,
            ]);
    }

    /**
     * Update Battery STC fields in tbl_lead_system_detail.
     * Matches previous controller logic, with one improvement:
     * - Battery rows are filtered by sid as well (prevents cross-system mixing).
     */
    private function updateBatteryStc(int $leadId, int $sid, array $system, float $defaultRate): void
    {
        if (empty($system) || (float)($system['battery_size'] ?? 0) <= 0) {
            return;
        }

        $batteries = $this->db->table('tbl_lead_product_detail')
            ->select('pmid, product_no')
            ->where([
                'lead_id' => $leadId,
                'sid'     => $sid,
                'pid'     => 3, // battery product id
            ])
            ->get()
            ->getResultArray();

        $installYear = (int)date('Y');

        $usableCapacity = 0.0;
        foreach ($batteries as $b) {
            $pmid = (int)($b['pmid'] ?? 0);
            if ($pmid <= 0) continue;

            // table name may be tbl_product_model in your schema
            $mRow = $this->db->table('tbl_product_model')
                ->select('usable_capacity')
                ->where('id', $pmid)
                ->get()
                ->getRowArray();

            $uc = (float)($mRow['usable_capacity'] ?? 0);
            $usableCapacity += ($uc * (int)($b['product_no'] ?? 0));
        }

        $ttlBatteryStc = 0;
        if ($usableCapacity > 0) {
            $factorRow = $this->db->table('tbl_battery_stc_price')
                ->select('stc_factor')
                ->where('year', $installYear)
                ->get()
                ->getRowArray();

            $factor = (float)($factorRow['stc_factor'] ?? 0);

            if ($usableCapacity >= 5 && $usableCapacity <= 50) {
                $ttlBatteryStc = (int)floor($usableCapacity * $factor);
            } elseif ($usableCapacity > 50) {
                $ttlBatteryStc = (int)floor(50 * $factor);
            }
        }

        $rate = 0.0;
        if (isset($system['battery_stc_rate']) && (float)$system['battery_stc_rate'] > 0) {
            $rate = (float)$system['battery_stc_rate'];
        } else {
            $rate = (float)$defaultRate;
        }

        $this->db->table('tbl_lead_system_detail')
            ->where(['lead_id' => $leadId, 'sid' => $sid])
            ->update([
                'no_battery_stc'    => $ttlBatteryStc,
                'battery_stc_rate'  => $rate,
                'battery_stc_price' => $rate * $ttlBatteryStc,
            ]);
    }

    /**
     * Validate product dependencies given the selected items array.
     *
     * Items format (from UI):
     * [
     *   {row: <int|string>, pid: <int>, pbid: <int>, psid: <int>, pmid: <int>},
     *   ...
     * ]
     *
     * Returns:
     * [
     *   ['parent_row' => <row>, 'child_rows' => [<row>,...], 'message' => <string>],
     *   ...
     * ]
     */
    public function checkProductDependencies(array $items): array
    {
        // normalize rows
        $norm = [];
        foreach ($items as $it) {
            if (!is_array($it)) continue;

            $row  = $it['row'] ?? null;
            $pid  = (int)($it['pid'] ?? 0);
            $pbid = (int)($it['pbid'] ?? 0);
            $psid = (int)($it['psid'] ?? 0);
            $pmid = (int)($it['pmid'] ?? 0);

            if ($row === null || $row === '') continue;

            $norm[] = [
                'row'  => $row,
                'pid'  => $pid,
                'pbid' => $pbid,
                'psid' => $psid,
                'pmid' => $pmid,
            ];
        }

        // nothing to check
        $hasAny = false;
        foreach ($norm as $n) {
            if (!empty($n['pid']) && !empty($n['pmid'])) { $hasAny = true; break; }
        }
        if (!$hasAny) return [];

        $selected = $norm;

        // Collect ids for name hydration
        $productIds = [];
        $modelIds   = [];
        $brandIds   = [];
        $sizeIds    = [];

        foreach ($selected as $s) {
            if ($s['pid'])  $productIds[$s['pid']] = true;
            if ($s['pmid']) $modelIds[$s['pmid']] = true;
            if ($s['pbid']) $brandIds[$s['pbid']] = true;
            if ($s['psid']) $sizeIds[$s['psid']]  = true;
        }

        // Load dependency rows for all selected parents (pid+pmid)
        $violations = [];

        foreach ($selected as $parent) {
            if (!$parent['pid'] || !$parent['pmid']) continue;

            $deps = $this->db->table('tbl_product_model_dependency')
                ->select('child_pid, child_pbid, child_psid, child_pmid, is_required')
                ->where('status', 1)
                ->where('parent_pid', $parent['pid'])
                ->where('parent_pmid', $parent['pmid'])
                ->get()->getResultArray();

            if (!$deps) continue;

            // group: child_pid + child_pbid + child_psid => allowed pmids + required
            $groups = [];
            foreach ($deps as $d) {
                $ck = (int)$d['child_pid'] . '|' . (int)($d['child_pbid'] ?? 0) . '|' . (int)($d['child_psid'] ?? 0);
                if (!isset($groups[$ck])) {
                    $groups[$ck] = [
                        'child_pid'  => (int)$d['child_pid'],
                        'child_pbid' => (int)($d['child_pbid'] ?? 0),
                        'child_psid' => (int)($d['child_psid'] ?? 0),
                        'required'   => (int)($d['is_required'] ?? 1) ? 1 : 0,
                        'allowed'    => [],
                    ];
                }
                $groups[$ck]['allowed'][(int)$d['child_pmid']] = true;

                // hydrate ids
                $productIds[(int)$d['child_pid']] = true;
                $modelIds[(int)$d['child_pmid']]  = true;
                if (!empty($d['child_pbid'])) $brandIds[(int)$d['child_pbid']] = true;
                if (!empty($d['child_psid'])) $sizeIds[(int)$d['child_psid']]  = true;
            }

            foreach ($groups as $g) {
                $childPid     = (int)$g['child_pid'];
                $childPbid    = (int)$g['child_pbid'];
                $childPsid    = (int)$g['child_psid'];
                $allowedPmids = array_keys($g['allowed']);

                // find selected child items matching pid (+ optional brand/size filters)
                $matchingChildRows   = [];
                $offendingChildRows  = [];
                $selectedChildPmids  = [];

                foreach ($selected as $s) {
                    if ((int)$s['pid'] !== $childPid) continue;
                    if ($childPbid > 0 && (int)$s['pbid'] !== $childPbid) continue;
                    if ($childPsid > 0 && (int)$s['psid'] !== $childPsid) continue;

                    $matchingChildRows[] = $s;

                    // pmid must be in allowed list
                    $selectedChildPmids[(int)$s['pmid']] = true;
                    if (!in_array((int)$s['pmid'], $allowedPmids, true)) {
                        $offendingChildRows[] = $s;
                    }
                }

                // required but missing
                if ($g['required'] && empty($matchingChildRows)) {
                    $violations[] = [
                        'parent_row'    => $parent['row'],
                        'child_rows'    => [],
                        'type'          => 'missing',
                        'parent_pid'    => $parent['pid'],
                        'parent_pmid'   => $parent['pmid'],
                        'child_pid'     => $childPid,
                        'child_pbid'    => $childPbid,
                        'child_psid'    => $childPsid,
                        'allowed_pmids' => $allowedPmids,
                        'selected_pmids'=> [],
                        'offending'     => [],
                    ];
                    continue;
                }

                // if selected but not allowed => violation
                if (!empty($offendingChildRows)) {
                    $violations[] = [
                        'parent_row'    => $parent['row'],
                        'child_rows'    => array_values(array_unique(array_map(fn($x) => $x['row'], $offendingChildRows))),
                        'type'          => 'invalid',
                        'parent_pid'    => $parent['pid'],
                        'parent_pmid'   => $parent['pmid'],
                        'child_pid'     => $childPid,
                        'child_pbid'    => $childPbid,
                        'child_psid'    => $childPsid,
                        'allowed_pmids' => $allowedPmids,
                        'selected_pmids'=> array_keys($selectedChildPmids),
                        'offending'     => $offendingChildRows,
                    ];
                }
            }
        }

        if (empty($violations)) return [];

        // Hydrate names
        $productIds = array_keys($productIds);
        $modelIds   = array_keys($modelIds);
        $brandIds   = array_keys($brandIds);
        $sizeIds    = array_keys($sizeIds);

        $products = [];
        if ($productIds) {
            $rows = $this->db->table('tbl_product')
                ->select('id, name as product')
                ->whereIn('id', $productIds)
                ->get()->getResultArray();
            foreach ($rows as $r) $products[(int)$r['id']] = (string)$r['product'];
        }

        $models = [];
        if ($modelIds) {
            $rows = $this->db->table('tbl_product_model')
                ->select('id, model')
                ->whereIn('id', $modelIds)
                ->get()->getResultArray();
            foreach ($rows as $r) $models[(int)$r['id']] = (string)$r['model'];
        }

        $brands = [];
        if ($brandIds) {
            $rows = $this->db->table('tbl_product_brand')
                ->select('id, brand')
                ->whereIn('id', $brandIds)
                ->get()->getResultArray();
            foreach ($rows as $r) $brands[(int)$r['id']] = (string)$r['brand'];
        }

        $sizes = [];
        if ($sizeIds) {
            $rows = $this->db->table('tbl_product_size')
                ->select('id, size')
                ->whereIn('id', $sizeIds)
                ->get()->getResultArray();
            foreach ($rows as $r) $sizes[(int)$r['id']] = (string)$r['size'];
        }

        // Build final user messages
        $final = [];
        foreach ($violations as $v) {
            $parentName = trim(($products[(int)$v['parent_pid']] ?? 'Product') . ' - ' . ($models[(int)$v['parent_pmid']] ?? 'Model'));

            $childName = ($products[(int)$v['child_pid']] ?? 'Child product');
            if ((int)$v['child_pbid'] > 0) $childName .= ' / ' . ($brands[(int)$v['child_pbid']] ?? 'Brand');
            if ((int)$v['child_psid'] > 0) $childName .= ' / ' . ($sizes[(int)$v['child_psid']] ?? 'Size');

            $allowedModelNames = [];
            foreach ((array)$v['allowed_pmids'] as $pmid) {
                $allowedModelNames[] = $models[(int)$pmid] ?? ('Model#' . (int)$pmid);
            }
            $allowedTxt = $allowedModelNames ? implode(', ', $allowedModelNames) : 'N/A';

            if ($v['type'] === 'missing') {
                $msg = $parentName . ' requires ' . $childName . ' (' . $allowedTxt . ').';
            } else {
                $msg = $parentName . ' allows only ' . $childName . ' models: ' . $allowedTxt . '.';
            }

            $final[] = [
                'parent_row' => $v['parent_row'],
                'child_rows' => $v['child_rows'],
                'message'    => $msg,
            ];
        }

        return $final;
    }


    /**
     * Returns TRUE if any of the given keys changed in a meaningful way (ignores formatting-only changes
     * like 12.6 vs 12.60, trims whitespace, normalizes numeric strings).
     *
     * This prevents creating noisy "U" (update) history rows when the values are effectively the same.
     *
     * @param array $before DB row before update
     * @param array $after  Merged row after update
     * @param array $keys   Keys to compare (usually array_keys($data))
     */
    private function hasMaterialChangeOnKeys(array $before, array $after, array $keys): bool
    {
        $numericKeys = ['product_no', 'system_size'];

        foreach ($keys as $k) {
            $b = $before[$k] ?? null;
            $a = $after[$k] ?? null;

            // Normalize empties
            if ($b === '') $b = null;
            if ($a === '') $a = null;

            // Trim strings
            if (is_string($b)) $b = trim($b);
            if (is_string($a)) $a = trim($a);

            // Normalize numeric values
            if (in_array($k, $numericKeys, true)) {
                if ($b !== null && is_numeric($b)) $b = round((float)$b, 6);
                if ($a !== null && is_numeric($a)) $a = round((float)$a, 6);
            } else {
                // IDs commonly come as strings; compare as ints when numeric
                if ($b !== null && is_numeric($b)) $b = (int)$b;
                if ($a !== null && is_numeric($a)) $a = (int)$a;
            }

            if ($b !== $a) {
                return true;
            }
        }

        return false;
    }

}

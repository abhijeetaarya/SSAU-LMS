<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class DocCategoryProduct
{
    protected BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }
	
	/**
     * Save category-product mappings for a category.
     *
     * $rows example:
     * [
     *   ['pid' => 3, 'is_required' => 1],
     *   ['pid' => 7, 'is_required' => 0],
     * ]
     */
    public function saveMappings(int $catId, array $rows): void
    {
        $catId = (int) $catId;

        // normalize
        $normalized = [];
        foreach ($rows as $r) {
            $pid = (int)($r['pid'] ?? 0);
            if ($pid <= 0) continue;

            $normalized[$pid] = [
                'cat_id'      => $catId,
                'pid'         => $pid,
                'is_required' => ((int)($r['is_required'] ?? 0) === 1) ? 1 : 0,
                'status'      => 1,
            ];
        }

        $this->db->transStart();

        // mark existing inactive (keeps history if you ever want it)
        $this->db->table('tbl_doc_cat_product_map')
            ->where('cat_id', $catId)
            ->update(['status' => 0]);

        // upsert per pid
        foreach ($normalized as $pid => $data) {
            $existing = $this->db->table('tbl_doc_cat_product_map')
                ->select('id')
                ->where(['cat_id' => $catId, 'pid' => $pid])
                ->get()->getRowArray();

            if ($existing) {
                $this->db->table('tbl_doc_cat_product_map')
                    ->where('id', (int) $existing['id'])
                    ->update($data);
            } else {
                $this->db->table('tbl_doc_cat_product_map')->insert($data);
            }
        }

        $this->db->transComplete();
    }

    /**
     * For edit screen prefill: returns pid => is_required
     */
    public function mappingsForCategory(int $catId): array
    {
        $rows = $this->db->table('tbl_doc_cat_product_map')
            ->select('pid, is_required')
            ->where(['cat_id' => (int)$catId, 'status' => 1])
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['pid']] = (int)$r['is_required'];
        }
        return $map;
    }

    /**
     * Required category IDs for a pid (product)
     */
    public function requiredCatIdsForPid(int $pid): array
    {
        $rows = $this->db->table('tbl_doc_cat_product_map m')
            ->select('m.cat_id')
            ->join('tbl_doc_cat c', 'c.id = m.cat_id AND c.status = 1', 'inner')
            ->where([
                'm.pid'         => (int)$pid,
                'm.is_required' => 1,
                'm.status'      => 1,
            ])
            ->get()->getResultArray();

        return array_map(static fn($r) => (int)$r['cat_id'], $rows);
    }
	
	
	/**
	 * Required categories for a lead.
	 * - If $sid > 0: filter by lead_id + sid
	 * - If $sid == 0: only lead_id (all systems/products for lead)
	 */
	public function requiredCategories(int $leadId, int $sid = 0): array
	{
		$b = $this->db->table('tbl_lead_product_detail lpd')
			->distinct()
			->select('c.id AS cat_id, c.name')
			->join('tbl_doc_cat_product_map m', 'm.pid = lpd.pid AND m.status = 1 AND m.is_required = 1', 'inner')
			->join('tbl_doc_cat c', 'c.id = m.cat_id AND c.status = 1', 'inner')
			->where('lpd.lead_id', (int)$leadId);

		if ((int)$sid > 0) {
			$b->where('lpd.sid', (int)$sid);
		}

		return $b->orderBy('c.name', 'ASC')
			->get()->getResultArray();
	}
	
    /**
     * Uploaded category IDs for a lead (tbl_leads_files.doc_type = tbl_doc_cat.id)
     */
    public function uploadedCategoryIds(int $leadId): array
	{
		$rows = $this->db->table('tbl_leads_files')
			->select('DISTINCT doc_type AS cat_id', false)
			->where('lead_id', (int)$leadId)
			->where('status', 1)
			->where('doc_type IS NOT NULL', null, false)
			->get()->getResultArray();

		$ids = [];
		foreach ($rows as $r) {
			if (!isset($r['cat_id'])) continue;
			$ids[] = (int)$r['cat_id'];
		}
		return array_values(array_unique($ids));
	}

    /**
     * Missing required categories for lead+sid:
     * required - uploaded
     */
    public function missingRequiredCategories(int $leadId, int $sid = 0): array
	{
		$required = $this->requiredCategories($leadId, $sid);
		if (!$required) return [];

		$uploadedIds = $this->uploadedCategoryIds($leadId);
		if (!$uploadedIds) return $required;

		$out = [];
		foreach ($required as $r) {
			$cid = (int)($r['cat_id'] ?? 0);
			if (!$cid) continue;

			if (!in_array($cid, $uploadedIds, true)) {
				$out[] = $r;
			}
		}
		return $out;
	}

    /**
     * For UI: merged required list with uploaded flag (1/0)
     */
    public function requirementStatus(int $leadId, int $sid = 0): array
	{
		$required = $this->requiredCategories($leadId, $sid);
		if (!$required) return [];

		$countMap = $this->uploadedCounts($leadId);

		$rows = [];
		foreach ($required as $r) {
			$cid = (int)($r['cat_id'] ?? 0);
			if (!$cid) continue;

			$cnt = (int)($countMap[$cid] ?? 0);

			$rows[] = [
				'cat_id'   => $cid,
				'name'     => (string)($r['name'] ?? ''),
				'required' => 1,
				'uploaded' => ($cnt > 0) ? 1 : 0,
				'count'    => $cnt,
			];
		}
		return $rows;
	}

    /**
     * Optional helper: return latest uploaded file rows for required categories.
     * Useful if you want to show filename/date in UI.
     */
    public function latestFilesForRequiredCategories(int $leadId, int $sid = 0): array
	{
		$required = $this->requiredCategories($leadId, $sid);
		if (!$required) return [];

		$catIds = array_map(static fn($r) => (int)($r['cat_id'] ?? 0), $required);
		$catIds = array_values(array_unique(array_filter($catIds)));

		// IMPORTANT: prevent IN () invalid SQL
		if (empty($catIds)) return [];

		$rows = $this->db->query(
			"SELECT f.*
			 FROM tbl_leads_files f
			 JOIN (
			   SELECT doc_type, MAX(uploaded_on) AS max_uploaded
			   FROM tbl_leads_files
			   WHERE lead_id = ?
				 AND status = 1
				 AND doc_type IN (" . implode(',', array_fill(0, count($catIds), '?')) . ")
			   GROUP BY doc_type
			 ) x ON x.doc_type = f.doc_type AND x.max_uploaded = f.uploaded_on
			 WHERE f.lead_id = ?
			   AND f.status = 1",
			array_merge([(int)$leadId], $catIds, [(int)$leadId])
		)->getResultArray();

		$map = [];
		foreach ($rows as $r) {
			$cid = (int)($r['doc_type'] ?? 0);
			if ($cid) $map[$cid] = $r;
		}
		return $map;
	}
	
	
	/**
	 * Uploaded file counts per doc category for a lead.
	 * tbl_leads_files.doc_type == tbl_doc_cat.id
	 *
	 * Returns: [cat_id => count]
	 */
	public function uploadedCounts(int $leadId): array
	{
		$rows = $this->db->table('tbl_leads_files')
			->select('doc_type, COUNT(*) AS cnt', false)
			->where('lead_id', (int)$leadId)
			->where('status', 1)
			->where('doc_type IS NOT NULL', null, false)
			->groupBy('doc_type')
			->get()->getResultArray();

		$map = [];
		foreach ($rows as $r) {
			$map[(int)$r['doc_type']] = (int)$r['cnt'];
		}
		return $map;
	}
	
	/**
	 * Build required docs checklist with upload counts + 3-column grouping.
	 *
	 * @param int   $leadId
	 * @param int   $sid          If 0 => lead-only. If >0 => lead+sid.
	 * @param array $allowedView  list of category IDs user can view (ACL)
	 * @param int   $columns      default 3 (for UI)
	 *
	 * Returns:
	 * [
	 *   'requiredDocs' => [ ['cat_id'=>1,'name'=>'X','count'=>2,'uploaded'=>true], ... ],
	 *   'groups'       => [ [..], [..], [..] ],
	 * ]
	 */
	public function requiredChecklist(int $leadId, int $sid = 0, array $allowedView = [], int $columns = 3): array
	{
		$requiredDocs = [];

		$reqRows = $this->requiredCategories($leadId, $sid);
		
		if (!$reqRows) {
			return ['requiredDocs' => [], 'groups' => []];
		}

		$countMap = $this->uploadedCounts($leadId);

		foreach ($reqRows as $r) {
			$catId = (int)($r['cat_id'] ?? 0);
			if (!$catId) continue;

			// Apply ACL view filter (if passed)
			if (!empty($allowedView) && !in_array($catId, $allowedView, true)) {
				continue;
			}

			$cnt = $countMap[$catId] ?? 0;

			$requiredDocs[] = [
				'cat_id'   => $catId,
				'name'     => (string)($r['name'] ?? ''),
				'count'    => (int)$cnt,
				'uploaded' => ((int)$cnt > 0),
			];
		}

		// Safe grouping into columns
		$groups = [];
		$columns = (int)$columns;
		if ($columns < 1) $columns = 1;

		if (!empty($requiredDocs)) {
			$chunkSize = (int) ceil(count($requiredDocs) / $columns);
			if ($chunkSize < 1) $chunkSize = 1;
			$groups = array_chunk($requiredDocs, $chunkSize);
		}

		return ['requiredDocs' => $requiredDocs, 'groups' => $groups];
	}
	
	
}

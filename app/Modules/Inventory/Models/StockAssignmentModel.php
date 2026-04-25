<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockAssignmentModel extends Model
{
    protected $table         = 'tbl_stock_assignments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_item_id', 'lead_id', 'product_id', 'brand_id', 'size_id', 'model_id',
        'warehouse_id', 'assigned', 'assigned_date', 'assigned_by', 'slip_generated',
        'released_on', 'packed_by', 'received_by', 'released_datetime',
    ];
    protected $useTimestamps = false;

    /**
     * product_detail VIEW columns: pid, pbid, psid, pmid, brand, size, model
     * lead_product_detail VIEW columns: lead_id, pid, pbid, psid, pmid, product_no
     * tbl_stock_assignments columns: product_id, brand_id, size_id, model_id
     * leads columns: phone_no (not contact_no)
     */

    /**
     * DataTables data for allocated stock list.
     * Mismatch detection is done in SQL (no N+1 per-row queries).
     */
    public function getAssignedDataForDataTable(array $params): array
    {
        $db = $this->db;

        // Pre-compute mismatch lead IDs in a single query
        $mismatchIds = $this->getMismatchLeadIds();

        $sql = "
            SELECT
                sa.lead_id,
                l.ref_no,
                CONCAT(l.first_name, ' ', l.last_name) AS customer_name,
                l.phone_no,
                l.address,
                GROUP_CONCAT(DISTINCT CONCAT(p.name, ' - ', pd.brand, ' ', pd.size, ' ', pd.model, ' (', sa2.total_assigned, ')') SEPARATOR '<br>') AS products_assigned,
                GROUP_CONCAT(DISTINCT CONCAT(p.name, ' - ', lpd.brand, ' ', lpd.size, ' ', lpd.model, ' (', lpd.product_no, ')') SEPARATOR '<br>') AS products_sold,
                MAX(sa.assigned_date) AS last_assigned_date,
                MAX(ua.username) AS assigned_by_name,
                MAX(sa.released_on) AS packed_on,
                MAX(sa.packed_by) AS packed_by,
                MAX(sa.received_by) AS received_by,
                sl.status AS lead_status
            FROM tbl_stock_assignments sa
            INNER JOIN leads l ON l.id = sa.lead_id
            LEFT JOIN tbl_sale_lead sl ON sl.lead_id = sa.lead_id
            LEFT JOIN tbl_product p ON p.id = sa.product_id
            LEFT JOIN product_detail pd ON pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id
            LEFT JOIN users ua ON ua.id = sa.assigned_by
            LEFT JOIN lead_product_detail lpd ON lpd.lead_id = sa.lead_id AND lpd.pid = sa.product_id AND lpd.pbid = sa.brand_id AND lpd.psid = sa.size_id AND lpd.pmid = sa.model_id
            LEFT JOIN (
                SELECT lead_id, product_id, brand_id, size_id, model_id,
                       SUM(assigned) AS total_assigned
                FROM tbl_stock_assignments
                GROUP BY lead_id, product_id, brand_id, size_id, model_id
            ) sa2 ON sa2.lead_id = sa.lead_id AND sa2.product_id = sa.product_id AND sa2.brand_id = sa.brand_id AND sa2.size_id = sa.size_id AND sa2.model_id = sa.model_id
            GROUP BY sa.lead_id, l.ref_no, l.first_name, l.last_name, l.phone_no, l.address, sl.status
        ";

        $rows = $db->query($sql)->getResultArray();

        // Mark mismatches using pre-computed set (O(1) lookup per row)
        foreach ($rows as &$row) {
            $row['has_mismatch'] = in_array((int) $row['lead_id'], $mismatchIds, true);
        }

        $totalRecords = count($rows);

        // Search filter
        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $search = strtolower($search);
            $rows = array_filter($rows, function ($r) use ($search) {
                return str_contains(strtolower($r['customer_name'] ?? ''), $search)
                    || str_contains(strtolower($r['ref_no'] ?? ''), $search)
                    || str_contains(strtolower($r['phone_no'] ?? ''), $search);
            });
        }

        $filteredCount = count($rows);

        // Sort
        $orderCol = (int) ($params['order'][0]['column'] ?? 4);
        $orderDir = ($params['order'][0]['dir'] ?? 'desc');
        usort($rows, function ($a, $b) use ($orderCol, $orderDir) {
            $cols = ['lead_id', 'lead_id', 'ref_no', 'customer_name', 'products_sold', 'last_assigned_date'];
            $key = $cols[$orderCol] ?? 'last_assigned_date';
            $cmp = ($a[$key] ?? '') <=> ($b[$key] ?? '');
            return $orderDir === 'asc' ? $cmp : -$cmp;
        });

        // Pagination
        $start  = (int) ($params['start'] ?? 0);
        $length = (int) ($params['length'] ?? 25);
        $rows   = array_slice($rows, $start, $length > 0 ? $length : null);

        return [
            'draw'            => (int) ($params['draw'] ?? 1),
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredCount,
            'data'            => array_values($rows),
        ];
    }

    /**
     * Get assigned data for a specific lead, grouped by slip_generated.
     */
    public function getAssignedDataGrouped(int $leadId): array
    {
        $rows = $this->db->table('tbl_stock_assignments sa')
            ->select('
                sa.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                soi.quantity AS soi_quantity,
                soi.remaining AS soi_remaining,
                so.invoice_no,
                COALESCE((SELECT SUM(sr.quantity) FROM tbl_stock_returns sr WHERE sr.assignment_id = sa.id), 0) AS returned_qty
            ')
            ->join('tbl_stock_order_items soi', 'soi.id = sa.order_item_id')
            ->join('tbl_stock_orders so', 'so.id = soi.order_id')
            ->join('tbl_product p', 'p.id = sa.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id', 'left')
            ->where('sa.lead_id', $leadId)
            ->orderBy('sa.id', 'ASC')
            ->get()->getResultArray();

        $grouped = ['new' => [], 'generated' => []];
        foreach ($rows as $row) {
            $key = ((int) $row['slip_generated'] === 1) ? 'generated' : 'new';
            $grouped[$key][] = $row;
        }

        return $grouped;
    }

    /**
     * Get assigned data for a lead (for editing).
     */
    public function getAssignedDataForLead(int $leadId): array
    {
        return $this->db->table('tbl_stock_assignments sa')
            ->select('
                sa.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                soi.remaining AS soi_remaining,
                COALESCE((SELECT SUM(sr.quantity) FROM tbl_stock_returns sr WHERE sr.assignment_id = sa.id), 0) AS returned_qty
            ')
            ->join('tbl_stock_order_items soi', 'soi.id = sa.order_item_id')
            ->join('tbl_product p', 'p.id = sa.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id', 'left')
            ->where('sa.lead_id', $leadId)
            ->orderBy('sa.slip_generated', 'DESC')
            ->orderBy('sa.id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get all lead IDs with stock mismatch (single query -- no N+1).
     * A mismatch exists when net_assigned != sold_qty for any product variant
     * on installed leads (status = 5) for product types 1, 2, 3.
     */
    public function getMismatchLeadIds(): array
    {
        $sql = "
            SELECT DISTINCT sub.lead_id
            FROM (
                SELECT
                    sa.lead_id,
                    sa.product_id, sa.brand_id, sa.size_id, sa.model_id,
                    SUM(sa.assigned) - COALESCE((
                        SELECT SUM(sr.quantity) FROM tbl_stock_returns sr
                        INNER JOIN tbl_stock_assignments sa3 ON sa3.id = sr.assignment_id
                        WHERE sa3.lead_id = sa.lead_id
                          AND sa3.product_id = sa.product_id AND sa3.brand_id = sa.brand_id
                          AND sa3.size_id = sa.size_id AND sa3.model_id = sa.model_id
                    ), 0) AS net_assigned,
                    COALESCE((
                        SELECT SUM(lpd.product_no) FROM lead_product_detail lpd
                        WHERE lpd.lead_id = sa.lead_id
                          AND lpd.pid = sa.product_id AND lpd.pbid = sa.brand_id
                          AND lpd.psid = sa.size_id AND lpd.pmid = sa.model_id
                    ), 0) AS sold_qty
                FROM tbl_stock_assignments sa
                INNER JOIN tbl_sale_lead sl ON sl.lead_id = sa.lead_id AND sl.status = 5
                WHERE sa.product_id IN (1, 2, 3)
                GROUP BY sa.lead_id, sa.product_id, sa.brand_id, sa.size_id, sa.model_id
            ) sub
            WHERE sub.net_assigned != sub.sold_qty
        ";

        $rows = $this->db->query($sql)->getResultArray();
        return array_map(fn($r) => (int) $r['lead_id'], $rows);
    }

    /**
     * Get mismatch data for DataTables with full assignment details.
     */
    public function getMismatchDataForDataTable(array $params): array
    {
        $mismatchIds = $this->getMismatchLeadIds();

        if (empty($mismatchIds)) {
            return [
                'draw'            => (int) ($params['draw'] ?? 1),
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
            ];
        }

        $db = $this->db;

        $sql = "
            SELECT
                sa.lead_id,
                l.ref_no,
                CONCAT(l.first_name, ' ', l.last_name) AS customer_name,
                l.phone_no,
                GROUP_CONCAT(DISTINCT CONCAT(p.name, ' - ', pd.brand, ' ', pd.size, ' ', pd.model, ' (', sa2.total_assigned, ')') SEPARATOR '<br>') AS products_assigned,
                GROUP_CONCAT(DISTINCT CONCAT(p.name, ' - ', lpd.brand, ' ', lpd.size, ' ', lpd.model, ' (', lpd.product_no, ')') SEPARATOR '<br>') AS products_sold,
                MAX(sa.assigned_date) AS last_assigned_date,
                MAX(ua.username) AS assigned_by_name,
                MAX(sa.released_on) AS packed_on,
                MAX(sa.packed_by) AS packed_by,
                MAX(sa.received_by) AS received_by
            FROM tbl_stock_assignments sa
            INNER JOIN leads l ON l.id = sa.lead_id
            LEFT JOIN tbl_product p ON p.id = sa.product_id
            LEFT JOIN product_detail pd ON pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id
            LEFT JOIN users ua ON ua.id = sa.assigned_by
            LEFT JOIN lead_product_detail lpd ON lpd.lead_id = sa.lead_id AND lpd.pid = sa.product_id AND lpd.pbid = sa.brand_id AND lpd.psid = sa.size_id AND lpd.pmid = sa.model_id
            LEFT JOIN (
                SELECT lead_id, product_id, brand_id, size_id, model_id,
                       SUM(assigned) AS total_assigned
                FROM tbl_stock_assignments
                GROUP BY lead_id, product_id, brand_id, size_id, model_id
            ) sa2 ON sa2.lead_id = sa.lead_id AND sa2.product_id = sa.product_id AND sa2.brand_id = sa.brand_id AND sa2.size_id = sa.size_id AND sa2.model_id = sa.model_id
            WHERE sa.lead_id IN (" . implode(',', $mismatchIds) . ")
            GROUP BY sa.lead_id, l.ref_no, l.first_name, l.last_name, l.phone_no
        ";

        $rows = $db->query($sql)->getResultArray();

        foreach ($rows as &$row) {
            $row['has_mismatch'] = true;
        }

        $totalRecords = count($rows);

        // Search
        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $search = strtolower($search);
            $rows = array_filter($rows, function ($r) use ($search) {
                return str_contains(strtolower($r['customer_name'] ?? ''), $search)
                    || str_contains(strtolower($r['ref_no'] ?? ''), $search)
                    || str_contains(strtolower($r['phone_no'] ?? ''), $search);
            });
        }

        $filteredCount = count($rows);

        // Pagination
        $start  = (int) ($params['start'] ?? 0);
        $length = (int) ($params['length'] ?? 25);
        $rows   = array_slice($rows, $start, $length > 0 ? $length : null);

        return [
            'draw'            => (int) ($params['draw'] ?? 1),
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredCount,
            'data'            => array_values($rows),
        ];
    }

    /**
     * Get products for a customer that still need stock assignment.
     */
    public function getCustomerProductsToAssign(int $leadId): array
    {
        $db = $this->db;

        // lead_product_detail VIEW uses: pid, pbid, psid, pmid, product_no
        $soldProducts = $db->table('lead_product_detail lpd')
            ->select('
                lpd.pid AS product_id, lpd.pbid AS brand_id, lpd.psid AS size_id, lpd.pmid AS model_id,
                lpd.product_no AS sold_qty,
                lpd.product AS product_name,
                lpd.brand, lpd.size, lpd.model
            ')
            ->where('lpd.lead_id', $leadId)
            ->get()->getResultArray();

        $result = [];
        foreach ($soldProducts as $sp) {
            $assigned = (int) ($db->table('tbl_stock_assignments')
                ->selectSum('assigned', 'total')
                ->where('lead_id', $leadId)
                ->where('product_id', $sp['product_id'])
                ->where('brand_id', $sp['brand_id'])
                ->where('size_id', $sp['size_id'])
                ->where('model_id', $sp['model_id'])
                ->get()->getRow()->total ?? 0);

            $returned = (int) ($db->table('tbl_stock_returns sr')
                ->selectSum('sr.quantity', 'total')
                ->join('tbl_stock_assignments sa', 'sa.id = sr.assignment_id')
                ->where('sa.lead_id', $leadId)
                ->where('sa.product_id', $sp['product_id'])
                ->where('sa.brand_id', $sp['brand_id'])
                ->where('sa.size_id', $sp['size_id'])
                ->where('sa.model_id', $sp['model_id'])
                ->get()->getRow()->total ?? 0);

            $netAssigned = $assigned - $returned;
            $balance     = (int) $sp['sold_qty'] - $netAssigned;

            $sp['assigned_qty']  = $netAssigned;
            $sp['balance_qty']   = max(0, $balance);
            $sp['needs_assign']  = $balance > 0;
            $result[] = $sp;
        }

        return $result;
    }
}

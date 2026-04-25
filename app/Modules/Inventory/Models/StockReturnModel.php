<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockReturnModel extends Model
{
    protected $table         = 'tbl_stock_returns';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'assignment_id', 'order_item_id', 'quantity', 'return_reason',
        'condition', 'received_by', 'received_date', 'received_time',
        'remarks', 'approved_by', 'approved_at', 'status',
        'created_by', 'created_at',
    ];
    protected $useTimestamps = false;

    /**
     * Get returns for a specific assignment.
     */
    public function getByAssignment(int $assignmentId): array
    {
        return $this->where('assignment_id', $assignmentId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    /**
     * Get total returned quantity for an assignment.
     */
    public function getTotalReturned(int $assignmentId): int
    {
        return (int) ($this->selectSum('quantity', 'total')
            ->where('assignment_id', $assignmentId)
            ->get()->getRow()->total ?? 0);
    }

    /**
     * Get returnable quantity for an assignment (assigned - already returned).
     */
    public function getReturnableQuantity(int $assignmentId): int
    {
        $assigned = (int) ($this->db->table('tbl_stock_assignments')
            ->select('assigned')
            ->where('id', $assignmentId)
            ->get()->getRow()->assigned ?? 0);

        $returned = $this->getTotalReturned($assignmentId);

        return max(0, $assigned - $returned);
    }

    /**
     * Get all returns for the DataTable list.
     */
    public function getReturnListForDataTable(array $params): array
    {
        $db = $this->db;

        $rows = $db->table('tbl_stock_returns sr')
            ->select('
                sr.id, sr.quantity, sr.return_reason, sr.condition,
                sr.received_by, sr.received_date, sr.received_time,
                sr.remarks, sr.status, sr.created_at,
                sa.lead_id, sa.product_id, sa.brand_id, sa.size_id, sa.model_id,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                l.ref_no,
                CONCAT(l.first_name, " ", l.last_name) AS customer_name,
                u.username AS created_by_name
            ')
            ->join('tbl_stock_assignments sa', 'sa.id = sr.assignment_id')
            ->join('tbl_product p', 'p.id = sa.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id', 'left')
            ->join('leads l', 'l.id = sa.lead_id', 'left')
            ->join('users u', 'u.id = sr.created_by', 'left')
            ->orderBy('sr.created_at', 'DESC')
            ->get()->getResultArray();

        // Add product description
        foreach ($rows as &$row) {
            $row['product_desc'] = trim(($row['product_name'] ?? '') . ' - ' . ($row['brand'] ?? '') . ' ' . ($row['size'] ?? '') . ' ' . ($row['model'] ?? ''));
        }

        $totalRecords = count($rows);

        // Search filter
        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $search = strtolower($search);
            $rows = array_filter($rows, function ($r) use ($search) {
                return str_contains(strtolower($r['customer_name'] ?? ''), $search)
                    || str_contains(strtolower($r['ref_no'] ?? ''), $search)
                    || str_contains(strtolower($r['product_desc'] ?? ''), $search);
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
     * Get all pending returns (not yet approved).
     */
    public function getPendingReturns(): array
    {
        return $this->db->table('tbl_stock_returns sr')
            ->select('
                sr.*,
                sa.lead_id, sa.product_id, sa.brand_id, sa.size_id, sa.model_id,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                l.ref_no,
                CONCAT(l.first_name, " ", l.last_name) AS customer_name,
                u.username AS created_by_name
            ')
            ->join('tbl_stock_assignments sa', 'sa.id = sr.assignment_id')
            ->join('tbl_product p', 'p.id = sa.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id', 'left')
            ->join('leads l', 'l.id = sa.lead_id', 'left')
            ->join('users u', 'u.id = sr.created_by', 'left')
            ->where('sr.status', 'pending')
            ->orderBy('sr.created_at', 'DESC')
            ->get()->getResultArray();
    }
}

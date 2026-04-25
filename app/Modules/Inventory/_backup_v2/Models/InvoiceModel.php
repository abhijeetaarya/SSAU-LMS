<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table         = 'inv_stock_orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'supplier_id', 'invoice_no', 'invoice_date', 'stock_in_date',
        'invoice_amount', 'gst_amount', 'total_amount', 'paid_amount',
        'payment_status', 'is_individual', 'lead_id', 'remarks',
        'added_by', 'added_on', 'updated_by', 'updated_on',
    ];
    protected $useTimestamps = false;

    /**
     * Server-side DataTables query for invoice list.
     */
    public function getInvoiceListForDataTable(array $params): array
    {
        $db = $this->db;

        $builder = $db->table('inv_stock_orders so')
            ->select('
                so.id,
                so.invoice_no,
                so.invoice_date,
                so.stock_in_date,
                so.invoice_amount,
                so.gst_amount,
                so.total_amount,
                so.paid_amount,
                so.payment_status,
                so.is_individual,
                so.remarks,
                so.added_on,
                s.name AS supplier_name,
                u.username AS added_by_name,
                COALESCE(SUM(sop.quantity), 0) AS total_products,
                COALESCE((SELECT SUM(sa.assigned) FROM inv_stock_assigned sa
                          INNER JOIN inv_stock_order_products sp ON sp.id = sa.order_product_id
                          WHERE sp.order_id = so.id), 0) AS total_assigned
            ')
            ->join('tbl_suppliers s', 's.id = so.supplier_id', 'left')
            ->join('users u', 'u.id = so.added_by', 'left')
            ->join('inv_stock_order_products sop', 'sop.order_id = so.id', 'left')
            ->groupBy('so.id');

        // Apply filters
        $this->applyFilters($builder, $params);

        // Total count (with filters, without search)
        $totalBuilder = $db->table('inv_stock_orders so2');
        $this->applyFilters($totalBuilder, $params);
        $totalRecords = $totalBuilder->countAllResults();

        // Search
        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $builder->groupStart()
                ->like('so.invoice_no', $search)
                ->orLike('s.name', $search)
                ->orLike('u.username', $search)
                ->groupEnd();
        }

        // Filtered count
        $filteredBuilder = clone $builder;

        // Ordering
        $columns = [
            'so.id', 'so.id', 's.name', 'so.invoice_no', 'so.invoice_date',
            'so.stock_in_date', 'so.total_amount', 'so.paid_amount',
            'so.payment_status', 'so.added_on',
        ];

        $orderCol = (int) ($params['order'][0]['column'] ?? 0);
        $orderDir = ($params['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        if (isset($columns[$orderCol])) {
            $builder->orderBy($columns[$orderCol], $orderDir);
        }

        // Pagination
        $start  = (int) ($params['start'] ?? 0);
        $length = (int) ($params['length'] ?? 25);
        if ($length > 0) {
            $builder->limit($length, $start);
        }

        $rows = $builder->get()->getResultArray();

        return [
            'draw'            => (int) ($params['draw'] ?? 1),
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $this->countFiltered($db, $params),
            'data'            => $rows,
        ];
    }

    /**
     * Invoice summary totals.
     */
    public function getInvoiceSummary(array $filters = []): array
    {
        $builder = $this->db->table('inv_stock_orders so')
            ->select('
                COUNT(so.id) AS total_invoices,
                COALESCE(SUM(so.total_amount), 0) AS total_amount,
                COALESCE(SUM(so.paid_amount), 0) AS total_paid,
                COALESCE(SUM(so.total_amount - so.paid_amount), 0) AS total_balance
            ');

        $this->applyFilters($builder, $filters);

        return $builder->get()->getRowArray() ?? [
            'total_invoices' => 0,
            'total_amount'   => 0,
            'total_paid'     => 0,
            'total_balance'  => 0,
        ];
    }

    /**
     * Get invoice with all product rows.
     */
    public function getInvoiceWithProducts(int $id): ?array
    {
        $invoice = $this->find($id);
        if (! $invoice) {
            return null;
        }

        $invoice['products'] = $this->db->table('inv_stock_order_products sop')
            ->select('sop.*, p.name AS product_name, pd.brand, pd.size, pd.model')
            ->join('tbl_product p', 'p.id = sop.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sop.product_id AND pd.pbid = sop.brand_id AND pd.psid = sop.size_id AND pd.pmid = sop.model_id', 'left')
            ->where('sop.order_id', $id)
            ->get()->getResultArray();

        $invoice['files'] = $this->db->table('inv_stock_order_files')
            ->where('order_id', $id)
            ->get()->getResultArray();

        $invoice['payments'] = $this->db->table('inv_stock_payments p')
            ->select('p.*, u.username AS added_by_name')
            ->join('users u', 'u.id = p.added_by', 'left')
            ->where('p.order_id', $id)
            ->orderBy('p.payment_date', 'DESC')
            ->get()->getResultArray();

        $invoice['supplier'] = $this->db->table('tbl_suppliers')
            ->where('id', $invoice['supplier_id'])
            ->get()->getRowArray();

        return $invoice;
    }

    /**
     * Get STC (Small-scale Technology Certificate) balance for a supplier.
     */
    public function getSupplierBalance(int $supplierId): array
    {
        $db = $this->db;

        // Total STC value from installer data
        $totalStc = (float) ($db->table('tbl_installer_data id')
            ->selectSum('id.stc_total_amount', 'total')
            ->join('tbl_installer_field if', 'if.id = id.installer_id')
            ->where('if.supp_id', $supplierId)
            ->get()->getRow()->total ?? 0);

        // STC offset payments
        $stcPaid = (float) ($db->table('tbl_lead_payment_detail lpd')
            ->selectSum('pd.paid_amount', 'total')
            ->join('tbl_payment_detail pd', 'pd.id = lpd.payment_id')
            ->join('tbl_installer_data id', 'id.lead_id = lpd.lead_id')
            ->join('tbl_installer_field if', 'if.id = id.installer_id')
            ->where('if.supp_id', $supplierId)
            ->where('pd.paid_method', 'STC Offset')
            ->get()->getRow()->total ?? 0);

        // STC adjustments
        $stcAdjusted = (float) ($db->table('tbl_stc_adjusted sa')
            ->selectSum('sa.amount', 'total')
            ->join('tbl_installer_data id', 'id.lead_id = sa.lead_id')
            ->join('tbl_installer_field if', 'if.id = id.installer_id')
            ->where('if.supp_id', $supplierId)
            ->get()->getRow()->total ?? 0);

        // Stock payments via STC offset
        $stockStcOffset = (float) ($db->table('inv_stock_payments sp')
            ->selectSum('sp.paid_amount', 'total')
            ->join('inv_stock_orders so', 'so.id = sp.order_id')
            ->where('so.supplier_id', $supplierId)
            ->where('sp.payment_method', 'STC Offset')
            ->get()->getRow()->total ?? 0);

        $balance = $totalStc - ($stcPaid + $stcAdjusted + $stockStcOffset);

        return [
            'total_stc'        => $totalStc,
            'stc_paid'         => $stcPaid,
            'stc_adjusted'     => $stcAdjusted,
            'stock_stc_offset' => $stockStcOffset,
            'balance'          => $balance,
        ];
    }

    /**
     * Check if invoice has assigned stock (prevents deletion).
     */
    public function hasAssignedStock(int $orderId): bool
    {
        $count = $this->db->table('inv_stock_assigned sa')
            ->join('inv_stock_order_products sop', 'sop.id = sa.order_product_id')
            ->where('sop.order_id', $orderId)
            ->countAllResults();

        return $count > 0;
    }

    /**
     * Check for duplicate invoice number for a supplier.
     */
    public function isDuplicate(int $supplierId, string $invoiceNo, ?int $excludeId = null): bool
    {
        $builder = $this->where('supplier_id', $supplierId)
            ->where('invoice_no', $invoiceNo);

        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    // ── Private Helpers ──────────────────────────────────

    private function applyFilters($builder, array $params): void
    {
        if (! empty($params['supplier_id'])) {
            $builder->where('so.supplier_id', (int) $params['supplier_id']);
        }
        if (! empty($params['payment_status'])) {
            if (is_array($params['payment_status'])) {
                $builder->whereIn('so.payment_status', $params['payment_status']);
            } else {
                $builder->where('so.payment_status', $params['payment_status']);
            }
        }
        if (! empty($params['is_individual'])) {
            $builder->where('so.is_individual', (int) $params['is_individual']);
        }
        if (! empty($params['product_id'])) {
            $builder->where('sop.product_id', (int) $params['product_id']);
        }
        if (! empty($params['brand_id'])) {
            $builder->where('sop.brand_id', (int) $params['brand_id']);
        }
        if (! empty($params['size_id'])) {
            $builder->where('sop.size_id', (int) $params['size_id']);
        }
        if (! empty($params['model_id'])) {
            $builder->where('sop.model_id', (int) $params['model_id']);
        }
        if (! empty($params['date_from'])) {
            $builder->where('so.invoice_date >=', $params['date_from']);
        }
        if (! empty($params['date_to'])) {
            $builder->where('so.invoice_date <=', $params['date_to']);
        }
    }

    private function countFiltered($db, array $params): int
    {
        $builder = $db->table('inv_stock_orders so')
            ->select('COUNT(DISTINCT so.id) AS cnt')
            ->join('tbl_suppliers s', 's.id = so.supplier_id', 'left')
            ->join('users u', 'u.id = so.added_by', 'left')
            ->join('inv_stock_order_products sop', 'sop.order_id = so.id', 'left');

        $this->applyFilters($builder, $params);

        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $builder->groupStart()
                ->like('so.invoice_no', $search)
                ->orLike('s.name', $search)
                ->orLike('u.username', $search)
                ->groupEnd();
        }

        return (int) ($builder->get()->getRow()->cnt ?? 0);
    }
}

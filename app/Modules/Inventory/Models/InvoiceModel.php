<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

/**
 * Stock Orders (supplier invoices) model.
 * Table: tbl_stock_orders
 */
class InvoiceModel extends Model
{
    protected $table         = 'tbl_stock_orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'supplier_id', 'warehouse_id', 'invoice_no', 'invoice_date', 'stock_in_date',
        'invoice_amount', 'gst_amount', 'total_amount', 'paid_amount',
        'payment_status', 'order_status', 'is_individual', 'lead_id', 'remarks',
        'approved_by', 'approved_at',
        'added_by', 'added_on', 'updated_by', 'updated_on',
    ];
    protected $useTimestamps = false;

    /**
     * Server-side DataTables query for invoice list.
     */
    public function getInvoiceListForDataTable(array $params): array
    {
        $db = $this->db;

        $builder = $db->table('tbl_stock_orders so')
            ->select('
                so.id, so.invoice_no, so.invoice_date, so.stock_in_date,
                so.invoice_amount, so.gst_amount, so.total_amount, so.paid_amount,
                so.payment_status, so.order_status, so.is_individual, so.remarks, so.added_on,
                s.name AS supplier_name,
                u.username AS added_by_name,
                w.name AS warehouse_name,
                COALESCE(SUM(soi.quantity), 0) AS total_products,
                COALESCE((SELECT SUM(sa.assigned) FROM tbl_stock_assignments sa
                          INNER JOIN tbl_stock_order_items si ON si.id = sa.order_item_id
                          WHERE si.order_id = so.id), 0) AS total_assigned
            ')
            ->join('tbl_suppliers s', 's.id = so.supplier_id', 'left')
            ->join('users u', 'u.id = so.added_by', 'left')
            ->join('tbl_warehouses w', 'w.id = so.warehouse_id', 'left')
            ->join('tbl_stock_order_items soi', 'soi.order_id = so.id', 'left')
            ->groupBy('so.id');

        $this->applyFilters($builder, $params);

        // Total count
        $totalBuilder = $db->table('tbl_stock_orders so2');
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

    public function getInvoiceSummary(array $filters = []): array
    {
        $builder = $this->db->table('tbl_stock_orders so')
            ->select('
                COUNT(so.id) AS total_invoices,
                COALESCE(SUM(so.total_amount), 0) AS total_amount,
                COALESCE(SUM(so.paid_amount), 0) AS total_paid,
                COALESCE(SUM(so.total_amount - so.paid_amount), 0) AS total_balance
            ');

        $this->applyFilters($builder, $filters);

        return $builder->get()->getRowArray() ?? [
            'total_invoices' => 0, 'total_amount' => 0, 'total_paid' => 0, 'total_balance' => 0,
        ];
    }

    public function getInvoiceWithProducts(int $id): ?array
    {
        $invoice = $this->find($id);
        if (! $invoice) return null;

        $invoice['products'] = $this->db->table('tbl_stock_order_items soi')
            ->select('soi.*, p.name AS product_name, pd.brand, pd.size, pd.model')
            ->join('tbl_product p', 'p.id = soi.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = soi.product_id AND pd.pbid = soi.brand_id AND pd.psid = soi.size_id AND pd.pmid = soi.model_id', 'left')
            ->where('soi.order_id', $id)
            ->get()->getResultArray();

        $invoice['files'] = $this->db->table('tbl_stock_order_files')
            ->where('order_id', $id)->get()->getResultArray();

        $invoice['payments'] = $this->db->table('tbl_stock_payments p')
            ->select('p.*, u.username AS added_by_name')
            ->join('users u', 'u.id = p.added_by', 'left')
            ->where('p.order_id', $id)
            ->orderBy('p.payment_date', 'DESC')
            ->get()->getResultArray();

        $invoice['supplier'] = $this->db->table('tbl_suppliers')
            ->where('id', $invoice['supplier_id'])->get()->getRowArray();

        return $invoice;
    }

    public function getSupplierBalance(int $supplierId): array
    {
        $db = $this->db;

        $totalStc = (float) ($db->table('tbl_installer_data id')
            ->selectSum('id.stc_total_amount', 'total')
            ->join('tbl_installer_field if', 'if.id = id.installer_id')
            ->where('if.supp_id', $supplierId)
            ->get()->getRow()->total ?? 0);

        $stcPaid = (float) ($db->table('tbl_lead_payment_detail lpd')
            ->selectSum('pd.paid_amount', 'total')
            ->join('tbl_payment_detail pd', 'pd.id = lpd.payment_id')
            ->join('tbl_installer_data id', 'id.lead_id = lpd.lead_id')
            ->join('tbl_installer_field if', 'if.id = id.installer_id')
            ->where('if.supp_id', $supplierId)
            ->where('pd.paid_method', 'STC Offset')
            ->get()->getRow()->total ?? 0);

        $stcAdjusted = (float) ($db->table('tbl_stc_adjusted sa')
            ->selectSum('sa.amount', 'total')
            ->join('tbl_installer_data id', 'id.lead_id = sa.lead_id')
            ->join('tbl_installer_field if', 'if.id = id.installer_id')
            ->where('if.supp_id', $supplierId)
            ->get()->getRow()->total ?? 0);

        $stockStcOffset = (float) ($db->table('tbl_stock_payments sp')
            ->selectSum('sp.paid_amount', 'total')
            ->join('tbl_stock_orders so', 'so.id = sp.order_id')
            ->where('so.supplier_id', $supplierId)
            ->where('sp.payment_method', 'STC Offset')
            ->get()->getRow()->total ?? 0);

        $balance = $totalStc - ($stcPaid + $stcAdjusted + $stockStcOffset);

        return [
            'total_stc' => $totalStc, 'stc_paid' => $stcPaid,
            'stc_adjusted' => $stcAdjusted, 'stock_stc_offset' => $stockStcOffset,
            'balance' => $balance,
        ];
    }

    public function hasAssignedStock(int $orderId): bool
    {
        return $this->db->table('tbl_stock_assignments sa')
            ->join('tbl_stock_order_items soi', 'soi.id = sa.order_item_id')
            ->where('soi.order_id', $orderId)
            ->countAllResults() > 0;
    }

    public function isDuplicate(int $supplierId, string $invoiceNo, ?int $excludeId = null): bool
    {
        $builder = $this->where('supplier_id', $supplierId)->where('invoice_no', $invoiceNo);
        if ($excludeId) $builder->where('id !=', $excludeId);
        return $builder->countAllResults() > 0;
    }

    private function applyFilters($builder, array $params): void
    {
        if (! empty($params['supplier_id']))    $builder->where('so.supplier_id', (int) $params['supplier_id']);
        if (! empty($params['warehouse_id']))   $builder->where('so.warehouse_id', (int) $params['warehouse_id']);
        if (! empty($params['payment_status'])) {
            is_array($params['payment_status'])
                ? $builder->whereIn('so.payment_status', $params['payment_status'])
                : $builder->where('so.payment_status', $params['payment_status']);
        }
        if (! empty($params['is_individual'])) $builder->where('so.is_individual', (int) $params['is_individual']);
        if (! empty($params['product_id']))    $builder->where('soi.product_id', (int) $params['product_id']);
        if (! empty($params['brand_id']))      $builder->where('soi.brand_id', (int) $params['brand_id']);
        if (! empty($params['size_id']))       $builder->where('soi.size_id', (int) $params['size_id']);
        if (! empty($params['model_id']))      $builder->where('soi.model_id', (int) $params['model_id']);
        if (! empty($params['date_from']))     $builder->where('so.invoice_date >=', $params['date_from']);
        if (! empty($params['date_to']))       $builder->where('so.invoice_date <=', $params['date_to']);
    }

    private function countFiltered($db, array $params): int
    {
        $builder = $db->table('tbl_stock_orders so')
            ->select('COUNT(DISTINCT so.id) AS cnt')
            ->join('tbl_suppliers s', 's.id = so.supplier_id', 'left')
            ->join('users u', 'u.id = so.added_by', 'left')
            ->join('tbl_stock_order_items soi', 'soi.order_id = so.id', 'left');

        $this->applyFilters($builder, $params);

        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $builder->groupStart()
                ->like('so.invoice_no', $search)->orLike('s.name', $search)->orLike('u.username', $search)
                ->groupEnd();
        }

        return (int) ($builder->get()->getRow()->cnt ?? 0);
    }
}

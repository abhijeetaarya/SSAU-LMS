<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

/**
 * Stock Ledger — INSERT-ONLY immutable audit trail.
 *
 * This table should NEVER be updated or deleted. Each row represents
 * a single stock movement transaction with a running balance.
 * All corrections must be made via new compensating entries.
 */
class StockLedgerModel extends Model
{
    protected $table         = 'tbl_stock_ledger';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'product_id', 'brand_id', 'size_id', 'model_id',
        'warehouse_id', 'transaction_type', 'transaction_id', 'transaction_table',
        'quantity_in', 'quantity_out', 'running_balance',
        'reference_no', 'notes', 'created_by', 'created_at',
    ];
    protected $useTimestamps = false;

    /**
     * Get ledger entries for a specific product variant.
     */
    public function getByProduct(int $productId, int $brandId, int $sizeId, int $modelId): array
    {
        return $this->db->table('tbl_stock_ledger sl')
            ->select('
                sl.*,
                w.name AS warehouse_name,
                u.username AS created_by_name
            ')
            ->join('tbl_warehouses w', 'w.id = sl.warehouse_id', 'left')
            ->join('users u', 'u.id = sl.created_by', 'left')
            ->where('sl.product_id', $productId)
            ->where('sl.brand_id', $brandId)
            ->where('sl.size_id', $sizeId)
            ->where('sl.model_id', $modelId)
            ->orderBy('sl.created_at', 'ASC')
            ->orderBy('sl.id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get the current running balance for a product variant at a warehouse.
     */
    public function getRunningBalance(int $productId, int $brandId, int $sizeId, int $modelId, int $warehouseId): int
    {
        $row = $this->where('product_id', $productId)
            ->where('brand_id', $brandId)
            ->where('size_id', $sizeId)
            ->where('model_id', $modelId)
            ->where('warehouse_id', $warehouseId)
            ->orderBy('id', 'DESC')
            ->first();

        return (int) ($row['running_balance'] ?? 0);
    }

    /**
     * Get stock movement report for a date range.
     */
    public function getMovementReport(string $dateFrom, string $dateTo): array
    {
        return $this->db->table('tbl_stock_ledger sl')
            ->select('
                sl.product_id, sl.brand_id, sl.size_id, sl.model_id,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                w.name AS warehouse_name,
                sl.warehouse_id,
                SUM(sl.quantity_in) AS total_in,
                SUM(sl.quantity_out) AS total_out,
                SUM(sl.quantity_in) - SUM(sl.quantity_out) AS net_movement
            ')
            ->join('tbl_product p', 'p.id = sl.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sl.product_id AND pd.pbid = sl.brand_id AND pd.psid = sl.size_id AND pd.pmid = sl.model_id', 'left')
            ->join('tbl_warehouses w', 'w.id = sl.warehouse_id', 'left')
            ->where('sl.created_at >=', $dateFrom)
            ->where('sl.created_at <=', $dateTo)
            ->groupBy('sl.product_id, sl.brand_id, sl.size_id, sl.model_id, sl.warehouse_id')
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();
    }
}

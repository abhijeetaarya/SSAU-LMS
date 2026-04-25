<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockAdjustmentModel extends Model
{
    protected $table         = 'tbl_stock_adjustments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'product_id', 'brand_id', 'size_id', 'model_id',
        'warehouse_id', 'location_id', 'adjustment_type', 'quantity',
        'reference_no', 'reason', 'notes',
        'approved_by', 'approved_at', 'status',
        'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get all pending adjustments.
     */
    public function getPending(): array
    {
        return $this->db->table('tbl_stock_adjustments adj')
            ->select('
                adj.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                w.name AS warehouse_name,
                u.username AS created_by_name
            ')
            ->join('tbl_product p', 'p.id = adj.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = adj.product_id AND pd.pbid = adj.brand_id AND pd.psid = adj.size_id AND pd.pmid = adj.model_id', 'left')
            ->join('tbl_warehouses w', 'w.id = adj.warehouse_id', 'left')
            ->join('users u', 'u.id = adj.created_by', 'left')
            ->where('adj.status', 'pending')
            ->orderBy('adj.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Get adjustments for a specific product variant.
     */
    public function getByProduct(int $productId, int $brandId, int $sizeId, int $modelId): array
    {
        return $this->where('product_id', $productId)
            ->where('brand_id', $brandId)
            ->where('size_id', $sizeId)
            ->where('model_id', $modelId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }
}

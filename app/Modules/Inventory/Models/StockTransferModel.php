<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockTransferModel extends Model
{
    protected $table         = 'tbl_stock_transfers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'product_id', 'brand_id', 'size_id', 'model_id',
        'from_warehouse_id', 'to_warehouse_id',
        'from_location_id', 'to_location_id',
        'quantity', 'transfer_date', 'status', 'notes',
        'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get all pending transfers.
     */
    public function getPending(): array
    {
        return $this->db->table('tbl_stock_transfers st')
            ->select('
                st.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                wf.name AS from_warehouse_name,
                wt.name AS to_warehouse_name,
                u.username AS created_by_name
            ')
            ->join('tbl_product p', 'p.id = st.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = st.product_id AND pd.pbid = st.brand_id AND pd.psid = st.size_id AND pd.pmid = st.model_id', 'left')
            ->join('tbl_warehouses wf', 'wf.id = st.from_warehouse_id', 'left')
            ->join('tbl_warehouses wt', 'wt.id = st.to_warehouse_id', 'left')
            ->join('users u', 'u.id = st.created_by', 'left')
            ->where('st.status', 'pending')
            ->orderBy('st.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Get transfers involving a specific warehouse (as source or destination).
     */
    public function getByWarehouse(int $warehouseId): array
    {
        return $this->db->table('tbl_stock_transfers st')
            ->select('
                st.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                wf.name AS from_warehouse_name,
                wt.name AS to_warehouse_name
            ')
            ->join('tbl_product p', 'p.id = st.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = st.product_id AND pd.pbid = st.brand_id AND pd.psid = st.size_id AND pd.pmid = st.model_id', 'left')
            ->join('tbl_warehouses wf', 'wf.id = st.from_warehouse_id', 'left')
            ->join('tbl_warehouses wt', 'wt.id = st.to_warehouse_id', 'left')
            ->groupStart()
                ->where('st.from_warehouse_id', $warehouseId)
                ->orWhere('st.to_warehouse_id', $warehouseId)
            ->groupEnd()
            ->orderBy('st.created_at', 'DESC')
            ->get()->getResultArray();
    }
}

<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class SerialNumberModel extends Model
{
    protected $table         = 'tbl_stock_serial_numbers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'product_id', 'brand_id', 'size_id', 'model_id',
        'serial_number', 'stock_order_item_id', 'assignment_id',
        'warehouse_id', 'status', 'notes',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get available (unassigned) serial numbers for a product variant.
     */
    public function getAvailableByProduct(int $productId, int $brandId, int $sizeId, int $modelId): array
    {
        return $this->where('product_id', $productId)
            ->where('brand_id', $brandId)
            ->where('size_id', $sizeId)
            ->where('model_id', $modelId)
            ->where('status', 'available')
            ->orderBy('created_at', 'ASC')
            ->findAll();
    }

    /**
     * Get the full history/details for a serial number.
     */
    public function getHistory(int $id): ?array
    {
        $serial = $this->db->table('tbl_stock_serial_numbers sn')
            ->select('
                sn.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                w.name AS warehouse_name,
                soi.order_id,
                so.invoice_no,
                sa.lead_id,
                l.ref_no,
                CONCAT(l.first_name, " ", l.last_name) AS customer_name
            ')
            ->join('tbl_product p', 'p.id = sn.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sn.product_id AND pd.pbid = sn.brand_id AND pd.psid = sn.size_id AND pd.pmid = sn.model_id', 'left')
            ->join('tbl_warehouses w', 'w.id = sn.warehouse_id', 'left')
            ->join('tbl_stock_order_items soi', 'soi.id = sn.stock_order_item_id', 'left')
            ->join('tbl_stock_orders so', 'so.id = soi.order_id', 'left')
            ->join('tbl_stock_assignments sa', 'sa.id = sn.assignment_id', 'left')
            ->join('leads l', 'l.id = sa.lead_id', 'left')
            ->where('sn.id', $id)
            ->get()->getRowArray();

        return $serial ?: null;
    }

    /**
     * Assign a serial number to a stock assignment.
     */
    public function assignSerial(int $id, int $assignmentId): bool
    {
        return $this->update($id, [
            'assignment_id' => $assignmentId,
            'status'        => 'assigned',
        ]);
    }
}

<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class WarehouseLocationModel extends Model
{
    protected $table         = 'tbl_warehouse_locations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'warehouse_id', 'name', 'code', 'description',
        'status', 'created_by',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get all locations for a warehouse.
     */
    public function getByWarehouse(int $warehouseId): array
    {
        return $this->where('warehouse_id', $warehouseId)
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}

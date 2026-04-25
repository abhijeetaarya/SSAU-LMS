<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class WarehouseModel extends Model
{
    protected $table         = 'tbl_warehouses';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'name', 'code', 'address', 'city', 'state', 'postcode',
        'contact_person', 'contact_phone', 'is_default', 'status',
        'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get the default warehouse.
     */
    public function getDefault(): ?array
    {
        return $this->where('is_default', 1)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Get all active warehouses.
     */
    public function getActive(): array
    {
        return $this->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Get warehouses with their location counts.
     */
    public function getWithLocationCount(): array
    {
        return $this->db->table('tbl_warehouses w')
            ->select('w.*, COUNT(wl.id) AS location_count')
            ->join('tbl_warehouse_locations wl', 'wl.warehouse_id = w.id AND wl.status = "active"', 'left')
            ->groupBy('w.id')
            ->orderBy('w.name', 'ASC')
            ->get()->getResultArray();
    }
}

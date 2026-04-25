<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockReturnModel extends Model
{
    protected $table         = 'inv_stock_returns';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'assignment_id', 'order_product_id', 'quantity',
        'received_by', 'received_date', 'received_time',
        'remarks', 'created_by', 'created_at',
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
        $assigned = (int) ($this->db->table('inv_stock_assigned')
            ->select('assigned')
            ->where('id', $assignmentId)
            ->get()->getRow()->assigned ?? 0);

        $returned = $this->getTotalReturned($assignmentId);

        return max(0, $assigned - $returned);
    }
}

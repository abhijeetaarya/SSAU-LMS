<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'tbl_stock_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'paid_amount', 'payment_date', 'payment_method',
        'next_payment_date', 'reference_no', 'added_by', 'added_on',
    ];
    protected $useTimestamps = false;

    /**
     * Get all payments for an order with user info.
     */
    public function getByOrderId(int $orderId): array
    {
        return $this->db->table('tbl_stock_payments p')
            ->select('p.*, u.username AS added_by_name')
            ->join('users u', 'u.id = p.added_by', 'left')
            ->where('p.order_id', $orderId)
            ->orderBy('p.payment_date', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Get total paid amount for an order.
     */
    public function getTotalPaid(int $orderId): float
    {
        return (float) ($this->selectSum('paid_amount', 'total')
            ->where('order_id', $orderId)
            ->get()->getRow()->total ?? 0);
    }
}

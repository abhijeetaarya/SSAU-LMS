<?php

namespace Modules\Inventory\Services;

/**
 * Single source of truth for stock calculations.
 * Replaces the 3 inconsistent CI3 update_remaning() methods.
 *
 * Tables: tbl_stock_order_items, tbl_stock_assignments, tbl_stock_returns
 */
class StockCalculationService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Get total quantity received for a product variant.
     */
    public function getTotalReceived(int $pid, int $bid, int $sid, int $mid): int
    {
        return (int) ($this->db->table('tbl_stock_order_items')
            ->selectSum('quantity', 'total')
            ->where('product_id', $pid)->where('brand_id', $bid)
            ->where('size_id', $sid)->where('model_id', $mid)
            ->get()->getRow()->total ?? 0);
    }

    /**
     * Get total assigned for a product variant.
     */
    public function getTotalAssigned(int $pid, int $bid, int $sid, int $mid): int
    {
        return (int) ($this->db->table('tbl_stock_assignments')
            ->selectSum('assigned', 'total')
            ->where('product_id', $pid)->where('brand_id', $bid)
            ->where('size_id', $sid)->where('model_id', $mid)
            ->get()->getRow()->total ?? 0);
    }

    /**
     * Get total returned for a product variant.
     */
    public function getTotalReturned(int $pid, int $bid, int $sid, int $mid): int
    {
        return (int) ($this->db->table('tbl_stock_returns sr')
            ->selectSum('sr.quantity', 'total')
            ->join('tbl_stock_assignments sa', 'sa.id = sr.assignment_id')
            ->where('sa.product_id', $pid)->where('sa.brand_id', $bid)
            ->where('sa.size_id', $sid)->where('sa.model_id', $mid)
            ->get()->getRow()->total ?? 0);
    }

    /**
     * Net available stock = received - (assigned - returned)
     */
    public function getNetAvailable(int $pid, int $bid, int $sid, int $mid): int
    {
        $received = $this->getTotalReceived($pid, $bid, $sid, $mid);
        $assigned = $this->getTotalAssigned($pid, $bid, $sid, $mid);
        $returned = $this->getTotalReturned($pid, $bid, $sid, $mid);

        return max(0, $received - ($assigned - $returned));
    }

    /**
     * Update remaining quantity on a specific order item.
     * Called after every assign/return/delete operation.
     */
    public function updateOrderItemRemaining(int $orderItemId): void
    {
        $db = $this->db;

        $assigned = (int) ($db->table('tbl_stock_assignments')
            ->selectSum('assigned', 'total')
            ->where('order_item_id', $orderItemId)
            ->get()->getRow()->total ?? 0);

        $returned = (int) ($db->table('tbl_stock_returns')
            ->selectSum('quantity', 'total')
            ->where('order_item_id', $orderItemId)
            ->get()->getRow()->total ?? 0);

        $quantity = (int) ($db->table('tbl_stock_order_items')
            ->select('quantity')
            ->where('id', $orderItemId)
            ->get()->getRow()->quantity ?? 0);

        $remaining = $quantity - ($assigned - $returned);

        $db->table('tbl_stock_order_items')
            ->where('id', $orderItemId)
            ->update([
                'remaining' => max(0, $remaining),
                'status'    => ($remaining <= 0 ? 'Completed' : 'In progress'),
            ]);
    }
}

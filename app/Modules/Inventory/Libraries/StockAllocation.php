<?php

namespace Modules\Inventory\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * FIFO Stock Allocation Engine.
 *
 * Tables: tbl_stock_order_items, tbl_stock_assignments, tbl_stock_returns, lead_product_detail (VIEW)
 */
class StockAllocation
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Get total available stock for a product variant across all order items.
     * Formula: SUM(quantity) - (SUM(assigned) - SUM(returned))
     */
    public function getAvailableQuantity(int $productId, int $brandId, int $sizeId, int $modelId): int
    {
        $result = $this->db->query("
            SELECT
                COALESCE(SUM(soi.quantity), 0) AS total_qty,
                COALESCE((
                    SELECT SUM(sa.assigned) FROM tbl_stock_assignments sa
                    WHERE sa.product_id = ? AND sa.brand_id = ? AND sa.size_id = ? AND sa.model_id = ?
                ), 0) AS total_assigned,
                COALESCE((
                    SELECT SUM(sr.quantity) FROM tbl_stock_returns sr
                    INNER JOIN tbl_stock_assignments sa2 ON sa2.id = sr.assignment_id
                    WHERE sa2.product_id = ? AND sa2.brand_id = ? AND sa2.size_id = ? AND sa2.model_id = ?
                ), 0) AS total_returned
            FROM tbl_stock_order_items soi
            WHERE soi.product_id = ? AND soi.brand_id = ? AND soi.size_id = ? AND soi.model_id = ?
        ", [
            $productId, $brandId, $sizeId, $modelId,
            $productId, $brandId, $sizeId, $modelId,
            $productId, $brandId, $sizeId, $modelId,
        ])->getRow();

        if (! $result) return 0;

        return max(0, (int) $result->total_qty - ((int) $result->total_assigned - (int) $result->total_returned));
    }

    public function validateAvailability(int $productId, int $brandId, int $sizeId, int $modelId, int $requestedQty): bool
    {
        return $this->getAvailableQuantity($productId, $brandId, $sizeId, $modelId) >= $requestedQty;
    }

    /**
     * Get first order item row with remaining > 0 for FIFO allocation (oldest first).
     */
    public function getSopWiseAvailable(int $productId, int $brandId, int $sizeId, int $modelId): ?object
    {
        return $this->db->query(
            "SELECT id, order_id, quantity, remaining
             FROM tbl_stock_order_items
             WHERE product_id = ? AND brand_id = ? AND size_id = ? AND model_id = ?
               AND remaining > 0 AND status = 'In progress'
             ORDER BY id ASC LIMIT 1 FOR UPDATE",
            [$productId, $brandId, $sizeId, $modelId]
        )->getRow();
    }

    /**
     * Build FIFO allocation plan: determines which order items to draw from.
     * @throws \RuntimeException on insufficient stock or safety guard hit
     */
    public function buildAllocationPlan(int $productId, int $brandId, int $sizeId, int $modelId, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new \RuntimeException('Quantity must be greater than 0.');
        }

        $available = $this->getAvailableQuantity($productId, $brandId, $sizeId, $modelId);
        if ($available < $quantity) {
            throw new \RuntimeException("Insufficient stock. Requested: {$quantity}, Available: {$available}");
        }

        $plan              = [];
        $remainingToAssign = $quantity;
        $maxIterations     = 1000;
        $iteration         = 0;

        while ($remainingToAssign > 0 && $iteration < $maxIterations) {
            $iteration++;

            $sop = $this->getSopWiseAvailable($productId, $brandId, $sizeId, $modelId);
            if (! $sop) {
                throw new \RuntimeException('FIFO allocation failed: no order items with remaining stock.');
            }

            $allocateQty = min($remainingToAssign, (int) $sop->remaining);

            $plan[] = [
                'order_item_id' => (int) $sop->id,
                'quantity'      => $allocateQty,
            ];

            $this->db->table('tbl_stock_order_items')
                ->where('id', $sop->id)
                ->set('remaining', 'remaining - ' . (int) $allocateQty, false)
                ->update();

            $remainingToAssign -= $allocateQty;
        }

        if ($remainingToAssign > 0) {
            throw new \RuntimeException("FIFO allocation incomplete: {$remainingToAssign} units unallocated after {$iteration} iterations.");
        }

        return $plan;
    }

    /**
     * Execute allocation plan by inserting assignment records.
     */
    public function executeAllocationPlan(
        array $plan, int $leadId, int $productId, int $brandId, int $sizeId, int $modelId, int $assignedBy
    ): array {
        $ids = [];

        foreach ($plan as $allocation) {
            $this->db->table('tbl_stock_assignments')->insert([
                'order_item_id' => $allocation['order_item_id'],
                'lead_id'       => $leadId,
                'product_id'    => $productId,
                'brand_id'      => $brandId,
                'size_id'       => $sizeId,
                'model_id'      => $modelId,
                'assigned'      => $allocation['quantity'],
                'assigned_date' => date('Y-m-d'),
                'assigned_by'   => $assignedBy,
                'slip_generated' => 0,
            ]);
            $ids[] = $this->db->insertID();
        }

        return $ids;
    }

    /**
     * Validate assignment against customer's sold quantity.
     */
    public function validateAgainstSoldQuantity(
        int $leadId, int $productId, int $brandId, int $sizeId, int $modelId, int $requestedQty
    ): array {
        $sold = (int) ($this->db->table('lead_product_detail')
            ->selectSum('product_no', 'total')
            ->where('lead_id', $leadId)->where('pid', $productId)
            ->where('pbid', $brandId)->where('psid', $sizeId)->where('pmid', $modelId)
            ->get()->getRow()->total ?? 0);

        $assigned = (int) ($this->db->table('tbl_stock_assignments')
            ->selectSum('assigned', 'total')
            ->where('lead_id', $leadId)->where('product_id', $productId)
            ->where('brand_id', $brandId)->where('size_id', $sizeId)->where('model_id', $modelId)
            ->get()->getRow()->total ?? 0);

        $returned = (int) ($this->db->table('tbl_stock_returns sr')
            ->selectSum('sr.quantity', 'total')
            ->join('tbl_stock_assignments sa', 'sa.id = sr.assignment_id')
            ->where('sa.lead_id', $leadId)->where('sa.product_id', $productId)
            ->where('sa.brand_id', $brandId)->where('sa.size_id', $sizeId)->where('sa.model_id', $modelId)
            ->get()->getRow()->total ?? 0);

        $netAssigned = $assigned - $returned;
        $balance     = $sold - $netAssigned;

        if ($requestedQty > $balance) {
            return [
                'valid'   => false,
                'error'   => "Cannot assign {$requestedQty}. Sold: {$sold}, Already assigned: {$netAssigned}, Balance: {$balance}",
                'balance' => $balance,
            ];
        }

        return ['valid' => true, 'error' => '', 'balance' => $balance];
    }
}

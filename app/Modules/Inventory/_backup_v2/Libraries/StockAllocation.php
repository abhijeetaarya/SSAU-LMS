<?php

namespace Modules\Inventory\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * FIFO Stock Allocation Engine.
 *
 * Extracted from CI3 Stock_release controller where FIFO logic was embedded
 * directly in the action method with while-loops and no upfront validation.
 *
 * Fixes CI3 bugs:
 *  - Infinite loop risk (now validates availability upfront)
 *  - Duplicate assign_by_customer_post methods consolidated into one engine
 */
class StockAllocation
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Get the total available stock for a product variant across all SOP rows.
     *
     * Formula: SUM(quantity) - (SUM(assigned) - SUM(returned))
     */
    public function getAvailableQuantity(int $productId, int $brandId, int $sizeId, int $modelId): int
    {
        $result = $this->db->query("
            SELECT
                COALESCE(SUM(sop.quantity), 0) AS total_qty,
                COALESCE((
                    SELECT SUM(sa.assigned)
                    FROM inv_stock_assigned sa
                    WHERE sa.product_id = ?
                      AND sa.brand_id = ?
                      AND sa.size_id = ?
                      AND sa.model_id = ?
                ), 0) AS total_assigned,
                COALESCE((
                    SELECT SUM(sr.quantity)
                    FROM inv_stock_returns sr
                    INNER JOIN inv_stock_assigned sa2 ON sa2.id = sr.assignment_id
                    WHERE sa2.product_id = ?
                      AND sa2.brand_id = ?
                      AND sa2.size_id = ?
                      AND sa2.model_id = ?
                ), 0) AS total_returned
            FROM inv_stock_order_products sop
            WHERE sop.product_id = ?
              AND sop.brand_id = ?
              AND sop.size_id = ?
              AND sop.model_id = ?
        ", [
            $productId, $brandId, $sizeId, $modelId,
            $productId, $brandId, $sizeId, $modelId,
            $productId, $brandId, $sizeId, $modelId,
        ])->getRow();

        if (! $result) {
            return 0;
        }

        return max(0, (int) $result->total_qty - ((int) $result->total_assigned - (int) $result->total_returned));
    }

    /**
     * Validate that the requested quantity does not exceed available stock.
     */
    public function validateAvailability(
        int $productId,
        int $brandId,
        int $sizeId,
        int $modelId,
        int $requestedQty
    ): bool {
        return $this->getAvailableQuantity($productId, $brandId, $sizeId, $modelId) >= $requestedQty;
    }

    /**
     * Get the first SOP row with remaining > 0 for FIFO allocation.
     * Uses FOR UPDATE row lock to prevent concurrent allocation of the same stock.
     * Returns null if no stock available.
     */
    public function getSopWiseAvailable(int $productId, int $brandId, int $sizeId, int $modelId): ?object
    {
        return $this->db->query(
            "SELECT id, order_id, quantity, remaining
             FROM inv_stock_order_products
             WHERE product_id = ? AND brand_id = ? AND size_id = ? AND model_id = ?
               AND remaining > 0 AND status = 'In progress'
             ORDER BY id ASC
             LIMIT 1
             FOR UPDATE",
            [$productId, $brandId, $sizeId, $modelId]
        )->getRow();
    }

    /**
     * Build a FIFO allocation plan for assigning $quantity units of a product variant.
     *
     * Returns an array of allocation records:
     *   [['order_product_id' => int, 'quantity' => int], ...]
     *
     * @throws \RuntimeException if insufficient stock available
     */
    public function buildAllocationPlan(
        int $productId,
        int $brandId,
        int $sizeId,
        int $modelId,
        int $quantity
    ): array {
        if ($quantity <= 0) {
            throw new \RuntimeException('Quantity must be greater than 0.');
        }

        // Upfront validation (fixes CI3 infinite loop risk)
        $available = $this->getAvailableQuantity($productId, $brandId, $sizeId, $modelId);
        if ($available < $quantity) {
            throw new \RuntimeException(
                "Insufficient stock. Requested: {$quantity}, Available: {$available}"
            );
        }

        $plan             = [];
        $remainingToAssign = $quantity;
        $maxIterations    = 1000; // Safety guard
        $iteration        = 0;

        while ($remainingToAssign > 0 && $iteration < $maxIterations) {
            $iteration++;

            $sop = $this->getSopWiseAvailable($productId, $brandId, $sizeId, $modelId);
            if (! $sop) {
                throw new \RuntimeException(
                    "FIFO allocation failed: no SOP rows with remaining stock found."
                );
            }

            $allocateQty = min($remainingToAssign, (int) $sop->remaining);

            $plan[] = [
                'order_product_id' => (int) $sop->id,
                'quantity'         => $allocateQty,
            ];

            // Temporarily decrement remaining so next iteration finds the next SOP row
            // Note: (int) cast prevents SQL injection on $allocateQty
            $this->db->table('inv_stock_order_products')
                ->where('id', $sop->id)
                ->set('remaining', 'remaining - ' . (int) $allocateQty, false)
                ->update();

            $remainingToAssign -= $allocateQty;
        }

        if ($remainingToAssign > 0) {
            throw new \RuntimeException(
                "FIFO allocation incomplete: {$remainingToAssign} units unallocated after {$iteration} iterations."
            );
        }

        return $plan;
    }

    /**
     * Execute a FIFO allocation plan by inserting assignment records.
     *
     * @param array $plan  Output from buildAllocationPlan()
     * @param int   $leadId
     * @param int   $productId
     * @param int   $brandId
     * @param int   $sizeId
     * @param int   $modelId
     * @param int   $assignedBy  User ID
     * @return array  Inserted assignment IDs
     */
    public function executeAllocationPlan(
        array $plan,
        int $leadId,
        int $productId,
        int $brandId,
        int $sizeId,
        int $modelId,
        int $assignedBy
    ): array {
        $ids = [];

        foreach ($plan as $allocation) {
            $this->db->table('inv_stock_assigned')->insert([
                'order_product_id' => $allocation['order_product_id'],
                'lead_id'          => $leadId,
                'product_id'       => $productId,
                'brand_id'         => $brandId,
                'size_id'          => $sizeId,
                'model_id'         => $modelId,
                'assigned'         => $allocation['quantity'],
                'assigned_date'    => date('Y-m-d'),
                'assigned_by'      => $assignedBy,
                'slip_generated'   => 0,
            ]);
            $ids[] = $this->db->insertID();
        }

        return $ids;
    }

    /**
     * Validate assignment against customer's sold quantity.
     *
     * @return array ['valid' => bool, 'error' => string, 'balance' => int]
     */
    public function validateAgainstSoldQuantity(
        int $leadId,
        int $productId,
        int $brandId,
        int $sizeId,
        int $modelId,
        int $requestedQty
    ): array {
        // Get sold quantity from lead_product_detail VIEW (uses pbid/psid/pmid, product_no)
        $sold = (int) ($this->db->table('lead_product_detail')
            ->selectSum('product_no', 'total')
            ->where('lead_id', $leadId)
            ->where('pid', $productId)
            ->where('pbid', $brandId)
            ->where('psid', $sizeId)
            ->where('pmid', $modelId)
            ->get()->getRow()->total ?? 0);

        // Get already assigned (minus returns)
        $assigned = (int) ($this->db->table('inv_stock_assigned')
            ->selectSum('assigned', 'total')
            ->where('lead_id', $leadId)
            ->where('product_id', $productId)
            ->where('brand_id', $brandId)
            ->where('size_id', $sizeId)
            ->where('model_id', $modelId)
            ->get()->getRow()->total ?? 0);

        $returned = (int) ($this->db->table('inv_stock_returns sr')
            ->selectSum('sr.quantity', 'total')
            ->join('inv_stock_assigned sa', 'sa.id = sr.assignment_id')
            ->where('sa.lead_id', $leadId)
            ->where('sa.product_id', $productId)
            ->where('sa.brand_id', $brandId)
            ->where('sa.size_id', $sizeId)
            ->where('sa.model_id', $modelId)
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

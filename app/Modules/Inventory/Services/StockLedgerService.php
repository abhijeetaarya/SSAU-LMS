<?php

namespace Modules\Inventory\Services;

use Modules\Inventory\Models\StockLedgerModel;

/**
 * Immutable stock ledger service.
 * Every stock-changing operation MUST record a ledger entry via this service.
 * Table: tbl_stock_ledger (INSERT-ONLY)
 */
class StockLedgerService
{
    protected StockLedgerModel $model;

    public function __construct()
    {
        $this->model = new StockLedgerModel();
    }

    /**
     * Record an immutable ledger entry.
     *
     * @param int    $productId   Product type ID (FK tbl_product)
     * @param int    $brandId     Brand ID (FK tbl_product_brand)
     * @param int    $sizeId      Size ID (FK tbl_product_size)
     * @param int    $modelId     Model ID (FK tbl_product_model)
     * @param int    $warehouseId Warehouse ID (FK tbl_warehouses)
     * @param string $type        Transaction type: purchase|assign|return|adjust|transfer_in|transfer_out|write_off
     * @param int    $txnId       ID of the source record (order_item/assignment/return/adjustment/transfer)
     * @param string $txnTable    Source table name
     * @param int    $qtyIn       Quantity added to stock (0 if outward)
     * @param int    $qtyOut      Quantity removed from stock (0 if inward)
     * @param string $ref         Reference number
     * @param string $notes       Optional notes
     */
    public function record(
        int    $productId,
        int    $brandId,
        int    $sizeId,
        int    $modelId,
        int    $warehouseId,
        string $type,
        int    $txnId,
        string $txnTable,
        int    $qtyIn,
        int    $qtyOut,
        string $ref = '',
        string $notes = ''
    ): int {
        $currentBalance = $this->model->getRunningBalance($productId, $brandId, $sizeId, $modelId, $warehouseId);
        $newBalance     = $currentBalance + $qtyIn - $qtyOut;

        return $this->model->insert([
            'product_id'        => $productId,
            'brand_id'          => $brandId,
            'size_id'           => $sizeId,
            'model_id'          => $modelId,
            'warehouse_id'      => $warehouseId,
            'transaction_type'  => $type,
            'transaction_id'    => $txnId,
            'transaction_table' => $txnTable,
            'quantity_in'       => $qtyIn,
            'quantity_out'      => $qtyOut,
            'running_balance'   => $newBalance,
            'reference_no'      => $ref,
            'notes'             => $notes,
            'created_by'        => auth()->id() ?? 0,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
    }
}

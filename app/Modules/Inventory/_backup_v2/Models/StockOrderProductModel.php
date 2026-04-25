<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockOrderProductModel extends Model
{
    protected $table         = 'inv_stock_order_products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'product_id', 'brand_id', 'size_id', 'model_id',
        'quantity', 'unit_price', 'gst_applied', 'price', 'remaining', 'status',
    ];
    protected $useTimestamps = false;

    /**
     * Get product rows for an invoice with variant descriptions.
     */
    public function getByOrderId(int $orderId): array
    {
        return $this->db->table('inv_stock_order_products sop')
            ->select('
                sop.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                COALESCE((SELECT SUM(sa.assigned) FROM inv_stock_assigned sa WHERE sa.order_product_id = sop.id), 0) AS total_assigned,
                COALESCE((SELECT SUM(sr.quantity) FROM inv_stock_returns sr WHERE sr.order_product_id = sop.id), 0) AS total_returned
            ')
            ->join('tbl_product p', 'p.id = sop.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sop.product_id AND pd.pbid = sop.brand_id AND pd.psid = sop.size_id AND pd.pmid = sop.model_id', 'left')
            ->where('sop.order_id', $orderId)
            ->groupBy('sop.id')
            ->get()->getResultArray();
    }

    /**
     * Check if any stock from this product row has been assigned.
     */
    public function hasAssignments(int $id): bool
    {
        return $this->db->table('inv_stock_assigned')
            ->where('order_product_id', $id)
            ->countAllResults() > 0;
    }

    /**
     * Product-wise stock availability across all invoices.
     *
     * product_detail VIEW uses: pid, pbid, psid, pmid
     * inv_stock_order_products uses: product_id, brand_id, size_id, model_id
     * inv_stock_assigned uses: product_id, brand_id, size_id, model_id
     */
    public function productWiseStockAvailability(): array
    {
        $sql = "
            SELECT
                p.name AS product,
                pd.brand, pd.size, pd.model,
                sop.product_id, sop.brand_id, sop.size_id, sop.model_id,
                COALESCE(SUM(sop.quantity), 0) AS total_quantity,

                COALESCE((
                    SELECT SUM(sa.assigned)
                    FROM inv_stock_assigned sa
                    WHERE sa.product_id = sop.product_id
                      AND sa.brand_id = sop.brand_id
                      AND sa.size_id = sop.size_id
                      AND sa.model_id = sop.model_id
                ), 0) AS total_assigned,

                COALESCE((
                    SELECT SUM(sa2.assigned)
                    FROM inv_stock_assigned sa2
                    INNER JOIN tbl_sale_lead sl ON sl.lead_id = sa2.lead_id
                    WHERE sa2.product_id = sop.product_id
                      AND sa2.brand_id = sop.brand_id
                      AND sa2.size_id = sop.size_id
                      AND sa2.model_id = sop.model_id
                      AND sl.status = 5
                ), 0) AS total_installed,

                COALESCE((
                    SELECT SUM(sa3.assigned)
                    FROM inv_stock_assigned sa3
                    INNER JOIN tbl_sale_lead sl2 ON sl2.lead_id = sa3.lead_id
                    WHERE sa3.product_id = sop.product_id
                      AND sa3.brand_id = sop.brand_id
                      AND sa3.size_id = sop.size_id
                      AND sa3.model_id = sop.model_id
                      AND sl2.status != 5
                ), 0) AS total_not_installed,

                COALESCE((
                    SELECT SUM(sr.quantity)
                    FROM inv_stock_returns sr
                    INNER JOIN inv_stock_assigned sa4 ON sa4.id = sr.assignment_id
                    WHERE sa4.product_id = sop.product_id
                      AND sa4.brand_id = sop.brand_id
                      AND sa4.size_id = sop.size_id
                      AND sa4.model_id = sop.model_id
                ), 0) AS return_quantity

            FROM inv_stock_order_products sop
            INNER JOIN tbl_product p ON p.id = sop.product_id
            LEFT JOIN product_detail pd ON pd.pid = sop.product_id
                AND pd.pbid = sop.brand_id
                AND pd.psid = sop.size_id
                AND pd.pmid = sop.model_id
            GROUP BY sop.product_id, sop.brand_id, sop.size_id, sop.model_id,
                     p.name, pd.brand, pd.size, pd.model
            ORDER BY p.name, pd.brand, pd.size, pd.model
        ";

        $results = $this->db->query($sql)->getResultArray();

        // Calculate derived fields
        foreach ($results as &$row) {
            $row['current_assigned']   = (int) $row['total_not_installed'] - (int) $row['return_quantity'];
            $row['available_quantity']  = (int) $row['total_quantity'] - ((int) $row['total_assigned'] - (int) $row['return_quantity']);
            $row['total_stock']        = (int) $row['available_quantity'] + (int) $row['current_assigned'];
            $row['reorder_quantity']   = 0; // No reorder_quantity in product_detail view
        }

        return $results;
    }

    /**
     * Products below reorder threshold.
     * Since reorder_quantity doesn't exist in product_detail, returns empty for now.
     * TODO: Add reorder_quantity to a product config or inv_stock_order_products table.
     */
    public function stockToOrder(): array
    {
        $all = $this->productWiseStockAvailability();

        return array_filter($all, function ($row) {
            return $row['available_quantity'] <= 0;
        });
    }
}

<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class StockOrderItemModel extends Model
{
    protected $table         = 'tbl_stock_order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'product_id', 'brand_id', 'size_id', 'model_id',
        'warehouse_id', 'location_id',
        'quantity', 'quantity_received', 'unit_price', 'gst_applied', 'price',
        'remaining', 'status',
    ];
    protected $useTimestamps = false;

    /**
     * Get item rows for an order with variant descriptions.
     */
    public function getByOrderId(int $orderId): array
    {
        return $this->db->table('tbl_stock_order_items soi')
            ->select('
                soi.*,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                COALESCE((SELECT SUM(sa.assigned) FROM tbl_stock_assignments sa WHERE sa.order_item_id = soi.id), 0) AS total_assigned,
                COALESCE((SELECT SUM(sr.quantity) FROM tbl_stock_returns sr WHERE sr.order_item_id = soi.id), 0) AS total_returned
            ')
            ->join('tbl_product p', 'p.id = soi.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = soi.product_id AND pd.pbid = soi.brand_id AND pd.psid = soi.size_id AND pd.pmid = soi.model_id', 'left')
            ->where('soi.order_id', $orderId)
            ->groupBy('soi.id')
            ->get()->getResultArray();
    }

    /**
     * Check if any stock from this item has been assigned.
     */
    public function hasAssignments(int $id): bool
    {
        return $this->db->table('tbl_stock_assignments')
            ->where('order_item_id', $id)
            ->countAllResults() > 0;
    }

    /**
     * Product-wise stock availability across all orders.
     *
     * product_detail VIEW uses: pid, pbid, psid, pmid
     * tbl_stock_order_items uses: product_id, brand_id, size_id, model_id
     * tbl_stock_assignments uses: product_id, brand_id, size_id, model_id
     */
    public function productWiseStockAvailability(): array
    {
        $sql = "
            SELECT
                p.name AS product,
                pd.brand, pd.size, pd.model,
                soi.product_id, soi.brand_id, soi.size_id, soi.model_id,
                COALESCE(SUM(soi.quantity), 0) AS total_quantity,

                COALESCE((
                    SELECT SUM(sa.assigned)
                    FROM tbl_stock_assignments sa
                    WHERE sa.product_id = soi.product_id
                      AND sa.brand_id = soi.brand_id
                      AND sa.size_id = soi.size_id
                      AND sa.model_id = soi.model_id
                ), 0) AS total_assigned,

                COALESCE((
                    SELECT SUM(sa2.assigned)
                    FROM tbl_stock_assignments sa2
                    INNER JOIN tbl_sale_lead sl ON sl.lead_id = sa2.lead_id
                    WHERE sa2.product_id = soi.product_id
                      AND sa2.brand_id = soi.brand_id
                      AND sa2.size_id = soi.size_id
                      AND sa2.model_id = soi.model_id
                      AND sl.status = 5
                ), 0) AS total_installed,

                COALESCE((
                    SELECT SUM(sa3.assigned)
                    FROM tbl_stock_assignments sa3
                    INNER JOIN tbl_sale_lead sl2 ON sl2.lead_id = sa3.lead_id
                    WHERE sa3.product_id = soi.product_id
                      AND sa3.brand_id = soi.brand_id
                      AND sa3.size_id = soi.size_id
                      AND sa3.model_id = soi.model_id
                      AND sl2.status != 5
                ), 0) AS total_not_installed,

                COALESCE((
                    SELECT SUM(sr.quantity)
                    FROM tbl_stock_returns sr
                    INNER JOIN tbl_stock_assignments sa4 ON sa4.id = sr.assignment_id
                    WHERE sa4.product_id = soi.product_id
                      AND sa4.brand_id = soi.brand_id
                      AND sa4.size_id = soi.size_id
                      AND sa4.model_id = soi.model_id
                ), 0) AS return_quantity

            FROM tbl_stock_order_items soi
            INNER JOIN tbl_product p ON p.id = soi.product_id
            LEFT JOIN product_detail pd ON pd.pid = soi.product_id
                AND pd.pbid = soi.brand_id
                AND pd.psid = soi.size_id
                AND pd.pmid = soi.model_id
            GROUP BY soi.product_id, soi.brand_id, soi.size_id, soi.model_id,
                     p.name, pd.brand, pd.size, pd.model
            ORDER BY p.name, pd.brand, pd.size, pd.model
        ";

        $results = $this->db->query($sql)->getResultArray();

        // Calculate derived fields
        foreach ($results as &$row) {
            $row['current_assigned']   = (int) $row['total_not_installed'] - (int) $row['return_quantity'];
            $row['available_quantity']  = (int) $row['total_quantity'] - ((int) $row['total_assigned'] - (int) $row['return_quantity']);
            $row['total_stock']        = (int) $row['available_quantity'] + (int) $row['current_assigned'];
            $row['reorder_quantity']   = 0;
        }

        // Remove products with zero total stock
        $results = array_values(array_filter($results, function ($row) {
            return (int) $row['total_stock'] > 0;
        }));

        return $results;
    }

    /**
     * Products where available stock is depleted.
     */
    public function stockToOrder(): array
    {
        $all = $this->productWiseStockAvailability();

        return array_filter($all, function ($row) {
            return $row['available_quantity'] <= 0;
        });
    }
}

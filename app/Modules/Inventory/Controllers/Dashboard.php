<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockOrderItemModel;

class Dashboard extends BaseInventory
{
    public function index()
    {
        $this->data['title']         = 'Inventory Dashboard';
        $this->data['sub_title']     = 'Overview of stock levels and activity';
        $this->data['invActivePage'] = 'dashboard';

        $this->data['canAddStock']       = $this->userCan('inventory.invoice.create');
        $this->data['canAddIndividual']  = $this->userCan('inventory.invoice.individual');
        $this->data['canAssignCustomer'] = $this->userCan('inventory.assign.customer');
        $this->data['canAssignProduct']  = $this->userCan('inventory.assign.product');

        $this->data['suppliers']  = $this->loadSuppliers();
        $this->data['warehouses'] = $this->loadWarehouses();
        $this->phptojs->put([
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\dashboard\index', $this->data);
    }

    public function availableStock()
    {
        $this->data['title']         = 'Available Stock';
        $this->data['sub_title']     = 'Full view of product-wise stock availability';
        $this->data['invActivePage'] = 'available_stock';

        $products = $this->loadProductHierarchyFlat();
        $this->data['products'] = $products;

        $this->phptojs->put([
            'products' => $products,
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\dashboard\available_stock', $this->data);
    }

    public function stockToOrder()
    {
        $this->data['title']         = 'Stock to Order';
        $this->data['invActivePage'] = 'stock_to_order';

        $itemModel = new StockOrderItemModel();
        $this->data['stockToOrder'] = $itemModel->stockToOrder();

        $this->phptojs->put([
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\dashboard\stock_to_order', $this->data);
    }

    public function productWiseAvailability()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Direct access not allowed.');
        }

        $itemModel = new StockOrderItemModel();
        return $this->jsonSuccess('OK', [
            'data' => $itemModel->productWiseStockAvailability(),
        ]);
    }

    public function summary()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Direct access not allowed.');
        }

        $db = $this->db;

        // Use productWiseStockAvailability for stock stats
        $itemModel = new StockOrderItemModel();
        $availability = $itemModel->productWiseStockAvailability();

        $totalProducts = count($availability);
        $availableNow  = 0;
        $allocated     = 0;
        $needReorder   = 0;

        foreach ($availability as $row) {
            $avail = (int) $row['available_quantity'];
            $availableNow += $avail;
            $allocated    += (int) $row['current_assigned'];
            if ($avail <= 0) {
                $needReorder++;
            }
        }

        // Stock value: sum of (quantity * unit_price) across all order items
        $stockValue = (float) ($db->table('tbl_stock_order_items')
            ->selectSum('price', 'total')
            ->get()->getRow()->total ?? 0);

        // Payment due: total_amount - paid_amount across all orders
        $paymentDue = (float) ($db->table('tbl_stock_orders')
            ->select('COALESCE(SUM(total_amount - paid_amount), 0) AS due', false)
            ->get()->getRow()->due ?? 0);

        return $this->jsonSuccess('OK', [
            'data' => [
                'total_products' => $totalProducts,
                'available_now'  => $availableNow,
                'allocated'      => $allocated,
                'need_reorder'   => $needReorder,
                'stock_value'    => $stockValue,
                'payment_due'    => $paymentDue,
            ],
        ]);
    }

    public function productCascading()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Direct access not allowed.');
        }

        return $this->response->setJSON($this->loadProductHierarchyFlat());
    }
}

<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockOrderProductModel;
use Modules\Inventory\Config\InventoryPermissions;

class Dashboard extends BaseInventory
{
    public array $aclMap = [
        'index'                   => 'inventory.dashboard.view',
        'availableStock'          => 'inventory.stock.available',
        'stockToOrder'            => 'inventory.stock.reorder',
        'productWiseAvailability' => 'inventory.stock.available',
        'summary'                 => 'inventory.dashboard.view',
        'productCascading'        => 'inventory.dashboard.view',
    ];

    protected StockOrderProductModel $sopModel;

    public function __construct()
    {
        $this->sopModel = model(StockOrderProductModel::class);
    }

    /**
     * Inventory dashboard - main entry point with summary overview.
     */
    public function index()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Dashboard';
        $this->data['invActivePage'] = 'dashboard';
        $this->data['products']      = $this->loadProductHierarchy();
        $this->data['suppliers']     = $this->loadSuppliers();

        // Permission flags for view
        $this->data['canAddStock']       = $this->userCan(InventoryPermissions::INVOICE_CREATE);
        $this->data['canAssignCustomer'] = $this->userCan(InventoryPermissions::ASSIGN_CUSTOMER);
        $this->data['canAssignProduct']  = $this->userCan(InventoryPermissions::ASSIGN_PRODUCT);
        $this->data['canAddIndividual']  = $this->userCan(InventoryPermissions::INVOICE_INDIVIDUAL);

        return view('\Modules\Inventory\Views\dashboard\index', $this->data);
    }

    /**
     * Available stock tab data.
     */
    public function availableStock()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Available Stock';
        $this->data['invActivePage'] = 'available_stock';
        $this->data['products']      = $this->loadProductHierarchy();

        return view('\Modules\Inventory\Views\dashboard\available_stock', $this->data);
    }

    /**
     * AJAX: Product-wise stock availability.
     */
    public function productWiseAvailability()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $data = $this->sopModel->productWiseStockAvailability();

        return $this->jsonResponse([
            'error' => 'No',
            'data'  => $data,
        ]);
    }

    /**
     * Stock to order page (products below reorder threshold).
     */
    public function stockToOrder()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Stock to Order';
        $this->data['invActivePage'] = 'stock_to_order';
        $this->data['stockToOrder']  = $this->sopModel->stockToOrder();

        return view('\Modules\Inventory\Views\dashboard\stock_to_order', $this->data);
    }

    /**
     * AJAX: Dashboard summary cards data.
     */
    public function summary()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $db = $this->db;

        // Total distinct product variants with stock
        $totalProducts = (int) $db->table('inv_stock_order_products')
            ->select('COUNT(DISTINCT CONCAT(product_id, "-", brand_id, "-", size_id, "-", model_id)) AS cnt')
            ->get()->getRow()->cnt;

        // Total available stock (sum of remaining across all SOP rows)
        $availableNow = (int) ($db->table('inv_stock_order_products')
            ->selectSum('remaining', 'total')
            ->where('remaining >', 0)
            ->get()->getRow()->total ?? 0);

        // Total allocated
        $allocated = (int) ($db->table('inv_stock_assigned')
            ->selectSum('assigned', 'total')
            ->get()->getRow()->total ?? 0);

        // Products needing reorder
        $needReorder = count($this->sopModel->stockToOrder());

        // Total stock value
        $stockValue = (float) ($db->table('inv_stock_order_products sop')
            ->select('SUM(sop.remaining * sop.unit_price) AS total')
            ->where('sop.remaining >', 0)
            ->get()->getRow()->total ?? 0);

        // Payment due
        $paymentDue = (float) ($db->table('inv_stock_orders')
            ->select('SUM(total_amount - paid_amount) AS total')
            ->where('payment_status !=', 'Paid')
            ->get()->getRow()->total ?? 0);

        return $this->jsonResponse([
            'error' => 'No',
            'data'  => [
                'total_products' => $totalProducts,
                'available_now'  => $availableNow,
                'allocated'      => $allocated,
                'need_reorder'   => $needReorder,
                'stock_value'    => $stockValue,
                'payment_due'    => $paymentDue,
            ],
        ]);
    }

    /**
     * AJAX: Product cascading dropdowns.
     */
    public function productCascading()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $type = $this->request->getPost('type');
        $db   = $this->db;

        switch ($type) {
            case 'brands':
                $pid = (int) $this->request->getPost('product_id');
                $data = $db->table('product_detail')
                    ->select('pbid AS id, brand AS name')
                    ->where('pid', $pid)
                    ->groupBy(['pbid', 'brand'])
                    ->orderBy('brand', 'ASC')
                    ->get()->getResultArray();
                break;

            case 'sizes':
                $pid = (int) $this->request->getPost('product_id');
                $bid = (int) $this->request->getPost('brand_id');
                $data = $db->table('product_detail')
                    ->select('psid AS id, size AS name')
                    ->where('pid', $pid)
                    ->where('pbid', $bid)
                    ->groupBy(['psid', 'size'])
                    ->orderBy('size', 'ASC')
                    ->get()->getResultArray();
                break;

            case 'models':
                $pid = (int) $this->request->getPost('product_id');
                $bid = (int) $this->request->getPost('brand_id');
                $sid = (int) $this->request->getPost('size_id');
                $data = $db->table('product_detail')
                    ->select('pmid AS id, model AS name')
                    ->where('pid', $pid)
                    ->where('pbid', $bid)
                    ->where('psid', $sid)
                    ->groupBy(['pmid', 'model'])
                    ->orderBy('model', 'ASC')
                    ->get()->getResultArray();
                break;

            default:
                $data = [];
        }

        return $this->jsonResponse(['error' => 'No', 'data' => $data]);
    }
}

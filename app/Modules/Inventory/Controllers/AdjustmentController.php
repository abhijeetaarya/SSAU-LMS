<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockAdjustmentModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class AdjustmentController extends BaseInventory
{
    protected StockAdjustmentModel $adjustModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->adjustModel = new StockAdjustmentModel();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::ADJUSTMENT_VIEW)) return $denied;

        $this->data['title']         = 'Stock Adjustments';
        $this->data['invActivePage'] = 'adjustments';

        return view('\Modules\Inventory\Views\adjustment\index', $this->data);
    }

    public function list()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement DataTables list
        return $this->response->setJSON(['draw' => 1, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
    }

    public function create()
    {
        if ($denied = $this->requirePermission(Perm::ADJUSTMENT_CREATE)) return $denied;

        $this->data['title']         = 'Create Adjustment';
        $this->data['invActivePage'] = 'adjustments';
        $this->data['warehouses']    = $this->loadWarehouses();

        $this->phptojs->put([
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\adjustment\form', $this->data);
    }

    public function store()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — validate, insert tbl_stock_adjustments (status=pending), audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function approve(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::ADJUSTMENT_APPROVE)) return $denied;
        // TODO: Implement — update status, create ledger entry, audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function reject(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::ADJUSTMENT_APPROVE)) return $denied;
        // TODO: Implement — update status to rejected, audit log
        return $this->jsonError('Not implemented yet.');
    }
}

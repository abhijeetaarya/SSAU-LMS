<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\WarehouseModel;
use Modules\Inventory\Models\WarehouseLocationModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class WarehouseController extends BaseInventory
{
    protected WarehouseModel         $warehouseModel;
    protected WarehouseLocationModel $locationModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->warehouseModel = new WarehouseModel();
        $this->locationModel  = new WarehouseLocationModel();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::WAREHOUSE_VIEW)) return $denied;

        $this->data['title']         = 'Warehouses';
        $this->data['invActivePage'] = 'warehouses';
        $this->data['warehouses']    = $this->warehouseModel->getWithLocationCount();

        return view('\Modules\Inventory\Views\warehouse\index', $this->data);
    }

    public function create()
    {
        if ($denied = $this->requirePermission(Perm::WAREHOUSE_CREATE)) return $denied;

        $this->data['title']         = 'Add Warehouse';
        $this->data['invActivePage'] = 'warehouses';
        $this->data['action']        = 'Add';

        return view('\Modules\Inventory\Views\warehouse\form', $this->data);
    }

    public function store()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::WAREHOUSE_CREATE)) return $denied;
        // TODO: Implement — validate, insert tbl_warehouses, audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function edit(int $id)
    {
        if ($denied = $this->requirePermission(Perm::WAREHOUSE_EDIT)) return $denied;

        $this->data['title']         = 'Edit Warehouse';
        $this->data['invActivePage'] = 'warehouses';
        $this->data['action']        = 'Edit';
        $this->data['warehouse']     = $this->warehouseModel->find($id);
        $this->data['locations']     = $this->locationModel->getByWarehouse($id);

        return view('\Modules\Inventory\Views\warehouse\form', $this->data);
    }

    public function update(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement
        return $this->jsonError('Not implemented yet.');
    }

    public function destroy(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — check no stock in warehouse, soft delete
        return $this->jsonError('Not implemented yet.');
    }

    public function locations(int $warehouseId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        $locations = $this->locationModel->getByWarehouse($warehouseId);
        return $this->response->setJSON(['data' => $locations]);
    }

    public function storeLocation()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement
        return $this->jsonError('Not implemented yet.');
    }

    public function destroyLocation(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement
        return $this->jsonError('Not implemented yet.');
    }
}

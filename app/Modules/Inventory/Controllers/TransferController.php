<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockTransferModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class TransferController extends BaseInventory
{
    protected StockTransferModel $transferModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->transferModel = new StockTransferModel();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::TRANSFER_VIEW)) return $denied;

        $this->data['title']         = 'Stock Transfers';
        $this->data['invActivePage'] = 'transfers';

        return view('\Modules\Inventory\Views\transfer\index', $this->data);
    }

    public function list()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement DataTables list
        return $this->response->setJSON(['draw' => 1, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
    }

    public function create()
    {
        if ($denied = $this->requirePermission(Perm::TRANSFER_CREATE)) return $denied;

        $this->data['title']         = 'Create Transfer';
        $this->data['invActivePage'] = 'transfers';
        $this->data['warehouses']    = $this->loadWarehouses();

        $this->phptojs->put([
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\transfer\form', $this->data);
    }

    public function store()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — validate, insert tbl_stock_transfers (status=pending), audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function complete(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::TRANSFER_COMPLETE)) return $denied;
        // TODO: Implement — update status, create ledger entries (transfer_out + transfer_in), audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function cancel(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — update status to cancelled, audit log
        return $this->jsonError('Not implemented yet.');
    }
}

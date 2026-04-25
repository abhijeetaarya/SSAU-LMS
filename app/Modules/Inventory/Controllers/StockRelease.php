<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockAssignmentModel;
use Modules\Inventory\Models\StockOrderItemModel;
use Modules\Inventory\Libraries\StockAllocation;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class StockRelease extends BaseInventory
{
    protected StockAssignmentModel $assignModel;
    protected StockAllocation      $allocation;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->assignModel = new StockAssignmentModel();
        $this->allocation  = new StockAllocation();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::ALLOCATED_VIEW)) return $denied;

        $this->data['title']         = 'Allocated Stock';
        $this->data['invActivePage'] = 'allocated';
        $this->data['suppliers']     = $this->loadSuppliers();

        $products = $this->loadProductHierarchyFlat();
        $this->data['products'] = $products;

        $this->data['canAssignCustomer'] = $this->userCan(Perm::ASSIGN_CUSTOMER);
        $this->data['canAssignProduct']  = $this->userCan(Perm::ASSIGN_PRODUCT);
        $this->data['canEdit']           = $this->userCan(Perm::ASSIGNMENT_EDIT);
        $this->data['canDelete']         = $this->userCan(Perm::ASSIGNMENT_DELETE);
        $this->data['canReturn']         = $this->userCan(Perm::RETURN_CREATE);

        $this->phptojs->put([
            'products' => $products,
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\stock_release\index', $this->data);
    }

    public function list()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        $params = $this->request->getPost();
        return $this->response->setJSON($this->assignModel->getAssignedDataForDataTable($params));
    }

    public function assignByCustomer(?int $leadId = null)
    {
        if ($denied = $this->requirePermission(Perm::ASSIGN_CUSTOMER)) return $denied;

        $this->data['title']         = 'Assign by Customer';
        $this->data['invActivePage'] = 'assign_customer';
        $this->data['action']        = $leadId ? 'Edit' : 'Add';
        $this->data['lead_id']       = $leadId ?? '';

        $this->phptojs->put([
            'action'   => $this->data['action'],
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\stock_release\assign_customer', $this->data);
    }

    public function saveAssignment()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — validate, FIFO allocate via StockAllocation, updateRemaining, audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function assignByProduct()
    {
        if ($denied = $this->requirePermission(Perm::ASSIGN_PRODUCT)) return $denied;

        $products = $this->loadProductHierarchyFlat();

        $this->data['title']         = 'Assign by Product';
        $this->data['invActivePage'] = 'assign_product';
        $this->data['products']      = $products;

        $this->phptojs->put([
            'action'   => 'Add',
            'products' => $products,
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\stock_release\assign_product', $this->data);
    }

    public function saveProductAssignment()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement
        return $this->jsonError('Not implemented yet.');
    }

    public function editAssignment(int $leadId)
    {
        if ($denied = $this->requirePermission(Perm::ASSIGNMENT_EDIT)) return $denied;

        $this->data['title']         = 'Edit Assignment';
        $this->data['invActivePage'] = 'allocated';
        $this->data['lead_id']       = $leadId;
        $this->data['action']        = 'Edit';
        $this->data['pdata']         = $this->assignModel->getAssignedDataGrouped($leadId);

        $this->phptojs->put([
            'action'   => 'Edit',
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\stock_release\edit_assignment', $this->data);
    }

    public function destroyAssignment(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — delete assignment, updateRemaining, audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function destroyAllAssignments(int $leadId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — delete all assignments for lead, cleanup packing slip data
        return $this->jsonError('Not implemented yet.');
    }

    public function searchCustomers()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        // TODO: Implement — search leads by keyword with parameterized queries
        return $this->jsonError('Not implemented yet.');
    }

    public function customerProducts(int $leadId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        $products = $this->assignModel->getCustomerProductsToAssign($leadId);
        return $this->response->setJSON($products);
    }

    public function availableQuantity()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $pid  = (int) $this->request->getPost('pid');
        $pbid = (int) $this->request->getPost('pbid');
        $psid = (int) $this->request->getPost('psid');
        $pmid = (int) $this->request->getPost('pmid');

        $qty = $this->allocation->getAvailableQuantity($pid, $pbid, $psid, $pmid);
        return $this->response->setJSON(['quantity' => $qty]);
    }
}

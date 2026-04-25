<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockAssignedModel;
use Modules\Inventory\Models\PackingSlipModel;
use Modules\Inventory\Libraries\StockAllocation;
use Modules\Inventory\Config\InventoryPermissions;

class StockRelease extends BaseInventory
{
    public array $aclMap = [
        'index'                 => 'inventory.allocated.view',
        'list'                  => 'inventory.allocated.view',
        'assignByCustomer'      => 'inventory.assign.customer',
        'saveAssignment'        => 'inventory.assign.customer',
        'assignByProduct'       => 'inventory.assign.product',
        'saveProductAssignment' => 'inventory.assign.product',
        'editAssignment'        => 'inventory.assignment.edit',
        'destroyAssignment'     => 'inventory.assignment.delete',
        'destroyAllAssignments' => 'inventory.assignment.delete',
        'searchCustomers'       => 'inventory.allocated.view',
        'customerProducts'      => 'inventory.allocated.view',
        'availableQuantity'     => 'inventory.allocated.view',
    ];

    protected StockAssignedModel $assignedModel;
    protected StockAllocation    $allocation;

    public function __construct()
    {
        $this->assignedModel = model(StockAssignedModel::class);
        $this->allocation    = new StockAllocation();
    }

    // ── List ─────────────────────────────────────────────

    public function index()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Allocated Stock';
        $this->data['invActivePage'] = 'allocated';
        $this->data['products']      = $this->loadProductHierarchy();
        $this->data['suppliers']     = $this->loadSuppliers();

        $this->data['canAssignCustomer'] = $this->userCan(InventoryPermissions::ASSIGN_CUSTOMER);
        $this->data['canAssignProduct']  = $this->userCan(InventoryPermissions::ASSIGN_PRODUCT);
        $this->data['canEdit']           = $this->userCan(InventoryPermissions::ASSIGNMENT_EDIT);
        $this->data['canDelete']         = $this->userCan(InventoryPermissions::ASSIGNMENT_DELETE);
        $this->data['canReturn']         = $this->userCan(InventoryPermissions::RETURN_CREATE);

        return view('\Modules\Inventory\Views\stock_release\index', $this->data);
    }

    /**
     * DataTables AJAX for allocated stock list.
     */
    public function list()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $params = $this->request->getPost();
        $result = $this->assignedModel->getAssignedDataForDataTable($params);

        return $this->jsonResponse($result);
    }

    // ── Assign by Customer ───────────────────────────────

    public function assignByCustomer(?int $leadId = null)
    {
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGN_CUSTOMER)) return $deny;

        $this->data['title']         = 'Assign Stock by Customer';
        $this->data['invActivePage'] = 'assign_customer';
        $this->data['products']      = $this->loadProductHierarchy();
        $this->data['leadId']        = $leadId;

        // If lead provided, pre-load customer data
        if ($leadId) {
            $this->data['customer'] = $this->db->table('leads l')
                ->select('l.*, sl.status, sl.quotation_approved, sl.agreement_approved')
                ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
                ->where('l.id', $leadId)
                ->get()->getRowArray();

            $this->data['customerProducts'] = $this->assignedModel->getCustomerProductsToAssign($leadId);
        }

        return view('\Modules\Inventory\Views\stock_release\assign_customer', $this->data);
    }

    /**
     * Save stock assignment (FIFO).
     * Consolidates CI3's duplicate assign_by_customer_post methods.
     */
    public function saveAssignment()
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGN_CUSTOMER)) return $deny;

        $post   = $this->request->getPost();
        $leadId = (int) ($post['lead_id'] ?? 0);

        if ($leadId <= 0) {
            return $this->jsonError('Please select a customer.');
        }

        // Parse product rows
        $products = [];
        $i = 1;
        while (isset($post["product_id_{$i}"])) {
            $pid = (int) ($post["product_id_{$i}"] ?? 0);
            $bid = (int) ($post["brand_id_{$i}"] ?? 0);
            $sid = (int) ($post["size_id_{$i}"] ?? 0);
            $mid = (int) ($post["model_id_{$i}"] ?? 0);
            $qty = (int) ($post["qty_{$i}"] ?? 0);

            if ($pid > 0 && $bid > 0 && $sid > 0 && $mid > 0 && $qty > 0) {
                $products[] = compact('pid', 'bid', 'sid', 'mid', 'qty');
            }
            $i++;
        }

        if (empty($products)) {
            return $this->jsonError('At least one product with quantity is required.');
        }

        // Validate each product
        $errors = [];
        foreach ($products as $idx => $p) {
            // Validate against sold quantity
            $soldValidation = $this->allocation->validateAgainstSoldQuantity(
                $leadId, $p['pid'], $p['bid'], $p['sid'], $p['mid'], $p['qty']
            );
            if (! $soldValidation['valid']) {
                $desc = $this->getVariantDescription($p['pid'], $p['bid'], $p['sid'], $p['mid']);
                $errors[] = "{$desc}: {$soldValidation['error']}";
                continue;
            }

            // Validate stock availability
            if (! $this->allocation->validateAvailability($p['pid'], $p['bid'], $p['sid'], $p['mid'], $p['qty'])) {
                $available = $this->allocation->getAvailableQuantity($p['pid'], $p['bid'], $p['sid'], $p['mid']);
                $desc = $this->getVariantDescription($p['pid'], $p['bid'], $p['sid'], $p['mid']);
                $errors[] = "{$desc}: Only {$available} available, requested {$p['qty']}.";
            }
        }

        if (! empty($errors)) {
            return $this->jsonError(implode('<br>', $errors));
        }

        // Execute FIFO allocation in transaction
        $db = $this->db;
        $db->transStart();

        try {
            foreach ($products as $p) {
                $plan = $this->allocation->buildAllocationPlan(
                    $p['pid'], $p['bid'], $p['sid'], $p['mid'], $p['qty']
                );

                $ids = $this->allocation->executeAllocationPlan(
                    $plan, $leadId,
                    $p['pid'], $p['bid'], $p['sid'], $p['mid'],
                    $this->userId
                );

                // Update remaining for each affected SOP
                foreach ($plan as $alloc) {
                    $this->updateRemaining($alloc['order_product_id']);
                }

                // Audit log
                $this->auditLog('assign', 'stock_assigned', $ids[0] ?? 0, [
                    'lead_id'  => $leadId,
                    'quantity' => $p['qty'],
                    'metadata' => ['product_id' => $p['pid'], 'brand_id' => $p['bid']],
                ]);
            }
        } catch (\RuntimeException $e) {
            $db->transRollback();
            return $this->jsonError($e->getMessage());
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Assignment failed. Please try again.');
        }

        $this->invalidateProductCache();

        return $this->jsonSuccess('Stock assigned successfully.');
    }

    // ── Assign by Product ────────────────────────────────

    public function assignByProduct()
    {
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGN_PRODUCT)) return $deny;

        $this->data['title']         = 'Assign Stock by Product';
        $this->data['invActivePage'] = 'assign_product';
        $this->data['products']      = $this->loadProductHierarchy();

        return view('\Modules\Inventory\Views\stock_release\assign_product', $this->data);
    }

    public function saveProductAssignment()
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGN_PRODUCT)) return $deny;

        $post = $this->request->getPost();

        $rules = [
            'lead_id'    => 'required|integer',
            'product_id' => 'required|integer',
            'brand_id'   => 'required|integer',
            'size_id'    => 'required|integer',
            'model_id'   => 'required|integer',
            'quantity'   => 'required|integer|greater_than[0]',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Validation failed.', $this->validator->getErrors());
        }

        $leadId = (int) $post['lead_id'];
        $pid    = (int) $post['product_id'];
        $bid    = (int) $post['brand_id'];
        $sid    = (int) $post['size_id'];
        $mid    = (int) $post['model_id'];
        $qty    = (int) $post['quantity'];

        // Use specific SOP ID if provided (assign from specific stock order)
        $sopId = (int) ($post['sop_id'] ?? 0);

        $db = $this->db;
        $db->transStart();

        if ($sopId > 0) {
            // Direct assignment to specific SOP row
            $sop = $db->table('inv_stock_order_products')
                ->where('id', $sopId)
                ->get()->getRow();

            if (! $sop || (int) $sop->remaining < $qty) {
                $db->transRollback();
                return $this->jsonError('Insufficient stock in this order.');
            }

            $db->table('inv_stock_assigned')->insert([
                'order_product_id' => $sopId,
                'lead_id'          => $leadId,
                'product_id'       => $pid,
                'brand_id'         => $bid,
                'size_id'          => $sid,
                'model_id'         => $mid,
                'assigned'         => $qty,
                'assigned_date'    => date('Y-m-d'),
                'assigned_by'      => $this->userId,
            ]);

            $this->updateRemaining($sopId);
        } else {
            // FIFO allocation
            try {
                $plan = $this->allocation->buildAllocationPlan($pid, $bid, $sid, $mid, $qty);
                $this->allocation->executeAllocationPlan($plan, $leadId, $pid, $bid, $sid, $mid, $this->userId);

                foreach ($plan as $alloc) {
                    $this->updateRemaining($alloc['order_product_id']);
                }
            } catch (\RuntimeException $e) {
                $db->transRollback();
                return $this->jsonError($e->getMessage());
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Assignment failed.');
        }

        $this->invalidateProductCache();
        $this->auditLog('assign_product', 'stock_assigned', $leadId, [
            'lead_id' => $leadId, 'quantity' => $qty,
        ]);

        return $this->jsonSuccess('Stock assigned successfully.');
    }

    // ── Edit Assignment ──────────────────────────────────

    public function editAssignment(int $leadId)
    {
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGNMENT_EDIT)) return $deny;

        $this->data['title']         = 'Edit Stock Assignment';
        $this->data['invActivePage'] = 'allocated';
        $this->data['leadId']        = $leadId;
        $this->data['products']    = $this->loadProductHierarchy();
        $this->data['assignments'] = $this->assignedModel->getAssignedDataGrouped($leadId);

        $this->data['customer'] = $this->db->table('leads l')
            ->select('l.*, sl.status')
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        return view('\Modules\Inventory\Views\stock_release\edit_assignment', $this->data);
    }

    // ── Delete Assignment ────────────────────────────────

    public function destroyAssignment(int $id)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGNMENT_DELETE)) return $deny;

        $assignment = $this->assignedModel->find($id);
        if (! $assignment) {
            return $this->jsonError('Assignment not found.');
        }

        if ((int) $assignment['slip_generated'] === 1) {
            return $this->jsonError('Cannot delete assignment that has a generated packing slip.');
        }

        $db = $this->db;
        $db->transStart();

        // Delete related returns first
        $db->table('inv_stock_returns')->where('assignment_id', $id)->delete();
        $this->assignedModel->delete($id);
        $this->updateRemaining((int) $assignment['order_product_id']);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Delete failed.');
        }

        $this->invalidateProductCache();
        $this->auditLog('delete_assignment', 'stock_assigned', $id, [
            'lead_id'          => (int) $assignment['lead_id'],
            'order_product_id' => (int) $assignment['order_product_id'],
            'quantity'         => (int) $assignment['assigned'],
        ]);

        return $this->jsonSuccess('Assignment deleted.');
    }

    public function destroyAllAssignments(int $leadId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::ASSIGNMENT_DELETE)) return $deny;

        $assignments = $this->assignedModel->where('lead_id', $leadId)->findAll();
        if (empty($assignments)) {
            return $this->jsonError('No assignments found for this customer.');
        }

        // Check for generated slips
        foreach ($assignments as $a) {
            if ((int) $a['slip_generated'] === 1) {
                return $this->jsonError('Cannot delete: some assignments have generated packing slips.');
            }
        }

        $db = $this->db;
        $db->transStart();

        $affectedSops = [];
        foreach ($assignments as $a) {
            $db->table('inv_stock_returns')->where('assignment_id', (int) $a['id'])->delete();
            $affectedSops[] = (int) $a['order_product_id'];
        }

        $this->assignedModel->where('lead_id', $leadId)->delete();

        // Clean packing slip temp data
        $db->table('inv_packingslip_data')->where('lead_id', $leadId)->delete();
        $db->table('inv_packingslip_files')->where('lead_id', $leadId)->delete();

        // Also clean from tbl_leads_files (doc_type=38)
        $db->table('tbl_leads_files')->where('lead_id', $leadId)->where('doc_type', 38)->delete();

        // Update remaining for all affected SOP rows
        foreach (array_unique($affectedSops) as $sopId) {
            $this->updateRemaining($sopId);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Delete failed.');
        }

        $this->invalidateProductCache();
        $this->auditLog('delete_all_assignments', 'stock_assigned', $leadId, ['lead_id' => $leadId]);

        return $this->jsonSuccess('All assignments for this customer deleted.');
    }

    // ── AJAX Helpers ─────────────────────────────────────

    /**
     * Live search customers for stock assignment.
     */
    public function searchCustomers()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $keyword = trim($this->request->getPost('keyword') ?? '');
        if (strlen($keyword) < 2) {
            return $this->jsonResponse(['error' => 'No', 'data' => []]);
        }

        $results = $this->db->table('leads l')
            ->select('
                l.id, l.ref_no, l.first_name, l.last_name, l.phone_no,
                l.address, sl.status,
                (SELECT COUNT(*) FROM inv_stock_assigned sa WHERE sa.lead_id = l.id) AS product_assigned
            ')
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
            ->where('sl.quotation_approved', 'Yes')
            ->where('sl.agreement_approved', 'Yes')
            ->groupStart()
                ->like('l.ref_no', $keyword)
                ->orLike('l.first_name', $keyword)
                ->orLike('l.last_name', $keyword)
                ->orLike('l.phone_no', $keyword)
                ->orLike('l.address', $keyword)
            ->groupEnd()
            ->limit(20)
            ->get()->getResultArray();

        return $this->jsonResponse(['error' => 'No', 'data' => $results]);
    }

    /**
     * Get products for a customer that need assignment.
     */
    public function customerProducts(int $leadId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $products = $this->assignedModel->getCustomerProductsToAssign($leadId);

        // Add available quantity for each product
        foreach ($products as &$p) {
            $p['available_qty'] = $this->allocation->getAvailableQuantity(
                (int) $p['product_id'], (int) $p['brand_id'],
                (int) $p['size_id'], (int) $p['model_id']
            );
        }

        return $this->jsonResponse(['error' => 'No', 'data' => $products]);
    }

    /**
     * Check available quantity for a product variant.
     */
    public function availableQuantity()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $pid = (int) $this->request->getPost('product_id');
        $bid = (int) $this->request->getPost('brand_id');
        $sid = (int) $this->request->getPost('size_id');
        $mid = (int) $this->request->getPost('model_id');

        $available = $this->allocation->getAvailableQuantity($pid, $bid, $sid, $mid);

        return $this->jsonResponse(['error' => 'No', 'available' => $available]);
    }
}

<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockAssignedModel;
use Modules\Inventory\Models\StockReturnModel;
use Modules\Inventory\Config\InventoryPermissions;

class ReturnStock extends BaseInventory
{
    public array $aclMap = [
        'index'       => 'inventory.return.view',
        'form'        => 'inventory.return.create',
        'save'        => 'inventory.return.create',
        'mismatch'    => 'inventory.mismatch.view',
        'mismatchList'=> 'inventory.mismatch.view',
    ];

    protected StockAssignedModel $assignedModel;
    protected StockReturnModel   $returnModel;

    public function __construct()
    {
        $this->assignedModel = model(StockAssignedModel::class);
        $this->returnModel   = model(StockReturnModel::class);
    }

    /**
     * Return stock index page.
     */
    public function index()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Return Stock';
        $this->data['invActivePage'] = 'returns';
        $this->data['canReturn']     = $this->userCan(InventoryPermissions::RETURN_CREATE);

        return view('\Modules\Inventory\Views\return_stock\index', $this->data);
    }

    /**
     * Return stock form for a specific lead's assignments.
     */
    public function form(int $leadId, int $assignmentId = 0)
    {
        if ($deny = $this->requirePermission(InventoryPermissions::RETURN_CREATE)) return $deny;

        $customer = $this->db->table('leads l')
            ->select('l.*, sl.status')
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (! $customer) {
            return redirect()->to(site_url('inventory/allocated'))->with('error', 'Customer not found.');
        }

        $assignments = $this->assignedModel->getAssignedDataForLead($leadId);

        // Add returnable qty for each assignment
        foreach ($assignments as &$a) {
            $a['returnable_qty'] = $this->returnModel->getReturnableQuantity((int) $a['id']);
            $a['returns']        = $this->returnModel->getByAssignment((int) $a['id']);
        }

        // Installation detail
        $installation = $this->db->table('tbl_installer_data id')
            ->select('id.*, ifl.name AS installer_name')
            ->join('tbl_installer_field ifl', 'ifl.id = id.installer_id', 'left')
            ->where('id.lead_id', $leadId)
            ->get()->getRowArray();

        $this->data['title']         = 'Return Stock';
        $this->data['invActivePage'] = 'returns';
        $this->data['customer']      = $customer;
        $this->data['assignments']  = $assignments;
        $this->data['installation'] = $installation;
        $this->data['leadId']       = $leadId;

        return view('\Modules\Inventory\Views\return_stock\form', $this->data);
    }

    /**
     * Save returned stock.
     * Fixes CI3 bug #12: properly groups by assignment_id (not ipid).
     */
    public function save()
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::RETURN_CREATE)) return $deny;

        $post = $this->request->getPost();

        $rules = [
            'received_by'   => 'required|max_length[150]',
            'received_date' => 'required|valid_date',
            'received_time' => 'required',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Validation failed.', $this->validator->getErrors());
        }

        // Parse return rows
        $returns = [];
        $i = 1;
        while (isset($post["assignment_id_{$i}"])) {
            $assignmentId = (int) ($post["assignment_id_{$i}"] ?? 0);
            $returnQty    = (int) ($post["return_qty_{$i}"] ?? 0);

            if ($assignmentId > 0 && $returnQty > 0) {
                $returns[] = [
                    'assignment_id' => $assignmentId,
                    'quantity'      => $returnQty,
                ];
            }
            $i++;
        }

        if (empty($returns)) {
            return $this->jsonError('No return quantities specified.');
        }

        // Validate each return
        $errors = [];
        foreach ($returns as $r) {
            $returnable = $this->returnModel->getReturnableQuantity($r['assignment_id']);
            if ($r['quantity'] > $returnable) {
                $errors[] = "Assignment #{$r['assignment_id']}: max returnable is {$returnable}, requested {$r['quantity']}.";
            }
        }

        if (! empty($errors)) {
            return $this->jsonError(implode('<br>', $errors));
        }

        $db = $this->db;
        $db->transStart();

        $leadId = 0;
        foreach ($returns as $r) {
            $assignment = $this->assignedModel->find($r['assignment_id']);
            if (! $assignment) {
                continue;
            }

            $leadId = (int) $assignment['lead_id'];

            $this->returnModel->insert([
                'assignment_id'   => $r['assignment_id'],
                'order_product_id' => (int) $assignment['order_product_id'],
                'quantity'         => $r['quantity'],
                'received_by'     => $post['received_by'],
                'received_date'   => $post['received_date'],
                'received_time'   => $post['received_time'],
                'remarks'         => $post['remarks'] ?? '',
                'created_by'      => $this->userId,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);

            // Update remaining (fixes CI3 bug: Return_stock override only set status)
            $this->updateRemaining((int) $assignment['order_product_id']);

            $this->auditLog('return', 'stock_return', $r['assignment_id'], [
                'lead_id'          => $leadId,
                'order_product_id' => (int) $assignment['order_product_id'],
                'quantity'         => $r['quantity'],
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Return failed. Please try again.');
        }

        $this->invalidateProductCache();

        return $this->jsonSuccess('Stock returned successfully.');
    }

    // ── Stock Mismatch ───────────────────────────────────

    public function mismatch()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Stock Mismatch';
        $this->data['invActivePage'] = 'mismatch';

        return view('\Modules\Inventory\Views\return_stock\mismatch', $this->data);
    }

    /**
     * DataTables AJAX for mismatch list.
     */
    public function mismatchList()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $mismatches = $this->assignedModel->getMismatchData();

        $params = $this->request->getPost();
        $total  = count($mismatches);

        // Search
        $search = $params['search']['value'] ?? '';
        if ($search !== '') {
            $search = strtolower($search);
            $mismatches = array_filter($mismatches, function ($r) use ($search) {
                return str_contains(strtolower($r['customer_name'] ?? ''), $search)
                    || str_contains(strtolower($r['ref_no'] ?? ''), $search);
            });
        }

        $filtered = count($mismatches);

        // Pagination
        $start  = (int) ($params['start'] ?? 0);
        $length = (int) ($params['length'] ?? 25);
        $mismatches = array_slice($mismatches, $start, $length > 0 ? $length : null);

        return $this->jsonResponse([
            'draw'            => (int) ($params['draw'] ?? 1),
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => array_values($mismatches),
        ]);
    }
}

<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\StockReturnModel;
use Modules\Inventory\Models\StockAssignmentModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class ReturnStock extends BaseInventory
{
    protected StockReturnModel     $returnModel;
    protected StockAssignmentModel $assignModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->returnModel = new StockReturnModel();
        $this->assignModel = new StockAssignmentModel();
    }

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::RETURN_VIEW)) return $denied;

        $this->data['title']         = 'Return Stock';
        $this->data['invActivePage'] = 'returns';

        return view('\Modules\Inventory\Views\return_stock\index', $this->data);
    }

    public function returnList()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $params = $this->request->getPost();
        return $this->response->setJSON($this->returnModel->getReturnListForDataTable($params));
    }

    public function form(int $id, int $leadId)
    {
        if ($denied = $this->requirePermission(Perm::RETURN_CREATE)) return $denied;

        $db = $this->db;

        // Fetch customer info
        $customer = $db->table('leads l')
            ->select('l.id, l.ref_no, l.first_name, l.last_name, l.phone_no, l.address')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        // Fetch sold products from lead_product_detail
        $soldProducts = $db->table('lead_product_detail lpd')
            ->select('lpd.product AS product_name, lpd.brand, lpd.size, lpd.model, lpd.product_no AS qty')
            ->where('lpd.lead_id', $leadId)
            ->get()->getResultArray();

        // Fetch assignments with returnable qty and return history
        $assignments = $db->table('tbl_stock_assignments sa')
            ->select('
                sa.id, sa.assigned, sa.assigned_date, sa.slip_generated,
                p.name AS product_name,
                pd.brand, pd.size, pd.model,
                soi.quantity AS soi_quantity, soi.remaining AS soi_remaining,
                so.invoice_no,
                COALESCE((SELECT SUM(sr.quantity) FROM tbl_stock_returns sr WHERE sr.assignment_id = sa.id), 0) AS returned_qty
            ')
            ->join('tbl_stock_order_items soi', 'soi.id = sa.order_item_id')
            ->join('tbl_stock_orders so', 'so.id = soi.order_id')
            ->join('tbl_product p', 'p.id = sa.product_id', 'left')
            ->join('product_detail pd', 'pd.pid = sa.product_id AND pd.pbid = sa.brand_id AND pd.psid = sa.size_id AND pd.pmid = sa.model_id', 'left')
            ->where('sa.lead_id', $leadId)
            ->orderBy('sa.id', 'ASC')
            ->get()->getResultArray();

        // Calculate returnable qty and fetch individual returns per assignment
        foreach ($assignments as &$a) {
            $a['returnable_qty'] = max(0, (int) $a['assigned'] - (int) $a['returned_qty']);
            $a['returns'] = $db->table('tbl_stock_returns')
                ->where('assignment_id', (int) $a['id'])
                ->orderBy('received_date', 'DESC')
                ->get()->getResultArray();
        }

        $this->data['title']         = 'Return Stock';
        $this->data['invActivePage'] = 'returns';
        $this->data['id']            = $id;
        $this->data['lead_id']       = $leadId;
        $this->data['customer']      = $customer;
        $this->data['soldProducts']  = $soldProducts;
        $this->data['assignments']   = $assignments;
        $this->data['username']      = $this->userName;

        return view('\Modules\Inventory\Views\return_stock\form', $this->data);
    }

    public function save()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::RETURN_CREATE)) return $denied;

        $post    = $this->request->getPost();
        $leadId  = (int) ($post['lead_id'] ?? 0);
        $returns = $post['return'] ?? [];

        if (empty($returns) || ! $leadId) {
            return $this->jsonError('Invalid request.');
        }

        $db = $this->db;
        $db->transStart();
        $processed = 0;

        foreach ($returns as $ret) {
            $qty = (int) ($ret['qty'] ?? 0);
            if ($qty <= 0) continue;

            $assignId = (int) ($ret['assignment_id'] ?? 0);
            if (! $assignId) continue;

            // Verify returnable quantity
            $returnable = $this->returnModel->getReturnableQuantity($assignId);
            if ($qty > $returnable) {
                $db->transRollback();
                return $this->jsonError('Return quantity exceeds returnable amount for assignment #' . $assignId);
            }

            // Get order_item_id from assignment
            $assignment = $db->table('tbl_stock_assignments')
                ->select('order_item_id')
                ->where('id', $assignId)
                ->get()->getRow();

            if (! $assignment) continue;

            $this->returnModel->insert([
                'assignment_id' => $assignId,
                'order_item_id' => (int) $assignment->order_item_id,
                'quantity'      => $qty,
                'return_reason' => $ret['reason'] ?? '',
                'condition'     => $ret['condition'] ?? 'good',
                'received_by'   => $ret['received_by'] ?? '',
                'received_date' => $ret['return_date'] ?? date('Y-m-d'),
                'received_time' => $ret['return_time'] ?? date('H:i'),
                'remarks'       => $ret['remarks'] ?? '',
                'status'        => 'pending',
                'created_by'    => $this->userId,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);

            // Recalculate remaining on the order item
            $this->updateRemaining((int) $assignment->order_item_id);
            $processed++;
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to process return.');
        }

        if ($processed === 0) {
            return $this->jsonError('No return quantities entered.');
        }

        $this->auditLog('return_create', 'return', $leadId, [
            'lead_id'  => $leadId,
            'metadata' => ['returns_processed' => $processed],
        ]);

        return $this->jsonSuccess('Return processed successfully. ' . $processed . ' item(s) returned.');
    }

    public function approve(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::RETURN_APPROVE)) return $denied;
        // TODO: Implement — update status, restock if good condition, write-off if damaged, ledger entry
        return $this->jsonError('Not implemented yet.');
    }

    public function reject(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::RETURN_APPROVE)) return $denied;
        // TODO: Implement — update status to rejected, audit log
        return $this->jsonError('Not implemented yet.');
    }

    public function mismatch()
    {
        if ($denied = $this->requirePermission(Perm::MISMATCH_VIEW)) return $denied;

        $this->data['title']         = 'Stock Mismatch';
        $this->data['invActivePage'] = 'mismatch';
        $this->data['canEdit']       = $this->userCan(Perm::ASSIGNMENT_EDIT);
        $this->data['canDelete']     = $this->userCan(Perm::ASSIGNMENT_DELETE);
        $this->data['canReturn']     = $this->userCan(Perm::RETURN_CREATE);

        return view('\Modules\Inventory\Views\return_stock\mismatch', $this->data);
    }

    public function mismatchList()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $params = $this->request->getPost();
        return $this->response->setJSON($this->assignModel->getMismatchDataForDataTable($params));
    }
}

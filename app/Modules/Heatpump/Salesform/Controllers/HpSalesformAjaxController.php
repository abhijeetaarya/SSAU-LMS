<?php

namespace Modules\Heatpump\Salesform\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Salesform\Models\HpSalesformModel;

/**
 * AJAX endpoints for HP salesform operations:
 * payments, extras, discounts, tasks, remarks, product cascade, commissions.
 */
class HpSalesformAjaxController extends HpBaseController
{
    protected HpSalesformModel $sfModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->sfModel = new HpSalesformModel();
    }

    // ─── Payment ────────────────────────────────────────────────────

    public function paymentForm()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId    = (int) $this->request->getPost('lead_id');
        $paymentId = (int) $this->request->getPost('payment_id');

        $payment = [];
        if ($paymentId > 0) {
            $payment = $this->hpDb->table('tbl_heatpump_payment')
                ->where(['id' => $paymentId, 'lead_id' => $leadId])
                ->get()->getRowArray() ?? [];
        }

        $data = [
            'leadId'         => $leadId,
            'payment'        => $payment,
            'paymentTypes'   => $this->hpDb->table('tbl_payment_type')->where('status', 1)->get()->getResultArray(),
            'paymentMethods' => $this->hpDb->table('tbl_payment_method')->where('status', 1)->get()->getResultArray(),
        ];

        return view('Modules\Heatpump\Salesform\Views\partials\payment_form', $data);
    }

    public function paymentSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $leadId    = (int) $this->request->getPost('lead_id');
        $paymentId = (int) $this->request->getPost('payment_id');
        $ctx       = $this->ctx();

        $data = [
            'lead_id'        => $leadId,
            'payment_type'   => (int) $this->request->getPost('payment_type'),
            'payment_amount' => (float) $this->request->getPost('payment_amount'),
            'fee'            => (float) ($this->request->getPost('fee') ?? 0),
            'payment_method' => $this->request->getPost('payment_method') ?: null,
            'payment_date'   => $this->request->getPost('payment_date') ?: null,
            'reference_no'   => $this->request->getPost('reference_no'),
            'remarks'        => $this->request->getPost('remarks'),
            'added_by'       => $ctx['user_id'],
        ];

        if ($paymentId > 0) {
            $this->hpDb->table('tbl_heatpump_payment')->where('id', $paymentId)->update($data);
            $msg = 'Payment updated.';
        } else {
            $this->hpDb->table('tbl_heatpump_payment')->insert($data);
            $msg = 'Payment added.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg]);
    }

    public function paymentDelete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $id = (int) $this->request->getPost('payment_id');
        $this->hpDb->table('tbl_heatpump_payment')->where('id', $id)->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => 'Deleted.']);
    }

    // ─── Extras ─────────────────────────────────────────────────────

    public function extraSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $this->hpDb->table('tbl_heatpump_post_extras_detail')->insert([
            'lead_id'       => (int) $this->request->getPost('lead_id'),
            'extra_type'    => $this->request->getPost('extra_type'),
            'extra_amount'  => (float) $this->request->getPost('extra_amount'),
            'is_chargeable' => $this->request->getPost('is_chargeable') ?? 'No',
            'added_by'      => $this->ctx()['user_id'],
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Extra added.']);
    }

    public function extraDelete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $this->hpDb->table('tbl_heatpump_post_extras_detail')
            ->where('id', (int) $this->request->getPost('id'))->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => 'Deleted.']);
    }

    // ─── Discounts ──────────────────────────────────────────────────

    public function discountSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $this->hpDb->table('tbl_heatpump_post_discount_detail')->insert([
            'lead_id'         => (int) $this->request->getPost('lead_id'),
            'discount_amount' => (float) $this->request->getPost('discount_amount'),
            'discount_reason' => $this->request->getPost('discount_reason'),
            'added_by'        => $this->ctx()['user_id'],
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Discount added.']);
    }

    public function discountDelete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $this->hpDb->table('tbl_heatpump_post_discount_detail')
            ->where('id', (int) $this->request->getPost('id'))->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => 'Deleted.']);
    }

    // ─── Tasks ──────────────────────────────────────────────────────

    public function taskComplete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $id          = (int) $this->request->getPost('id');
        $isCompleted = (int) $this->request->getPost('is_completed');
        $ctx         = $this->ctx();

        $update = ['is_completed' => $isCompleted];
        if ($isCompleted) {
            $update['completed_by'] = $ctx['user_id'];
            $update['completed_at'] = date('Y-m-d H:i:s');
        } else {
            $update['completed_by'] = null;
            $update['completed_at'] = null;
        }

        $this->hpDb->table('tbl_lead_tasks')->where('id', $id)->update($update);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Task updated.']);
    }

    // ─── Remarks ────────────────────────────────────────────────────

    public function remarkSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId  = (int) $this->request->getPost('lead_id');
        $type    = $this->request->getPost('type') ?? null;
        $remarks = trim($this->request->getPost('remarks') ?? '');

        if ($remarks === '') {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Remarks cannot be empty.'], 422);
        }

        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $leadId,
            'type'     => $type,
            'remarks'  => $remarks,
            'added_by' => $this->ctx()['user_id'],
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Remark added.']);
    }

    public function remarksList(int $leadId)
    {
        $remarks = $this->sfModel->remarks_list($leadId);
        return $this->response->setJSON(['status' => true, 'remarks' => $remarks]);
    }

    // ─── Commission ─────────────────────────────────────────────────

    public function commissionSave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $this->hpDb->table('tbl_sales_rep_payment')->insert([
            'lead_id'      => (int) $this->request->getPost('lead_id'),
            'paid_amount'  => (float) $this->request->getPost('paid_amount'),
            'payment_date' => $this->request->getPost('payment_date') ?: null,
            'remarks'      => $this->request->getPost('remarks'),
            'added_by'     => $this->ctx()['user_id'],
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Commission saved.']);
    }

    // ─── Product Cascade ────────────────────────────────────────────

    public function productBrands(int $pid)
    {
        return $this->response->setJSON($this->sfModel->product_brands($pid));
    }

    public function productSizes(int $pid, int $brandId)
    {
        return $this->response->setJSON($this->sfModel->product_sizes($pid, $brandId));
    }

    public function productModels(int $pid, int $brandId, int $sizeId)
    {
        return $this->response->setJSON($this->sfModel->product_models($pid, $brandId, $sizeId));
    }

    public function productDetail(int $pid, int $brandId, int $sizeId, int $modelId)
    {
        $detail = $this->sfModel->product_detail_row($pid, $brandId, $sizeId, $modelId);
        return $this->response->setJSON($detail ?? []);
    }

    // ─── Status Change ──────────────────────────────────────────────

    public function statusChange()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        if (! auth()->user()->can('heatpump.salesform.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $leadId     = (int) $this->request->getPost('lead_id');
        $caseStatus = (int) $this->request->getPost('case_status');
        $remarks    = trim($this->request->getPost('remarks') ?? '');
        $ctx        = $this->ctx();

        $this->hpDb->table('leads')->where('id', $leadId)->update(['case_status' => $caseStatus]);

        if ($remarks !== '') {
            $this->hpDb->table('tbl_remarks')->insert([
                'lead_id'  => $leadId,
                'type'     => 'status_change',
                'remarks'  => $remarks,
                'added_by' => $ctx['user_id'],
            ]);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Status updated.']);
    }
}

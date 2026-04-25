<?php

namespace Modules\Heatpump\Invoice\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Hermawan\DataTables\DataTable;
use Modules\Heatpump\Invoice\Models\HpInvoiceModel;

class HpInvoiceController extends HpBaseController
{
    protected HpInvoiceModel $invoiceModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->invoiceModel = new HpInvoiceModel();
    }

    /**
     * Invoice dashboard with tabs for Plumber / Electrician / Other.
     */
    public function dashboard()
    {
        $this->data['plumbers']     = $this->invoiceModel->plumbers();
        $this->data['electricians'] = $this->invoiceModel->electricians();
        $this->data['invoiceTypes'] = ['Plumber', 'Electrician', 'Product', 'Delivery', 'Extras', 'Other'];

        return view('Modules\Heatpump\Invoice\Views\dashboard', $this->data);
    }

    /**
     * DataTable AJAX endpoint.
     */
    public function datatable()
    {
        $filters = [
            'invoice_type' => $this->request->getPost('invoice_type'),
            'status'       => $this->request->getPost('status'),
            'is_verified'  => $this->request->getPost('is_verified'),
            'date_from'    => $this->request->getPost('date_from'),
            'date_to'      => $this->request->getPost('date_to'),
        ];

        $builder = $this->invoiceModel->invoiceQuery($filters);
        $builder->orderBy('i.created_at', 'DESC');

        return DataTable::of($builder)
            ->format('invoice_date', fn($v) => $v ? date_display($v) : '')
            ->format('due_date', fn($v) => $v ? date_display($v) : '')
            ->format('amount_inc_gst', fn($v) => '$' . number_format((float)$v, 2))
            ->format('total_paid', fn($v) => '$' . number_format((float)$v, 2))
            ->edit('status', function ($row) {
                $colors = ['New' => 'info', 'Partial paid' => 'warning', 'Paid' => 'success', 'Overdue' => 'danger'];
                $color  = $colors[$row->status] ?? 'secondary';
                return '<span class="badge bg-label-' . $color . '">' . esc($row->status) . '</span>';
            })
            ->edit('is_verified', function ($row) {
                return (int) $row->is_verified
                    ? '<i class="fas fa-check-circle text-success" title="Verified"></i>'
                    : '<i class="fas fa-clock text-muted" title="Pending"></i>';
            })
            ->add('actions', function ($row) {
                $actions = [];
                if (auth()->user()->can('heatpump.invoice.manage')) {
                    $actions[] = ['key' => 'edit',    'label' => 'Edit',    'icon' => 'icon-base fas fa-edit'];
                    $actions[] = ['key' => 'payment', 'label' => 'Payment', 'icon' => 'icon-base fas fa-credit-card'];
                    $actions[] = ['key' => 'verify',  'label' => (int) $row->is_verified ? 'Unverify' : 'Verify', 'icon' => 'icon-base fas fa-check'];
                    $actions[] = ['key' => 'delete',  'label' => 'Delete',  'icon' => 'icon-base fas fa-trash'];
                }
                return $actions;
            })
            ->add('_id', fn($row) => (int) ($row->id ?? 0))
            ->toJson(true);
    }

    /**
     * Summary KPIs.
     */
    public function summary()
    {
        if ($bad = $this->isAjaxCall()) return $bad;
        $totals = $this->invoiceModel->summaryTotals();
        return $this->jsonResponse(['error' => 'No', 'data' => $totals]);
    }

    /**
     * Invoice form (create/edit) — returned as HTML for offcanvas.
     */
    public function form()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $invoiceId = (int) ($this->request->getPost('invoice_id') ?? 0);
        $invoice   = [];

        if ($invoiceId > 0) {
            $invoice = $this->invoiceModel->invoiceDetail($invoiceId);
        }

        return view('Modules\Heatpump\Invoice\Views\partial\invoice_form', [
            'invoice'      => $invoice,
            'plumbers'     => $this->invoiceModel->plumbers(),
            'electricians' => $this->invoiceModel->electricians(),
            'invoiceTypes' => ['Plumber', 'Electrician', 'Product', 'Delivery', 'Extras', 'Other'],
        ]);
    }

    /**
     * Save (create/update) invoice.
     */
    public function save()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.invoice.manage')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $invoiceId = (int) ($this->request->getPost('invoice_id') ?? 0);
        $ctx       = $this->ctx();

        $rules = [
            'lead_id'        => 'required|integer',
            'invoice_type'   => 'required|max_length[30]',
            'invoice_amount' => 'required|decimal',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->validator->getErrors()], 422);
        }

        $invoiceAmount = (float) $this->request->getPost('invoice_amount');
        $gstAmount     = round($invoiceAmount / 11, 2);

        $data = [
            'lead_id'        => (int) $this->request->getPost('lead_id'),
            'invoice_type'   => $this->request->getPost('invoice_type'),
            'invoice_no'     => $this->request->getPost('invoice_no'),
            'invoice_amount' => $invoiceAmount,
            'gst_amount'     => $gstAmount,
            'amount_inc_gst' => $invoiceAmount,
            'invoice_date'   => $this->request->getPost('invoice_date') ?: null,
            'due_date'       => $this->request->getPost('due_date') ?: null,
            'remarks'        => $this->request->getPost('remarks'),
        ];

        $invoiceType = $data['invoice_type'];
        if ($invoiceType === 'Plumber') {
            $data['plumber_id']     = $this->request->getPost('plumber_id') ?: null;
            $data['electrician_id'] = null;
        } elseif ($invoiceType === 'Electrician') {
            $data['electrician_id'] = $this->request->getPost('electrician_id') ?: null;
            $data['plumber_id']     = null;
        } else {
            $data['plumber_id']     = null;
            $data['electrician_id'] = null;
        }

        if ($invoiceId > 0) {
            $this->invoiceModel->update($invoiceId, $data);
            $this->invoiceModel->recalcStatus($invoiceId);
            $msg = 'Invoice updated.';
        } else {
            $data['added_by'] = $ctx['user_id'];
            $data['status']   = 'New';
            $invoiceId = $this->invoiceModel->insert($data);
            $msg = 'Invoice created.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg, 'id' => $invoiceId]);
    }

    /**
     * Delete invoice.
     */
    public function deleteInvoice()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.invoice.manage')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $id = (int) $this->request->getPost('invoice_id');
        $this->hpDb->table('tbl_invoice_payment')->where('iid', $id)->delete();
        $this->invoiceModel->delete($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Invoice deleted.']);
    }

    /**
     * Toggle verification.
     */
    public function verify()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.invoice.manage')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $id      = (int) $this->request->getPost('invoice_id');
        $invoice = $this->invoiceModel->find($id);
        if (! $invoice) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $newVerified = (int) $invoice['is_verified'] ? 0 : 1;
        $this->invoiceModel->update($id, [
            'is_verified' => $newVerified,
            'verified_by' => $newVerified ? $this->ctx()['user_id'] : null,
            'verified_at' => $newVerified ? date('Y-m-d H:i:s') : null,
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => $newVerified ? 'Verified.' : 'Unverified.']);
    }

    /**
     * Payment form — returned as HTML.
     */
    public function paymentForm()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $invoiceId = (int) $this->request->getPost('invoice_id');
        $invoice   = $this->invoiceModel->invoiceDetail($invoiceId);
        $payments  = $this->invoiceModel->paymentList($invoiceId);

        // Fetch user names for payments from primary DB
        $primaryDb = db_connect('default');
        foreach ($payments as &$p) {
            $uid = (int) ($p['added_by'] ?? 0);
            $p['added_by_name'] = '';
            if ($uid > 0) {
                $u = $primaryDb->table('users_list')->select('alias_name')->where('id', $uid)->get()->getRowArray();
                $p['added_by_name'] = $u['alias_name'] ?? '';
            }
        }

        return view('Modules\Heatpump\Invoice\Views\partial\payment_form', [
            'invoice'  => $invoice,
            'payments' => $payments,
        ]);
    }

    /**
     * Record a payment against an invoice.
     */
    public function recordPayment()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.invoice.manage')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $invoiceId = (int) $this->request->getPost('invoice_id');
        $amount    = (float) $this->request->getPost('paid_amount');

        if ($invoiceId <= 0 || $amount <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid data'], 422);
        }

        $this->hpDb->table('tbl_invoice_payment')->insert([
            'iid'            => $invoiceId,
            'paid_amount'    => $amount,
            'payment_date'   => $this->request->getPost('payment_date') ?: date('Y-m-d'),
            'payment_method' => $this->request->getPost('payment_method'),
            'reference_no'   => $this->request->getPost('reference_no'),
            'added_by'       => $this->ctx()['user_id'],
        ]);

        $this->invoiceModel->recalcStatus($invoiceId);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Payment recorded.']);
    }

    /**
     * Delete a payment record.
     */
    public function deletePayment()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.invoice.manage')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $paymentId = (int) $this->request->getPost('payment_id');
        $invoiceId = (int) $this->request->getPost('invoice_id');

        $this->hpDb->table('tbl_invoice_payment')->where('id', $paymentId)->delete();
        $this->invoiceModel->recalcStatus($invoiceId);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Payment deleted.']);
    }

    /**
     * Upload invoice file to S3.
     */
    public function uploadFile()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $invoiceId = (int) $this->request->getPost('invoice_id');
        $file      = $this->request->getFile('file');

        if (! $file || ! $file->isValid()) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid file'], 422);
        }

        $newName = $file->getRandomName();
        $path    = 'uploads/hp-invoices/' . $newName;

        if (function_exists('upload_file_aws_s3')) {
            $url = upload_file_aws_s3($file->getTempName(), $path);
            $this->invoiceModel->update($invoiceId, ['file_path' => $url ?: $path]);
        } else {
            $file->move(WRITEPATH . 'uploads/hp-invoices', $newName);
            $this->invoiceModel->update($invoiceId, ['file_path' => $path]);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'File uploaded.']);
    }

    /**
     * Export invoices to Excel.
     */
    public function export()
    {
        $filters = [
            'invoice_type' => $this->request->getGet('invoice_type'),
            'status'       => $this->request->getGet('status'),
            'date_from'    => $this->request->getGet('date_from'),
            'date_to'      => $this->request->getGet('date_to'),
        ];

        $rows = $this->invoiceModel->invoiceQuery($filters)
            ->orderBy('i.created_at', 'DESC')
            ->get()->getResultArray();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $headers = ['Lead ID', 'Customer', 'Type', 'Invoice #', 'Amount', 'GST', 'Total', 'Date', 'Due Date', 'Status', 'Verified', 'Paid'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValueByColumnAndRow($i + 1, 1, $h);
        }

        $row = 2;
        foreach ($rows as $r) {
            $sheet->setCellValueByColumnAndRow(1, $row, $r['lead_id']);
            $sheet->setCellValueByColumnAndRow(2, $row, $r['customer_name'] ?? '');
            $sheet->setCellValueByColumnAndRow(3, $row, $r['invoice_type']);
            $sheet->setCellValueByColumnAndRow(4, $row, $r['invoice_no'] ?? '');
            $sheet->setCellValueByColumnAndRow(5, $row, $r['invoice_amount']);
            $sheet->setCellValueByColumnAndRow(6, $row, $r['gst_amount']);
            $sheet->setCellValueByColumnAndRow(7, $row, $r['amount_inc_gst']);
            $sheet->setCellValueByColumnAndRow(8, $row, $r['invoice_date'] ?? '');
            $sheet->setCellValueByColumnAndRow(9, $row, $r['due_date'] ?? '');
            $sheet->setCellValueByColumnAndRow(10, $row, $r['status']);
            $sheet->setCellValueByColumnAndRow(11, $row, (int) $r['is_verified'] ? 'Yes' : 'No');
            $sheet->setCellValueByColumnAndRow(12, $row, $r['total_paid'] ?? 0);
            $row++;
        }

        $fileName = 'HP_Invoices_' . date('Ymd') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}

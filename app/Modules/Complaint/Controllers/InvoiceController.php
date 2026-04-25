<?php

namespace Modules\Complaint\Controllers;

use App\Controllers\BaseController;
use Modules\Complaint\Models\WarrantyInvoiceModel;
use Modules\Complaint\Models\WarrantyModel;

class InvoiceController extends BaseController
{
    protected WarrantyInvoiceModel $invoiceModel;

    public function __construct()
    {
        $this->invoiceModel = new WarrantyInvoiceModel();
    }

    /**
     * GET /complaint/invoice/{id} — Preview.
     */
    public function preview(int $id)
    {
        $invoice = $this->invoiceModel->invoiceInfo($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        return view('\Modules\Complaint\Views\invoice\preview', array_merge($this->data, [
            'title'   => "Invoice #{$invoice['invoice_no']}",
            'invoice' => $invoice,
        ]));
    }

    /**
     * GET /complaint/invoice/download/{id} — Generate PDF.
     */
    public function download(int $id)
    {
        $invoice = $this->invoiceModel->invoiceInfo($id);
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        $html = view('\Modules\Complaint\Views\invoice\pdf_content', ['invoice' => $invoice, 'appConfig' => $this->data['appConfig']]);

        $mpdf = new \Mpdf\Mpdf(['tempDir' => WRITEPATH . 'tmp', 'format' => 'A4', 'margin_top' => 20, 'margin_bottom' => 20]);
        $mpdf->WriteHTML($html);

        $fileName = "Invoice_{$invoice['invoice_no']}.pdf";
        $tmpPath  = WRITEPATH . "tmp/{$fileName}";
        $mpdf->Output($tmpPath, 'F');

        $content = file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$fileName}\"")
            ->setBody($content);
    }

    /**
     * POST /complaint/invoice/save — Create or update invoice.
     */
    public function save()
    {
        $ctx = $this->ctx();
        $id  = (int)$this->request->getPost('invoice_id');
        $wid = (int)$this->request->getPost('warranty_id');

        $data = [
            'wid'            => $wid,
            'invoice_no'     => trim($this->request->getPost('invoice_no') ?? ''),
            'invoice_amount' => (float)$this->request->getPost('invoice_amount'),
            'gst_amount'     => (float)$this->request->getPost('gst_amount'),
            'total_amount'   => (float)$this->request->getPost('total_amount'),
            'invoice_date'   => $this->request->getPost('invoice_date') ?: null,
        ];

        if ($id > 0) {
            $ok = $this->invoiceModel->update($id, $data);
            $msg = 'Invoice updated.';
        } else {
            $data['added_by'] = $ctx['user_id'];
            $data['added_on'] = date('Y-m-d H:i:s');
            $id = (int)$this->invoiceModel->insert($data, true);
            $ok = $id > 0;
            $msg = 'Invoice created.';
        }

        return $this->response->setJSON([
            'error'            => $ok ? 'No' : 'Yes',
            'message'          => $ok ? $msg : 'Failed.',
            'invoice_id'       => $id,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /complaint/invoice/delete
     */
    public function delete()
    {
        $id = (int)$this->request->getPost('invoice_id');
        $ok = $this->invoiceModel->delete($id);

        return $this->response->setJSON([
            'error'            => $ok ? 'No' : 'Yes',
            'message'          => $ok ? 'Invoice deleted.' : 'Failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /complaint/invoice/send-email
     */
    public function sendEmail()
    {
        $ctx = $this->ctx();
        $id  = (int)$this->request->getPost('invoice_id');
        $to  = trim($this->request->getPost('to') ?? '');

        $invoice = $this->invoiceModel->invoiceInfo($id);
        if (!$invoice || !$to) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invoice or email missing.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        try {
            $dataService = new \App\Services\MailDataService();
            $vars = $dataService->forLead((int)$invoice['lead_id']);

            $vars['invoice'] = [
                'invoice_no'     => $invoice['invoice_no'],
                'total_amount'   => number_format((float)$invoice['total_amount'], 2),
                'invoice_date'   => $invoice['invoice_date'] ?? '',
                'ticket_no'      => $invoice['ticket_no'] ?? '',
                'customer_name'  => $invoice['customer_name'] ?? '',
            ];

            (new \App\Services\MailService())->send([
                'sync'          => true,
                'template_code' => 'WARRANTY_INVOICE',
                'to'            => [$to],
                'vars'          => $vars,
                'lead_id'       => $invoice['lead_id'],
                'sent_by'       => $ctx['user_id'],
            ]);

            $this->invoiceModel->update($id, [
                'email_send'    => 'Yes',
                'email_send_on' => date('Y-m-d H:i:s'),
                'email_send_by' => $ctx['user_id'],
            ]);

            return $this->response->setJSON(['error' => 'No', 'message' => 'Invoice emailed.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Email failed: ' . $e->getMessage(), 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }
    }
}

<?php

namespace Modules\Invoice\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class CustomerInvoiceController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * GET /invoice/{lead_id}
     * Invoice preview page — editable bill_to, date, due_date
     */
    public function preview(int $leadId)
    {
        $db = db_connect();

        $lead = (new \Modules\Salesform\Models\SalesformModel())->lead_information($leadId);
        if (!$lead) return redirect()->back()->with('error', 'Lead not found.');

        $payment = (new \Modules\Salesform\Models\PaymentModel())->payment_detail($leadId);

        // Products for selected system
        $selectedSystem = (int)($lead['selected_system'] ?? 0);
        $products = [];
        if ($selectedSystem > 0) {
            $products = $db->table('lead_product_detail lpd')
                ->select('lpd.*, p.name as product_name')
                ->join('tbl_product p', 'p.id = lpd.pid', 'left')
                ->where('lpd.lead_id', $leadId)
                ->where('lpd.sid', $selectedSystem)
                ->get()->getResultArray();
        }

        // Previous invoices
        $invoices = $db->table('tbl_customer_invoice_log cil')
            ->select('cil.*, u.alias_name as sent_by_name')
            ->join('users_list u', 'u.id = cil.send_by', 'left')
            ->where('cil.lead_id', $leadId)
            ->orderBy('cil.id', 'DESC')
            ->get()->getResultArray();

        // Next invoice number
        $lastInv = $db->table('tbl_customer_invoice_log')
            ->selectMax('id')
            ->get()->getRowArray();
        $nextNo = 'INV-' . str_pad(((int)($lastInv['id'] ?? 0)) + 1, 5, '0', STR_PAD_LEFT);

        $custName    = trim(($lead['title'] ?? '') . ' ' . ($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
        $custAddress = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));

        $this->data['title']       = 'Invoice — #' . $leadId;
        $this->data['lead']        = $lead;
        $this->data['payment']     = $payment;
        $this->data['products']    = $products;
        $this->data['invoices']    = $invoices;
        $this->data['nextNo']      = $nextNo;
        $this->data['custName']    = $custName;
        $this->data['custAddress'] = $custAddress;
        $this->data['leadId']      = $leadId;

        return view('\Modules\Invoice\Views\preview', $this->data);
    }

    /**
     * POST /invoice/{lead_id}/generate
     * Generate PDF invoice, upload to S3, log to tbl_customer_invoice_log
     */
    public function generate(int $leadId)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $billTo     = trim($this->request->getPost('bill_to') ?? '');
        $invoiceDate= trim($this->request->getPost('invoice_date') ?? '');
        $dueDate    = trim($this->request->getPost('due_date') ?? '');

        if (!$billTo || !$invoiceDate) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Bill To and Invoice Date are required.']);
        }

        $db      = db_connect();
        $lead    = (new \Modules\Salesform\Models\SalesformModel())->lead_information($leadId);
        $payment = (new \Modules\Salesform\Models\PaymentModel())->payment_detail($leadId);

        if (!$lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
        }

        $selectedSystem = (int)($lead['selected_system'] ?? 0);
        $products = [];
        if ($selectedSystem > 0) {
            $products = $db->table('lead_product_detail lpd')
                ->select('lpd.*, p.name as product_name')
                ->join('tbl_product p', 'p.id = lpd.pid', 'left')
                ->where('lpd.lead_id', $leadId)
                ->where('lpd.sid', $selectedSystem)
                ->get()->getResultArray();
        }

        // Generate invoice number
        $lastInv = $db->table('tbl_customer_invoice_log')->selectMax('id')->get()->getRowArray();
        $invoiceNo = 'INV-' . str_pad(((int)($lastInv['id'] ?? 0)) + 1, 5, '0', STR_PAD_LEFT);

        $totalAmount = (float)($payment['total_sale_price'] ?? 0);

        $custAddress = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));

        // Render PDF HTML
        $html = view('\Modules\Invoice\Views\pdf_content', [
            'appConfig'   => $this->data['appConfig'] ?? model('\Modules\Master\Models\AppSettingModel')->find(1),
            'lead'        => $lead,
            'payment'     => $payment,
            'products'    => $products,
            'invoiceNo'   => $invoiceNo,
            'billTo'      => $billTo,
            'billAddress' => $custAddress,
            'invoiceDate' => $invoiceDate,
            'dueDate'     => $dueDate,
            'totalAmount' => $totalAmount,
        ]);

        // Generate PDF with mPDF
        try {
            $mpdf = new \Mpdf\Mpdf([
                'tempDir'       => WRITEPATH . 'tmp',
                'format'        => 'A4',
                'margin_top'    => 15,
                'margin_bottom' => 15,
                'margin_left'   => 15,
                'margin_right'  => 15,
            ]);
            $mpdf->WriteHTML($html);

            $tmpPath = WRITEPATH . 'tmp/inv_' . $leadId . '_' . time() . '.pdf';
            $mpdf->Output($tmpPath, 'F');

            // Upload to S3
            $s3       = service('s3');
            $fileName = "invoice_{$leadId}_{$invoiceNo}.pdf";
            $result   = $s3->upload($tmpPath, $fileName, "invoices/{$leadId}");

            @unlink($tmpPath);

            if (empty($result['status'])) {
                log_message('error', 'Invoice S3 upload failed: ' . json_encode($result) . ' | tmpPath: ' . $tmpPath . ' | exists: ' . (file_exists($tmpPath) ? 'yes' : 'no') . ' | size: ' . (file_exists($tmpPath) ? filesize($tmpPath) : 0));
                @unlink($tmpPath);
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to upload PDF: ' . ($result['error'] ?? 'Unknown error')]);
            }

            $fileUrl = $result['url'];

            // Log to DB
            $db->table('tbl_customer_invoice_log')->insert([
                'lead_id'      => $leadId,
                'invoice_no'   => $invoiceNo,
                'bill_to'      => $billTo,
                'invoice_date' => $invoiceDate,
                'due_date'     => $dueDate ?: null,
                'total_amount' => $totalAmount,
                'invoice_file' => $fileUrl,
                'send_by'      => (int)user_id(),
                'send_at'      => date('Y-m-d H:i:s'),
            ]);

            return $this->jsonResponse([
                'error'      => 'No',
                'message'    => "Invoice {$invoiceNo} generated successfully.",
                'invoice_no' => $invoiceNo,
                'file_url'   => $fileUrl,
            ]);

        } catch (\Throwable $e) {
            log_message('error', 'Invoice generation failed: ' . $e->getMessage());
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'PDF generation failed: ' . $e->getMessage()]);
        }
    }

    /**
     * POST /invoice/{lead_id}/send
     * Generate PDF, upload to S3, save to DB, email to customer
     */
    public function send(int $leadId)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $billTo      = trim($this->request->getPost('bill_to') ?? '');
        $invoiceDate = trim($this->request->getPost('invoice_date') ?? '');
        $dueDate     = trim($this->request->getPost('due_date') ?? '');

        if (!$billTo || !$invoiceDate) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Bill To and Invoice Date are required.']);
        }

        $db      = db_connect();
        $lead    = (new \Modules\Salesform\Models\SalesformModel())->lead_information($leadId);
        $payment = (new \Modules\Salesform\Models\PaymentModel())->payment_detail($leadId);

        if (!$lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
        }

        $customerEmail = $lead['email'] ?? '';
        if (empty($customerEmail)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Customer email is not available.']);
        }

        $selectedSystem = (int)($lead['selected_system'] ?? 0);
        $products = [];
        if ($selectedSystem > 0) {
            $products = $db->table('lead_product_detail lpd')
                ->select('lpd.*, p.name as product_name')
                ->join('tbl_product p', 'p.id = lpd.pid', 'left')
                ->where('lpd.lead_id', $leadId)
                ->where('lpd.sid', $selectedSystem)
                ->get()->getResultArray();
        }

        // Generate invoice number
        $lastInv = $db->table('tbl_customer_invoice_log')->selectMax('id')->get()->getRowArray();
        $invoiceNo = 'INV-' . str_pad(((int)($lastInv['id'] ?? 0)) + 1, 5, '0', STR_PAD_LEFT);
        $totalAmount = (float)($payment['total_sale_price'] ?? 0);
        $custAddress = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));
        $custName    = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
        $appConfig   = model('\Modules\Master\Models\AppSettingModel')->find(1);
        $companyName = $appConfig->company_name ?? 'Start Solar';

        // Render PDF
        $html = view('\Modules\Invoice\Views\pdf_content', [
            'appConfig'   => $appConfig,
            'lead'        => $lead,
            'payment'     => $payment,
            'products'    => $products,
            'invoiceNo'   => $invoiceNo,
            'billTo'      => $billTo,
            'billAddress' => $custAddress,
            'invoiceDate' => $invoiceDate,
            'dueDate'     => $dueDate,
            'totalAmount' => $totalAmount,
        ]);

        try {
            $mpdf = new \Mpdf\Mpdf([
                'tempDir'       => WRITEPATH . 'tmp',
                'format'        => 'A4',
                'margin_top'    => 15,
                'margin_bottom' => 15,
                'margin_left'   => 15,
                'margin_right'  => 15,
            ]);
            $mpdf->WriteHTML($html);

            $tmpPath = WRITEPATH . 'tmp/inv_' . $leadId . '_' . time() . '.pdf';
            $mpdf->Output($tmpPath, 'F');

            // Upload to S3
            $s3       = service('s3');
            $fileName = "invoice_{$leadId}_{$invoiceNo}.pdf";
            $result   = $s3->upload($tmpPath, $fileName, "invoices/{$leadId}");

            if (empty($result['status'])) {
                log_message('error', 'Invoice send S3 upload failed: ' . json_encode($result) . ' | tmpPath: ' . $tmpPath . ' | exists: ' . (file_exists($tmpPath) ? 'yes' : 'no'));
                @unlink($tmpPath);
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to upload PDF: ' . ($result['error'] ?? 'Unknown error')]);
            }

            $fileUrl = $result['url'];

            // Save to DB
            $db->table('tbl_customer_invoice_log')->insert([
                'lead_id'      => $leadId,
                'invoice_no'   => $invoiceNo,
                'bill_to'      => $billTo,
                'invoice_date' => $invoiceDate,
                'due_date'     => $dueDate ?: null,
                'total_amount' => $totalAmount,
                'invoice_file' => $fileUrl,
                'send_by'      => (int)user_id(),
                'send_at'      => date('Y-m-d H:i:s'),
            ]);

            // Send email with PDF attachment using template
            helper('security_helper');
            $mailData = (new \App\Services\MailDataService())->forLead($leadId);
            $mailData['invoice'] = [
                'no'       => $invoiceNo,
                'date'     => date('d M Y', strtotime($invoiceDate)),
                'due_date' => $dueDate ? date('d M Y', strtotime($dueDate)) : '',
                'amount'   => '$' . number_format($totalAmount, 2),
            ];

            (new \App\Services\MailService())->send([
                'template_code' => 'INVOICE_SENT',
                'to'            => [$customerEmail],
                'vars'          => $mailData,
                'lead_id'       => $leadId,
                'attachments'   => [['path' => $tmpPath, 'name' => $fileName]],
                'sync'          => true,
            ]);

            @unlink($tmpPath);

            // Log remark
            $senderName = auth()->user()->alias_name ?? 'System';
            $db->table('tbl_lead_remarks')->insert([
                'lead_id'    => $leadId,
                'type'       => 'remarks_for_all',
                'remarks'    => "Invoice {$invoiceNo} sent to {$customerEmail} by {$senderName}.",
                'added_by'   => (int)user_id()
            ]);

            return $this->jsonResponse([
                'error'      => 'No',
                'message'    => "Invoice sent to {$customerEmail}.",
                'invoice_no' => $invoiceNo,
                'sent_to'    => $customerEmail,
                'file_url'   => $fileUrl,
            ]);

        } catch (\Throwable $e) {
            log_message('error', 'Invoice send failed: ' . $e->getMessage());
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed: ' . $e->getMessage()]);
        }
    }

    /**
     * POST /invoice/{lead_id}/download
     * Generate PDF and stream to browser (download only, not saved)
     */
    public function downloadPdf(int $leadId)
    {
        $billTo      = trim($this->request->getPost('bill_to') ?? '');
        $invoiceDate = trim($this->request->getPost('invoice_date') ?? '');
        $dueDate     = trim($this->request->getPost('due_date') ?? '');

        if (!$billTo || !$invoiceDate) {
            return redirect()->back()->with('error', 'Bill To and Invoice Date are required.');
        }

        $db      = db_connect();
        $lead    = (new \Modules\Salesform\Models\SalesformModel())->lead_information($leadId);
        $payment = (new \Modules\Salesform\Models\PaymentModel())->payment_detail($leadId);

        if (!$lead) {
            return redirect()->back()->with('error', 'Lead not found.');
        }

        $selectedSystem = (int)($lead['selected_system'] ?? 0);
        $products = [];
        if ($selectedSystem > 0) {
            $products = $db->table('lead_product_detail lpd')
                ->select('lpd.*, p.name as product_name')
                ->join('tbl_product p', 'p.id = lpd.pid', 'left')
                ->where('lpd.lead_id', $leadId)
                ->where('lpd.sid', $selectedSystem)
                ->get()->getResultArray();
        }

        $invoiceNo   = 'DRAFT-' . $leadId;
        $totalAmount = (float)($payment['total_sale_price'] ?? 0);
        $custAddress = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));

        $html = view('\Modules\Invoice\Views\pdf_content', [
            'appConfig'   => model('\Modules\Master\Models\AppSettingModel')->find(1),
            'lead'        => $lead,
            'payment'     => $payment,
            'products'    => $products,
            'invoiceNo'   => $invoiceNo,
            'billTo'      => $billTo,
            'billAddress' => $custAddress,
            'invoiceDate' => $invoiceDate,
            'dueDate'     => $dueDate,
            'totalAmount' => $totalAmount,
        ]);

        try {
            $mpdf = new \Mpdf\Mpdf([
                'tempDir'       => WRITEPATH . 'tmp',
                'format'        => 'A4',
                'margin_top'    => 15,
                'margin_bottom' => 15,
                'margin_left'   => 15,
                'margin_right'  => 15,
            ]);
            $mpdf->WriteHTML($html);

            $custName = trim(($lead['first_name'] ?? '') . '_' . ($lead['last_name'] ?? ''));
            $fileName = "Invoice_{$custName}_{$leadId}.pdf";

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->setBody($mpdf->Output('', 'S'));

        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * GET /invoice/{lead_id}/view/{invoice_id}
     */
    public function download(int $leadId, int $invoiceId)
    {
        $inv = db_connect()->table('tbl_customer_invoice_log')
            ->where('id', $invoiceId)
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        if (!$inv || empty($inv['invoice_file'])) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }

        return redirect()->to($inv['invoice_file']);
    }

    /**
     * GET /invoice/{lead_id}/history
     * AJAX — returns invoice list JSON
     */
    public function history(int $leadId)
    {
        $rows = db_connect()->table('tbl_customer_invoice_log cil')
            ->select('cil.*, u.alias_name as sent_by_name')
            ->join('users_list u', 'u.id = cil.send_by', 'left')
            ->where('cil.lead_id', $leadId)
            ->orderBy('cil.id', 'DESC')
            ->get()->getResultArray();

        return $this->response->setJSON(['error' => 'No', 'invoices' => $rows]);
    }
}

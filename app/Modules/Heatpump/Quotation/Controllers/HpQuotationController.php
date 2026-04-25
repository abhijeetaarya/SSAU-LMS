<?php

namespace Modules\Heatpump\Quotation\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Quotation\Models\HpQuotationModel;
use Modules\Heatpump\Quotation\Services\HpQuotationPdfService;

class HpQuotationController extends HpBaseController
{
    protected HpQuotationModel $qModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->qModel = new HpQuotationModel();
    }

    /**
     * Preview quotation in browser.
     */
    public function preview(int $leadId)
    {
        $lead = $this->qModel->quotation_data($leadId);
        if (! $lead) {
            return redirect()->to(base_url('hp/leads'))->with('error', 'Lead not found.');
        }

        return view('Modules\Heatpump\Quotation\Views\preview', array_merge($this->data, [
            'lead'        => $lead,
            'leadId'      => $leadId,
            'approvalUrl' => base_url('hp-customer/approval/' . $this->qModel->encryptLeadId($leadId)),
        ]));
    }

    /**
     * Download quotation as PDF.
     */
    public function download(int $leadId)
    {
        $pdfService = new HpQuotationPdfService();
        $result     = $pdfService->generate($leadId);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $result['file_name'] . '"')
            ->setBody(file_get_contents($result['file_path']));
    }

    /**
     * Compose email to send quotation (GET).
     */
    public function composeSend(int $leadId)
    {
        $lead = $this->qModel->quotation_data($leadId);
        if (! $lead) {
            return redirect()->back()->with('error', 'Lead not found.');
        }

        $approvalUrl = base_url('hp-customer/approval/' . $this->qModel->encryptLeadId($leadId));

        return view('Modules\Heatpump\Quotation\Views\compose_send', array_merge($this->data, [
            'lead'        => $lead,
            'leadId'      => $leadId,
            'approvalUrl' => $approvalUrl,
        ]));
    }

    /**
     * Send quotation email (POST).
     */
    public function sendQuotation(int $leadId)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $lead = $this->qModel->quotation_data($leadId);
        if (! $lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found'], 404);
        }

        $toEmail = $this->request->getPost('to_email') ?: ($lead['email'] ?? '');
        $subject = $this->request->getPost('subject') ?: 'Your Heatpump Quotation';
        $body    = $this->request->getPost('body') ?: '';

        if (empty($toEmail)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Email address required'], 422);
        }

        // Generate PDF
        $pdfService = new HpQuotationPdfService();
        $result     = $pdfService->generate($leadId);

        // Send email
        $sent = send_mail($toEmail, $subject, $body, [
            ['path' => $result['file_path'], 'name' => $result['file_name']],
        ]);

        // Update lead
        $this->hpDb->table('leads')->where('id', $leadId)->update([
            'quotation_sent_on' => date('Y-m-d'),
        ]);

        // Add remark
        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $leadId,
            'type'     => 'quotation',
            'remarks'  => 'Quotation sent to ' . $toEmail,
            'added_by' => $this->ctx()['user_id'],
        ]);

        // Clean up temp PDF
        if (file_exists($result['file_path'])) {
            @unlink($result['file_path']);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => $sent ? 'Quotation sent successfully.' : 'Email queued.',
        ]);
    }
}

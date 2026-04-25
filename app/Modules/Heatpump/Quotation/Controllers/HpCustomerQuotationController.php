<?php

namespace Modules\Heatpump\Quotation\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Quotation\Models\HpQuotationModel;
use Modules\Heatpump\Quotation\Services\HpQuotationPdfService;

/**
 * Public controller — no authentication required.
 * Customer views and approves quotation via encrypted URL.
 */
class HpCustomerQuotationController extends Controller
{
    protected HpQuotationModel $qModel;
    protected $hpDb;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->qModel = new HpQuotationModel();
        $this->hpDb   = db_connect('heatpump');
    }

    /**
     * Customer views quotation (public page).
     */
    public function view(string $encryptedId)
    {
        $leadId = $this->qModel->decryptLeadId($encryptedId);
        if (! $leadId) {
            return view('Modules\Heatpump\Quotation\Views\customer\invalid');
        }

        $lead = $this->qModel->quotation_data($leadId);
        if (! $lead) {
            return view('Modules\Heatpump\Quotation\Views\customer\invalid');
        }

        // Check if already approved
        if (($lead['approved_by_customer'] ?? '') === 'Yes') {
            return view('Modules\Heatpump\Quotation\Views\customer\already_approved', [
                'lead' => $lead,
            ]);
        }

        return view('Modules\Heatpump\Quotation\Views\customer\view', [
            'lead'        => $lead,
            'encryptedId' => $encryptedId,
        ]);
    }

    /**
     * Customer approves quotation with signature.
     */
    public function approve(string $encryptedId)
    {
        $leadId = $this->qModel->decryptLeadId($encryptedId);
        if (! $leadId) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Yes', 'message' => 'Invalid link']);
        }

        $lead = $this->qModel->quotation_data($leadId);
        if (! $lead) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Yes', 'message' => 'Lead not found']);
        }

        $signerName    = $this->request->getPost('signer_name');
        $signatureData = $this->request->getPost('signature_image');

        if (empty($signerName) || empty($signatureData)) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Yes', 'message' => 'Name and signature are required',
            ]);
        }

        // Update lead as approved
        $this->hpDb->table('leads')->where('id', $leadId)->update([
            'approved_by_customer' => 'Yes',
            'approved_on'          => date('Y-m-d'),
            'feedback'             => 'Close',
            'output'               => 1,
            'reason'               => 15,
        ]);

        // Generate signed PDF with approval page
        $pdfService = new HpQuotationPdfService();
        $result = $pdfService->generate($leadId, [
            'name'  => $signerName,
            'image' => $signatureData,
            'date'  => date('Y-m-d H:i:s'),
        ]);

        // Store signed PDF in lead files
        if (file_exists($result['file_path'])) {
            // Upload to S3 if available, otherwise keep local
            $this->hpDb->table('tbl_leads_files')->insert([
                'lead_id'   => $leadId,
                'file_name' => $result['file_name'],
                'file_path' => $result['file_path'],
            ]);
        }

        // Add remark
        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $leadId,
            'type'     => 'quotation_approved',
            'remarks'  => "Quotation approved by {$signerName}",
        ]);

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'Quotation approved successfully. Thank you!',
        ]);
    }

    /**
     * Customer declines quotation.
     */
    public function reject(string $encryptedId)
    {
        $leadId = $this->qModel->decryptLeadId($encryptedId);
        if (! $leadId) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Yes', 'message' => 'Invalid link']);
        }

        $reason = $this->request->getPost('reason') ?? 'Customer declined';

        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $leadId,
            'type'     => 'quotation_rejected',
            'remarks'  => 'Quotation declined: ' . $reason,
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Thank you for your response.']);
    }
}

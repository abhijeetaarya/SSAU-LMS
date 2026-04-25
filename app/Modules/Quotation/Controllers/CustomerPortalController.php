<?php

namespace Modules\Quotation\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Customer Portal - accessible via encrypted lead_id URL.
 * Shows: Quotation status, documents, installation progress, payments.
 */
class CustomerPortalController extends Controller
{
    protected $request;
    protected $helpers = ['security_helper', 'global_helper'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['security_helper', 'global_helper']);
    }

    public function index(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        $db = db_connect();

        // Lead info
        $lead = $db->table('leads l')
            ->select("l.id, l.first_name, l.last_name, CONCAT_WS(' ', l.title, l.first_name, l.last_name) AS customer_name, l.email, l.phone_no, l.address, l.suburb, l.state, l.postcode, l.feedback")
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (!$lead) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);

        // Sale lead
        $saleLead = $db->table('tbl_sale_lead sl')
            ->select('sl.*, cs.case_status AS status_name')
            ->join('tbl_case_status cs', 'cs.id = sl.status', 'left')
            ->where('sl.lead_id', $leadId)
            ->get()->getRowArray();

        // Installation progress milestones
        $milestones = $this->buildMilestones($saleLead ?? []);

        // Documents by category
        $documents = $this->getDocuments($db, $leadId);

        // Payments
        $payments = $db->table('tbl_lead_payment_detail')
            ->where('lead_id', $leadId)
            ->orderBy('invoice_date', 'DESC')
            ->get()->getResultArray();

        // Savings KPI (from OpenSolar)
        $savings = $db->table('opensolar_kpi_summary')
            ->where('lead_id', $leadId)
            ->orderBy('system_size_kw', 'DESC')
            ->get()->getRowArray();

        // Document upload categories (active categories with sample images)
        $docCategories = $db->table('tbl_doc_cat')
            ->select('id, name, sample_image')
            ->where('status', 1)
            ->orderBy('name')
            ->get()->getResultArray();

        // Count uploaded files per category for this lead
        $uploadedCounts = [];
        $uploadedRows = $db->table('tbl_leads_files')
            ->select('doc_type, COUNT(*) as cnt')
            ->where('lead_id', $leadId)
            ->where('status', 1)
            ->groupBy('doc_type')
            ->get()->getResultArray();
        foreach ($uploadedRows as $r) {
            $uploadedCounts[(int)$r['doc_type']] = (int)$r['cnt'];
        }

        // Consent instances for this lead
        $consents = $db->table('consent_instances ci')
            ->select('ci.id, ci.status, ci.token, ci.sent_at, ci.signed_at, ci.pdf_url, cf.title AS form_title')
            ->join('consent_forms cf', 'cf.id = ci.consent_form_id', 'left')
            ->where('ci.module', 'leads')
            ->where('ci.record_id', $leadId)
            ->whereNotIn('ci.status', ['draft'])
            ->orderBy('ci.id', 'DESC')
            ->get()->getResultArray();

        return view('Modules\Quotation\Views\customer\portal', [
            'lead'           => $lead,
            'appConfig'      => $appConfig,
            'saleLead'       => $saleLead ?? [],
            'milestones'     => $milestones,
            'documents'      => $documents,
            'payments'       => $payments,
            'savings'        => $savings,
            'encryptedId'    => $encryptedId,
            'docCategories'  => $docCategories,
            'uploadedCounts' => $uploadedCounts,
            'consents'       => $consents ?? [],
            'activePage'     => 'home',
            'pageTitle'      => 'My Solar Journey',
        ]);
    }

    protected function buildMilestones(array $sl): array
    {
        $steps = [
            ['key' => 'quotation_approved',    'label' => 'Quotation Approved',   'icon' => 'fas fa-check-circle',    'date_field' => 'quotation_approved_date', 'check' => ($sl['quotation_approved'] ?? '') === 'Yes'],
            ['key' => 'sale_date',             'label' => 'Sale Confirmed',       'icon' => 'fas fa-handshake',       'date_field' => 'sale_date',               'check' => !empty($sl['sale_date'])],
            ['key' => 'grid_applied',          'label' => 'Grid Application',     'icon' => 'fas fa-plug',            'date_field' => 'grid_applied_date',       'check' => !empty($sl['grid_applied_date'])],
            ['key' => 'grid_completed',        'label' => 'Grid Approved',        'icon' => 'fas fa-bolt',            'date_field' => 'grid_completed_date',     'check' => !empty($sl['grid_completed_date'])],
            ['key' => 'scheduled_install',     'label' => 'Installation Scheduled','icon' => 'fas fa-calendar-check', 'date_field' => 'scheduled_install_date',  'check' => !empty($sl['scheduled_install_date'])],
            ['key' => 'installed',             'label' => 'Installation Complete', 'icon' => 'fas fa-solar-panel',     'date_field' => 'installed_date',          'check' => !empty($sl['installed_date'])],
        ];

        foreach ($steps as &$s) {
            $s['done'] = $s['check'];
            $s['date'] = !empty($sl[$s['date_field']]) ? date('d M Y', strtotime($sl[$s['date_field']])) : null;
        }
        unset($s);

        return $steps;
    }

    /**
     * GET /customer/portal/{enc}/documents
     * Shared documents page
     */
    public function sharedDocuments(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) return view('Modules\Quotation\Views\customer\not_found');

        $db = db_connect();

        $lead = $db->table('leads l')
            ->select("l.id, l.first_name, l.last_name, CONCAT_WS(' ', l.title, l.first_name, l.last_name) AS customer_name")
            ->where('l.id', $leadId)->get()->getRowArray();
        if (!$lead) return view('Modules\Quotation\Views\customer\not_found');

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);

        $files = $this->getSharedFiles($db, $leadId);

        $grouped = [];
        foreach ($files as $f) {
            $cat = $f['category_name'] ?: 'Other';
            $grouped[$cat][] = $f;
        }

        return view('Modules\Quotation\Views\customer\documents', [
            'lead'        => $lead,
            'appConfig'   => $appConfig,
            'encryptedId' => $encryptedId,
            'grouped'     => $grouped,
            'totalFiles'  => count($files),
            'activePage'  => 'documents',
            'pageTitle'   => 'My Documents',
        ]);
    }

    /**
     * GET /customer/portal/{enc}/documents/download-all
     * Download all documents as ZIP
     */
    public function downloadAllDocuments(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) return $this->response->setStatusCode(404)->setBody('Not found');

        $db = db_connect();
        $files = $this->getSharedFiles($db, $leadId);

        if (empty($files)) {
            return redirect()->back()->with('error', 'No documents to download.');
        }

        $lead = $db->table('leads')->select('first_name, last_name')->where('id', $leadId)->get()->getRowArray();
        $custName = trim(($lead['first_name'] ?? '') . '_' . ($lead['last_name'] ?? ''));
        $zipName  = "Documents_{$custName}_{$leadId}.zip";

        $tmpFile = tempnam(sys_get_temp_dir(), 'docs_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::OVERWRITE) !== true) {
            return $this->response->setStatusCode(500)->setBody('Failed to create ZIP.');
        }

        foreach ($files as $f) {
            if (empty($f['fileurl'])) continue;
            try {
                $content = @file_get_contents($f['fileurl']);
                if ($content !== false) {
                    $zip->addFromString($f['filename'] ?? basename($f['fileurl']), $content);
                }
            } catch (\Throwable $e) {
                // Skip files that can't be downloaded
            }
        }

        $zip->close();

        return $this->response
            ->setHeader('Content-Type', 'application/zip')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $zipName . '"')
            ->setHeader('Content-Length', (string) filesize($tmpFile))
            ->setBody(file_get_contents($tmpFile));
    }

    /**
     * GET /customer/portal/{enc}/doc-categories
     * Returns JSON: categories + uploaded files for each category
     */
    public function docCategories(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid link.']);
        }

        $db = db_connect();

        $categories = $db->table('tbl_doc_cat')
            ->select('id, name, sample_image')
            ->where('status', 1)
            ->orderBy('name')
            ->get()->getResultArray();

        // Get only active shared files for this lead grouped by category
        $files = $this->getSharedFiles($db, $leadId);

        $filesByCat = [];
        foreach ($files as $f) {
            $filesByCat[(int)$f['doc_type']][] = $f;
        }

        foreach ($categories as &$cat) {
            $cat['files'] = $filesByCat[(int)$cat['id']] ?? [];
            $cat['count'] = count($cat['files']);
        }
        unset($cat);

        return $this->response->setJSON([
            'error'      => 'No',
            'categories' => $categories,
        ]);
    }

    /**
     * POST /customer/portal/{enc}/upload-document
     * Customer uploads a document (no auth required)
     */
    public function uploadDocument(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid link.']);
        }

        $docType = (int) $this->request->getPost('doc_type');
        if ($docType <= 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Please select a document category.']);
        }

        $file = $this->request->getFile('document');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'No valid file uploaded.']);
        }

        // Max 10MB
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'File too large. Maximum 10MB.']);
        }

        $ext      = strtolower($file->getClientExtension());
        $origName = $file->getClientName();
        $safeName = $leadId . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;

        // Upload to S3
        $s3     = service('s3');
        $result = $s3->upload($file->getTempName(), $safeName, "uploads/document/{$leadId}");

        if (empty($result['status'])) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed. Please try again.']);
        }

        // Save to DB
        $db = db_connect();
        $db->table('tbl_leads_files')->insert([
            'lead_id'     => $leadId,
            'doc_type'    => $docType,
            'filename'    => $origName,
            'filetype'    => $ext,
            'filepath'    => $result['key'],
            'fileurl'     => $result['url'],
            'uploaded_by' => 0, // 0 = customer upload
            'uploaded_on' => date('Y-m-d H:i:s'),
            'status'      => 1,
        ]);

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'Document uploaded successfully.',
            'file'    => [
                'id'       => $db->insertID(),
                'filename' => $origName,
                'fileurl'  => $result['url'],
                'filetype' => $ext,
            ],
        ]);
    }

    /**
     * POST /customer/portal/{enc}/delete-document
     * Customer deletes their own uploaded document
     */
    public function deleteDocument(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid link.']);
        }

        $fileId = (int) $this->request->getPost('file_id');
        if ($fileId <= 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid file.']);
        }

        $db   = db_connect();
        $file = $db->table('tbl_leads_files')
            ->where('id', $fileId)
            ->where('lead_id', $leadId)
            ->where('uploaded_by', 0) // only customer-uploaded files
            ->where('status', 1)
            ->get()->getRowArray();

        if (!$file) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'File not found or not deletable.']);
        }

        // Soft delete
        $db->table('tbl_leads_files')->where('id', $fileId)->update(['status' => 0]);

        // Delete from S3
        if (!empty($file['filepath'])) {
            try { service('s3')->delete($file['filepath']); } catch (\Throwable $e) {}
        }

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'File deleted.',
        ]);
    }

    /**
     * GET /upload-document/{encrypted_lead_id}
     * Standalone document upload page for customers
     */
    public function uploadPage(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        $db = db_connect();

        $lead = $db->table('leads l')
            ->select("l.id, l.first_name, l.last_name, CONCAT_WS(' ', l.title, l.first_name, l.last_name) AS customer_name, l.address, l.suburb, l.state, l.postcode")
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (!$lead) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);

        // Active doc categories with sample images
        $categories = $db->table('tbl_doc_cat')
            ->select('id, name, sample_image')
            ->where('status', 1)
            ->orderBy('name')
            ->get()->getResultArray();

        // Only shared files grouped by category
        $files = $this->getSharedFiles($db, $leadId);

        $filesByCat = [];
        foreach ($files as $f) {
            $filesByCat[(int)$f['doc_type']][] = $f;
        }

        return view('Modules\Quotation\Views\customer\upload_document', [
            'lead'        => $lead,
            'appConfig'   => $appConfig,
            'categories'  => $categories,
            'filesByCat'  => $filesByCat,
            'encryptedId' => $encryptedId,
            'activePage'  => 'upload',
            'pageTitle'   => 'Upload Documents',
        ]);
    }

    /**
     * POST /upload-document-process
     * Batch upload — customer selects files for multiple categories, clicks Upload once
     */
    public function uploadDocumentBatch()
    {
        $encryptedId = $this->request->getPost('encrypted_id') ?? '';
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid link.']);
        }

        $db        = db_connect();
        $s3        = service('s3');
        $docTypes  = $this->request->getPost('doc_type') ?? [];
        $uploaded  = 0;
        $errors    = [];

        if (!is_array($docTypes)) $docTypes = [$docTypes];

        foreach ($docTypes as $docType) {
            $docType = (int) $docType;
            if ($docType <= 0) continue;

            $files = $this->request->getFileMultiple('images_' . $docType);
            if (empty($files)) continue;

            foreach ($files as $file) {
                if (!$file->isValid() || $file->hasMoved()) continue;
                if ($file->getSize() > 10 * 1024 * 1024) {
                    $errors[] = $file->getClientName() . ' is too large (max 10MB).';
                    continue;
                }

                $ext      = strtolower($file->getClientExtension());
                $origName = $file->getClientName();
                $safeName = $leadId . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;

                $result = $s3->upload($file->getTempName(), $safeName, "uploads/document/{$leadId}");
                if (empty($result['status'])) {
                    $errors[] = 'Failed to upload ' . $origName;
                    continue;
                }

                $db->table('tbl_leads_files')->insert([
                    'lead_id'     => $leadId,
                    'doc_type'    => $docType,
                    'filename'    => $origName,
                    'filetype'    => $ext,
                    'filepath'    => $result['key'],
                    'fileurl'     => $result['url'],
                    'uploaded_by' => 0,
                    'uploaded_on' => date('Y-m-d H:i:s'),
                    'status'      => 1,
                ]);
                $uploaded++;
            }
        }

        if ($uploaded === 0 && empty($errors)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'No files selected. Please choose at least one file.']);
        }

        // Send notification email to office
        if ($uploaded > 0) {
            $this->sendUploadNotification($leadId, $uploaded);
        }

        $msg = $uploaded . ' file' . ($uploaded > 1 ? 's' : '') . ' uploaded successfully.';
        if (!empty($errors)) {
            $msg .= ' Some files had errors: ' . implode(', ', $errors);
        }

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => $msg,
            'count'   => $uploaded,
        ]);
    }

    /**
     * Send notification email to office team when customer uploads documents
     */
    protected function sendUploadNotification(int $leadId, int $fileCount): void
    {
        try {
            helper('security_helper');

            $db   = db_connect();
            $lead = $db->table('leads l')
                ->select("l.id, l.sales_rep_id, sr.email as rep_email")
                ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left')
                ->where('l.id', $leadId)
                ->get()->getRowArray();

            if (!$lead) return;

            $appConfig   = model('\Modules\Master\Models\AppSettingModel')->find(1);
            $officeEmail = $appConfig->email ?? '';
            if (empty($officeEmail)) return;

            $recipients = [$officeEmail];
            if (!empty($lead['rep_email'])) $recipients[] = $lead['rep_email'];

            $mailData = (new \App\Services\MailDataService())->forLead($leadId);
            $mailData['upload'] = [
                'count'          => $fileCount,
                'salesform_link' => site_url("salesform/{$leadId}"),
            ];

            (new \App\Services\MailService())->send([
                'template_code' => 'DOCUMENT_UPLOAD_NOTIFICATION',
                'to'            => $recipients,
                'vars'          => $mailData,
                'lead_id'       => $leadId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Upload notification failed: ' . $e->getMessage());
        }
    }

    protected function getDocuments($db, int $leadId): array
    {
        $files = $this->getSharedFiles($db, $leadId);

        $grouped = [];
        foreach ($files as $f) {
            $cat = $f['category_name'] ?: 'Other';
            $grouped[$cat][] = $f;
        }
        return $grouped;
    }

    protected function getSharedFiles($db, int $leadId): array
    {
        return $db->table('tbl_document_shared ds')
            ->select("
                ds.id AS shared_id,
                ds.lead_id,
                ds.doc_type,
                ds.fileurl,
                ds.shared_on,
                COALESCE(lf.id, 0) AS id,
                COALESCE(lf.filename, SUBSTRING_INDEX(ds.fileurl, '/', -1)) AS filename,
                COALESCE(lf.filetype, '') AS filetype,
                COALESCE(lf.uploaded_on, ds.shared_on) AS uploaded_on,
                dc.name AS category_name
            ", false)
            ->join('tbl_leads_files lf', 'lf.lead_id = ds.lead_id AND lf.doc_type = ds.doc_type AND lf.fileurl = ds.fileurl AND lf.status = 1', 'left')
            ->join('tbl_doc_cat dc', 'dc.id = ds.doc_type', 'left')
            ->where('ds.lead_id', $leadId)
            ->where('ds.is_revoked', 0)
            ->orderBy('dc.name')
            ->orderBy('ds.shared_on', 'DESC')
            ->get()
            ->getResultArray();
    }
}

<?php

namespace Modules\JobScheduler\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

class CustomerSatisfactionController extends Controller
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
        helper(['global', 'security']);
    }

    // ─── Helpers ─────────────────────────────────────────

    private function resolveLeadId(string $encId): int
    {
        $encId = urldecode($encId);
        $leadId = (int) decrypt_url($encId);
        return $leadId > 0 ? $leadId : 0;
    }

    private function getLeadData(int $leadId): ?array
    {
        return $this->db->table('tbl_sale_lead sl')
            ->select('l.id AS lead_id, CONCAT_WS(" ", l.first_name, l.last_name) AS customer_name,
                      l.phone_no, l.mobile_no, l.email,
                      CONCAT_WS(", ", l.address, l.suburb, l.state, l.postcode) AS full_address,
                      sl.installer_id', false)
            ->join('leads l', 'l.id = sl.lead_id', 'inner')
            ->where('sl.lead_id', $leadId)
            ->get()->getRowArray();
    }

    private function getSatisfaction(int $leadId): array
    {
        $row = $this->db->table('tbl_customer_satisfaction')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        if (!$row) {
            // Auto-create a draft row
            $this->db->table('tbl_customer_satisfaction')->insert([
                'lead_id'   => $leadId,
                'status'    => 'draft',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $row = $this->db->table('tbl_customer_satisfaction')
                ->where('lead_id', $leadId)
                ->get()->getRowArray();
        }

        return $row ?: [];
    }

    private function getPanelLayoutImage(int $leadId): ?string
    {
        $row = $this->db->table('tbl_leads_files')
            ->select('fileurl')
            ->where(['lead_id' => $leadId, 'doc_type' => 48, 'status' => 1])
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();
        return $row['fileurl'] ?? null;
    }

    private function getProducts(int $leadId): array
    {
        return $this->db->table('lead_product_detail')
            ->where('lead_id', $leadId)
            ->orderBy('pid', 'ASC')
            ->get()->getResultArray();
    }

    private function errorPage(string $title, string $msg): string
    {
        return view('Modules\JobScheduler\Views\error', ['title' => $title, 'message' => $msg]);
    }

    // ─── Pages ───────────────────────────────────────────

    /**
     * GET /customer-satisfaction/{encId}
     */
    public function index(string $encId)
    {
        $leadId = $this->resolveLeadId($encId);
        if (!$leadId) return $this->errorPage('Invalid Link', 'This satisfaction form link is invalid.');

        $lead = $this->getLeadData($leadId);
        if (!$lead) return $this->errorPage('Not Found', 'Lead not found.');

        $sat = $this->getSatisfaction($leadId);

        // Already submitted?
        if (($sat['status'] ?? '') === 'submitted') {
            return view('Modules\JobScheduler\Views\satisfaction\thanks', [
                'alreadySubmitted' => true,
            ]);
        }

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);

        return view('Modules\JobScheduler\Views\satisfaction\form', [
            'lead'          => $lead,
            'sat'           => $sat,
            'encId'         => $encId,
            'panelLayout'   => $this->getPanelLayoutImage($leadId),
            'products'      => $this->getProducts($leadId),
            'appConfig'     => $appConfig,
        ]);
    }

    /**
     * GET /customer-satisfaction/{encId}/draw-panel
     */
    public function drawPanelLayout(string $encId)
    {
        $leadId = $this->resolveLeadId($encId);
        if (!$leadId) return $this->errorPage('Invalid Link', 'Invalid link.');

        // Get lead coordinates
        $lead = $this->db->table('leads')
            ->select('id, latitude, longitude, address, suburb, state, postcode')
            ->where('id', $leadId)
            ->get()->getRowArray();

        $lat = (float)($lead['latitude'] ?? 0);
        $lng = (float)($lead['longitude'] ?? 0);

        // Geocode if missing
        if (($lat == 0 || $lng == 0) && !empty($lead['address'])) {
            $fullAddr = trim(($lead['address'] ?? '') . ' ' . ($lead['suburb'] ?? '') . ' ' . ($lead['state'] ?? '') . ' ' . ($lead['postcode'] ?? ''));
            if (function_exists('address_latitude_longitude')) {
                $coords = address_latitude_longitude($fullAddr);
                if (!empty($coords['latitude']) && !empty($coords['longitude'])) {
                    $lat = (float)$coords['latitude'];
                    $lng = (float)$coords['longitude'];
                    $this->db->table('leads')->where('id', $leadId)->update([
                        'latitude' => $lat, 'longitude' => $lng,
                    ]);
                }
            }
        }

        // Get panel products (pid=1 = solar panels)
        $panels = $this->db->table('lead_product_detail')
            ->where('lead_id', $leadId)
            ->where('pid', 1)
            ->get()->getResultArray();

        return view('Modules\JobScheduler\Views\satisfaction\draw_panel', [
            'leadId'  => $leadId,
            'encId'   => $encId,
            'lat'     => $lat,
            'lng'     => $lng,
            'address' => trim(($lead['address'] ?? '') . ', ' . ($lead['suburb'] ?? '') . ', ' . ($lead['state'] ?? '') . ' ' . ($lead['postcode'] ?? '')),
            'panels'  => $panels,
        ]);
    }

    /**
     * GET /customer-satisfaction/{encId}/signature
     */
    public function signaturePage(string $encId)
    {
        $leadId = $this->resolveLeadId($encId);
        if (!$leadId) return $this->errorPage('Invalid Link', 'Invalid link.');

        return view('Modules\JobScheduler\Views\satisfaction\signature', [
            'leadId' => $leadId,
            'encId'  => $encId,
        ]);
    }

    /**
     * GET /customer-satisfaction/thanks
     */
    public function thanks()
    {
        return view('Modules\JobScheduler\Views\satisfaction\thanks', [
            'alreadySubmitted' => false,
        ]);
    }

    // ─── AJAX Endpoints ──────────────────────────────────

    /**
     * POST /customer-satisfaction/save-field
     */
    public function saveField(): ResponseInterface
    {
        $leadId = (int) $this->request->getPost('lead_id');
        $field  = trim((string) $this->request->getPost('field'));
        $value  = trim((string) $this->request->getPost('value'));

        $allowed = ['export_limit', 'inverter_location', 'panel_position'];
        if (!$leadId || !in_array($field, $allowed)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid field.']);
        }

        $this->getSatisfaction($leadId); // ensure row exists
        $this->db->table('tbl_customer_satisfaction')
            ->where('lead_id', $leadId)
            ->update([$field => $value]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Saved.']);
    }

    /**
     * POST /customer-satisfaction/save-panel-layout
     */
    public function savePanelLayout(): ResponseInterface
    {
        $leadId = (int) $this->request->getPost('lead_id');
        $image  = $this->request->getPost('image'); // base64

        if (!$leadId || !$image) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Missing data.']);
        }

        // Decode base64
        $imageData = preg_replace('#^data:image/\w+;base64,#i', '', $image);
        $imageData = base64_decode($imageData);
        if (!$imageData) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid image data.']);
        }

        // Save temp file
        $tmpFile = tempnam(sys_get_temp_dir(), 'panel_');
        file_put_contents($tmpFile, $imageData);

        $s3Key    = 'uploads/document/' . $leadId . '/revised_panel_layout_' . time() . '.png';
        $s3       = service('s3');
        $result   = $s3->upload_file_aws_s3([
            'file'        => $tmpFile,
            's3_key'      => $s3Key,
            'contentType' => 'image/png',
        ]);
        @unlink($tmpFile);

        if (($result['error'] ?? 'Yes') !== 'No') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed.']);
        }

        $fileUrl = $result['file_url'] ?? '';

        // Insert into tbl_leads_files doc_type=54
        $this->db->table('tbl_leads_files')->insert([
            'lead_id'  => $leadId,
            'doc_type' => 54,
            'filename' => 'revised_panel_layout_' . time() . '.png',
            'filetype' => 'png',
            'filepath' => $s3Key,
            'fileurl'  => $fileUrl,
            'status'   => 1,
        ]);

        // Update satisfaction row
        $this->getSatisfaction($leadId);
        $this->db->table('tbl_customer_satisfaction')
            ->where('lead_id', $leadId)
            ->update(['revised_panel_layout_url' => $fileUrl]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Panel layout saved.', 'url' => $fileUrl]);
    }

    /**
     * POST /customer-satisfaction/save-signature
     */
    public function saveSignature(): ResponseInterface
    {
        $leadId = (int) $this->request->getPost('lead_id');
        $image  = $this->request->getPost('image'); // base64

        if (!$leadId || !$image) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Missing data.']);
        }

        $imageData = preg_replace('#^data:image/\w+;base64,#i', '', $image);
        $imageData = base64_decode($imageData);
        if (!$imageData) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid image data.']);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'sig_');
        file_put_contents($tmpFile, $imageData);

        $s3Key  = 'uploads/document/' . $leadId . '/cs_signature_' . time() . '.png';
        $s3     = service('s3');
        $result = $s3->upload_file_aws_s3([
            'file'        => $tmpFile,
            's3_key'      => $s3Key,
            'contentType' => 'image/png',
        ]);
        @unlink($tmpFile);

        if (($result['error'] ?? 'Yes') !== 'No') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed.']);
        }

        $fileUrl = $result['file_url'] ?? '';

        $this->getSatisfaction($leadId);
        $this->db->table('tbl_customer_satisfaction')
            ->where('lead_id', $leadId)
            ->update([
                'signature_url' => $fileUrl,
                'signed_at'     => date('Y-m-d H:i:s'),
            ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Signature saved.', 'url' => $fileUrl]);
    }

    /**
     * POST /customer-satisfaction/submit
     */
    public function submit(): ResponseInterface
    {
        $leadId = (int) $this->request->getPost('lead_id');
        if (!$leadId) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Missing lead ID.']);
        }

        $sat = $this->getSatisfaction($leadId);
        if (($sat['status'] ?? '') === 'submitted') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Already submitted.']);
        }

        if (empty($sat['signature_url'])) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Please sign before submitting.']);
        }

        $lead = $this->getLeadData($leadId);
        $custName = $lead['customer_name'] ?? '';

        // ── Generate PDF ──
        $pdfUrl = '';
        try {
            $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
            $companyName = $appConfig->company_name ?? 'Start Solar Pty Ltd';
            $companyAddr = ($appConfig->address ?? '') . ' ' . ($appConfig->suburb ?? '') . ' ' . ($appConfig->state ?? '') . ' ' . ($appConfig->postcode ?? '');
            $companyPhone = $appConfig->phone_no ?? '';
            $companyEmail = $appConfig->email ?? '';
            $companyWeb = $appConfig->website ?? '';
            $address = $lead['full_address'] ?? '';

            $panelLayout = $this->getPanelLayoutImage($leadId);
            $revisedLayout = $sat['revised_panel_layout_url'] ?? '';
            $signatureUrl = $sat['signature_url'] ?? '';
            $signedDate = !empty($sat['signed_at']) ? date('d-M-Y', strtotime($sat['signed_at'])) : date('d-M-Y');

            $stripUrl = base_url('public/assets/images/strip.png');
            $logoUrl  = base_url('public/assets/images/logo.png');

            $html = '<html><head><style>
                body { font-family: sans-serif; font-size: 13px; color: #444; margin: 0; padding: 0; }
                .pageinside { padding: 15px; border: 5px #405473 double; }
                .form-tbl { font-size: 13px; color: #444; width: 100%; border-collapse: collapse; border: 1px solid #666; }
                .form-tbl td { padding: 10px 5px; vertical-align: top; border-bottom: 1px solid #666; line-height: 20px; font-size: 13px; }
                .form-tbl ol, .form-tbl ul { margin-bottom: 0; padding-left: 20px; }
                .form-tbl li { margin-bottom: 4px; }
                .inner-tbl { width: 100%; border-collapse: collapse; }
                .inner-tbl td { border: 1px solid #666; padding: 8px; text-align: center; vertical-align: top; }
            </style></head><body>
            <div class="pageinside">
            <div style="border: 1px solid #666;">
            <table cellpadding="0" cellspacing="0" class="form-tbl">
            <tbody>
                <tr>
                    <td style="padding:0;border-bottom:none">
                        <table style="width:100%"><tr>
                            <td style="vertical-align:top"><img src="' . $stripUrl . '" style="width:300px;height:89px"></td>
                            <td style="vertical-align:top"><img src="' . $logoUrl . '" style="display:block;margin:0 auto 15px;width:175px;height:60px"></td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    <td style="color:#333">
                        <strong>Dear ' . esc($custName) . ',</strong><br><br>
                        We at ' . esc($companyName) . ' hope you are satisfied with the solar system installation at your property ' . esc($address) . '. Our team has taken due care to complete the work in accordance with your signed contract and relevant compliance standards.<br>
                        By signing this form, you confirm that you have received system training and are satisfied with the installation.
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Handover Confirmation</strong><br>
                        I confirm that the installer has:
                        <ol>
                            <li>Provided training on the operation and isolation of the solar system.</li>
                            <li>Reviewed control setup, programming, alarms, and basic troubleshooting.</li>
                            <li>Explained measures to optimise system efficiency.</li>
                            <li>Confirmed that the system is connected to stable internet, and I understand my responsibility to ensure the inverter remains online for monitoring (not applicable if there is no internet at the property).</li>
                            <li>Provided a demonstration of the monitoring app and how to check system performance.</li>
                        </ol>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Customer Declaration</strong><br>
                        By signing below, I confirm that:
                        <ul>
                            <li>I am the owner (or authorised representative) of the property where the system has been installed.</li>
                            <li>The installation has been completed to my satisfaction and in accordance with the agreed contract.</li>
                            <li>I am happy to settle any outstanding balance payable to ' . esc($companyName) . '.</li>
                            <li>I accept the installer\'s recommendations for system placement and configuration.</li>
                        </ul>
                    </td>
                </tr>
                <tr>
                    <td style="border-bottom:none">
                        <strong>Installation Details:</strong><br>
                        &bull; Inverter/Battery location: ' . esc($sat['inverter_location'] ?? '') . '
                    </td>
                </tr>
                <tr>
                    <td>
                        <table class="inner-tbl"><tr>
                            <td style="width:50%;font-weight:600">Proposed panel layout</td>
                            <td style="width:50%;font-weight:600">Revised panel layout</td>
                        </tr><tr>
                            <td style="min-height:120px">' . ($panelLayout ? '<img src="' . $panelLayout . '" style="max-width:100%;max-height:180px">' : '') . '</td>
                            <td style="min-height:120px">' . ($revisedLayout ? '<img src="' . $revisedLayout . '" style="max-width:100%;max-height:180px">' : '') . '</td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    <td>
                        <table style="width:100%"><tr>
                            <td>Name: ' . esc($custName) . '</td>
                            <td>Signature: ' . ($signatureUrl ? '<br><img src="' . $signatureUrl . '" style="max-height:60px">' : '') . '</td>
                            <td>Date: ' . $signedDate . '</td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    <td style="text-align:right;border-bottom:none">
                        <p style="font-size:13px;margin:0;color:#333;line-height:20px">
                            ' . esc($companyName) . '<br>
                            ' . esc($companyAddr) . '<br>
                            ' . esc($companyPhone) . ' | ' . esc($companyEmail) . ' | ' . esc($companyWeb) . '
                        </p>
                    </td>
                </tr>
            </tbody>
            </table>
            </div>
            </div>
            </body></html>';

            $mpdf = new \Mpdf\Mpdf([
                'mode'          => 'utf-8',
                'format'        => 'A4',
                'orientation'   => 'P',
                'margin_left'   => 5,
                'margin_right'  => 5,
                'margin_top'    => 5,
                'margin_bottom' => 5,
                'tempDir'       => WRITEPATH . 'cache/mpdf',
            ]);
            $mpdf->curlAllowUnsafeSslRequests = true;
            $mpdf->WriteHTML($html);

            $pdfFileName = 'Customer_Satisfaction_' . str_replace(' ', '_', $custName) . '.pdf';
            $tmpPdf = tempnam(sys_get_temp_dir(), 'cspdf_');
            $mpdf->Output($tmpPdf, \Mpdf\Output\Destination::FILE);

            $s3Key = 'uploads/document/' . $leadId . '/' . time() . '_' . $pdfFileName;
            $s3 = service('s3');
            $result = $s3->upload_file_aws_s3([
                'file'        => $tmpPdf,
                's3_key'      => $s3Key,
                'contentType' => 'application/pdf',
            ]);
            @unlink($tmpPdf);

            if (($result['error'] ?? 'Yes') === 'No') {
                $pdfUrl = $result['file_url'] ?? '';

                // Save to tbl_leads_files doc_type=55
                $this->db->table('tbl_leads_files')->insert([
                    'lead_id'  => $leadId,
                    'doc_type' => 55,
                    'filename' => $pdfFileName,
                    'filetype' => 'pdf',
                    'filepath' => $s3Key,
                    'fileurl'  => $pdfUrl,
                    'status'   => 1,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Satisfaction PDF generation failed: ' . $e->getMessage());
        }

        // ── Mark as submitted ──
        $updateData = [
            'status'       => 'submitted',
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
        if ($pdfUrl) $updateData['pdf_url'] = $pdfUrl;

        $this->db->table('tbl_customer_satisfaction')
            ->where('lead_id', $leadId)
            ->update($updateData);

        // ── Add remark ──
        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'    => $leadId,
            'remarks'    => 'Customer satisfaction form submitted by the customer.',
        ]);

        // ── Send notification email ──
        try {
            $tpl = $this->db->table('mail_templates')
                ->select('other_to_emails, cc_emails, bcc_emails')
                ->where('code', 'JOB_SCHEDULE')
                ->where('is_active', 1)
                ->get()->getRowArray();

            $toEmails = array_filter(array_map('trim', explode(',', $tpl['other_to_emails'] ?? '')));
            if (!empty($toEmails)) {
                $vars = [];
                if (class_exists('\App\Services\MailDataService')) {
                    $vars = (new \App\Services\MailDataService())->forLead($leadId);
                }
                $vars['content']   = ['body' => "Customer <strong>{$custName}</strong> (Job #{$leadId}) has submitted the satisfaction form."];
                $vars['installer'] = ['name' => '', 'scheduled_date' => 'N/A', 'scheduled_time' => 'N/A'];
                $vars['leads']['salesform_link'] = site_url("salesform/{$leadId}");

                $mailPayload = [
                    'sync'          => true,
                    'template_code' => 'JOB_SCHEDULE',
                    'subject'       => "Satisfaction Form Submitted — {$custName} (LMS #{$leadId})",
                    'to'            => $toEmails,
                    'cc'            => array_filter(array_map('trim', explode(',', $tpl['cc_emails'] ?? ''))),
                    'bcc'           => array_filter(array_map('trim', explode(',', $tpl['bcc_emails'] ?? ''))),
                    'lead_id'       => $leadId,
                    'vars'          => $vars,
                ];

                // Attach PDF if generated
                if ($pdfUrl) {
                    $mailPayload['attachments'] = [['path' => $pdfUrl, 'name' => $pdfFileName ?? 'Customer_Satisfaction.pdf']];
                }

                (new \App\Services\MailService())->send($mailPayload);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Satisfaction submit email failed: ' . $e->getMessage());
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Submitted successfully.']);
    }
}

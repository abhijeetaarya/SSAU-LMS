<?php

namespace Modules\Quotation\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Quotation\Models\QuotationModel;
use Modules\Quotation\Services\QuotationPdfService;
use Modules\Quotation\Services\QuotationNotificationService;
use Modules\Master\Models\TNCModel;

/**
 * Public-facing controller for customer quotation view + approval.
 * No auth required. Access via encrypted lead_id URL.
 */
class CustomerQuotationController extends Controller
{
    protected $request;
    protected $helpers = ['security_helper', 'global_helper'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper('security_helper');
    }

    /**
     * Customer views quotation: /customer/approval/{encrypted_lead_id}
     */
    public function view(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        $db = db_connect();

        // Get lead + sale info
        $saleLead = $db->table('tbl_sale_lead')->where('lead_id', $leadId)->get()->getRowArray();
        if (!$saleLead) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        // Check expiry
        $appConfig  = model('\Modules\Master\Models\AppSettingModel')->find(1);
        $validDays  = (int) ($appConfig->quote_valid_days ?? 14);
        $sentOn     = $saleLead['quotation_sent_on'] ?? null;
        $isApproved = ($saleLead['quotation_approved'] ?? 'No') === 'Yes';

        $isExpired = false;
        if ($sentOn && !$isApproved) {
            $expiryDate = date('Y-m-d', strtotime($sentOn . " +{$validDays} days"));
            if (date('Y-m-d') > $expiryDate) {
                $isExpired = true;
            }
        }

        // Load quotation data
        $quotModel  = new QuotationModel();
        $arLeadInfo = $quotModel->quotation_data($leadId);
        if (empty($arLeadInfo)) {
            return view('Modules\Quotation\Views\customer\not_found');
        }

        // Track view + notify sales rep (once per session)
        $sessionKey = 'quot_opened_' . $leadId;
        $db->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
            'quotation_last_viewed_at' => date('Y-m-d H:i:s'),
            'quotation_view_count'     => ($saleLead['quotation_view_count'] ?? 0) + 1,
        ]);
        if (empty($saleLead['quotation_first_viewed_at'])) {
            $db->table('tbl_sale_lead')->where('lead_id', $leadId)->update([
                'quotation_first_viewed_at' => date('Y-m-d H:i:s'),
                'quotation_status'          => 'viewed',
            ]);
        }
        if (!session($sessionKey)) {
            $this->notifySalesRepOpened($leadId, $arLeadInfo);
            // In-app notification
            (new QuotationNotificationService())->quotationViewed($leadId, $arLeadInfo['customer_name'] ?? '');
            // Push notification (FCM)
            try {
                service('notification')->send(
                    (int)($arLeadInfo['sales_rep_id'] ?? 0),
                    'Quotation Viewed',
                    ($arLeadInfo['customer_name'] ?? '') . ' opened the quotation (Lead #' . $leadId . ')',
                    'quotation_viewed',
                    $leadId,
                    'lead'
                );
            } catch (\Throwable $e) {
                log_message('error', 'Quotation view push failed: ' . $e->getMessage());
            }
            // Log to activity
            $db->table('tbl_lead_remarks')->insert([
                'lead_id'  => $leadId,
                'added_by' => 0,
                'remarks'  => 'Customer opened quotation on ' . date('d-M-Y H:i'),
            ]);
            Events::trigger('lead.activity', [[
                'lead_id'    => $leadId,
                'module'     => 'quotation',
                'action'     => 'viewed',
                'actor_type' => 'customer',
                'actor_name' => $arLeadInfo['customer_name'] ?? 'Customer',
                'ref_table'  => 'tbl_sale_lead',
                'ref_id'     => $leadId,
                'meta'       => [
                    'quotation_status' => 'viewed',
                    'source'           => 'portal',
                    'view_count'       => ((int) ($saleLead['quotation_view_count'] ?? 0)) + 1,
                ],
            ]]);
            session()->set($sessionKey, true);
        }

        // Expired page
        if ($isExpired) {
            return view('Modules\Quotation\Views\customer\expired', [
                'arLeadInfo'  => $arLeadInfo,
                'appConfig'   => $appConfig,
                'encryptedId' => $encryptedId,
                'expiryDate'  => $expiryDate ?? '',
            ]);
        }

        // Already approved - show confirmation page
        if ($isApproved) {
            $tncModel = new TNCModel();
            $tnc = null;
            if (!empty($saleLead['tnc_id'])) {
                $tnc = $tncModel->find($saleLead['tnc_id']);
            }
            return view('Modules\Quotation\Views\customer\approved', [
                'arLeadInfo'  => $arLeadInfo,
                'appConfig'   => $appConfig,
                'saleLead'    => $saleLead,
                'tnc'         => $tnc,
            ]);
        }

        // Fetch active T&C based on lead's system_type
        $tncModel = new TNCModel();
        $systemType = $saleLead['system_type'] ?? 'Residential';
        $tnc = $tncModel->where(['status' => 1, 'system_type' => $systemType])->first();

        // Gather customer-visible documents
        $customerDocs = $this->getCustomerDocuments($leadId, $arLeadInfo);

        // Build systems list with full details for comparison
        $rebateApplied = ($arLeadInfo['rebate_applied'] ?? '') === 'Yes';
        $systems = [];
        foreach ($arLeadInfo['systems'] ?? [] as $i => $sys) {
            $prods = $sys['products'] ?? [];
            $pidNames = [1 => 'Panel', 2 => 'Inverter', 3 => 'Battery'];
            $panel = $inverter = $battery = null;
            $productList = [];
            foreach ($prods as $p) {
                $pid = (int)$p['pid'];
                if ($pid === 1) $panel = $p;
                if ($pid === 2) $inverter = $p;
                if ($pid === 3) $battery = $p;
                $productList[] = [
                    'type'  => $pidNames[$pid] ?? 'Product',
                    'brand' => $p['brand'] ?? '-',
                    'model' => $p['model'] ?? '-',
                    'size'  => ($p['size'] ?? '') . ' ' . ($p['product_unit'] ?? ''),
                    'qty'   => (int)($p['product_no'] ?? 1),
                ];
            }

            $totalIncGst = (float)($sys['total_inc_gst_cost'] ?? 0);
            $charged     = (float)($sys['charged_to_customer'] ?? 0);
            $pocketCost  = (float)($sys['pocket_cost'] ?? 0);
            $netPayable  = $charged > 0 ? $charged : $pocketCost;

            // Deductions summary
            $deductions = [];
            foreach ($sys['otherCostData'] ?? [] as $oc) {
                if ($oc['type'] === 'discount') $deductions[] = ['label' => $oc['reason'], 'amount' => (float)$oc['cost_inc_gst']];
            }
            $stcPrice = (float)($sys['stc_price'] ?? 0);
            $btyStcPrice = (float)($sys['battery_stc_price'] ?? 0);
            if ($stcPrice > 0) $deductions[] = ['label' => (int)($sys['no_stc'] ?? 0) . ' PV STCs', 'amount' => $stcPrice];
            if ($btyStcPrice > 0) $deductions[] = ['label' => (int)($sys['no_battery_stc'] ?? 0) . ' BTY STCs', 'amount' => $btyStcPrice];
            if ($rebateApplied) {
                foreach ($sys['rebateCostData'] ?? [] as $rc) {
                    $deductions[] = ['label' => $rc['rebate_label'] ?? 'Rebate', 'amount' => (float)($rc['rebate_amount'] ?? 0)];
                }
            }

            $systems[] = [
                'sid'          => $sys['sid'] ?? ($i + 1),
                'index'        => $i + 1,
                'panel_size'   => $panel ? number_format((float)$panel['system_size'], 2) . ' kW' : '-',
                'inverter_size'=> $inverter ? number_format((float)$inverter['system_size'], 2) . ' kW' : '-',
                'battery_size' => $battery ? number_format((float)$battery['system_size'], 2) . ' kWh' : '-',
                'products'     => $productList,
                'total_inc_gst'=> $totalIncGst,
                'net_payable'  => $netPayable,
                'deductions'   => $deductions,
            ];
        }

        return view('Modules\Quotation\Views\customer\view', [
            'arLeadInfo'   => $arLeadInfo,
            'appConfig'    => $appConfig,
            'saleLead'     => $saleLead,
            'leadId'       => $leadId,
            'encryptedId'  => $encryptedId,
            'isApproved'   => $isApproved,
            'customerDocs' => $customerDocs,
            'systems'      => $systems,
            'tnc'          => $tnc,
        ]);
    }

    /**
     * Customer approves quotation (AJAX POST).
     */
    public function approve(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->json(['error' => 'Yes', 'message' => 'Invalid link']);
        }

        $db       = db_connect();
        $saleLead = $db->table('tbl_sale_lead')->where('lead_id', $leadId)->get()->getRowArray();
        if (!$saleLead) {
            return $this->json(['error' => 'Yes', 'message' => 'Quotation not found']);
        }

        if (($saleLead['quotation_approved'] ?? 'No') === 'Yes') {
            return $this->json(['error' => 'Yes', 'message' => 'Already approved']);
        }

        $post           = $this->request->getPost();
        $signerName     = trim($post['signer_name'] ?? '');
        $sigImage       = $post['signature_image'] ?? '';
        $consent        = !empty($post['consent']);
        $selectedSystem = (int) ($post['selected_system'] ?? 0);
        $tncId          = (int) ($post['tnc_id'] ?? 0);

        if (empty($signerName) || empty($sigImage) || !$consent) {
            return $this->json(['error' => 'Yes', 'message' => 'Please provide name, signature, and accept terms']);
        }

        // 1. Update tbl_sale_lead
        $updateData = [
            'quotation_approved'      	=> 'Yes',
            'quotation_approved_date' 	=> date('Y-m-d H:i:s'),
            'sale_date' 				=> date('Y-m-d H:i:s'),
            'customer_signature'      	=> $sigImage,
            'name_to_printed'        	=> $signerName,
            'quotation_status'        	=> 'approved',
        ];
        if ($selectedSystem > 0) {
            $updateData['selected_system'] = $selectedSystem;
        }
        if ($tncId > 0) {
            $updateData['tnc_id'] = $tncId;
        }
        $db->table('tbl_sale_lead')->where('lead_id', $leadId)->update($updateData);

        // 2. Log activity
        $db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => 0,
            'remarks'  => 'Quotation APPROVED by ' . $signerName . ' on ' . date('d-M-Y H:i') . ($selectedSystem > 0 ? ' (System ' . $selectedSystem . ')' : ''),
        ]);
        Events::trigger('lead.activity', [[
            'lead_id'    => $leadId,
            'module'     => 'quotation',
            'action'     => 'approved',
            'actor_type' => 'customer',
            'actor_name' => $signerName,
            'ref_table'  => 'tbl_sale_lead',
            'ref_id'     => $leadId,
            'meta'       => [
                'quotation_status' => 'approved',
                'selected_system'  => $selectedSystem ?: null,
                'source'           => 'portal',
            ],
        ]]);

        // 3. Update lead feedback
        $db->table('leads')->where('id', $leadId)->update([
            'feedback' => 'Close',
            'output'   => 1,
        ]);

        // 3. Generate signed PDF (with signature overlay)
        $quotModel  = new QuotationModel();
        $arLeadInfo = $quotModel->quotation_data($leadId);

        // Attach signature data so template can render the approval page
        $arLeadInfo['_signature'] = [
            'name'            => $signerName,
            'image'           => $sigImage,
            'date'            => date('d-M-Y H:i'),
            'selected_system' => $selectedSystem,
        ];

        try {
            $pdfSvc    = new QuotationPdfService();
            $pdfResult = $pdfSvc->generate($leadId, 'template_2', $arLeadInfo['_signature']);
            $pdfPath   = $pdfResult['file_path'];
            $pdfName   = 'Signed_' . $pdfResult['file_name'];
        } catch (\Throwable $e) {
            $pdfPath = null;
            $pdfName = null;
            log_message('error', 'Signed PDF generation failed: ' . $e->getMessage());
        }

        // 4. Send confirmation to customer
        $this->sendApprovalToCustomer($leadId, $arLeadInfo, $pdfPath, $pdfName);

        // 5. Notify sales rep (email + in-app + push)
        $this->notifySalesRepApproved($leadId, $arLeadInfo);
        (new QuotationNotificationService())->quotationApproved($leadId, $signerName);
        try {
            service('notification')->send(
                (int)($arLeadInfo['sales_rep_id'] ?? 0),
                'Quotation Approved',
                $signerName . ' approved the quotation (Lead #' . $leadId . ')',
                'quotation_approved',
                $leadId,
                'lead'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Quotation approval push failed: ' . $e->getMessage());
        }

        // Cleanup temp PDF
        if ($pdfPath && is_file($pdfPath)) {
            @unlink($pdfPath);
        }

        return $this->json([
            'error'   => 'No',
            'message' => 'Quotation approved successfully! We will be in touch shortly.',
        ]);
    }

    /**
     * Customer rejects/declines quotation (AJAX POST).
     */
    public function reject(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->json(['error' => 'Yes', 'message' => 'Invalid link']);
        }

        $reason = trim($this->request->getPost('reason') ?? '');

        // Log the rejection in remarks
        db_connect()->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => 0,
            'remarks'  => 'Customer declined quotation' . ($reason ? ": {$reason}" : ''),
        ]);
        Events::trigger('lead.activity', [[
            'lead_id'    => $leadId,
            'module'     => 'quotation',
            'action'     => 'rejected',
            'actor_type' => 'customer',
            'actor_name' => 'Customer',
            'ref_table'  => 'tbl_sale_lead',
            'ref_id'     => $leadId,
            'meta'       => [
                'quotation_status' => 'rejected',
                'reason'           => $reason ?: null,
                'source'           => 'portal',
            ],
        ]]);

        return $this->json([
            'error'   => 'No',
            'message' => 'Thank you for your feedback. If you change your mind, please contact us.',
        ]);
    }

    /**
     * Customer requests reopen (AJAX POST from expired page).
     */
    public function requestReopen(string $encryptedId)
    {
        $leadId = (int) decrypt_url($encryptedId);
        if ($leadId <= 0) {
            return $this->json(['error' => 'Yes', 'message' => 'Invalid link']);
        }

        $db    = db_connect();
        $lead  = $db->table('leads')->select('first_name, last_name, sales_rep_id')->where('id', $leadId)->get()->getRowArray();
        $custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));

        // Notify sales rep via email
        if (!empty($lead['sales_rep_id'])) {
            $rep = $db->table('users')->where('id', $lead['sales_rep_id'])->get()->getRowArray();
            $repEmail = $rep ? $db->table('auth_identities')->where('user_id', $rep['id'])->where('type', 'email_password')->get()->getRowArray() : null;

            if ($repEmail && !empty($repEmail['secret'])) {
                $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
                $appName   = $appConfig->company_name ?? 'Start Solar';

                try {
                    (new \App\Services\MailService())->send([
                        'to'        => $repEmail['secret'],
                        'subject'   => "Quotation Reopen Request - {$custName} (Lead #{$leadId})",
                        'body_html' => "<div style='font-family:Arial,sans-serif;padding:24px;max-width:520px;'>
                            <h2 style='color:#b54708;'>Reopen Request</h2>
                            <p><strong>{$custName}</strong> has requested to reopen their expired quotation (Lead #{$leadId}).</p>
                            <p>Please review and take action:</p>
                            <p><a href='" . site_url("quotation/{$leadId}") . "' style='display:inline-block;padding:10px 24px;background:#696cff;color:#fff;border-radius:6px;text-decoration:none;font-weight:600;'>View Quotation</a></p>
                            <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
                            <p style='color:#94a3b8;font-size:11px;'>{$appName}</p>
                        </div>",
                        'sync' => true,
                    ]);
                } catch (\Throwable $e) {
                    log_message('error', 'Reopen notification failed: ' . $e->getMessage());
                }
            }
        }

        // In-app notification
        (new QuotationNotificationService())->reopenRequested($leadId, $custName);
        Events::trigger('lead.activity', [[
            'lead_id'    => $leadId,
            'module'     => 'quotation',
            'action'     => 'reopen_requested',
            'actor_type' => 'customer',
            'actor_name' => $custName !== '' ? $custName : 'Customer',
            'ref_table'  => 'tbl_sale_lead',
            'ref_id'     => $leadId,
            'meta'       => [
                'quotation_status' => 'reopen_requested',
                'source'           => 'portal',
            ],
        ]]);

        return $this->json([
            'error'   => 'No',
            'message' => 'Your request has been sent. Your sales representative will contact you shortly.',
        ]);
    }

    // ── Notification Helpers ──

    protected function notifySalesRepOpened(int $leadId, array $arLeadInfo): void
    {
        $custName = $arLeadInfo['customer_name'] ?? 'Customer';
        $quotNo   = $arLeadInfo['quotation_no'] ?? '';
        $repEmail = $arLeadInfo['sales_rep_email'] ?? '';

        if (empty($repEmail)) return;

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
        $appName   = $appConfig->company_name ?? 'Start Solar';

        try {
            (new \App\Services\MailService())->send([
                'to'        => $repEmail,
                'subject'   => "Quotation Opened by {$custName} - {$quotNo}",
                'body_html' => "<div style='font-family:Arial,sans-serif;padding:24px;max-width:520px;'>
                    <h2 style='color:#0d9488;'>Customer Opened Quotation</h2>
                    <p><strong>{$custName}</strong> has just opened quotation <strong>{$quotNo}</strong>.</p>
                    <p style='color:#667085;font-size:13px;'>This is a good time to follow up!</p>
                    <p><a href='" . site_url("quotation/{$leadId}") . "' style='display:inline-block;padding:10px 24px;background:#0d9488;color:#fff;border-radius:6px;text-decoration:none;font-weight:600;'>View Lead</a></p>
                    <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
                    <p style='color:#94a3b8;font-size:11px;'>{$appName}</p>
                </div>",
                'sync' => true,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Quotation opened notification failed: ' . $e->getMessage());
        }
    }

    protected function notifySalesRepApproved(int $leadId, array $arLeadInfo): void
    {
        $custName = $arLeadInfo['customer_name'] ?? 'Customer';
        $quotNo   = $arLeadInfo['quotation_no'] ?? '';
        $repEmail = $arLeadInfo['sales_rep_email'] ?? '';

        if (empty($repEmail)) return;

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
        $appName   = $appConfig->company_name ?? 'Start Solar';

        try {
            (new \App\Services\MailService())->send([
                'to'        => $repEmail,
                'subject'   => "APPROVED! Quotation {$quotNo} signed by {$custName}",
                'body_html' => "<div style='font-family:Arial,sans-serif;padding:24px;max-width:520px;'>
                    <h2 style='color:#027a48;'>&#127881; Quotation Approved!</h2>
                    <p><strong>{$custName}</strong> has approved and signed quotation <strong>{$quotNo}</strong>.</p>
                    <p>Please proceed with the next steps.</p>
                    <p><a href='" . site_url("quotation/{$leadId}") . "' style='display:inline-block;padding:10px 24px;background:#027a48;color:#fff;border-radius:6px;text-decoration:none;font-weight:600;'>View Details</a></p>
                    <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
                    <p style='color:#94a3b8;font-size:11px;'>{$appName}</p>
                </div>",
                'sync' => true,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Approval notification to rep failed: ' . $e->getMessage());
        }
    }

    protected function sendApprovalToCustomer(int $leadId, array $arLeadInfo, ?string $pdfPath, ?string $pdfName): void
    {
        $email    = $arLeadInfo['email'] ?? '';
        $custName = $arLeadInfo['customer_name'] ?? 'Customer';
        $quotNo   = $arLeadInfo['quotation_no'] ?? '';

        if (empty($email)) return;

        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
        $appName   = $appConfig->company_name ?? 'Start Solar';

        $attachments = [];
        if ($pdfPath && is_file($pdfPath)) {
            $attachments[] = ['path' => $pdfPath, 'name' => $pdfName ?: 'Signed_Quotation.pdf'];
        }

        try {
            (new \App\Services\MailService())->send([
                'to'          => $email,
                'subject'     => "Quotation {$quotNo} Approved - Thank You, {$custName}!",
                'body_html'   => "<div style='font-family:Arial,sans-serif;padding:24px;max-width:520px;margin:0 auto;'>
                    <h2 style='color:#027a48;'>Thank You!</h2>
                    <p>Hi <strong>{$custName}</strong>,</p>
                    <p>Thank you for approving your solar quotation <strong>{$quotNo}</strong>. Your signed quotation is attached to this email for your records.</p>
                    <p>Our team will be in touch shortly to discuss the next steps, including scheduling your installation.</p>
                    <div style='background:#f0fdf4;border:1px solid #a6f4c5;border-radius:10px;padding:16px;margin:20px 0;text-align:center;'>
                        <div style='font-size:24px;margin-bottom:8px;'>&#9989;</div>
                        <div style='font-weight:700;color:#027a48;'>Quotation Confirmed</div>
                        <div style='font-size:12px;color:#667085;margin-top:4px;'>{$quotNo} | Approved on " . date('d M Y') . "</div>
                    </div>
                    <p>If you have any questions, please contact us:</p>
                    <p style='color:#475569;font-size:13px;'>{$appConfig->phone_no} | {$appConfig->email}</p>
                    <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
                    <p style='color:#94a3b8;font-size:11px;'>{$appName}</p>
                </div>",
                'attachments' => $attachments,
                'sync'        => true,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Approval email to customer failed: ' . $e->getMessage());
        }
    }

    /**
     * Get all documents visible to customer: lead files by category + product docs.
     */
    protected function getCustomerDocuments(int $leadId, array $arLeadInfo): array
    {
        $db = db_connect();
        $docs = [];

        // 1. Lead files grouped by document category
        $leadFiles = $db->table('tbl_leads_files lf')
            ->select('lf.*, dc.name AS category_name')
            ->join('tbl_doc_cat dc', 'dc.id = lf.doc_type', 'left')
            ->where('lf.lead_id', $leadId)
            ->where('lf.status', 1)
            ->orderBy('dc.name')
            ->orderBy('lf.uploaded_on', 'DESC')
            ->get()->getResultArray();

        $grouped = [];
        foreach ($leadFiles as $f) {
            $cat = $f['category_name'] ?: 'Other Documents';
            $grouped[$cat][] = $f;
        }
        $docs['categories'] = $grouped;

        // 2. Product documents from first system
        $productDocs = [];
        foreach ($arLeadInfo['systems'] ?? [] as $sys) {
            foreach ($sys['products'] ?? [] as $prod) {
                if (!empty($prod['docs'])) {
                    $pidNames = [1 => 'Panel', 2 => 'Inverter', 3 => 'Battery'];
                    $label = ($pidNames[(int)$prod['pid']] ?? 'Product') . ' - ' . ($prod['brand'] ?? '');
                    $productDocs[$label] = $prod['docs'];
                }
            }
            break; // first system only
        }
        $docs['products'] = $productDocs;

        // 3. Shared documents
        $shared = $db->table('tbl_document_shared')
            ->where('lead_id', $leadId)
            ->where('is_revoked', 0)
            ->orderBy('shared_on', 'DESC')
            ->get()->getResultArray();
        $docs['shared'] = $shared;

        return $docs;
    }

    protected function json(array $data): ResponseInterface
    {
        return $this->response->setJSON($data);
    }
}

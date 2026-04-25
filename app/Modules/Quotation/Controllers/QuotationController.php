<?php

namespace Modules\Quotation\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Quotation\Models\QuotationModel;
use Modules\Quotation\Services\QuotationPdfService;
use Modules\Quotation\Services\QuotationVersionService;
use App\Services\MailService;
use App\Services\MailDataService;
use App\Services\MailTemplateRenderer;

class QuotationController extends BaseController
{
    protected const TEMPLATE_CODE = 'PROPOSAL_REVIEW_SIGN';

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Quotation Dashboard - listing + analytics.
     */
    public function dashboard()
    {
        $ctx    = $this->ctx();
        $userId = $ctx['user_id'];
        $role   = $ctx['group_name'];

        helper('security_helper');

        $appConfig = $this->data['appConfig'];
        $validDays = (int)($appConfig->quote_valid_days ?? 14);
        $today     = date('Y-m-d');
        $expiryRef = date('Y-m-d', strtotime("-{$validDays} days"));       // sent before this = expired
        $expWarn   = date('Y-m-d', strtotime("-" . ($validDays - 2) . " days")); // sent before this = expiring soon

        // ── Date filter ──
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));

        // ── Rep filter (from reports drilldown) ──
        $repFilter = (int) ($this->request->getGet('rep') ?? 0);
        $repName   = '';
        if ($repFilter > 0) {
            $repRow = $this->db->table('users_list')->select('alias_name')->where('id', $repFilter)->get()->getRowArray();
            $repName = $repRow['alias_name'] ?? '';
        }

        // ── Analytics via COUNT queries (no need to load all rows) ──
        $visWhere = '';
        $visBinds = [];
        if (!in_array($role, ['superadmin', 'manager'])) {
            $visWhere = ' AND l.sales_rep_id = ?';
            $visBinds = [$userId];
        }
        if ($repFilter > 0 && in_array($role, ['superadmin', 'manager'])) {
            $visWhere .= ' AND l.sales_rep_id = ?';
            $visBinds[] = $repFilter;
        }
        if ($dateFrom !== '') {
            $visWhere .= ' AND sl.quotation_sent_on >= ?';
            $visBinds[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $visWhere .= ' AND sl.quotation_sent_on <= ?';
            $visBinds[] = $dateTo . ' 23:59:59';
        }

        $analyticsRow = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(IF(sl.quotation_sent_on IS NOT NULL, 1, 0)) AS sent,
                SUM(IF(sl.quotation_view_count > 0, 1, 0)) AS viewed,
                SUM(IF(sl.quotation_approved = 'Yes', 1, 0)) AS approved,
                SUM(IF(sl.quotation_approved != 'Yes' AND sl.quotation_sent_on IS NOT NULL AND sl.quotation_sent_on < '{$expiryRef}', 1, 0)) AS expired,
                SUM(IF(sl.quotation_approved != 'Yes' AND sl.quotation_sent_on IS NOT NULL AND sl.quotation_sent_on >= '{$expiryRef}' AND sl.quotation_sent_on < '{$expWarn}', 1, 0)) AS expiring
            FROM tbl_sale_lead sl
            LEFT JOIN leads l ON l.id = sl.lead_id
            WHERE sl.quotation_sent_on IS NOT NULL {$visWhere}
        ", $visBinds)->getRowArray();

        $sent     = (int)($analyticsRow['sent'] ?? 0);
        $viewed   = (int)($analyticsRow['viewed'] ?? 0);
        $approved = (int)($analyticsRow['approved'] ?? 0);
        $expired  = (int)($analyticsRow['expired'] ?? 0);
        $expiring = (int)($analyticsRow['expiring'] ?? 0);

        $analytics = [
            'total'     => (int)($analyticsRow['total'] ?? 0),
            'sent'      => $sent,
            'viewed'    => $viewed,
            'approved'  => $approved,
            'expired'   => $expired,
            'expiring'  => $expiring,
            'conv_rate' => $sent > 0 ? round(($approved / $sent) * 100, 1) : 0,
            'view_rate' => $sent > 0 ? round(($viewed / $sent) * 100, 1) : 0,
        ];

        // ── Server-side filter ──
        $filter = $this->request->getGet('filter') ?? 'all';
        $allowedFilters = ['all', 'sent', 'viewed', 'approved', 'expired', 'expiring'];
        if (!in_array($filter, $allowedFilters)) {
            $filter = 'all';
        }

        // ── Count for current filter (for pagination) ──
        $countB = $this->db->table('tbl_sale_lead sl');
        $countB->join('leads l', 'l.id = sl.lead_id', 'left');
        if (!in_array($role, ['superadmin', 'manager'])) {
            $countB->where('l.sales_rep_id', $userId);
        } elseif ($repFilter > 0) {
            $countB->where('l.sales_rep_id', $repFilter);
        }
        $countB->where('sl.quotation_sent_on IS NOT NULL', null, false);
        if ($dateFrom !== '') $countB->where('sl.quotation_sent_on >=', $dateFrom);
        if ($dateTo !== '') $countB->where('sl.quotation_sent_on <=', $dateTo . ' 23:59:59');
        $this->applyStatusFilter($countB, $filter, $expiryRef, $expWarn);
        $filteredTotal = $countB->countAllResults(false);

        // ── Pagination ──
        $perPage     = 50;
        $currentPage = max(1, (int)($this->request->getGet('page') ?? 1));
        $totalRows   = $filteredTotal;
        $totalPages  = max(1, (int)ceil($totalRows / $perPage));
        $currentPage = min($currentPage, $totalPages);
        $offset      = ($currentPage - 1) * $perPage;

        // ── Paginated data query ──
        $b = $this->db->table('tbl_sale_lead sl');
        $b->select("sl.lead_id, sl.quotation_sent_on, sl.quotation_approved, sl.quotation_approved_date,
                    sl.quotation_status, sl.quotation_view_count, sl.quotation_first_viewed_at,
                    sl.quotation_last_viewed_at, sl.selected_system, sl.status as case_status,
                    sl.email_opened_at, sl.email_open_count, sl.quotation_version,
                    sl.customer_signature,
                    CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                    l.email, l.phone_no, l.state, l.suburb,
                    u.alias_name AS sales_rep", false);
        $b->join('leads l', 'l.id = sl.lead_id', 'left');
        $b->join('users u', 'u.id = l.sales_rep_id', 'left');

        if (!in_array($role, ['superadmin', 'manager'])) {
            $b->where('l.sales_rep_id', $userId);
        } elseif ($repFilter > 0) {
            $b->where('l.sales_rep_id', $repFilter);
        }

        $b->where('sl.quotation_sent_on IS NOT NULL', null, false);
        if ($dateFrom !== '') $b->where('sl.quotation_sent_on >=', $dateFrom);
        if ($dateTo !== '') $b->where('sl.quotation_sent_on <=', $dateTo . ' 23:59:59');
        $this->applyStatusFilter($b, $filter, $expiryRef, $expWarn);
        $b->orderBy('sl.quotation_sent_on', 'DESC');
        $b->limit($perPage, $offset);
        $rows = $b->get()->getResultArray();

        // Process only the paginated rows
        foreach ($rows as &$r) {
            $r['encrypted_id'] = encrypt_url($r['lead_id']);
            $r['_status'] = $r['quotation_status'] ?? 'draft';

            if (!empty($r['quotation_sent_on']) && ($r['quotation_approved'] ?? '') !== 'Yes') {
                $expDate = date('Y-m-d', strtotime($r['quotation_sent_on'] . " +{$validDays} days"));
                $r['expiry_date'] = $expDate;
                if ($today > $expDate) {
                    $r['_status'] = 'expired';
                } elseif ($today >= date('Y-m-d', strtotime($expDate . ' -2 days'))) {
                    $r['_expiring_soon'] = true;
                }
            }
        }
        unset($r);

        return view('\Modules\Quotation\Views\dashboard', array_merge($this->data, [
            'title'       => 'Quotations',
            'rows'        => $rows,
            'analytics'   => $analytics,
            'validDays'   => $validDays,
            'currentPage' => $currentPage,
            'totalPages'  => $totalPages,
            'totalRows'   => $totalRows,
            'perPage'     => $perPage,
            'activeFilter' => $filter,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'repFilter'    => $repFilter,
            'repName'      => $repName,
        ]));
    }

    /**
     * Preview quotation in browser.
     */
    public function index($lead_id = 0)
    {
        $this->data['arLeadInfo'] = (new QuotationModel())->quotation_data($lead_id);
        $this->data['lead_id']    = $lead_id;

        $db = db_connect();
        $saleLead = $db->table('tbl_sale_lead')->where('lead_id', $lead_id)->get()->getRowArray();
        $tncModel = new \Modules\Master\Models\TNCModel();
        if (!empty($saleLead['tnc_id'])) {
            $this->data['tnc'] = $tncModel->find($saleLead['tnc_id']);
        } else {
            $systemType = $saleLead['system_type'] ?? 'Residential';
            $this->data['tnc'] = $tncModel->where(['status' => 1, 'system_type' => $systemType])->first();
        }

        return view('\Modules\Quotation\Views\quotation', $this->data);
    }

    /**
     * AJAX: Quotation version history for salesform offcanvas.
     */
    public function versions(int $leadId)
    {
        $versionSvc = new QuotationVersionService();
        $versions   = $versionSvc->getVersions($leadId);

        // Get current quotation info
        $saleLead = $this->db->table('tbl_sale_lead')
            ->select('quotation_sent_on, quotation_approved, quotation_approved_date, quotation_status, quotation_version, email_open_count, quotation_view_count')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        return view('\Modules\Quotation\Views\version_history', [
            'leadId'   => $leadId,
            'versions' => $versions,
            'saleLead' => $saleLead ?? [],
        ]);
    }

    /**
     * Quick SMS from dashboard.
     */
    public function quickSms()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId  = (int) $this->request->getPost('lead_id');
        $tplCode = $this->request->getPost('template') ?? 'QUOTATION_REMINDER';

        if ($leadId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead']);
        }

        try {
            $mailData = (new MailDataService())->forLead($leadId);
            $phone    = $mailData['leads']['phone_no'] ?? $mailData['leads']['mobile_no'] ?? '';

            if (empty($phone)) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'No phone number']);
            }

            $sms = new \App\Services\SMSService();
            $result = $sms->send([
                'to_phone'      => $phone,
                'template_code' => $tplCode,
                'vars'          => $mailData,
                'lead_id'       => $leadId,
                'user_id'       => $this->currentUser->id,
            ]);

            // Log activity
            $this->db->table('tbl_lead_remarks')->insert([
                'lead_id'  => $leadId,
                'added_by' => $this->currentUser->id,
                'remarks'  => "Quick SMS ({$tplCode}) sent to {$phone}",
            ]);

            Events::trigger('lead.activity', [[
                'lead_id'    => $leadId,
                'module'     => 'communication',
                'action'     => 'sms_sent',
                'actor_type' => 'staff',
                'actor_id'   => (int) $this->currentUser->id,
                'meta'       => [
                    'template_code' => $tplCode,
                    'channel'       => 'sms',
                    'recipient'     => $phone,
                    'source'        => 'staff_action',
                ],
            ]]);

            return $this->jsonResponse([
                'error'   => 'No',
                'message' => 'SMS sent to ' . $phone,
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => $e->getMessage()]);
        }
    }

    /**
     * POST /quotation/send-reminder — Send reminder via email/sms/both.
     */
    public function sendReminder()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId  = (int) $this->request->getPost('lead_id');
        $channel = trim((string) $this->request->getPost('channel'));

        if ($leadId <= 0 || !in_array($channel, ['email', 'sms', 'both'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead and channel are required.']);
        }

        // Block if approved
        $saleLead = $this->db->table('tbl_sale_lead')
            ->select('quotation_approved')
            ->where('lead_id', $leadId)
            ->get()->getRowArray();

        if (($saleLead['quotation_approved'] ?? '') === 'Yes') {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'This quotation is already approved.']);
        }

        $lead = $this->db->table('leads')
            ->select('email, phone_no, mobile_no')
            ->where('id', $leadId)
            ->get()->getRowArray();

        if (!$lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found.']);
        }

        $mailData = (new MailDataService())->forLead($leadId);
        $results  = [];
        $userId   = (int) $this->currentUser->id;

        // Email
        if (in_array($channel, ['email', 'both'])) {
            $email = trim($lead['email'] ?? '');
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $results[] = 'Email skipped — no valid email.';
            } else {
                $mail = new \App\Services\MailService();
                $resp = $mail->send([
                    'sync'          => true,
                    'template_code' => 'QUOTATION_REMINDER',
                    'to'            => $email,
                    'lead_id'       => $leadId,
                    'sent_by'       => $userId,
                    'vars'          => $mailData,
                ]);
                $results[] = ($resp['success'] ?? false) ? 'Email sent.' : ('Email failed: ' . ($resp['error'] ?? 'Unknown'));
            }
        }

        // SMS
        if (in_array($channel, ['sms', 'both'])) {
            $phone = trim($lead['mobile_no'] ?? $lead['phone_no'] ?? '');
            if ($phone === '') {
                $results[] = 'SMS skipped — no phone number.';
            } else {
                $sms = new \App\Services\SMSService();
                $resp = $sms->send([
                    'template_code' => 'QUOTATION_REMINDER',
                    'to_phone'      => $phone,
                    'lead_id'       => $leadId,
                    'user_id'       => $userId,
                    'vars'          => $mailData,
                ]);
                $results[] = ($resp['success'] ?? false) ? 'SMS sent.' : ('SMS failed: ' . ($resp['error'] ?? 'Unknown'));
            }
        }

        // Log remark
        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'remarks'  => 'Quotation reminder sent via ' . $channel . ': ' . implode(' | ', $results),
        ]);

        Events::trigger('lead.activity', [[
            'lead_id'    => $leadId,
            'module'     => 'quotation',
            'action'     => 'resent',
            'actor_type' => 'staff',
            'actor_id'   => $userId,
            'meta'       => [
                'quotation_status' => 'reminder_sent',
                'channel'          => $channel,
                'results'          => $results,
                'source'           => 'staff_action',
            ],
        ]]);

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => implode(' | ', $results),
        ]);
    }

    /**
     * Sales Performance Reports.
     */
    public function reports()
    {
        $ctx  = $this->ctx();
        $role = $ctx['group_name'];
        $db   = $this->db;

        helper('security_helper');

        $appConfig = $this->data['appConfig'];
        $validDays = (int)($appConfig->quote_valid_days ?? 14);

        // Rep-wise stats
        $repStats = $db->query("
            SELECT u.id AS rep_id, u.alias_name AS rep_name,
                COUNT(*) AS total_sent,
                SUM(IF(sl.quotation_status='viewed' OR sl.quotation_status='approved',1,0)) AS total_viewed,
                SUM(IF(sl.quotation_status='approved',1,0)) AS total_approved,
                ROUND(SUM(IF(sl.quotation_status='approved',1,0))/NULLIF(COUNT(*),0)*100, 1) AS conv_rate,
                AVG(DATEDIFF(sl.quotation_approved_date, sl.quotation_sent_on)) AS avg_days_to_approve
            FROM tbl_sale_lead sl
            JOIN leads l ON l.id = sl.lead_id
            JOIN users u ON u.id = l.sales_rep_id
            WHERE sl.quotation_sent_on IS NOT NULL
            GROUP BY u.id, u.alias_name
            ORDER BY total_approved DESC
        ")->getResultArray();

        // Monthly trend
        $monthlyTrend = $db->query("
            SELECT DATE_FORMAT(sl.quotation_sent_on, '%Y-%m') AS month,
                COUNT(*) AS sent,
                SUM(IF(sl.quotation_status='approved',1,0)) AS approved
            FROM tbl_sale_lead sl
            WHERE sl.quotation_sent_on IS NOT NULL
            AND sl.quotation_sent_on >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(sl.quotation_sent_on, '%Y-%m')
            ORDER BY month ASC
        ")->getResultArray();

        // Pipeline value (total net payable for sent/viewed quotes)
        $pipeline = $db->query("
            SELECT
                SUM(IF(sl.quotation_status IN ('sent','viewed'), lsd.charged_to_customer, 0)) AS pipeline_value,
                SUM(IF(sl.quotation_status='approved', lsd.charged_to_customer, 0)) AS won_value,
                COUNT(DISTINCT IF(sl.quotation_status IN ('sent','viewed'), sl.lead_id, NULL)) AS pipeline_count
            FROM tbl_sale_lead sl
            LEFT JOIN tbl_lead_system_detail lsd ON lsd.lead_id = sl.lead_id AND lsd.sid = IF(sl.selected_system > 0, sl.selected_system, 1)
            WHERE sl.quotation_sent_on IS NOT NULL
        ")->getRowArray();

        return view('\Modules\Quotation\Views\reports', array_merge($this->data, [
            'title'        => 'Sales Performance Reports',
            'repStats'     => $repStats,
            'monthlyTrend' => $monthlyTrend,
            'pipeline'     => $pipeline ?? [],
        ]));
    }

    /**
     * Download quotation as PDF.
     */
    public function download($lead_id = 0)
    {
        $template = $this->request->getGet('template') ?? 'template_2';
        try {
            $pdfSvc     = new QuotationPdfService();
            $result     = $pdfSvc->generate((int) $lead_id, $template);
            $pdfContent = file_get_contents($result['file_path']);
            $fileName   = $result['file_name'];
            @unlink($result['file_path']);

            return $this->response
                ->setStatusCode(200)
                ->setContentType('application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->setHeader('Content-Length', (string) strlen($pdfContent))
                ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->setBody($pdfContent);
        } catch (\Throwable $e) {
            log_message('error', 'PDF download failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Email compose page (GET) + Send (POST).
     */
    public function sendQuotation($lead_id = 0)
    {
        $quotModel  = new QuotationModel();
        $arLeadInfo = $quotModel->quotation_data($lead_id);

        if (empty($arLeadInfo)) {
            return redirect()->back()->with('error', 'Lead not found');
        }

        if (strtoupper($this->request->getMethod()) === 'POST') {
            return $this->processSend($lead_id, $arLeadInfo);
        }

        // ── GET: Compose page ──
        // Load template
        $tplModel = model('\Modules\Master\Models\MailTemplate\MailTemplateModel');
        $tpl      = $tplModel->where('code', self::TEMPLATE_CODE)->where('is_active', 1)->first();

        // Get all placeholder data via MailDataService
        $mailData = (new MailDataService())->forLead((int) $lead_id);

        // Add quotation-specific vars
        $mailData['quotation'] = [
            'no'   => $arLeadInfo['quotation_no'] ?? '',
            'date' => $arLeadInfo['quotation_sent_on'] ?? date('d-M-Y'),
        ];

        // Render subject + body from template with full data
        $renderer = new MailTemplateRenderer();
        $appName  = $mailData['company']['company_name'] ?? '';
        $subject  = $tpl ? $renderer->render($tpl['subject'] ?? '', $mailData) : "Solar Quotation {$arLeadInfo['quotation_no']} from {$appName}";
        $mailBody = $tpl ? $renderer->render($tpl['body_html'] ?? '', $mailData) : '';

        // To / CC
        $toList = $mailData['leads']['email'] ?? $arLeadInfo['email'] ?? '';
        $ccList = $mailData['salesrep']['sales_rep_email'] ?? '';

        // Gather documents for sidebar
        $documents = $this->gatherDocuments($lead_id, $arLeadInfo);

        $this->data['arLeadInfo']   = $arLeadInfo;
        $this->data['lead_id']      = $lead_id;
        $this->data['subject_line'] = $subject;
        $this->data['to_list']      = $toList;
        $this->data['cc_list']      = $ccList;
        $this->data['mail_body']    = $mailBody;
        $this->data['arDocuments']  = $documents;

        return view('\Modules\Quotation\Views\send_quotation', $this->data);
    }

    /**
     * Process the email send via MailService.
     */
    protected function processSend(int $leadId, array $arLeadInfo): ResponseInterface
    {
        $post = $this->request->getPost();

        $rules = [
            'subject_line' => 'required',
            'to_list'      => 'required',
            'mail_body'    => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->jsonResponse([
                'error'   => 'Yes',
                'errors'  => $this->validation->getErrors(),
                'message' => 'Please check and provide all required fields',
            ]);
        }

        $subjectLine  = $post['subject_line'];
        $toList       = $post['to_list'];
        $ccList       = $post['cc_list'] ?? '';
        $mailBody     = $post['mail_body'];
        $channel      = $post['channel'] ?? 'email';
        $checkedFiles = $post['files'] ?? [];

        try {
            helper('security_helper');

            // 1. Build attachments from user-selected docs only
            $attachments = [];
            foreach ($checkedFiles as $fileEntry) {
                $parts = explode('|', $fileEntry, 2);
                if (!empty($parts[0])) {
                    $attachments[] = ['path' => $parts[0], 'name' => basename($parts[0])];
                }
            }

            // 2. Inject email open tracking pixel into body
            $encId       = encrypt_url($leadId);
            $trackingUrl = site_url("track/email-open/{$encId}");
            $mailBody   .= '<img src="' . $trackingUrl . '" width="1" height="1" style="display:none" alt="">';

            // 3. Create version snapshot
            $versionSvc = new QuotationVersionService();
            $version    = $versionSvc->createSnapshot($leadId, $this->currentUser->id);

            // 4. Get mail context via MailDataService
            $mailData = (new MailDataService())->forLead($leadId);

            // 5. Send email via MailService
            $mailService = new MailService();
            $result = $mailService->send([
                'template_code'   => self::TEMPLATE_CODE,
                'to'              => $toList,
                'cc'              => $ccList,
                'subject'         => $subjectLine,
                'body_html'       => $mailBody,
                'vars'            => $mailData,
                'attachments'     => $attachments,
                'customer_email'  => $mailData['leads']['email'] ?? $arLeadInfo['email'] ?? '',
                'sales_rep_email' => $mailData['salesrep']['sales_rep_email'] ?? '',
                'sync'            => true,
            ]);

            // 6. Send SMS if both channel selected (uses QUOTATION_SENT template)
            if ($channel === 'both') {
                $phone = $mailData['leads']['phone_no'] ?? $mailData['leads']['mobile_no'] ?? '';
                if ($phone) {
                    $sms = new \App\Services\SMSService();
                    $sms->send([
                        'to_phone'      => $phone,
                        'template_code' => 'QUOTATION_SENT',
                        'vars'          => $mailData,
                        'lead_id'       => $leadId,
                        'user_id'       => $this->currentUser->id,
                    ]);
                }
            }

            // 5. Update quotation_sent_on + status
            $this->db->table('tbl_sale_lead')
                ->where('lead_id', $leadId)
                ->update([
                    'quotation_sent_on' => date('Y-m-d'),
                    'quotation_status'  => 'sent',
                ]);

            // 6. Log activity + in-app notification
            $this->db->table('tbl_lead_remarks')->insert([
                'lead_id'  => $leadId,
                'added_by' => $this->currentUser->id,
                'remarks'  => 'Quotation sent to ' . $toList . ' on ' . date('d-M-Y H:i'),
            ]);
            Events::trigger('lead.activity', [[
                'lead_id'    => $leadId,
                'module'     => 'quotation',
                'action'     => 'sent',
                'actor_type' => 'staff',
                'actor_id'   => (int) $this->currentUser->id,
                'ref_table'  => 'tbl_sale_lead',
                'ref_id'     => $leadId,
                'meta'       => [
                    'quotation_status' => 'sent',
                    'channel'          => $channel,
                    'to'               => $toList,
                    'cc'               => $ccList,
                    'version'          => $version['version_number'] ?? $version['version'] ?? null,
                    'source'           => 'staff_action',
                ],
            ]]);
            (new \Modules\Quotation\Services\QuotationNotificationService())
                ->quotationSent($leadId, $arLeadInfo['customer_name'] ?? '', $this->currentUser->id);

            // 7. Auto-create follow-up (3 days from now)
            $this->createQuotationFollowup($leadId);

            if (!$result['success']) {
                return $this->jsonResponse([
                    'error'   => 'Yes',
                    'message' => 'Mail service error: ' . ($result['error'] ?? 'Unknown error'),
                ]);
            }

            return $this->jsonResponse([
                'error'   => 'No',
                'message' => 'Quotation sent successfully to ' . $toList,
            ]);

        } catch (\Throwable $e) {
            log_message('error', 'Quotation send failed: ' . $e->getMessage());
            return $this->jsonResponse([
                'error'   => 'Yes',
                'message' => 'Failed to send: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Gather all attachable documents for the compose sidebar.
     */
    protected function gatherDocuments(int $leadId, array $arLeadInfo): array
    {
        $docs = ['products' => [], 'lead_files' => []];

        if (!empty($arLeadInfo['systems'])) {
            foreach ($arLeadInfo['systems'] as $system) {
                foreach ($system['products'] ?? [] as $product) {
                    if (!empty($product['docs'])) {
                        $docs['products'][] = [
                            'brand' => $product['brand'] ?? '',
                            'model' => $product['model'] ?? '',
                            'docs'  => $product['docs'],
                        ];
                    }
                }
                break;
            }
        }

        $leadFiles = $this->db->table('tbl_leads_files')
            ->where('lead_id', $leadId)
            ->where('status', 1)
            ->get()->getResultArray();
        $docs['lead_files'] = $leadFiles ?: [];

        return $docs;
    }

    /**
     * Auto-create a follow-up entry after quotation is sent.
     */
    protected function createQuotationFollowup(int $leadId): void
    {
        try {
            $followupDate = date('Y-m-d', strtotime('+3 days'));
            $this->db->table('tbl_follow_up')->insert([
                'lead_id'          => $leadId,
                'follow_status'    => 'Follow up',
                'contact_result'   => 'Quotation Sent',
                'priority'         => 1,
                'next_action_date' => $followupDate,
                'next_action_time' => '10:00:00',
                'met_status'       => 'No',
                'remarks'          => 'Auto: Follow up on quotation sent on ' . date('d-M-Y'),
                'added_by'         => $this->currentUser->id,
                'added_on'         => date('Y-m-d H:i:s'),
                'is_latest'        => 1,
            ]);
            // Unmark previous latest
            $this->db->table('tbl_follow_up')
                ->where('lead_id', $leadId)
                ->where('id !=', $this->db->insertID())
                ->where('is_latest', 1)
                ->update(['is_latest' => 0]);
        } catch (\Throwable $e) {
            log_message('error', 'Auto followup creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Apply status filter conditions to a query builder.
     */
    protected function applyStatusFilter($builder, string $filter, string $expiryRef, string $expWarn): void
    {
        switch ($filter) {
            case 'sent':
                $builder->where('sl.quotation_status', 'sent');
                break;
            case 'viewed':
                $builder->where('sl.quotation_view_count >', 0);
                break;
            case 'approved':
                $builder->where('sl.quotation_approved', 'Yes');
                break;
            case 'expired':
                $builder->where("sl.quotation_approved != 'Yes'", null, false);
                $builder->where("sl.quotation_sent_on < '{$expiryRef}'", null, false);
                break;
            case 'expiring':
                $builder->where("sl.quotation_approved != 'Yes'", null, false);
                $builder->where("sl.quotation_sent_on >= '{$expiryRef}'", null, false);
                $builder->where("sl.quotation_sent_on < '{$expWarn}'", null, false);
                break;
            // 'all' - no extra filter
        }
    }
}

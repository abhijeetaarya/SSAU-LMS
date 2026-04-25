<?php

namespace Modules\Sms\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\SmsTemplateModel;
use App\Services\SMSService;
use App\Services\SmsTemplateRenderer;
use App\Services\MailDataService;

class SmsController extends BaseController
{
    protected SmsTemplateModel $templateModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->templateModel = new SmsTemplateModel();
    }

    /**
     * GET /sms/{lead_id}
     * SMS Compose page — uses MailDataService as single source of truth
     */
    public function compose(int $leadId)
    {
        $mailData = (new MailDataService())->forLead($leadId);
        if (empty($mailData)) {
            return redirect()->back()->with('error', 'Lead not found.');
        }

        $leads    = $mailData['leads'] ?? [];
        $salesrep = $mailData['salesrep'] ?? [];
        $company  = $mailData['company'] ?? [];
        $sender   = $mailData['sender'] ?? [];

        // Installer (not in MailDataService, fetch separately)
        $db = db_connect();
        $installer = null;
        $installerId = $db->table('tbl_sale_lead')->select('installer_id')->where('lead_id', $leadId)->get()->getRow();
        if (!empty($installerId->installer_id)) {
            $installer = $db->table('tbl_installer')
                ->select('id, CONCAT_WS(" ", first_name, last_name) as name, contact_number')
                ->where('id', (int)$installerId->installer_id)
                ->get()->getRowArray();
        }

        // Build lead array for view (from MailDataService data)
        $lead = [
            'id'         => $leads['lead_id'] ?? $leads['id'] ?? $leadId,
            'ref_no'     => $leads['ref_no'] ?? '',
            'first_name' => $leads['first_name'] ?? '',
            'last_name'  => $leads['last_name'] ?? '',
            'phone_no'   => $leads['phone_no'] ?? '',
            'mobile_no'  => $leads['mobile_no'] ?? '',
            'email'      => $leads['email'] ?? '',
            'address'    => $leads['address'] ?? '',
            'suburb'     => $leads['suburb'] ?? '',
            'state'      => $leads['state'] ?? '',
            'postcode'   => $leads['postcode'] ?? '',
        ];

        $custName = $leads['customer_name'] ?? trim($lead['first_name'] . ' ' . $lead['last_name']);

        // Build recipients list
        $recipients = [];
        if (!empty($lead['mobile_no'])) {
            $recipients[] = ['label' => 'Customer Mobile', 'name' => $custName, 'phone' => $lead['mobile_no'], 'type' => 'customer', 'selected' => true];
        }
        if (!empty($lead['phone_no']) && ($lead['phone_no'] !== $lead['mobile_no'])) {
            $recipients[] = ['label' => 'Customer Phone', 'name' => $custName, 'phone' => $lead['phone_no'], 'type' => 'customer', 'selected' => false];
        }
        if (!empty($salesrep['sales_rep_no'])) {
            $recipients[] = ['label' => 'Sales Rep', 'name' => $salesrep['sales_rep'] ?? '', 'phone' => $salesrep['sales_rep_no'], 'type' => 'salesrep', 'selected' => false];
        }
        if ($installer && !empty($installer['contact_number'])) {
            $recipients[] = ['label' => 'Installer', 'name' => $installer['name'] ?? '', 'phone' => $installer['contact_number'], 'type' => 'installer', 'selected' => false];
        }

        // Templates grouped by type
        $userId    = (int) user_id();
        $templates = $this->templateModel->listForUser($userId);

        $grouped = ['system' => [], 'common' => [], 'individual' => []];
        foreach ($templates as $t) {
            $type = $t['template_type'] ?? 'common';
            $grouped[$type][] = $t;
        }

        // Placeholders for inserter
        $renderer     = new SmsTemplateRenderer();
        $placeholders = $renderer->listPlaceholders($userId, 'sms');

        $this->data['title']        = 'Send SMS — #' . $leadId;
        $this->data['lead']         = $lead;
        $this->data['recipients']   = $recipients;
        $this->data['templates']    = $grouped;
        $this->data['placeholders'] = $placeholders;
        $this->data['leadId']       = $leadId;
        $this->data['mailData']     = $mailData;

        return view('\Modules\Sms\Views\compose', $this->data);
    }

    /**
     * POST /sms/{lead_id}/send
     * Send SMS to selected recipients
     */
    public function send(int $leadId)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $body       = trim($this->request->getPost('body') ?? '');
        $phones     = $this->request->getPost('recipients') ?? [];
        $templateId = (int)($this->request->getPost('template_id') ?? 0);

        if (empty($body)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Message body is required.']);
        }
        if (empty($phones) || !is_array($phones)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Select at least one recipient.']);
        }

        // Render placeholders
        $renderer = new SmsTemplateRenderer();
        $rendered = $renderer->render($body, $leadId, [], (int)user_id());
        $finalBody = $rendered['body'] ?? $body;

        $smsService = new SMSService();
        $results    = [];
        $sentCount  = 0;

        foreach ($phones as $phone) {
            $phone = trim($phone);
            if (empty($phone)) continue;

            $result = $smsService->send([
                'to_phone'    => $phone,
                'body'        => $finalBody,
                'lead_id'     => $leadId,
                'user_id'     => (int)user_id(),
                'template_id' => $templateId ?: null,
            ]);

            $results[] = [
                'phone'   => $phone,
                'success' => !empty($result['success']),
                'error'   => $result['error'] ?? null,
                'log_id'  => $result['log_id'] ?? null,
            ];

            if (!empty($result['success'])) $sentCount++;
        }

        // Log remark
        if ($sentCount > 0) {
            $phoneList  = implode(', ', array_column(array_filter($results, fn($r) => $r['success']), 'phone'));
            $senderName = auth()->user()->alias_name ?? 'System';
            db_connect()->table('tbl_lead_remarks')->insert([
                'lead_id'    => $leadId,
                'type'       => 'remarks_for_all',
                'remarks'    => "SMS sent to {$phoneList} by {$senderName}.",
                'added_by'   => (int)user_id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => "{$sentCount}/" . count($phones) . " SMS sent successfully.",
            'results' => $results,
            'sent'    => $sentCount,
            'total'   => count($phones),
        ]);
    }

    /**
     * POST /sms/{lead_id}/preview
     * Render placeholders and return preview text
     */
    public function preview(int $leadId)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $body = trim($this->request->getPost('body') ?? '');
        if (empty($body)) {
            return $this->jsonResponse(['error' => 'No', 'preview' => '']);
        }

        $renderer = new SmsTemplateRenderer();
        $rendered = $renderer->render($body, $leadId, [], (int)user_id());

        return $this->jsonResponse([
            'error'   => 'No',
            'preview' => $rendered['body'] ?? $body,
        ]);
    }

    /**
     * POST /sms/save-template
     * Save current message as a personal template
     */
    public function saveTemplate()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $name = trim($this->request->getPost('name') ?? '');
        $body = trim($this->request->getPost('body') ?? '');

        if (empty($name) || empty($body)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Name and body are required.']);
        }

        $code   = strtoupper(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($name)));
        $userId = (int) user_id();

        // Check duplicate code for this user
        $exists = $this->templateModel
            ->where('code', $code)
            ->where('owner_user_id', $userId)
            ->where('template_type', 'individual')
            ->first();

        if ($exists) {
            // Update existing
            $this->templateModel->update($exists['id'], [
                'name' => $name,
                'body' => $body,
            ]);
            $msg = 'Template updated.';
        } else {
            $this->templateModel->insert([
                'code'          => $code,
                'name'          => $name,
                'body'          => $body,
                'template_type' => 'individual',
                'owner_user_id' => $userId,
                'scope'         => 'sms',
                'is_active'     => 1,
            ]);
            $msg = 'Template saved.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg]);
    }

    /**
     * GET /sms/{lead_id}/history
     * Return SMS log for this lead
     */
    public function history(int $leadId)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $logs = db_connect()->table('sms_logs sl')
            ->select('sl.id, sl.to_phone, sl.body, sl.status, sl.error, sl.created_at, u.alias_name as sent_by')
            ->join('users_list u', 'u.id = sl.user_id', 'left')
            ->where('sl.lead_id', $leadId)
            ->orderBy('sl.id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        return $this->jsonResponse([
            'error' => 'No',
            'logs'  => $logs,
        ]);
    }
}

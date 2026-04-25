<?php

namespace Modules\Email\Controllers;

use App\Controllers\BaseController;
use Modules\Email\Services\EmailComposeService;
use App\Services\MailService;
use App\Services\MailDataService;
use App\Services\MailTemplateRenderer;
use Modules\Master\Models\MailTemplate\MailTemplateModel;
use Modules\Master\Models\MailTemplate\MailLogModel;

class EmailController extends BaseController
{
    protected EmailComposeService $compose;

    public function __construct()
    {
        $this->compose = new EmailComposeService();
    }

    /**
     * GET /email/{leadId}              — General compose
     * GET /email/document-reposetory/{leadId} — Repository mail compose
     */
    public function compose(int $leadId, string $context = '')
    {
        $lead = $this->compose->getLeadInfo($leadId);
        if (empty($lead)) {
            return redirect()->back()->with('error', 'Lead not found.');
        }

        $ctx       = $this->ctx();
        $canSendAs = in_array($ctx['group_name'], ['superadmin', 'manager', 'admin'], true);
        $isRepo    = ($context === 'repository');

        // For repository context, build shared document link
        helper('security');
        $repoLink = site_url('shareddocument/' . encrypt_url($leadId));

        // Pre-select template for repository context
        $preSelectTemplate = 0;
        $templates = $this->compose->getFilteredTemplates($ctx['group_name'], $ctx['user_id']);

        if ($isRepo) {
            // Try to find a DOCUMENT_REPOSITORY or SHARED_DOCUMENT template
            foreach ($templates as $t) {
                $code = strtoupper($t['code'] ?? '');
                if (str_contains($code, 'REPOSITORY') || str_contains($code, 'SHARED_DOC') || str_contains($code, 'DOCUMENT_SHARE')) {
                    $preSelectTemplate = (int)$t['id'];
                    break;
                }
            }
        }

        return view('\Modules\Email\Views\compose', array_merge($this->data, [
            'title'             => $isRepo ? 'Send Document Repository' : 'Compose Email',
            'lead_id'           => $leadId,
            'lead'              => $lead,
            'templates'         => $templates,
            'leadFiles'         => $this->compose->getLeadFiles($leadId),
            'productDocs'       => $this->compose->getProductDocs($leadId),
            'canSendAs'         => $canSendAs,
            'salesReps'         => $canSendAs ? $this->compose->getSalesReps() : [],
            'context'           => $context,
            'isRepo'            => $isRepo,
            'repoLink'          => $repoLink,
            'preSelectTemplate' => $preSelectTemplate,
        ]));
    }

    /**
     * POST /email/load-template — AJAX: resolve template with lead placeholders.
     */
    public function loadTemplate()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Yes']);
        }

        $templateId = (int)$this->request->getPost('template_id');
        $leadId     = (int)$this->request->getPost('lead_id');

        $tpl = (new MailTemplateModel())->find($templateId);
        if (!$tpl) {
            return $this->response->setJSON([
                'error'            => 'Yes',
                'message'          => 'Template not found',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        // Resolve placeholders
        $dataService = new MailDataService();
        $vars        = $dataService->forLead($leadId);
        $renderer    = new MailTemplateRenderer();

        $subject  = $renderer->render($tpl['subject'] ?? '', $vars);
        $bodyHtml = $renderer->render($tpl['body_html'] ?? '', $vars);

        // Template attachments
        $attachments = $this->compose->getTemplateAttachments($templateId);

        return $this->response->setJSON([
            'error'            => 'No',
            'subject'          => $subject,
            'body_html'        => $bodyHtml,
            'cc_emails'        => $tpl['cc_emails'] ?? '',
            'bcc_emails'       => $tpl['bcc_emails'] ?? '',
            'send_to_type'     => $tpl['send_to_type'] ?? 'customer',
            'attachments'      => $attachments,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /email/{leadId}/send — Process email send.
     */
    public function send(int $leadId)
    {
        $lead = $this->compose->getLeadInfo($leadId);
        if (empty($lead)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Lead not found.']);
        }

        $ctx     = $this->ctx();
        $to      = array_filter(array_map('trim', explode(',', $this->request->getPost('to') ?? '')));
        $cc      = array_filter(array_map('trim', explode(',', $this->request->getPost('cc') ?? '')));
        $bcc     = array_filter(array_map('trim', explode(',', $this->request->getPost('bcc') ?? '')));
        $subject = trim($this->request->getPost('subject') ?? '');
        $body    = $this->request->getPost('body_html') ?? '';
        $channel = $this->request->getPost('channel') ?? 'email';
        $onBehalf = (int)($this->request->getPost('on_behalf_of') ?? 0);

        if (empty($to) || $subject === '' || $body === '') {
            return $this->response->setJSON([
                'error'   => 'Yes',
                'message' => 'To, Subject and Body are required.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }

        // Determine sender info
        $dataService = new MailDataService();
        $vars        = $dataService->forLead($leadId);

        $senderEmail = $vars['sender']['email'] ?? ($this->data['appConfig']->email ?? '');
        $senderName  = $vars['sender']['name'] ?? ($this->data['appConfig']->company_name ?? '');

        if ($onBehalf > 0) {
            $repInfo = db_connect()->table('users_list')
                ->select('alias_name, email')
                ->where('id', $onBehalf)
                ->get()->getRowArray();
            if ($repInfo) {
                $senderName  = $repInfo['alias_name'];
                $senderEmail = $repInfo['email'] ?: $senderEmail;
            }
        }

        // Collect file attachments
        $attachPaths = $this->collectAttachments();

        try {
            $mail = new MailService();
            $resp = $mail->send([
                'sync'      => true,
                'to'        => $to,
                'cc'        => $cc,
                'bcc'       => $bcc,
                'subject'   => $subject,
                'body_html' => $body,
                'vars'      => $vars,
                'attachments' => $attachPaths,
                'options'   => [
                    'replyTo'   => ['email' => $senderEmail, 'name' => $senderName],
                    'fromEmail' => $senderEmail,
                    'fromName'  => $senderName,
                ],
                // Pass through for logging
                'lead_id'      => $leadId,
                'sent_by'      => $ctx['user_id'],
                'on_behalf_of' => $onBehalf ?: null,
            ]);

            // Update mail_log with lead context
            $this->enrichMailLog($leadId, $ctx['user_id'], $onBehalf, $channel, $body);

            // Log activity
            $byName = auth()->user()->alias_name ?? 'System';
            $remark = "Email sent to " . implode(', ', $to) . " — Subject: {$subject}";
            if ($onBehalf > 0 && !empty($repInfo)) {
                $remark .= " (on behalf of {$repInfo['alias_name']})";
            }
            db_connect()->table('tbl_lead_remarks')->insert([
                'lead_id'  => $leadId,
                'added_by' => $ctx['user_id'],
                'remarks'  => $remark,
            ]);

            // SMS if channel = both
            if ($channel === 'both' && !empty($lead['mobile_no'])) {
                try {
                    (new \App\Services\SMSService())->send([
                        'template_code' => 'EMAIL_NOTIFICATION',
                        'to_phone'      => $lead['mobile_no'],
                        'vars'          => $vars,
                    ]);
                } catch (\Throwable $e) {
                    log_message('warning', 'Email SMS notification failed: ' . $e->getMessage());
                }
            }

            return $this->response->setJSON([
                'error'            => 'No',
                'message'          => 'Email sent successfully.',
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);

        } catch (\Throwable $e) {
            log_message('error', 'Email send failed: ' . $e->getMessage());
            return $this->response->setJSON([
                'error'            => 'Yes',
                'message'          => 'Failed to send email: ' . $e->getMessage(),
                'csrf_token_name'  => csrf_token(),
                'csrf_token_value' => csrf_hash(),
            ]);
        }
    }

    /**
     * GET /email/{leadId}/history
     */
    public function history(int $leadId)
    {
        $logs = (new MailLogModel())
            ->where('lead_id', $leadId)
            ->orderBy('id', 'DESC')
            ->findAll(50);

        // Enrich with sender names
        $db = db_connect();
        foreach ($logs as &$log) {
            $log['_sent_by_name'] = '';
            $log['_behalf_name'] = '';
            if (!empty($log['sent_by'])) {
                $u = $db->table('users_list')->select('alias_name')->where('id', $log['sent_by'])->get()->getRowArray();
                $log['_sent_by_name'] = $u['alias_name'] ?? '';
            }
            if (!empty($log['on_behalf_of'])) {
                $u = $db->table('users_list')->select('alias_name')->where('id', $log['on_behalf_of'])->get()->getRowArray();
                $log['_behalf_name'] = $u['alias_name'] ?? '';
            }
        }

        return view('\Modules\Email\Views\history', array_merge($this->data, [
            'title'   => 'Email History',
            'lead_id' => $leadId,
            'logs'    => $logs,
        ]));
    }

    /**
     * Enrich the most recent mail_log entry with lead context + inject tracking pixel.
     */
    private function enrichMailLog(int $leadId, int $sentBy, int $onBehalf, string $channel, string &$body): void
    {
        $db = db_connect();
        $log = $db->table('mail_logs')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        if (!$log) return;

        $db->table('mail_logs')->where('id', $log['id'])->update([
            'lead_id'      => $leadId,
            'sent_by'      => $sentBy,
            'on_behalf_of' => $onBehalf ?: null,
            'channel'      => $channel,
        ]);
    }

    /**
     * Collect attachment file paths from POST checkboxes + uploads.
     */
    private function collectAttachments(): array
    {
        $paths = [];

        // Lead files
        $leadFileIds = $this->request->getPost('lead_files') ?? [];
        if (!empty($leadFileIds)) {
            $db = db_connect();
            foreach ((array)$leadFileIds as $fid) {
                $f = $db->table('tbl_leads_files')->where('id', (int)$fid)->get()->getRowArray();
                if ($f && !empty($f['file_url'])) {
                    $paths[] = $f['file_url'];
                }
            }
        }

        // Product docs
        $prodDocIds = $this->request->getPost('product_docs') ?? [];
        if (!empty($prodDocIds)) {
            $db = db_connect();
            foreach ((array)$prodDocIds as $did) {
                $d = $db->table('tbl_product_documents')->where('id', (int)$did)->get()->getRowArray();
                if ($d && !empty($d['fileurl'])) {
                    $paths[] = base_url($d['fileurl']);
                }
            }
        }

        // Template attachments
        $tplAttIds = $this->request->getPost('tpl_attachments') ?? [];
        if (!empty($tplAttIds)) {
            $db = db_connect();
            foreach ((array)$tplAttIds as $aid) {
                $a = $db->table('mail_template_attachments')->where('id', (int)$aid)->get()->getRowArray();
                if ($a && !empty($a['file_path'])) {
                    $paths[] = $a['file_path'];
                }
            }
        }

        return $paths;
    }
}

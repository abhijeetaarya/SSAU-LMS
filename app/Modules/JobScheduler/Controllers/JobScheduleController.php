<?php

namespace Modules\JobScheduler\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\JobScheduler\Models\JobScheduleModel;

class JobScheduleController extends Controller
{
    protected JobScheduleModel $model;
    protected $db;

    public function __construct()
    {
        $this->model = new JobScheduleModel();
        $this->db    = db_connect();
        helper(['global', 'au_datetime', 'security']);
    }

    // ─── Helpers ─────────────────────────────────────────

    private function resolveInstaller(string $token): ?array
    {
        if ($token === '') return null;

        $inst = $this->model->getInstallerByToken($token);
        if (!$inst) return null;

        if (($inst['url_status'] ?? '') === 'revoked') return null;
        if ((int) ($inst['status'] ?? 0) !== 1) return null;

        return $inst;
    }

    private function jsonOk(string $message, array $extra = []): ResponseInterface
    {
        return $this->response->setJSON(array_merge(['error' => 'No', 'message' => $message], $extra));
    }

    private function jsonErr(string $message): ResponseInterface
    {
        return $this->response->setJSON(['error' => 'Yes', 'message' => $message]);
    }

    private function errorPage(string $title, string $message): string
    {
        return view('Modules\JobScheduler\Views\error', compact('title', 'message'));
    }

    // ─── Public Pages ────────────────────────────────────

    /**
     * GET /job-schedule/{token}
     */
    public function index(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) {
            return $this->errorPage('Access Denied', 'This job scheduler link is invalid, revoked, or the installer account is inactive.');
        }

        return view('Modules\JobScheduler\Views\dashboard', [
            'installer' => $inst,
            'token'     => $token,
        ]);
    }

    /**
     * GET /job-schedule/{token}/calendar
     */
    public function calendar(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->errorPage('Access Denied', 'Invalid link.');

        return view('Modules\JobScheduler\Views\calendar', [
            'installer' => $inst,
            'token'     => $token,
        ]);
    }

    /**
     * GET /job-schedule/{token}/job/{leadId}
     */
    public function jobDetail(string $token, int $leadId)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->errorPage('Access Denied', 'Invalid link.');

        $job = $this->model->getJobDetail($leadId, (int) $inst['id']);
        if (!$job) return $this->errorPage('Not Found', 'Job not found or you do not have access.');

        return view('Modules\JobScheduler\Views\job_detail', [
            'installer' => $inst,
            'token'     => $token,
            'job'       => $job,
        ]);
    }

    // ─── AJAX Endpoints ──────────────────────────────────

    /**
     * POST /job-schedule/{token}/api/jobs
     */
    public function apiJobs(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $filters = $this->request->getPost('filters') ?? [];
        if (!is_array($filters)) $filters = [];

        $installerId = (int) $inst['id'];
        $jobs = $this->model->getJobsList($installerId, $filters);

        // Add encrypted lead ID for satisfaction form links
        foreach ($jobs as &$j) {
            $j['enc_lead_id'] = encrypt_url((string) $j['lead_id']);
        }
        unset($j);

        // Stats (from all jobs, not filtered) — counts for each filter button
        $allJobs = $this->model->getJobsList($installerId, []);
        $unscheduled = 0; $scheduled = 0; $pending = 0; $installed = 0;
        $cesPending = 0; $invoicePending = 0;
        foreach ($allJobs as $j) {
            $hasSched    = !empty($j['scheduled_install_date']) && $j['scheduled_install_date'] !== '0000-00-00';
            $isInstalled = !empty($j['installed_date']) && $j['installed_date'] !== '0000-00-00';
            if (!$hasSched) $unscheduled++;
            if ($hasSched && !$isInstalled) $scheduled++;
            if (!$isInstalled) $pending++;
            if ($isInstalled && !$j['has_ces']) $cesPending++;
            if ($isInstalled && !$j['has_invoice']) $invoicePending++;
        }

        return $this->response->setJSON([
            'error' => 'No',
            'jobs'  => $jobs,
            'stats' => [
                'total'           => count($allJobs),
                'unscheduled'     => $unscheduled,
                'scheduled'       => $scheduled,
                'pending'         => $pending,
                'ces_pending'     => $cesPending,
                'invoice_pending' => $invoicePending,
            ],
        ]);
    }

    /**
     * POST /job-schedule/{token}/api/schedule
     */
    public function apiSchedule(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $leadId = (int) $this->request->getPost('lead_id');
        $date   = trim((string) $this->request->getPost('scheduled_install_date'));
        $time   = trim((string) $this->request->getPost('scheduled_install_time'));

        if (!$leadId || !$date) {
            return $this->jsonErr('Scheduled install date is required.');
        }

        // Check old date to determine if new or reschedule
        $oldRow = $this->db->table('tbl_sale_lead')
            ->select('scheduled_install_date')
            ->where('lead_id', $leadId)
            ->where('installer_id', (int) $inst['id'])
            ->get()->getRowArray();
        $hadOldDate = !empty($oldRow['scheduled_install_date']) && $oldRow['scheduled_install_date'] !== '0000-00-00';

        $mysqlDate = function_exists('mysql_date') ? mysql_date($date) : date('Y-m-d', strtotime($date));

        $this->db->table('tbl_sale_lead')
            ->where('lead_id', $leadId)
            ->where('installer_id', (int) $inst['id'])
            ->update([
                'scheduled_install_date' => $mysqlDate,
                'scheduled_install_time' => $time ?: null,
            ]);

        $this->notifyScheduleChange($leadId, $inst, $hadOldDate ? 'rescheduled' : 'scheduled', $date ?: $mysqlDate);

        return $this->jsonOk('Job scheduled for ' . ($date ?: $mysqlDate) . '.');
    }

    /**
     * POST /job-schedule/{token}/api/delete-schedule
     */
    public function apiDeleteSchedule(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $leadId = (int) $this->request->getPost('lead_id');

        $this->db->table('tbl_sale_lead')
            ->where('lead_id', $leadId)
            ->where('installer_id', (int) $inst['id'])
            ->update([
                'scheduled_install_date' => null,
                'scheduled_install_time' => null,
            ]);

        $this->notifyScheduleChange($leadId, $inst, 'schedule_deleted');

        return $this->jsonOk('Scheduled date removed.');
    }

    /**
     * POST /job-schedule/{token}/api/mark-installed
     */
    public function apiMarkInstalled(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $leadId = (int) $this->request->getPost('lead_id');
        $date   = trim((string) $this->request->getPost('install_date'));

        if (!$leadId || !$date) {
            return $this->jsonErr('Install date is required.');
        }

        $mysqlDate = function_exists('mysql_date') ? mysql_date($date) : date('Y-m-d', strtotime($date));

        $this->db->table('tbl_sale_lead')
            ->where('lead_id', $leadId)
            ->where('installer_id', (int) $inst['id'])
            ->update([
                'installed_date'         => $mysqlDate,
                'installed_by_installer' => 1,
            ]);

        $this->notifyScheduleChange($leadId, $inst, 'mark_installed', $date);

        return $this->jsonOk('Job marked as installed on ' . $date . '.');
    }

    /**
     * POST /job-schedule/{token}/api/upload-ces
     */
    public function apiUploadCes(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $leadId = (int) $this->request->getPost('lead_id');
        $files  = $this->request->getFileMultiple('files');

        if (empty($files)) return $this->jsonErr('No files selected.');

        $s3      = service('s3');
        $baseKey = 'uploads/document/' . $leadId;
        $saved   = 0;

        foreach ($files as $file) {
            if (!$file->isValid()) continue;

            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientName());
            $s3Key    = $baseKey . '/' . $safeName;

            $result = $s3->upload_file_aws_s3([
                'file'        => $file->getTempName(),
                's3_key'      => $s3Key,
                'contentType' => $file->getMimeType(),
            ]);

            if (($result['error'] ?? 'Yes') === 'No') {
                $this->db->table('tbl_leads_files')->insert([
                    'lead_id'      => $leadId,
                    'doc_type'     => 9, // CES
                    'filename'     => $file->getClientName(),
                    'filetype'     => strtolower($file->getExtension()),
                    'filepath'     => $s3Key,
                    'fileurl'      => $result['file_url'] ?? '',
                    'installer_id' => (int) $inst['id'],
                    'status'       => 1,
                ]);
                $saved++;
            }
        }

        if ($saved === 0) return $this->jsonErr('Upload failed.');

        $this->notifyScheduleChange($leadId, $inst, 'ces_uploaded', $saved . ' file(s)');

        return $this->jsonOk($saved . ' CES document(s) uploaded.');
    }

    /**
     * POST /job-schedule/{token}/api/submit-invoice
     */
    public function apiSubmitInvoice(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $leadId    = (int) $this->request->getPost('lead_id');
        $invoiceNo = trim((string) $this->request->getPost('invoice_no'));
        $amount    = (float) $this->request->getPost('invoice_amt');
        $gstApplied = $this->request->getPost('gst_applied') === 'Yes' ? 'Yes' : 'No';
        $gstAmt    = $gstApplied === 'Yes' ? round($amount / 11, 2) : 0;
        $invDate   = trim((string) $this->request->getPost('invoice_date'));
        $comment   = trim((string) $this->request->getPost('comment'));

        if (!$leadId || !$invoiceNo || !$amount || !$invDate) {
            return $this->jsonErr('Please provide all required invoice fields.');
        }

        $mysqlDate = function_exists('mysql_date') ? mysql_date($invDate) : date('Y-m-d', strtotime($invDate));
        $dueDate   = $this->model->calculateDueDate($mysqlDate);

        $totalAmount = $amount;

        $this->db->table('tbl_lead_payment_detail')->insert([
            'lead_id'        => $leadId,
            'invoice_for'    => 'installer',
            'invoice_no'     => $invoiceNo,
            'invoice_amt'    => $amount,
            'gst_applied'    => $gstApplied,
            'gst_amt'        => $gstAmt,
            'total_amount'   => $totalAmount,
            'paid_amount'    => 0,
            'balance_amount' => $totalAmount,
            'status'         => 'New',
            'invoice_date'   => $mysqlDate,
            'due_date'       => $dueDate,
            'invoice_type'   => 'Installer',
            'comment'        => $comment,
            'is_verified'    => 1,
            'installer_id'   => (int) $inst['id'],
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $invoiceId = $this->db->insertID();

        // Upload invoice file if attached
        $invoiceFileUrl  = '';
        $invoiceFileName = '';
        $file = $this->request->getFile('invoice_file');
        if ($file && $file->isValid()) {
            $s3      = service('s3');
            $invoiceFileName = $file->getClientName();
            $s3Key   = 'uploads/document/' . $leadId . '/' . time() . '_invoice_' . $invoiceFileName;

            $result = $s3->upload_file_aws_s3([
                'file'        => $file->getTempName(),
                's3_key'      => $s3Key,
                'contentType' => $file->getMimeType(),
            ]);

            if (($result['error'] ?? 'Yes') === 'No') {
                $invoiceFileUrl = $result['file_url'] ?? '';
                $this->db->table('tbl_leads_files')->insert([
                    'lead_id'      => $leadId,
                    'invoice_id'   => $invoiceId,
                    'invoice_type' => 'Installer',
                    'doc_type'     => 3,
                    'filename'     => $invoiceFileName,
                    'filetype'     => strtolower($file->getExtension()),
                    'filepath'     => $s3Key,
                    'fileurl'      => $invoiceFileUrl,
                    'installer_id' => (int) $inst['id'],
                    'status'       => 1,
                ]);

                // Also insert into tbl_invoice_files for Invoice module UI
                $this->db->table('tbl_invoice_files')->insert([
                    'invoice_id' => $invoiceId,
                    'filename'   => $invoiceFileName,
                    'fileurl'    => $invoiceFileUrl,
                    'filekey'    => $s3Key,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        // Pass invoice attachment for email notification
        $invoiceAttachments = [];
        if ($invoiceFileUrl) {
            $invoiceAttachments[] = ['path' => $invoiceFileUrl, 'name' => $invoiceFileName];
        }

        $this->notifyScheduleChange($leadId, $inst, 'invoice_submitted', $invoiceNo . ' — $' . number_format($amount, 2), $invoiceAttachments);

        return $this->jsonOk('Invoice submitted successfully.');
    }

    /**
     * POST /job-schedule/{token}/api/copy-job
     */
    public function apiCopyJob(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $leadId = (int) $this->request->getPost('lead_id');
        $job    = $this->model->getJobDetail($leadId, (int) $inst['id']);

        if (!$job) return $this->jsonErr('Job not found.');

        $products = '';
        foreach ($job['products'] as $p) {
            $products .= ($p['product'] ?? '') . ' — ' . ($p['brand'] ?? '') . ' ' . ($p['model'] ?? '') . ' x' . ((int) ($p['product_no'] ?? 0)) . "\n";
        }

        $text = "Job #" . $job['lead_id'] . "\n"
            . "Customer: " . $job['customer_name'] . "\n"
            . "Phone: " . ($job['phone_no'] ?? '') . "\n"
            . "Address: " . $job['full_address'] . "\n"
            . "Install Date: " . ($job['scheduled_install_date'] ?? 'TBD') . "\n"
            . "NMI: " . ($job['nmi_no'] ?? '') . " | Meter: " . ($job['meter_no'] ?? '') . "\n"
            . "Phase: " . ($job['meter_phase'] ?? '') . "\n"
            . "Products:\n" . $products;

        return $this->response->setJSON(['error' => 'No', 'text' => $text]);
    }

    /**
     * GET /job-schedule/{token}/api/calendar-events
     */
    public function apiCalendarEvents(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->response->setJSON([]);

        return $this->response->setJSON($this->model->getCalendarEvents((int) $inst['id']));
    }

    /**
     * POST /job-schedule/{token}/api/upload-logo
     */
    public function apiUploadLogo(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $file = $this->request->getFile('logo');
        if (!$file || !$file->isValid()) return $this->jsonErr('Invalid file.');

        if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            return $this->jsonErr('Only JPG, PNG, GIF images are allowed.');
        }

        $s3    = service('s3');
        $s3Key = 'uploads/installer-logos/' . (int) $inst['id'] . '/' . time() . '_' . $file->getRandomName();

        $result = $s3->upload_file_aws_s3([
            'file'        => $file->getTempName(),
            's3_key'      => $s3Key,
            'contentType' => $file->getMimeType(),
        ]);

        if (($result['error'] ?? 'Yes') !== 'No') {
            return $this->jsonErr('Upload failed.');
        }

        $logoUrl = $result['file_url'] ?? $s3->publicUrl($s3Key);
        $this->db->table('tbl_installer')->where('id', (int) $inst['id'])->update(['logo_url' => $logoUrl]);

        return $this->jsonOk('Logo uploaded.', ['logo_url' => $logoUrl]);
    }

    // ─── Schedule Notification ────────────────────────────

    /**
     * Send email (via mail template) and in-app notification to admin users
     * when a schedule is added, updated, or deleted.
     */
    private function notifyScheduleChange(int $leadId, array $installer, string $type, string $dateStr = '', array $attachments = []): void
    {
        try {
            $instName = trim(($installer['alias_name'] ?? '') ?: (($installer['first_name'] ?? '') . ' ' . ($installer['last_name'] ?? '')));

            $lead = $this->db->table('leads')
                ->select('id, first_name, last_name, address, suburb, state, postcode')
                ->where('id', $leadId)
                ->get()->getRowArray();

            if (!$lead) return;

            $custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
            $custAddr = implode(', ', array_filter([$lead['address'] ?? '', $lead['suburb'] ?? '', $lead['state'] ?? '', $lead['postcode'] ?? '']));

            // Action-specific content body
            $bodyMessages = [
                'scheduled'          => "{$instName} has scheduled the installation for <strong>{$custName}</strong> (Job #{$leadId}) on <strong>{$dateStr}</strong>.",
                'rescheduled'        => "{$instName} has rescheduled the installation for <strong>{$custName}</strong> (Job #{$leadId}) to <strong>{$dateStr}</strong>.",
                'schedule_deleted'   => "{$instName} has removed the scheduled installation date for <strong>{$custName}</strong> (Job #{$leadId}).",
                'mark_installed'     => "{$instName} has marked <strong>{$custName}</strong> (Job #{$leadId}) as installed on <strong>{$dateStr}</strong>.",
                'ces_uploaded'       => "{$instName} has uploaded CES documents ({$dateStr}) for <strong>{$custName}</strong> (Job #{$leadId}).",
                'invoice_submitted'  => "{$instName} has submitted invoice <strong>{$dateStr}</strong> for <strong>{$custName}</strong> (Job #{$leadId}).",
            ];
            $contentBody = $bodyMessages[$type] ?? $bodyMessages['scheduled'];

            // For schedule-related types use the passed date; for other types fetch from DB
            if (in_array($type, ['scheduled', 'rescheduled', 'schedule_deleted'])) {
                $schedDate = $dateStr ?: 'N/A';
                $schedTime = trim((string) ($this->request->getPost('scheduled_install_time') ?? ''));
            } else {
                $slRow = $this->db->table('tbl_sale_lead')
                    ->select('scheduled_install_date, scheduled_install_time')
                    ->where('lead_id', $leadId)
                    ->get()->getRowArray();
                $schedDate = (!empty($slRow['scheduled_install_date']) && $slRow['scheduled_install_date'] !== '0000-00-00')
                    ? $slRow['scheduled_install_date'] : 'N/A';
                $schedTime = $slRow['scheduled_install_time'] ?? '';
            }

            // Build template variables matching template placeholders
            $vars = [];
            if (class_exists('\App\Services\MailDataService')) {
                $vars = (new \App\Services\MailDataService())->forLead($leadId);
            }
            $vars['content']   = ['body' => $contentBody];
            $vars['installer'] = [
                'name'           => $instName,
                'scheduled_date' => $schedDate,
                'scheduled_time' => $schedTime ?: 'N/A',
            ];
            $vars['leads']['customer_address'] = $custAddr;
            $vars['leads']['salesform_link']   = site_url("salesform/{$leadId}");

            // Dynamic subject with action type
            $subjectActions = [
                'scheduled'          => 'Install Date Scheduled',
                'rescheduled'        => 'Install Date Rescheduled',
                'schedule_deleted'   => 'Install Date Removed',
                'mark_installed'     => 'Job Marked as Installed',
                'ces_uploaded'       => 'CES Documents Uploaded',
                'invoice_submitted'  => 'Invoice Submitted',
            ];
            $subject = ($subjectActions[$type] ?? 'Schedule Update') . " — {$custName} (LMS #{$leadId})";

            // Send email via existing template (id=87, code=JOB_SCHEDULE)
            // Read recipients from template's other_to_emails/cc/bcc fields
            $tpl = $this->db->table('mail_templates')
                ->select('other_to_emails, cc_emails, bcc_emails')
                ->where('code', 'JOB_SCHEDULE')
                ->where('is_active', 1)
                ->get()->getRowArray();

            $toEmails  = array_filter(array_map('trim', explode(',', $tpl['other_to_emails'] ?? '')));
            $ccEmails  = array_filter(array_map('trim', explode(',', $tpl['cc_emails'] ?? '')));
            $bccEmails = array_filter(array_map('trim', explode(',', $tpl['bcc_emails'] ?? '')));

            if (!empty($toEmails)) {
                $mailPayload = [
                    'sync'          => true,
                    'template_code' => 'JOB_SCHEDULE',
                    'subject'       => $subject,
                    'to'            => $toEmails,
                    'cc'            => $ccEmails,
                    'bcc'           => $bccEmails,
                    'lead_id'       => $leadId,
                    'vars'          => $vars,
                ];
                if (!empty($attachments)) {
                    $mailPayload['attachments'] = $attachments;
                }
                (new \App\Services\MailService())->send($mailPayload);
            }

            // In-app notification for all admin users
            $admins = $this->db->query(
                "SELECT DISTINCT u.id FROM users u JOIN auth_groups_users ag ON ag.user_id = u.id WHERE ag.`group` IN ('superadmin','manager')"
            )->getResultArray();

            $notifTitles = [
                'scheduled'          => 'Job Scheduled',
                'rescheduled'        => 'Job Rescheduled',
                'schedule_deleted'   => 'Schedule Removed',
                'mark_installed'     => 'Job Marked Installed',
                'ces_uploaded'       => 'CES Uploaded',
                'invoice_submitted'  => 'Invoice Submitted',
            ];
            $notifTitle = $notifTitles[$type] ?? 'Schedule Update';
            $notifMessage = strip_tags($contentBody);

            foreach ($admins as $admin) {
                $this->db->table('tbl_notifications')->insert([
                    'user_id'    => (int) $admin['id'],
                    'type'       => 'job_schedule_' . $type,
                    'title'      => $notifTitle,
                    'message'    => $notifMessage,
                    'ref_type'   => 'lead',
                    'ref_id'     => $leadId,
                    'is_read'    => 0,
                    'created_on' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', "JobScheduler {$type} notification failed: " . $e->getMessage());
        }
    }

    /**
     * POST /job-schedule/{token}/api/send-email
     */
    public function apiSendEmail(string $token)
    {
        $inst = $this->resolveInstaller($token);
        if (!$inst) return $this->jsonErr('Invalid session.');

        $to      = trim((string) $this->request->getPost('email_to'));
        $subject = trim((string) $this->request->getPost('subject'));
        $body    = (string) $this->request->getPost('body');

        if (!$to || !$subject || !$body) {
            return $this->jsonErr('Email, subject, and body are all required.');
        }

        // Validate emails
        $emails = array_filter(array_map('trim', explode(',', $to)));
        foreach ($emails as $e) {
            if (!filter_var($e, FILTER_VALIDATE_EMAIL)) {
                return $this->jsonErr('Invalid email: ' . esc($e));
            }
        }

        try {
            $mailer = new \App\Services\PhpMailerService();
            $recipients = array_map(fn($e) => ['email' => $e], $emails);
            $mailer->send([
                'to'      => $recipients,
                'subject' => $subject,
                'body'    => $body,
                'isHTML'  => true,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'JobScheduler email failed: ' . $e->getMessage());
            return $this->jsonErr('Email sending failed. Please try again.');
        }

        return $this->jsonOk('Email sent successfully.');
    }
}

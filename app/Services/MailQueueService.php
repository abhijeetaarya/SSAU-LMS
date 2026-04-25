<?php

namespace App\Services;

use Modules\Master\Models\MailTemplate\MailQueueModel;
use Modules\Master\Models\MailTemplate\MailLogModel;
use Modules\Master\Models\MailTemplate\MailTemplateModel;
use CodeIgniter\I18n\Time;
use RuntimeException;

class MailQueueService
{
    public function __construct(
        protected MailQueueModel $queueModel 		= new MailQueueModel(),
        protected MailLogModel $logModel 			= new MailLogModel(),
        protected MailTemplateModel $templateModel 	= new MailTemplateModel(),
        protected MailTemplateRenderer $renderer 	= new MailTemplateRenderer(),
        protected PlaceholderService $placeholders 	= new PlaceholderService(),
        protected PhpMailerService $mailer 			= new PhpMailerService()
    ) {}

    /**
     * Enqueue email
     *
     * $data = [
     *   'template_code' => 'WELCOME', // optional
     *   'to' => ['a@x.com'],
     *   'cc' => ['b@x.com'],
     *   'bcc' => ['c@x.com'],
     *   'vars' => [...],
     *   'attachments' => [['path' => '...', 'name' => '...']],
     *   'options' => [
     *       'fromEmail' => 'noreply@test.com',
     *       'fromName'  => 'Test',
     *       'replyTo'   => 'support@test.com',
     *       'headers'   => [],
     *   ],
     *   'subject' => 'Override Subject',
     *   'body_html' => '<p>Override HTML</p>',
     *   'body_text' => 'Override Text',
     *   'priority' => 5,
     *   'available_at' => null,
     *   'max_attempts' => 3,
     * ];
     */
    public function enqueue(array $data): int
    {
        $to          = $this->normalizeEmails($data['to'] ?? []);
        $cc          = $this->normalizeEmails($data['cc'] ?? []);
        $bcc         = $this->normalizeEmails($data['bcc'] ?? []);
        $attachments = $this->normalizeAttachments($data['attachments'] ?? []);
        $vars        = is_array($data['vars'] ?? null) ? $data['vars'] : [];
        $options     = is_array($data['options'] ?? null) ? $data['options'] : [];

        if (empty($to)) {
            throw new RuntimeException('"to" is required.');
        }

        $row = [
            'lead_id'          => $data['lead_id'] ?? null,
            'sent_by'          => $data['sent_by'] ?? null,
            'on_behalf_of'     => $data['on_behalf_of'] ?? null,
            'template_code'    => $data['template_code'] ?? null,
            'to_json'          => json_encode($to, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'cc_json'          => !empty($cc) ? json_encode($cc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'bcc_json'         => !empty($bcc) ? json_encode($bcc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,

            'subject'          => $data['subject'] ?? null,
            'body_html'        => $data['body_html'] ?? null,
            'body_text'        => $data['body_text'] ?? null,

            'variables_json'   => !empty($vars) ? json_encode($vars, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'attachments_json' => !empty($attachments) ? json_encode($attachments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'options_json'     => !empty($options) ? json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,

            'priority'         => (int) ($data['priority'] ?? 5),
            'status'           => 'pending',
            'attempts'         => 0,
            'max_attempts'     => (int) ($data['max_attempts'] ?? 3),
            'available_at'     => $data['available_at'] ?? null,
        ];

        return (int) $this->queueModel->insert($row, true);
    }

    /**
     * Claim a batch (simple approach; good for single worker or low concurrency).
     */
    public function claimBatch(int $limit, string $workerId): array
    {
        $now = Time::now()->toDateTimeString();

        $jobs = $this->queueModel
            ->where('status', 'pending')
            ->groupStart()
                ->where('available_at IS NULL', null, false)
                ->orWhere('available_at <=', $now)
            ->groupEnd()
            ->orderBy('priority', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll($limit);

        if (!$jobs) {
            return [];
        }

        $ids = array_column($jobs, 'id');

        $this->queueModel
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->set([
                'status'     => 'processing',
                'claimed_at' => $now,
                'claimed_by' => $workerId,
            ])
            ->update();

        return $this->queueModel
            ->whereIn('id', $ids)
            ->where('status', 'processing')
            ->where('claimed_by', $workerId)
            ->findAll();
    }

    public function processJob(array $job): bool
    {
        $to   = $this->normalizeEmails(json_decode($job['to_json'] ?? '[]', true) ?: []);
        $cc   = $this->normalizeEmails(json_decode($job['cc_json'] ?? '[]', true) ?: []);
        $bcc  = $this->normalizeEmails(json_decode($job['bcc_json'] ?? '[]', true) ?: []);

        if (env('CI_ENVIRONMENT') === 'development') {
            $to  = ['er.abhikum@gmail.com'];
            $cc  = [];
            $bcc = [];
        }

        $vars = json_decode($job['variables_json'] ?? '[]', true) ?: [];
        $atts = $this->normalizeAttachments(json_decode($job['attachments_json'] ?? '[]', true) ?: []);
        $opt  = json_decode($job['options_json'] ?? '[]', true) ?: [];

        $subject = (string) ($job['subject'] ?? '');
        $html    = (string) ($job['body_html'] ?? '');
        $text    = (string) ($job['body_text'] ?? '');

        $tplMeta = null;

        if (!empty($job['template_code'])) {
            $tpl = $this->templateModel
                ->where('code', $job['template_code'])
                ->where('is_active', 1)
                ->first();

            if (!$tpl) {
                return $this->failFinal($job, 'Template not found/inactive: ' . $job['template_code']);
            }

            $subject = $subject !== '' ? $subject : (string) ($tpl['subject'] ?? '');
            $html    = $html    !== '' ? $html    : (string) ($tpl['body_html'] ?? '');
            $text    = $text    !== '' ? $text    : (string) ($tpl['body_text'] ?? '');

            $tplMeta = json_decode($tpl['meta_json'] ?? '{}', true);
        }

        $subjectR = $subject;
        $htmlR    = $html;
        $textR    = $text;

        if (is_array($tplMeta) && !empty($tplMeta['placeholders'])) {
            $flat = $this->placeholders->flatten($vars);
            $map  = $this->placeholders->buildReplacementMap($tplMeta, $flat, true);

            $subjectR = $this->placeholders->replace($subjectR, $map);
            $htmlR    = $this->placeholders->replace($htmlR, $map);
            $textR    = $this->placeholders->replace($textR, $map);
        }

        // Legacy placeholder rendering
        $subjectR = $this->renderer->render((string) $subjectR, $vars);
        $htmlR    = $this->renderer->render((string) $htmlR, $vars);
        $textR    = $this->renderer->render((string) $textR, $vars);

        if (trim($subjectR) === '' || (trim($htmlR) === '' && trim($textR) === '')) {
            return $this->retryOrFail($job, null, 'Empty subject/body after rendering.');
        }

        $messageId = $this->generateMessageId();

        // Auto-inject tracking pixel for emails with a lead_id
        $preLogId = null;
        $leadId   = (int) ($job['lead_id'] ?? 0);

        if ($leadId > 0 && trim($htmlR) !== '' && stripos($htmlR, 'track/mail-open') === false) {
            $now = Time::now()->toDateTimeString();
            $preLogId = (int) $this->logModel->insert([
                'queue_id'   => $job['id'],
                'lead_id'    => $leadId,
                'sent_by'    => $job['sent_by'] ?? null,
                'on_behalf_of' => $job['on_behalf_of'] ?? null,
                'status'     => 'pending',
                'to_json'    => json_encode($to, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'subject'    => $subjectR,
                'created_at' => $now,
            ], true);

            $htmlR = $this->injectTrackingPixel($htmlR, $leadId, $preLogId);
        }

        $payload = [
            'to'          => $to,
            'cc'          => $cc,
            'bcc'         => $bcc,
            'subject'     => $subjectR,
            'html'        => $htmlR,
            'text'        => $textR,
            'attachments' => $atts,
            'fromEmail'   => (env('CI_ENVIRONMENT') === 'production' ? ($opt['fromEmail'] ?? null) : null),
            'fromName'    => (env('CI_ENVIRONMENT') === 'production' ? ($opt['fromName'] ?? null) : null),
            'replyTo'     => $opt['replyTo'] ?? null,
            'headers'     => $opt['headers'] ?? [],
            'message_id'  => $messageId,
        ];

        try {
            $result = $this->mailer->send($payload);
            $finalMessageId = $result['message_id'] ?? $messageId;

            $this->markSent($job, $payload, $finalMessageId, $preLogId);
            return true;
        } catch (\Throwable $e) {
            return $this->retryOrFail($job, $payload, $e->getMessage(), $preLogId);
        }
    }

    private function markSent(array $job, array $payload, ?string $messageId, ?int $preLogId = null): void
    {
        $now = Time::now()->toDateTimeString();

        $this->queueModel->update($job['id'], [
            'status'     => 'sent',
            'last_error' => null,
            'updated_at' => $now,
        ]);

        $logData = [
            'queue_id'      => $job['id'],
            'lead_id'       => $job['lead_id'] ?? null,
            'sent_by'       => $job['sent_by'] ?? null,
            'on_behalf_of'  => $job['on_behalf_of'] ?? null,
            'status'        => 'sent',
            'to_json'       => json_encode($payload['to'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'subject'       => $payload['subject'] ?? null,
            'request_json'  => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'message_id'    => $messageId,
            'sent_at'       => $now,
            'created_at'    => $now,
        ];

        if ($preLogId) {
            $this->logModel->update($preLogId, $logData);
        } else {
            $this->logModel->insert($logData);
        }
    }

    private function retryOrFail(array $job, ?array $payload, string $error, ?int $preLogId = null): bool
    {
        $now      = Time::now()->toDateTimeString();
        $attempts = ((int) ($job['attempts'] ?? 0)) + 1;
        $max      = (int) ($job['max_attempts'] ?? 3);

        $logData = [
            'queue_id'      => $job['id'],
            'lead_id'       => $job['lead_id'] ?? null,
            'sent_by'       => $job['sent_by'] ?? null,
            'on_behalf_of'  => $job['on_behalf_of'] ?? null,
            'status'        => 'failed',
            'to_json'       => $job['to_json'] ?? null,
            'subject'       => $job['subject'] ?? null,
            'request_json'  => $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'error_text'    => $error,
            'created_at'    => $now,
        ];

        if ($preLogId) {
            $this->logModel->update($preLogId, $logData);
        } else {
            $this->logModel->insert($logData);
        }

        if ($attempts >= $max) {
            $this->queueModel->update($job['id'], [
                'status'     => 'failed',
                'attempts'   => $attempts,
                'last_error' => $error,
                'updated_at' => $now,
            ]);

            return false;
        }

        $next = Time::now()->addMinutes($attempts * 2)->toDateTimeString();

        $this->queueModel->update($job['id'], [
            'status'       => 'pending',
            'attempts'     => $attempts,
            'available_at' => $next,
            'last_error'   => $error,
            'claimed_at'   => null,
            'claimed_by'   => null,
            'updated_at'   => $now,
        ]);

        return false;
    }

    private function failFinal(array $job, string $error): bool
    {
        $now = Time::now()->toDateTimeString();

        $this->queueModel->update($job['id'], [
            'status'     => 'failed',
            'attempts'   => ((int) ($job['attempts'] ?? 0)) + 1,
            'last_error' => $error,
            'updated_at' => $now,
        ]);

        $this->logModel->insert([
            'queue_id'      => $job['id'],
            'lead_id'       => $job['lead_id'] ?? null,
            'sent_by'       => $job['sent_by'] ?? null,
            'on_behalf_of'  => $job['on_behalf_of'] ?? null,
            'status'        => 'failed',
            'error_text'    => $error,
            'created_at'    => $now,
        ]);

        return false;
    }

    /**
     * Inject a 1x1 tracking pixel before </body> (or at end of HTML).
     */
    private function injectTrackingPixel(string $html, int $leadId, int $logId): string
    {
        helper('security');
        $enc   = encrypt_url($leadId);
        $url   = site_url("track/mail-open/{$enc}/{$logId}");
        $pixel = '<img src="' . $url . '" width="1" height="1" alt="" style="display:none">';

        if (stripos($html, '</body>') !== false) {
            return str_ireplace('</body>', $pixel . '</body>', $html);
        }

        return $html . $pixel;
    }

    private function generateMessageId(): string
    {
        $host = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
        return sprintf('<%s.%s@%s>', bin2hex(random_bytes(8)), time(), $host);
    }

    private function normalizeEmails(array|string $emails): array
    {
        if (is_string($emails)) {
            $emails = preg_split('/[\s,;]+/', $emails) ?: [];
        }

        $out = [];

        foreach ($emails as $email) {
            $email = strtolower(trim((string) $email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $out[$email] = $email;
        }

        return array_values($out);
    }

    private function normalizeAttachments(array $attachments): array
    {
        $out = [];

        foreach ($attachments as $att) {
            if (!is_array($att)) {
                continue;
            }

            $path = trim((string) ($att['path'] ?? ''));
            if ($path === '') {
                continue;
            }

            $out[] = [
                'path' => $path,
                'name' => (string) ($att['name'] ?? basename($path)),
            ];
        }

        return $out;
    }
}
<?php

namespace App\Services;

use Modules\Master\Models\MailTemplate\MailQueueModel;
use Modules\Master\Models\MailTemplate\MailTemplateModel;
use Modules\Master\Models\MailTemplate\MailTemplateAttachmentModel;
use RuntimeException;

/**
 * MailService
 *
 * Single public entry point for sending emails.
 *
 * Responsibilities:
 * - Resolve template defaults before queueing
 * - Merge recipients (to/cc/bcc)
 * - Merge template default uploaded attachments
 * - Support async + sync sending
 *
 * NOTE:
 * - Document-category mapping is NOT auto-attached here.
 * - User-selected documents should be passed manually in $data['attachments'].
 */
class MailService
{
    public function __construct(
        protected MailQueueService $queue 			= new MailQueueService(),
        protected MailQueueModel $queueModel 		= new MailQueueModel(),
        protected MailTemplateModel $templateModel 	= new MailTemplateModel(),
        protected MailTemplateAttachmentModel $attachmentModel = new MailTemplateAttachmentModel()
    ) {}

    /**
     * Send mail
     *
     * Supported input:
     * [
     *   'template_code'   => 'WELCOME',
     *   'to'              => ['a@x.com'],
     *   'cc'              => ['b@x.com'],
     *   'bcc'             => ['c@x.com'],
     *   'vars'            => [],
     *   'attachments'     => [['path' => '...', 'name' => '...']],
     *   'options'         => [],
     *   'subject'         => 'Override Subject',
     *   'body_html'       => '<p>Override</p>',
     *   'body_text'       => 'Override',
     *   'priority'        => 5,
     *   'available_at'    => null,
     *   'max_attempts'    => 3,
     *   'sync'            => false,
     *
     *   // Context for template recipient resolution
     *   'customer_email'  => 'customer@test.com',
     *   'sales_rep_email' => 'sales@test.com',
     * ]
     *
     * @return array{success:bool, queued?:bool, sent?:bool, queue_id?:int, error?:string|null}
     */
    public function send(array $data): array
    {
        try {
            $sync = !empty($data['sync']);

            $data = $this->preparePayload($data);

            if (empty($data['to'])) {
                return [
                    'success' => false,
                    'error'   => 'Email recipient list is empty.',
                ];
            }

            // Always enqueue so logs/ids stay consistent
            $queueId = (int) $this->queue->enqueue($data);
            if ($queueId <= 0) {
                return [
                    'success' => false,
                    'error'   => 'Failed to enqueue email.',
                ];
            }

            if (!$sync) {
                return [
                    'success'  => true,
                    'queued'   => true,
                    'queue_id' => $queueId,
                ];
            }

            // Sync mode: process queued job immediately
            $job = $this->queueModel->find($queueId);
            if (!$job) {
                return [
                    'success'  => false,
                    'queue_id' => $queueId,
                    'error'    => 'Queued job not found.',
                ];
            }

            $ok = $this->queue->processJob($job);

            $freshJob = $this->queueModel->find($queueId);

            return [
                'success'  => (bool) $ok,
                'sent'     => (bool) $ok,
                'queue_id' => $queueId,
                'error'    => $ok ? null : ($freshJob['last_error'] ?? 'Send failed.'),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Prepare final payload before enqueue.
     */
    protected function preparePayload(array $data): array
    {
        $data['to']          = $this->normalizeEmails($data['to'] ?? []);
        $data['cc']          = $this->normalizeEmails($data['cc'] ?? []);
        $data['bcc']         = $this->normalizeEmails($data['bcc'] ?? []);
        $data['attachments'] = $this->normalizeAttachments($data['attachments'] ?? []);

        if (empty($data['template_code'])) {
            return $data;
        }

        $tpl = $this->templateModel
            ->where('code', $data['template_code'])
            ->where('is_active', 1)
            ->first();

        if (!$tpl) {
            throw new RuntimeException('Template not found or inactive: ' . $data['template_code']);
        }

        $templateTo  = $this->resolveTemplateTo($tpl, $data);
        $templateCc  = $this->explodeEmailString((string) ($tpl['cc_emails'] ?? ''));
        $templateBcc = $this->explodeEmailString((string) ($tpl['bcc_emails'] ?? ''));

        $data['to']  = $this->uniqueEmails(array_merge($templateTo, $data['to']));
        $data['cc']  = $this->uniqueEmails(array_merge($templateCc, $data['cc']));
        $data['bcc'] = $this->uniqueEmails(array_merge($templateBcc, $data['bcc']));

        // Only template default uploaded attachments + manually selected attachments
        $templateAttachments = $this->getTemplateDefaultAttachments((int) $tpl['id']);

        $data['attachments'] = $this->mergeAttachments(
            $templateAttachments,
            $data['attachments']
        );

        return $data;
    }

    /**
     * Resolve final TO emails from template's send_to_type.
     */
    protected function resolveTemplateTo(array $tpl, array $data): array
    {
        $type = (string) ($tpl['send_to_type'] ?? 'customer');

        $customerEmail = trim((string) ($data['customer_email'] ?? ''));
        $salesRepEmail = trim((string) ($data['sales_rep_email'] ?? ''));

        return match ($type) {
            'customer'            => $this->uniqueEmails([$customerEmail]),
            'customer_sales_rep'  => $this->uniqueEmails([$customerEmail, $salesRepEmail]),
            'sales_rep'           => $this->uniqueEmails([$salesRepEmail]),
            'other'               => $this->explodeEmailString((string) ($tpl['other_to_emails'] ?? '')),
            default               => [],
        };
    }

    /**
     * Template master uploaded default attachments.
     */
    protected function getTemplateDefaultAttachments(int $templateId): array
    {
        $rows = $this->attachmentModel
            ->where('template_id', $templateId)
            ->findAll();

        $out = [];

        foreach ($rows as $row) {
            $path = trim((string) ($row['file_path'] ?? ''));
            if ($path === '') {
                continue;
            }

            $out[] = [
                'path' => $path,
                'name' => (string) ($row['file_name'] ?? basename($path)),
            ];
        }

        return $out;
    }

    protected function explodeEmailString(string $emails): array
    {
        if (trim($emails) === '') {
            return [];
        }

        return $this->normalizeEmails($emails);
    }

    protected function normalizeEmails(array|string $emails): array
    {
        if (is_string($emails)) {
            $emails = preg_split('/[\s,;]+/', $emails) ?: [];
        }

        return $this->uniqueEmails($emails);
    }

    protected function uniqueEmails(array $emails): array
    {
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

    protected function normalizeAttachments(array $attachments): array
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

    protected function mergeAttachments(array ...$attachmentSets): array
    {
        $merged = [];
        $seen   = [];

        foreach ($attachmentSets as $set) {
            foreach ($this->normalizeAttachments($set) as $att) {
                $key = md5(($att['path'] ?? '') . '|' . ($att['name'] ?? ''));
                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $merged[]   = $att;
            }
        }

        return $merged;
    }
}
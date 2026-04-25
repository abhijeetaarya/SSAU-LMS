<?php

namespace App\Services\Automation\Actions;

use App\Services\MailService;
use App\Services\MailDataService;

class SendEmailAction
{
    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $templateCode = $config['template_code'] ?? '';
        if (!$templateCode) {
            return ['message' => 'No template_code specified.'];
        }

        $to = $config['to'] ?? ($leadData['email'] ?? '');
        if (!$to) {
            return ['message' => 'No recipient email.'];
        }

        $mailData = (new MailDataService())->forLead($leadId);

        $mail = new MailService();
        $result = $mail->send([
            'template_code' => $templateCode,
            'to'            => $to,
            'lead_id'       => $leadId,
            'data'          => $mailData,
        ]);

        return [
            'message'  => $result['success'] ? 'Email sent/queued.' : ($result['error'] ?? 'Email failed.'),
            'queue_id' => $result['queue_id'] ?? null,
        ];
    }
}

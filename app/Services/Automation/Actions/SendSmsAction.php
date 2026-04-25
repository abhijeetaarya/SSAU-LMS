<?php

namespace App\Services\Automation\Actions;

use App\Services\SMSService;

class SendSmsAction
{
    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $templateCode = $config['template_code'] ?? '';
        $to = $config['to'] ?? ($leadData['mobile_no'] ?? $leadData['phone_no'] ?? '');

        if (!$to) {
            return ['message' => 'No recipient phone number.'];
        }

        $sms = new SMSService();
        $result = $sms->send([
            'template_code' => $templateCode,
            'to_phone'      => $to,
            'lead_id'       => $leadId,
            'user_id'       => (int)($context['user_id'] ?? 0),
            'body'          => $config['body'] ?? '',
        ]);

        return [
            'message' => $result['success'] ? 'SMS sent.' : ($result['error'] ?? 'SMS failed.'),
        ];
    }
}

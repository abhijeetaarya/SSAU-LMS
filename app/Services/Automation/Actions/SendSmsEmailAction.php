<?php

namespace App\Services\Automation\Actions;

class SendSmsEmailAction
{
    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $results = [];

        // Send Email
        $emailAction = new SendEmailAction();
        $emailResult = $emailAction->run([
            'template_code' => $config['email_template_code'] ?? '',
            'to'            => $config['email_to'] ?? ($leadData['email'] ?? ''),
        ], $leadId, $leadData, $context);
        $results['email'] = $emailResult;

        // Send SMS
        $smsAction = new SendSmsAction();
        $smsResult = $smsAction->run([
            'template_code' => $config['sms_template_code'] ?? '',
            'to'            => $config['sms_to'] ?? ($leadData['mobile_no'] ?? $leadData['phone_no'] ?? ''),
        ], $leadId, $leadData, $context);
        $results['sms'] = $smsResult;

        $emailOk = str_contains($emailResult['message'] ?? '', 'sent') || str_contains($emailResult['message'] ?? '', 'queued');
        $smsOk   = str_contains($smsResult['message'] ?? '', 'sent');

        return [
            'message' => 'Email: ' . ($emailResult['message'] ?? '-') . ' | SMS: ' . ($smsResult['message'] ?? '-'),
            'detail'  => $results,
        ];
    }
}

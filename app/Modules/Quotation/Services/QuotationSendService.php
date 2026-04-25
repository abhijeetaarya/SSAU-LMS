<?php

namespace Modules\Quotation\Services;

use App\Services\PhpMailerService;
use App\Services\SMSService;

class QuotationSendService
{
    /**
     * Send quotation via email, SMS, or both.
     *
     * @param int    $leadId     Lead ID
     * @param string $channel    'email', 'sms', or 'both'
     * @param string $template   'template_2' or 'template_3'
     * @param string $message    Custom message from user
     * @param int    $sentBy     User ID who triggered the send
     * @return array Results per channel
     */
    public function send(int $leadId, string $channel, string $template, string $message, int $sentBy): array
    {
        $pdfSvc    = new QuotationPdfService();
        $pdfResult = $pdfSvc->generate($leadId, $template);
        $leadInfo  = $pdfResult['lead_info'];

        // Generate secure customer link
        $token    = bin2hex(random_bytes(32));
        $viewLink = site_url("q/{$token}");

        // Store the token (in tbl_sale_lead or a separate table if needed)
        $db = db_connect();
        // Use the quotation_no as reference
        $quotNo = $leadInfo['quotation_no'] ?? '';

        $results = ['email' => null, 'sms' => null, 'pdf_path' => $pdfResult['file_path']];

        if (in_array($channel, ['email', 'both'])) {
            $results['email'] = $this->sendEmail($leadInfo, $pdfResult, $viewLink, $message, $sentBy);
        }

        if (in_array($channel, ['sms', 'both'])) {
            $results['sms'] = $this->sendSms($leadInfo, $viewLink, $message, $sentBy);
        }

        // Clean up temp PDF after email is sent
        if (is_file($pdfResult['file_path'])) {
            @unlink($pdfResult['file_path']);
        }

        return $results;
    }

    protected function sendEmail(array $leadInfo, array $pdfResult, string $viewLink, string $message, int $sentBy): array
    {
        $email = $leadInfo['email'] ?? '';
        if (empty($email)) {
            return ['success' => false, 'error' => 'No email address'];
        }

        $appConfig = db_connect()->table('app_settings')->where('id', 1)->get()->getRow();
        $appName   = $appConfig->company_name ?? 'Start Solar';
        $quotNo    = $leadInfo['quotation_no'] ?? '';
        $custName  = $leadInfo['customer_name'] ?? 'Customer';
        $salesRep  = $leadInfo['sales_rep'] ?? '';
        $salesNo   = $leadInfo['sales_rep_no'] ?? '';

        $customMsg = !empty($message)
            ? "<p style='color:#334155;font-size:14px;line-height:1.6;'>" . nl2br(esc($message)) . "</p>"
            : "<p style='color:#334155;font-size:14px;line-height:1.6;'>Thank you for your interest in going solar. Please find your personalized quotation attached.</p>";

        $body = "
        <div style='font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;'>
            <div style='text-align:center;margin-bottom:20px;'>
                <img src='" . base_url('public/assets/img/quotation/logo.png') . "' width='130' alt='{$appName}'>
            </div>

            <h2 style='color:#0f172a;margin:0 0 4px;font-size:20px;'>Your Solar Quotation</h2>
            <p style='color:#64748b;font-size:13px;margin:0 0 20px;'>Ref: {$quotNo}</p>

            <p style='color:#334155;font-size:14px;'>Hi <strong>{$custName}</strong>,</p>
            {$customMsg}

            <div style='background:#f0fdfa;border:1px solid #99f6e4;border-radius:10px;padding:20px;margin:20px 0;text-align:center;'>
                <div style='font-size:12px;color:#64748b;'>Your personalized proposal is ready</div>
                <div style='margin:16px 0;'>
                    <a href='{$viewLink}' style='display:inline-block;padding:14px 40px;background:#0d9488;color:#fff;text-decoration:none;border-radius:8px;font-weight:700;font-size:15px;'>
                        View Quotation Online
                    </a>
                </div>
                <div style='font-size:11px;color:#94a3b8;'>PDF also attached to this email</div>
            </div>

            <p style='color:#475569;font-size:13px;line-height:1.6;'>
                If you have any questions, feel free to contact me directly:
            </p>
            <div style='background:#f8fafc;border-radius:8px;padding:12px 16px;font-size:13px;color:#334155;'>
                <strong>{$salesRep}</strong><br>
                {$salesNo}<br>
                <a href='mailto:{$leadInfo['sales_rep_email']}' style='color:#0d9488;'>{$leadInfo['sales_rep_email']}</a>
            </div>

            <hr style='border:none;border-top:1px solid #e2e8f0;margin:24px 0;'>
            <p style='color:#94a3b8;font-size:11px;text-align:center;'>{$appName} | {$appConfig->phone_no} | {$appConfig->email}</p>
        </div>";

        try {
            $mailer = new PhpMailerService();
            $mailer->send([
                'to'          => [['email' => $email, 'name' => $custName]],
                'subject'     => "Your Solar Quotation {$quotNo} from {$appName}",
                'body'        => $body,
                'isHTML'      => true,
                'attachments' => [
                    [
                        'path' => $pdfResult['file_path'],
                        'name' => $pdfResult['file_name'],
                    ],
                ],
            ]);

            return ['success' => true, 'email' => $email];
        } catch (\Throwable $e) {
            log_message('error', 'Quotation email failed: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function sendSms(array $leadInfo, string $viewLink, string $message, int $sentBy): array
    {
        $phone = $leadInfo['phone_no'] ?? $leadInfo['mobile_no'] ?? '';
        if (empty($phone)) {
            return ['success' => false, 'error' => 'No phone number'];
        }

        $appName  = db_connect()->table('app_settings')->where('id', 1)->get()->getRow()->company_name ?? 'Start Solar';
        $custName = $leadInfo['first_name'] ?? 'Customer';
        $quotNo   = $leadInfo['quotation_no'] ?? '';

        $smsBody = !empty($message)
            ? $message . "\nView: {$viewLink}"
            : "Hi {$custName}, your solar quotation ({$quotNo}) from {$appName} is ready. View & approve: {$viewLink}";

        try {
            $smsSvc = new SMSService();
            $result = $smsSvc->send([
                'to_phone' => $phone,
                'body'     => $smsBody,
                'lead_id'  => $leadInfo['lead_id'] ?? null,
                'user_id'  => $sentBy,
            ]);

            return ['success' => $result['success'] ?? false, 'phone' => $phone, 'error' => $result['error'] ?? null];
        } catch (\Throwable $e) {
            log_message('error', 'Quotation SMS failed: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

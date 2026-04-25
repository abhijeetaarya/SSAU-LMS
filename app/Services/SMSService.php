<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Modules\Master\Models\SmsTemplateModel;

/**
 * SMSService
 *
 * - Uses your existing 3rd-party SMS API (via cURL) to send SMS
 * - Supports SMS templates + placeholders using the SAME placeholder system as email
 *   - Placeholders in template body: {lead.name}, {otp.code}, etc.
 *   - Template meta_json: { placeholders: { lead: ["lead.name"], otp:["otp.code"] } }
 * - Logs every SMS into sms_logs table (sent/failed + request/response)
 */
class SMSService
{
    protected BaseConnection $db;

    /** @var mixed AppSettingModel */
    protected $app_model;

    /** @var array|null */
    protected $appConfig;

    public function __construct()
    {
        $this->db        = db_connect();
        $this->app_model = model('\Modules\Master\Models\AppSettingModel', true, $this->db);
        $this->appConfig = $this->app_model->find(1);
    }

    // ---------------------------------------------------------------------
    // PUBLIC API
    // ---------------------------------------------------------------------

    /**
     * Send SMS immediately (NO QUEUE) and log it.
     *
     * Payload options:
     * - to_phone (required)
     * - template_code (optional if body provided)
     * - body (optional if template_code provided)
     * - vars (optional) nested array for placeholders
     *
     * @return array
     *   - success: bool
     *   - log_id: int
     *   - provider_message_id: string|null (if available)
     *   - error: string|null
     *   - rendered_body: string
     */
    public function send(array $payload): array
	{
		$toPhone = trim((string)($payload['to_phone'] ?? ''));
		if ($toPhone === '') {
			return ['success' => false, 'error' => 'to_phone is required'];
		}

		$leadId = isset($payload['lead_id']) ? (int) $payload['lead_id'] : null;
		$userId = isset($payload['user_id'])
			? (int) $payload['user_id']
			: (function_exists('user_id') ? (int) user_id() : null);

		$templateCode = trim((string)($payload['template_code'] ?? ''));
		$body         = (string)($payload['body'] ?? '');
		$vars         = (array)($payload['vars'] ?? []);

		// 1) Build final body from template if template_code present
		$tplRow = null;
		if ($templateCode !== '') {
			$tplRow = (new \Modules\Master\Models\SmsTemplateModel())->findByCode($templateCode, $userId);
			if (!$tplRow) {
				return ['success' => false, 'error' => 'SMS template not found: ' . $templateCode];
			}

			$renderer = new \App\Services\SmsTemplateRenderer();
			$rendered = $renderer->render((string)($tplRow['body'] ?? ''), $leadId, $vars, $userId);
			$body = (string)($rendered['body'] ?? '');
		}

		$body = trim($body);
		if ($body === '') {
			return ['success' => false, 'error' => 'SMS body is empty'];
		}

		// 2) Send using your provider
		$providerResp = $this->send_sms_to_number($toPhone, $body);

		// 3) Normalize success + message id for THIS provider structure
		$success  = false;
		$errorMsg = null;

		// Provider indicators (based on your sample)
		$topStatus   = (int)($providerResp['status'] ?? 0);
		$dataSuccess = (int)($providerResp['data']['sucess'] ?? 0); // spelling from provider: "sucess"
		$nestedStatus = (string)($providerResp['data']['queueResponse']['addedBulk']['costsms']['status'] ?? '');

		if ($topStatus === 1 || $dataSuccess === 1 || strtolower($nestedStatus) === 'sent') {
			$success = true;
		} else {
			$success = false;
			$errorMsg = (string)(
				$providerResp['message']
				?? $providerResp['data']['queueResponse']['Result']
				?? $providerResp['error_message']
				?? 'SMS send failed'
			);
		}

		// Provider message id (prefer bulkId / _id)
		$providerMessageId = null;
		if (is_array($providerResp)) {
			$providerMessageId =
				$providerResp['data']['bulkId']
				?? $providerResp['data']['queueResponse']['addedBulk']['costsms']['_id']
				?? $providerResp['data']['queueResponse']['addedBulk']['_id']
				?? $providerResp['bulkId']
				?? $providerResp['_id']
				?? null;
		}

		// 4) Log
		$logId = $this->logSms([
			'lead_id'             => $leadId,
			'user_id'             => $userId,
			'template_id'         => isset($tplRow['id']) ? (int) $tplRow['id'] : null,
			'template_code'       => $templateCode ?: null,
			'template_type'       => $tplRow['template_type'] ?? null,
			'to_phone'            => $toPhone,
			'body'                => $body,
			'vars_json'           => $vars ? json_encode($vars, JSON_UNESCAPED_UNICODE) : null,
			'request_json'        => null, // optionally store provider request inside send_sms_to_number
			'response_json'       => json_encode($providerResp, JSON_UNESCAPED_UNICODE),
			'status'              => $success ? 'sent' : 'failed',
			'error'               => $success ? null : $errorMsg,
			'provider_message_id' => $providerMessageId,
		]);

		return [
			'success'             => $success,
			'log_id'              => $logId,
			'provider_message_id' => $providerMessageId,
			'error'               => $success ? null : $errorMsg,
			'rendered_body'       => $body,
			'provider_response'   => $providerResp, // optional; remove if you don't want to expose it
		];
	}

    // ---------------------------------------------------------------------
    // YOUR EXISTING PROVIDER IMPLEMENTATION (kept for compatibility)
    // ---------------------------------------------------------------------

    /**
     * Keep this method signature unchanged (your other code may call it).
     * Sends to AU numbers by prefixing 61 (production) and uses a test number on non-prod.
     */
    public function send_sms_to_number($number, $content)
    {
        $post_data = [
            'name'     => $this->appConfig->sender_name ?? '',
            'sender'   => $this->appConfig->sender_name ?? '',
            'message'  => $content,
            'contacts' => "",
        ];
		
        // Normalize to digits only (keep leading + for E.164 if provided)
        $raw = trim((string)$number);
        $digits = preg_replace('/[^0-9]/', '', $raw);

        if (ENVIRONMENT === 'production') {
            // Your original logic expects AU local like 04xxxxxxxx -> 614xxxxxxxx
            // If already starts with 61, keep it.
            if (strpos($digits, '61') === 0) {
                $to = $digits;
            } else {
                // handle leading 0
                $to = '61' . (($digits !== '' && $digits[0] === '0') ? substr($digits, 1) : $digits);
            }

            $post_data['contacts'] = [$to];
        } else {
            // dev/test safe number
            $post_data['contacts'] = [SMSTESTINGNO];
        }
		//echo "<pre>";print_r($post_data);die;

        $headers = [];
        $headers[] = 'Content-Type:application/json';
        $headers[] = 'Authorization: Bearer ' . ($this->appConfig->token ?? '');

        $ch = curl_init($this->appConfig->sms_api_url ?? '');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);

        if (curl_errno($ch)) {
            $output = ['error' => 'Yes', 'msg' => 'Error: ' . curl_error($ch)];
            log_message('error', 'Automation SMS error : ' . curl_error($ch));
        } else {
            $decoded = json_decode($result, true);
            curl_close($ch);
            $output = is_array($decoded) ? $decoded : ['raw' => $result];
            log_message('info', 'Automation SMS sent');
        }

        return $output;
    }

    // ---------------------------------------------------------------------
    // LOGGING
    // ---------------------------------------------------------------------

    protected function logSms(array $row): int
    {
        // sms_logs recommended columns:
        // lead_id,user_id,template_id,template_code,template_type,to_phone,body,
        // vars_json,request_json,response_json,status,error,provider_message_id,created_at
        $row['created_at'] = date('Y-m-d H:i:s');

        $this->db->table('sms_logs')->insert($row);
        return (int)$this->db->insertID();
    }
}

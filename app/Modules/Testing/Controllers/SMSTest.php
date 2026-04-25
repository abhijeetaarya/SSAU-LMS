<?php

namespace Modules\Testing\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class SMSTest extends BaseController
{
	
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * ✅ SYNC SEND (immediate)
     * URL: /testing/mailtest/sendSyncOtp
     */
    public function sendSMS()
    {
        $sms 			= new \App\Services\SMSService();
		
        $resp = $sms->send([
			'template_code' => 'CONSENT_SMS',
			'to_phone'      => '09873283732',
			'lead_id'		=> 17,
        ]);

        return $this->response->setJSON($resp);
    }

}

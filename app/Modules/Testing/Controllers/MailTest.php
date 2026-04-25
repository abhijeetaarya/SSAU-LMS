<?php

namespace Modules\Testing\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Leads\Models\LeadModel;

class MailTest extends BaseController
{
	
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * ✅ SYNC SEND (immediate)
     * URL: /testing/mailtest/sendSyncOtp
     */
    public function sendEmailNow()
    {
        $mail 			= new \App\Services\MailService();
		$dataService 	= new \App\Services\MailDataService();
		$vars 			= $dataService->forLead(17);
		echo "<pre>";print_r($vars);die;
        $resp = $mail->send([
            'sync'          => true,
			'template_code' => 'CUSTOMER_CONSENT',
			'to'            => [$vars['leads']['email']],
			'vars' 			=> $vars,
			'options' => [
				'replyTo'   => ['email' => $vars['sender']['email'], 'name' => $vars['sender']['name']],
				'fromEmail' => $vars['sender']['email'] ?? "info@startsolar.com.au",
				'fromName'  => $vars['sender']['name']?? "Start Solar",
				'headers'   => ['X-App' => 'Solar Solar'],
			],
        ]);

        return $this->response->setJSON($resp);
    }

    /**
     * ✅ ASYNC SEND (queue)
     * URL: /testing/mailtest/sendAsyncOtp
     */
    public function sendEmailQueue()
    {
        $mail = new \App\Services\MailService();

        $resp = $mail->send([
            'sync'          => false, // or omit; default is async in most implementations
            'template_code' => 'CUSTOMER_CONSENT',
            'to'            => ['er.abhikum@gmail.com'],

            'vars' => [
                'leads' => [
                    'name'   => 'John Doe',
                    'ref_no' => 'L-1001',
                ],
                'user' => [
                    'name' => 'Alex',
                ],
                'company' => [
                    'phone'   => '999999999',
                    'website' => 'https://www.startsolar.com.au',
                ],
            ],

            'priority' => 3,
        ]);

        return $this->response->setJSON($resp);
    }
}

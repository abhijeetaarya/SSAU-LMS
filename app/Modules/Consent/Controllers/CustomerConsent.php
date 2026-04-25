<?php

namespace Modules\Consent\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

use Modules\Consent\Services\ConsentService;
use Modules\Consent\Models\ConsentInstanceModel;
use Modules\Leads\Models\LeadModel;


class CustomerConsent extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
		
		helper('consent_fields');
		
    }

    public function view($token)
    {
        $token = (string)$token;

        // Check status BEFORE rendering (renderByToken will mark as opened)
        $instBefore = (new ConsentInstanceModel())->where('token', $token)->first();
        $wasFirstOpen = $instBefore && $instBefore['status'] === 'sent' && empty($instBefore['opened_at']);

        $data = (new ConsentService())->renderByToken($token, date('Y-m-d'));
		$data['isPreview'] = false;

		$locked = !empty($data['inst']['locked_at']) || in_array(($data['inst']['status'] ?? ''), ['signed','approved','rejected','expired'], true);
		if ($locked) {
			return redirect()->to(site_url("customer-consent/$token/signed"));
		}

		// Notify sales rep on first open only
		if ($wasFirstOpen && !empty($data['inst'])) {
		    $this->notifyRep($data['inst'], 'consent_opened');
            Events::trigger('lead.activity', [[
                'lead_id'    => (int) ($data['inst']['record_id'] ?? 0),
                'module'     => 'consent',
                'action'     => 'viewed',
                'actor_type' => 'customer',
                'actor_name' => trim(($data['record']['first_name'] ?? '') . ' ' . ($data['record']['last_name'] ?? '')) ?: 'Customer',
                'ref_table'  => 'consent_instances',
                'ref_id'     => (int) ($data['inst']['id'] ?? 0),
                'meta'       => [
                    'consent_status' => 'opened',
                    'source'         => 'portal',
                ],
            ]]);
		}

		return view('\Modules\Consent\Views\consent_form', array_merge($this->data,$data));

    }

    public function submit($token)
    {
        $token = (string)$token;

        $actor = [
            'user_id' => null,
            'ip'      => $this->request->getIPAddress(),
            'ua'      => substr((string)$this->request->getUserAgent(), 0, 255),
        ];

        (new ConsentService())->saveAnswers($token, (array)$this->request->getPost(), $actor);

        return redirect()->to(site_url("customer-consent/$token"))->with('success','Saved');
    }

	public function sign(string $token)
	{
		$post = (array)$this->request->getPost();

		$actor = [
			'user_id' => null,
			'ip'      => $this->request->getIPAddress(),
			'ua'      => substr((string)$this->request->getUserAgent(), 0, 255),
		];

		$svc = new ConsentService();

		// 1) Save answers
		$svc->saveAnswers($token, $post, $actor);

		// 2) Sign + resolve placeholders + lock
		$svc->sign($token, $post, $actor);

		// 3) Reload instance
		$inst = (new ConsentInstanceModel())
			->where('token', $token)
			->first();

		if (!$inst) {
			throw new \RuntimeException('Consent instance not found');
		}

		// 4) Generate PDF from frozen HTML + upload
		$pdf = $svc->generateAndUploadPdf((int)$inst['id']);
		
		$leadModel = new LeadModel();
		$lead = $leadModel->lead_info( (int)$inst['record_id']);
		
		// 5) Email signed consent
		$email = $lead['email'];

		if ($email !== '') {
			
			$mail 			= new \App\Services\MailService();
			$dataService 	= new \App\Services\MailDataService();
			$vars 			= $dataService->forLead($lead['id']);
			
			$vars['leads']['consent_unsubcribe'] = site_url('customer-consent/revoke/'.$token);
			
			$resp = $mail->send([
				'sync'          => true,
				'template_code' => 'CONSENT_ACKNOWLEDGEMENT',
				'to'            => [$vars['leads']['email']],
				'vars' 			=> $vars,
				'options' => [
					'replyTo'   => ['email' => $vars['sender']['email'], 'name' => $vars['sender']['name']],
					'fromEmail' => $vars['sender']['email'] ?? ($this->data['appConfig']->email ?? ''),
					'fromName'  => $vars['sender']['name'] ?? ($this->data['appConfig']->company_name ?? ''),
					'headers'   => ['X-App' => 'Solar Solar'],
				],
			]);
		}

		// 6) Notify sales rep
		$this->notifyRep($inst, 'consent_signed');
        Events::trigger('lead.activity', [[
            'lead_id'    => (int) ($inst['record_id'] ?? 0),
            'module'     => 'consent',
            'action'     => 'approved',
            'actor_type' => 'customer',
            'actor_name' => trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? '')) ?: 'Customer',
            'ref_table'  => 'consent_instances',
            'ref_id'     => (int) ($inst['id'] ?? 0),
            'meta'       => [
                'consent_status' => 'signed',
                'source'         => 'portal',
            ],
        ]]);

		// 7) Redirect
		return redirect()
			->to(site_url("customer-consent/{$token}/signed"))
			->with('success', 'Consent signed successfully');
			
	}

    public function pdf($token)
    {
        $inst = (new ConsentInstanceModel())->where('token',(string)$token)->first();
        if (!$inst) throw new \RuntimeException('Invalid token');

        if (!empty($inst['pdf_url'])) {
            return redirect()->to($inst['pdf_url']);
        }

        return $this->response->setStatusCode(404)->setBody('PDF not generated yet');
    }
	
	
	public function signed(string $token)
    {
        $svc = new ConsentService();

        $data = $svc->renderSignedSummaryByToken($token, date('Y-m-d'));

        // If already revoked, redirect to revoked page
        if (($data['inst']['status'] ?? '') === 'revoked') {
            return redirect()->to(site_url("customer-consent/{$token}/revoked"));
        }
		
		$data['justSigned'] = session()->getFlashdata('success') ? true : false;
		
        return view(
            '\Modules\Consent\Views\consent_signed_summary',
            array_merge($this->data, $data)
        );
    }
	
	public function revoke(string $token)
	{
		$token = trim($token);

		$actor = [
			'user_id' => null, // customer/public
			'ip'      => $this->request->getIPAddress(),
			'ua'      => substr((string)$this->request->getUserAgent(), 0, 255),
		];

		$reason = trim((string)$this->request->getPost('reason'));
		if ($reason === '') $reason = 'Customer revoked consent';

		$svc = new \Modules\Consent\Services\ConsentService();
		$svc->revokeByToken($token, $actor, $reason);
		
		$inst = (new ConsentInstanceModel())->where('token',(string)$token)->first();
		
		$mail 			= new \App\Services\MailService();
		$dataService 	= new \App\Services\MailDataService();
		$vars 			= $dataService->forLead((int)$inst['record_id']);
		
		$resp = $mail->send([
			'sync'          => true,
			'template_code' => 'CONSENT_REVOKED',
			'to'            => [$this->data['appConfig']->email ?? $vars['sender']['email'] ?? ''],
			'vars' 			=> $vars,
			'options' => [
				'replyTo'   => ['email' => $vars['sender']['email'], 'name' => $vars['sender']['name']],
				'fromEmail' => $vars['sender']['email'] ?? "info@startsolar.com.au",
				'fromName'  => $vars['sender']['name']?? "Start Solar",
				'headers'   => ['X-App' => 'Solar Solar'],
			],
		]);
        Events::trigger('lead.activity', [[
            'lead_id'    => (int) ($inst['record_id'] ?? 0),
            'module'     => 'consent',
            'action'     => 'revoked',
            'actor_type' => 'customer',
            'actor_name' => trim(($vars['leads']['first_name'] ?? '') . ' ' . ($vars['leads']['last_name'] ?? '')) ?: 'Customer',
            'ref_table'  => 'consent_instances',
            'ref_id'     => (int) ($inst['id'] ?? 0),
            'meta'       => [
                'consent_status' => 'revoked',
                'reason'         => $reason,
                'source'         => 'portal',
            ],
        ]]);
		
		return redirect()
			->to(site_url("customer-consent/{$token}/revoked"))
			->with('success', 'Consent revoked successfully');
	}

	public function revoked(string $token)
    {
        $inst = (new ConsentInstanceModel())
            ->where('token', $token)
            ->first();

        if (!$inst) {
            throw new \RuntimeException('Invalid consent link');
        }

        return view(
            '\Modules\Consent\Views\consent_revoked',
            array_merge($this->data, [
                'inst'        => $inst,
                'justRevoked' => session()->getFlashdata('success') ? true : false,
            ])
        );
    }
	
	/**
	 * Notify the sales rep (in-app + email) when consent is opened or signed.
	 */
	private function notifyRep(array $inst, string $type): void
	{
		try {
			$leadId = (int)($inst['record_id'] ?? 0);
			if ($leadId <= 0) return;

			$db   = db_connect();
			$lead = $db->table('leads')
				->select('first_name, last_name, sales_rep_id')
				->where('id', $leadId)
				->get()->getRowArray();

			if (empty($lead['sales_rep_id'])) return;

			$repId   = (int)$lead['sales_rep_id'];
			$custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
			$consentId = (int)($inst['id'] ?? 0);

			// ── In-app notification ──
			$titles = [
				'consent_opened' => 'Consent Opened',
				'consent_signed' => 'Consent Signed',
			];
			$messages = [
				'consent_opened' => "{$custName} opened the consent form (Lead #{$leadId})",
				'consent_signed' => "{$custName} signed the consent form (Lead #{$leadId})",
			];

			$db->table('tbl_notifications')->insert([
				'user_id'    => $repId,
				'type'       => $type,
				'title'      => $titles[$type] ?? 'Consent Update',
				'message'    => $messages[$type] ?? "Consent updated for Lead #{$leadId}",
				'ref_type'   => 'lead',
				'ref_id'     => $leadId,
				'is_read'    => 0,
				'created_on' => date('Y-m-d H:i:s'),
			]);

			// ── Push notification (FCM) ──
			service('notification')->send(
				$repId,
				$titles[$type] ?? 'Consent Update',
				$messages[$type] ?? "Consent updated for Lead #{$leadId}",
				$type,
				$leadId,
				'lead'
			);

			// ── Email notification to rep ──
			$repEmail = $db->table('auth_identities')
				->where('user_id', $repId)
				->where('type', 'email_password')
				->get()->getRowArray();

			if (empty($repEmail['secret'])) return;

			$appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
			$companyName = esc($appConfig->company_name ?? 'Start Solar');
			$leadUrl = site_url("salesform/{$leadId}");

			if ($type === 'consent_opened') {
				$emoji   = '&#128232;';
				$heading = 'Consent Opened';
				$color   = '#0369a1';
				$body    = "<strong>{$custName}</strong> just opened the consent form.";
				$hint    = 'This is a good time to follow up while they are reviewing their consent.';
			} else {
				$emoji   = '&#9989;';
				$heading = 'Consent Signed';
				$color   = '#059669';
				$body    = "<strong>{$custName}</strong> has signed the consent form.";
				$hint    = 'The consent has been captured and the PDF has been generated.';
			}

			(new \App\Services\MailService())->send([
				'sync'      => true,
				'to'        => $repEmail['secret'],
				'lead_id'   => $leadId,
				'subject'   => "{$heading}: {$custName} — Lead #{$leadId}",
				'body_html' => "<div style='font-family:Arial,sans-serif;padding:24px;max-width:520px;'>
					<h2 style='color:{$color};'><span style='font-size:24px;'>{$emoji}</span> {$heading}</h2>
					<p>{$body}</p>
					<p style='color:#667085;font-size:13px;'>{$hint}</p>
					<p><a href='{$leadUrl}' style='display:inline-block;padding:10px 24px;background:{$color};color:#fff;border-radius:6px;text-decoration:none;font-weight:600;'>View Lead</a></p>
					<hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
					<p style='color:#94a3b8;font-size:11px;'>{$companyName}</p>
				</div>",
			]);
		} catch (\Throwable $e) {
			log_message('error', "Consent {$type} notification failed: " . $e->getMessage());
		}
	}

	public function revoke_bkp(string $token)
	{
		
		$actor = [
			'user_id' => null,
			'ip'      => $this->request->getIPAddress(),
			'ua'      => substr((string)$this->request->getUserAgent(), 0, 255),
		];

		$svc = new ConsentService();

		$svc->revokeByToken($token, $actor, "Revoked by customer");
		
		$mail 			= new \App\Services\MailService();
		$dataService 	= new \App\Services\MailDataService();
		$vars 			= $dataService->forLead((int)$inst['record_id']);
		
		$resp = $mail->send([
			'sync'          => true,
			'template_code' => 'CONSENT_REVOKED',
			'to'            => [$this->data['appConfig']->email ?? $vars['sender']['email'] ?? ''],
			'vars' 			=> $vars,
			'options' => [
				'replyTo'   => ['email' => $vars['sender']['email'], 'name' => $vars['sender']['name']],
				'fromEmail' => $vars['sender']['email'] ?? "info@startsolar.com.au",
				'fromName'  => $vars['sender']['name']?? "Start Solar",
				'headers'   => ['X-App' => 'Solar Solar'],
			],
		]);
		
		return view('\Modules\Consent\Views\consent_revoked', $this->data);
	}
	
	
	
}

<?php

namespace Modules\Consent\Controllers\Master;

use App\Controllers\BaseController;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Consent\Models\ConsentInstanceModel;
use Modules\Consent\Models\ConsentFormModel;
use Modules\Consent\Services\ConsentService;

class ConsentInstancesController extends BaseController
{

	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);

    }

	public function index($module, $recordId)
    {
        $module = (string)$module;
        $recordId = (int)$recordId;

        $instances = (new ConsentInstanceModel())
            ->where('module',$module)
            ->where('record_id',$recordId)
            ->orderBy('id','DESC')
            ->findAll();

        $forms = (new ConsentFormModel())->where('status','published')->orderBy('title')->findAll();

        return view('\Modules\Consent\Views\master\instances_index', array_merge($this->data, compact('module','recordId','instances','forms')));

    }

    public function create()
    {
        $formId   = (int)$this->request->getPost('consent_form_id');
        $module   = (string)$this->request->getPost('module');
        $recordId = (int)$this->request->getPost('record_id');
        $createdBy = function_exists('user_id') ? (int)user_id() : null;

        $inst = (new ConsentService())->createInstance($formId, $module, $recordId, $createdBy);

        // Update status to sent
        (new ConsentInstanceModel())->update($inst['id'], [
            'status'  => 'sent',
            'sent_at' => date('Y-m-d H:i:s'),
        ]);

        // Send consent link email
        $this->sendConsentEmail($recordId, $inst['token'], $createdBy);
        Events::trigger('lead.activity', [[
            'lead_id'    => $recordId,
            'module'     => 'consent',
            'action'     => 'sent',
            'actor_type' => 'staff',
            'actor_id'   => $createdBy,
            'ref_table'  => 'consent_instances',
            'ref_id'     => (int) ($inst['id'] ?? 0),
            'meta'       => [
                'consent_status' => 'sent',
                'source'         => 'staff_action',
                'token'          => $inst['token'] ?? null,
            ],
        ]]);

        return redirect()->back()->with('success', 'Consent sent successfully.');
    }

    public function expire($id)
    {
        $id = (int)$id;
        $inst = (new ConsentInstanceModel())->find($id);
        (new ConsentInstanceModel())->update($id, ['status' => 'expired', 'locked_at' => date('Y-m-d H:i:s')]);
        if (!empty($inst['record_id'])) {
            Events::trigger('lead.activity', [[
                'lead_id'    => (int) $inst['record_id'],
                'module'     => 'consent',
                'action'     => 'expired',
                'actor_type' => 'staff',
                'actor_id'   => function_exists('user_id') ? (int) user_id() : null,
                'ref_table'  => 'consent_instances',
                'ref_id'     => $id,
                'meta'       => [
                    'consent_status' => 'expired',
                    'source'         => 'staff_action',
                ],
            ]]);
        }
        return redirect()->back()->with('success', 'Consent expired.');
    }

    public function resend($id)
    {
        $id   = (int)$id;
        $inst = (new ConsentInstanceModel())->find($id);

        if (!$inst || empty($inst['token'])) {
            return redirect()->back()->with('error', 'Consent instance not found.');
        }

        if (in_array($inst['status'], ['signed', 'revoked', 'expired'])) {
            return redirect()->back()->with('error', 'Cannot resend — consent is already ' . $inst['status'] . '.');
        }

        // Update sent_at
        (new ConsentInstanceModel())->update($id, [
            'status'  => 'sent',
            'sent_at' => date('Y-m-d H:i:s'),
        ]);

        $createdBy = function_exists('user_id') ? (int)user_id() : null;
        $this->sendConsentEmail((int)$inst['record_id'], $inst['token'], $createdBy);
        Events::trigger('lead.activity', [[
            'lead_id'    => (int) $inst['record_id'],
            'module'     => 'consent',
            'action'     => 'resent',
            'actor_type' => 'staff',
            'actor_id'   => $createdBy,
            'ref_table'  => 'consent_instances',
            'ref_id'     => $id,
            'meta'       => [
                'consent_status' => 'sent',
                'source'         => 'staff_action',
                'token'          => $inst['token'],
            ],
        ]]);

        return redirect()->back()->with('success', 'Consent link resent successfully.');
    }

    /**
     * Send consent link email to the lead's email address.
     */
    private function sendConsentEmail(int $leadId, string $token, ?int $sentBy = null): void
    {
        $db   = db_connect();
        $lead = $db->table('leads')->where('id', $leadId)->get()->getRowArray();

        if (!$lead || empty($lead['email'])) {
            return;
        }

        $consentLink = site_url('customer-consent/' . $token);

        $mailData = (new \App\Services\MailDataService())->forLead($leadId);
        $mailData['consent_link'] = $consentLink;

        $mail = new \App\Services\MailService();
        $mail->send([
            'sync'          => true,
            'template_code' => 'CONSENT_REQUEST',
            'to'            => $lead['email'],
            'lead_id'       => $leadId,
            'sent_by'       => $sentBy,
            'vars'          => $mailData,
        ]);
    }
}

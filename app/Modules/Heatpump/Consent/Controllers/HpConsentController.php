<?php

namespace Modules\Heatpump\Consent\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Consent\Services\ConsentService;

/**
 * HP Consent Controller
 *
 * Creates consent instances linked to HP leads via the shared
 * ConsentService. The public customer flow (form, sign, revoke)
 * is handled by the existing Consent module's CustomerConsent controller.
 */
class HpConsentController extends HpBaseController
{
    protected ConsentService $consentService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->consentService = new ConsentService();
    }

    /**
     * Create a consent instance for an HP lead and return the public URL.
     * Optionally sends via email.
     */
    public function sendConsent()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId       = (int) $this->request->getPost('lead_id');
        $consentFormId = (int) $this->request->getPost('consent_form_id');
        $sendEmail    = (bool) $this->request->getPost('send_email');
        $ctx          = $this->ctx();

        if ($leadId <= 0 || $consentFormId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead ID and Consent Form are required'], 422);
        }

        // Verify lead exists in HP database
        $lead = $this->hpDb->table('leads')
            ->select('id, first_name, last_name, email')
            ->where('id', $leadId)
            ->get()->getRowArray();

        if (! $lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead not found'], 404);
        }

        try {
            $instance = $this->consentService->createInstance(
                $consentFormId,
                'heatpump',
                $leadId,
                $ctx['user_id']
            );
        } catch (\RuntimeException $e) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => $e->getMessage()], 400);
        }

        $consentUrl = base_url('customer-consent/' . $instance['token']);

        // Send email if requested
        if ($sendEmail && ! empty($lead['email'])) {
            $subject = 'Consent Form - ' . ($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? '');
            $body    = "Dear " . esc($lead['first_name'] ?? 'Customer') . ",\n\n"
                     . "Please review and sign the consent form using the link below:\n\n"
                     . $consentUrl . "\n\n"
                     . "Thank you.";

            send_mail($lead['email'], $subject, nl2br($body));
        }

        // Add remark in HP database
        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id'  => $leadId,
            'type'     => 'consent',
            'remarks'  => 'Consent form sent' . ($sendEmail ? ' to ' . $lead['email'] : ''),
            'added_by' => $ctx['user_id'],
        ]);

        return $this->jsonResponse([
            'error'       => 'No',
            'message'     => 'Consent form created' . ($sendEmail ? ' and sent.' : '.'),
            'consent_url' => $consentUrl,
            'token'       => $instance['token'],
        ]);
    }

    /**
     * Get consent status for an HP lead.
     */
    public function status(int $leadId)
    {
        // Query consent instances for this HP lead from the primary DB
        // (consent tables live in the primary database)
        $instances = $this->db->table('consent_instances')
            ->where(['module' => 'heatpump', 'record_id' => $leadId])
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        return $this->response->setJSON([
            'status'    => true,
            'instances' => $instances,
        ]);
    }
}

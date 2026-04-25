<?php

namespace Modules\Heatpump\Email\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Salesform\Models\HpSalesformModel;

/**
 * HP Email Controller
 *
 * Composes and sends emails for HP leads using templates
 * from the heatpump database. Reuses the existing send_mail() helper.
 */
class HpEmailController extends HpBaseController
{
    protected HpSalesformModel $sfModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->sfModel = new HpSalesformModel();
    }

    /**
     * Compose email page for a lead.
     */
    public function compose(int $leadId)
    {
        $lead = $this->sfModel->lead_information($leadId);
        if (! $lead) {
            return redirect()->to(base_url('hp/leads'))->with('error', 'Lead not found.');
        }

        // Load email templates from HP database
        $templates = $this->hpDb->table('tbl_email_template')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        return view('Modules\Heatpump\Email\Views\compose', array_merge($this->data, [
            'lead'      => $lead,
            'leadId'    => $leadId,
            'templates' => $templates,
        ]));
    }

    /**
     * Send email (AJAX).
     */
    public function send()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId  = (int) $this->request->getPost('lead_id');
        $toEmail = $this->request->getPost('to_email');
        $ccEmail = $this->request->getPost('cc_email');
        $subject = $this->request->getPost('subject');
        $body    = $this->request->getPost('body');

        if (empty($toEmail) || empty($subject)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Email and subject are required'], 422);
        }

        // Replace placeholders in body
        if ($leadId > 0) {
            $lead = $this->sfModel->lead_information($leadId);
            if ($lead) {
                $placeholders = [
                    '[[FIRST_NAME]]'    => $lead['first_name'] ?? '',
                    '[[LAST_NAME]]'     => $lead['last_name'] ?? '',
                    '[[CUSTOMER_NAME]]' => ($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''),
                    '[[PHONE]]'         => $lead['phone_no'] ?? '',
                    '[[EMAIL]]'         => $lead['email'] ?? '',
                    '[[ADDRESS]]'       => $lead['address'] ?? '',
                    '[[SUBURB]]'        => $lead['suburb'] ?? '',
                    '[[STATE]]'         => $lead['state'] ?? '',
                    '[[POSTCODE]]'      => $lead['postcode'] ?? '',
                    '[[LEAD_ID]]'       => (string) $leadId,
                    '[[REF_NO]]'        => $lead['ref_no'] ?? '',
                ];
                $body    = str_replace(array_keys($placeholders), array_values($placeholders), $body);
                $subject = str_replace(array_keys($placeholders), array_values($placeholders), $subject);
            }
        }

        $sent = send_mail($toEmail, $subject, $body, [], $ccEmail ?: null);

        // Log remark
        if ($leadId > 0) {
            $this->hpDb->table('tbl_remarks')->insert([
                'lead_id'  => $leadId,
                'type'     => 'email',
                'remarks'  => 'Email sent to ' . $toEmail . ': ' . $subject,
                'added_by' => $this->ctx()['user_id'],
            ]);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => $sent ? 'Email sent successfully.' : 'Email queued.',
        ]);
    }

    /**
     * AJAX: List available email templates.
     */
    public function templates()
    {
        $templates = $this->hpDb->table('tbl_email_template')
            ->select('id, name, subject_line')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON($templates);
    }

    /**
     * AJAX: Get email template detail for pre-filling compose form.
     */
    public function templateDetail(int $id)
    {
        $template = $this->hpDb->table('tbl_email_template')
            ->where('id', $id)
            ->get()->getRowArray();

        if (! $template) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }

        return $this->response->setJSON($template);
    }
}

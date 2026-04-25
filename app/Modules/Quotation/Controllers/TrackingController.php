<?php

namespace Modules\Quotation\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Quotation\Services\QuotationNotificationService;

/**
 * Email open tracking via invisible pixel.
 * No auth required - triggered by email client loading the image.
 */
class TrackingController extends Controller
{
    protected $request;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Tracking pixel: /track/email-open/{encrypted_lead_id}
     * Injected into quotation emails as <img src="..."> 1x1 transparent GIF.
     */
    public function emailOpen(string $encryptedId)
    {
        helper('security_helper');
        $leadId = (int) decrypt_url($encryptedId);

        if ($leadId > 0) {
            $db = db_connect();

            // Update tracking
            $saleLead = $db->table('tbl_sale_lead')->where('lead_id', $leadId)->get()->getRowArray();
            if ($saleLead) {
                $updates = [
                    'email_open_count' => ((int)($saleLead['email_open_count'] ?? 0)) + 1,
                ];

                // First open
                if (empty($saleLead['email_opened_at'])) {
                    $updates['email_opened_at'] = date('Y-m-d H:i:s');

                    // Log activity
                    $db->table('tbl_lead_remarks')->insert([
                        'lead_id'  => $leadId,
                        'added_by' => 0,
                        'remarks'  => 'Customer opened quotation email on ' . date('d-M-Y H:i'),
                    ]);
                    Events::trigger('lead.activity', [[
                        'lead_id'    => $leadId,
                        'module'     => 'communication',
                        'action'     => 'email_opened',
                        'actor_type' => 'customer',
                        'actor_name' => 'Customer',
                        'ref_table'  => 'tbl_sale_lead',
                        'ref_id'     => $leadId,
                        'meta'       => [
                            'channel' => 'email',
                            'source'  => 'email',
                        ],
                    ]]);

                    // Notify sales rep (email + in-app)
                    $this->notifyRepEmailOpened($leadId, $db);
                    $custName = $db->table('leads')->select("CONCAT_WS(' ', first_name, last_name) AS name")->where('id', $leadId)->get()->getRowArray();
                    (new QuotationNotificationService())->emailOpened($leadId, $custName['name'] ?? 'Customer');
                }

                $db->table('tbl_sale_lead')->where('lead_id', $leadId)->update($updates);
            }
        }

        // Return 1x1 transparent GIF
        return $this->response
            ->setHeader('Content-Type', 'image/gif')
            ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setBody(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
    }

    protected function notifyRepEmailOpened(int $leadId, $db): void
    {
        try {
            $lead = $db->table('leads')
                ->select('first_name, last_name, sales_rep_id')
                ->where('id', $leadId)
                ->get()->getRowArray();

            if (empty($lead['sales_rep_id'])) return;

            $rep = $db->table('users')->where('id', $lead['sales_rep_id'])->get()->getRowArray();
            $repEmail = $rep ? $db->table('auth_identities')
                ->where('user_id', $rep['id'])
                ->where('type', 'email_password')
                ->get()->getRowArray() : null;

            if (empty($repEmail['secret'])) return;

            $custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
            $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);

            (new \App\Services\MailService())->send([
                'to'        => $repEmail['secret'],
                'subject'   => "Email Opened: {$custName} opened quotation email (Lead #{$leadId})",
                'body_html' => "<div style='font-family:Arial,sans-serif;padding:24px;max-width:520px;'>
                    <h2 style='color:#854d0e;'><span style='font-size:24px;'>&#128232;</span> Email Opened</h2>
                    <p><strong>{$custName}</strong> opened the quotation email just now.</p>
                    <p style='color:#667085;font-size:13px;'>This is a great time to call them while the quotation is fresh in their mind!</p>
                    <p><a href='" . site_url("quotation/{$leadId}") . "' style='display:inline-block;padding:10px 24px;background:#854d0e;color:#fff;border-radius:6px;text-decoration:none;font-weight:600;'>View Lead</a></p>
                    <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
                    <p style='color:#94a3b8;font-size:11px;'>" . esc($appConfig->company_name ?? '') . "</p>
                </div>",
                'sync' => true,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Email open notification failed: ' . $e->getMessage());
        }
    }
}

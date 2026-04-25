<?php

namespace Modules\Email\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Per-email open tracking via invisible pixel.
 * No auth required.
 */
class EmailTrackingController extends Controller
{
    protected $request;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * GET /track/mail-open/{encryptedLeadId}/{logId}
     */
    public function open(string $encryptedId, int $logId)
    {
        helper('security');
        $leadId = (int)decrypt_url($encryptedId);

        if ($leadId > 0 && $logId > 0) {
            $db  = db_connect();
            $log = $db->table('mail_logs')->where('id', $logId)->get()->getRowArray();

            if ($log && (int)($log['lead_id'] ?? 0) === $leadId) {
                $updates = [
                    'email_open_count' => ((int)($log['email_open_count'] ?? 0)) + 1,
                ];

                // First open
                if (empty($log['email_opened_at'])) {
                    $updates['email_opened_at'] = date('Y-m-d H:i:s');

                    $db->table('tbl_lead_remarks')->insert([
                        'lead_id'  => $leadId,
                        'added_by' => 0,
                        'remarks'  => 'Customer opened email on ' . date('d-M-Y H:i') . ' (Subject: ' . ($log['subject'] ?? '') . ')',
                    ]);
                }

                $db->table('mail_logs')->where('id', $logId)->update($updates);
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
}

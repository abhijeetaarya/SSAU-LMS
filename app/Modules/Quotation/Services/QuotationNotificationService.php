<?php

namespace Modules\Quotation\Services;

/**
 * Centralized quotation notification service.
 * Stores in-app notifications in tbl_notifications for the bell dropdown.
 */
class QuotationNotificationService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Notify sales rep about a quotation event.
     */
    public function notifyRep(int $leadId, string $type, string $title, string $message): void
    {
        $repId = $this->getRepId($leadId);
        if (!$repId) return;

        $this->store($repId, $type, $title, $message, 'quotation', $leadId);
    }

    /**
     * Notify specific user.
     */
    public function notifyUser(int $userId, string $type, string $title, string $message, int $leadId): void
    {
        $this->store($userId, $type, $title, $message, 'quotation', $leadId);
    }

    /**
     * Store notification with deduplication.
     */
    protected function store(int $userId, string $type, string $title, string $message, string $refType, int $refId): void
    {
        // Dedupe key to prevent duplicate notifications within 1 hour
        $dedupeKey = "{$type}_{$refId}_" . date('YmdH');

        $exists = $this->db->table('tbl_notifications')
            ->where('dedupe_key', $dedupeKey)
            ->countAllResults();

        if ($exists > 0) return;

        $this->db->table('tbl_notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => mb_substr($title, 0, 120),
            'message'    => mb_substr($message, 0, 800),
            'ref_type'   => $refType,
            'ref_id'     => $refId,
            'dedupe_key' => $dedupeKey,
            'is_read'    => 0,
            'created_on' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function getRepId(int $leadId): ?int
    {
        $row = $this->db->table('leads')
            ->select('sales_rep_id')
            ->where('id', $leadId)
            ->get()->getRowArray();

        return $row ? (int)$row['sales_rep_id'] : null;
    }

    // ── Convenience methods for specific events ──

    public function quotationSent(int $leadId, string $customerName, int $sentBy): void
    {
        $this->notifyRep($leadId, 'quotation_sent',
            'Quotation Sent',
            "Quotation sent to {$customerName} (Lead #{$leadId})"
        );
    }

    public function emailOpened(int $leadId, string $customerName): void
    {
        $this->notifyRep($leadId, 'quotation_email_opened',
            'Email Opened',
            "{$customerName} opened the quotation email (Lead #{$leadId}). Follow up now!"
        );
    }

    public function quotationViewed(int $leadId, string $customerName): void
    {
        $this->notifyRep($leadId, 'quotation_viewed',
            'Quotation Viewed',
            "{$customerName} is viewing quotation (Lead #{$leadId})"
        );
    }

    public function quotationApproved(int $leadId, string $customerName): void
    {
        $this->notifyRep($leadId, 'quotation_approved',
            'Quotation Approved!',
            "{$customerName} approved quotation (Lead #{$leadId})"
        );
    }

    public function quotationExpiring(int $leadId, string $customerName, string $expiryDate): void
    {
        $this->notifyRep($leadId, 'quotation_expiring',
            'Quotation Expiring',
            "Quotation for {$customerName} expires on {$expiryDate} (Lead #{$leadId})"
        );
    }

    public function reopenRequested(int $leadId, string $customerName): void
    {
        $this->notifyRep($leadId, 'quotation_reopen',
            'Reopen Requested',
            "{$customerName} requested to reopen expired quotation (Lead #{$leadId})"
        );
    }
}

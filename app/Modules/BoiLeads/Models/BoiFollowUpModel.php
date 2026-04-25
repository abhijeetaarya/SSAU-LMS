<?php

namespace Modules\BoiLeads\Models;

use CodeIgniter\Model;

class BoiFollowUpModel extends Model
{
    public const RESOLVED_PREFIX = '[BOI_RESOLVED]';
    public const ESCALATED_PREFIX = '[BOI_ESCALATED]';
    public const REOPENED_PREFIX = '[BOI_REOPENED]';

    protected $table         = 'tbl_boi_follow_up';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['lead_id', 'reminder_date', 'remarks', 'follow_by'];
    protected $useTimestamps = false;

    /**
     * Get all follow-ups for a lead.
     */
    public function getByLeadId(int $leadId): array
    {
        return $this->db->table($this->table . ' bf')
            ->select('bf.*, u.alias_name AS follow_by_name')
            ->join('users_list u', 'u.id = bf.follow_by', 'left')
            ->where('bf.lead_id', $leadId)
            ->orderBy('bf.id', 'ASC')
            ->get()->getResultArray();
    }

    public function getLatestByLeadId(int $leadId): ?array
    {
        return $this->db->table($this->table . ' bf')
            ->select('bf.*, u.alias_name AS follow_by_name')
            ->join('users_list u', 'u.id = bf.follow_by', 'left')
            ->where('bf.lead_id', $leadId)
            ->orderBy('bf.id', 'DESC')
            ->get()
            ->getRowArray();
    }

    /**
     * Add a follow-up reminder + update sale_lead + add remark.
     */
    public function addReminder(int $leadId, string $reminderDate, string $remarks, int $userId): bool
    {
        $mysqlDate = mysql_date($reminderDate);

        // Insert into follow-up table
        $inserted = $this->insert([
            'lead_id'       => $leadId,
            'reminder_date' => $mysqlDate,
            'remarks'       => $remarks,
            'follow_by'     => $userId,
        ]);

        if (!$inserted) {
            return false;
        }

        // Add remark
        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'remarks'  => '<b>BOI Comment</b> - ' . $remarks,
        ]);

        return true;
    }

    public function addRemarkOnly(int $leadId, string $remarks, int $userId): bool
    {
        $latest = $this->getLatestByLeadId($leadId);

        $inserted = $this->insert([
            'lead_id'       => $leadId,
            'reminder_date' => $latest['reminder_date'] ?? null,
            'remarks'       => $remarks,
            'follow_by'     => $userId,
        ]);

        if (!$inserted) {
            return false;
        }

        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'remarks'  => '<b>BOI Note</b> - ' . $remarks,
        ]);

        return true;
    }

    public function markResolved(int $leadId, string $remarks, int $userId): bool
    {
        $note = trim($remarks);
        $resolvedRemark = self::RESOLVED_PREFIX . ($note !== '' ? ' ' . $note : ' Resolved from BOI queue');

        $inserted = $this->insert([
            'lead_id'       => $leadId,
            'reminder_date' => date('Y-m-d'),
            'remarks'       => $resolvedRemark,
            'follow_by'     => $userId,
        ]);

        if (!$inserted) {
            return false;
        }

        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'remarks'  => '<b>BOI Resolved</b>' . ($note !== '' ? ' - ' . $note : ''),
        ]);

        return true;
    }

    public function markEscalated(int $leadId, string $remarks, int $userId): bool
    {
        $note = trim($remarks);
        $escalatedRemark = self::ESCALATED_PREFIX . ($note !== '' ? ' ' . $note : ' Escalated from BOI queue');

        $latest = $this->getLatestByLeadId($leadId);

        $inserted = $this->insert([
            'lead_id'       => $leadId,
            'reminder_date' => $latest['reminder_date'] ?? date('Y-m-d'),
            'remarks'       => $escalatedRemark,
            'follow_by'     => $userId,
        ]);

        if (!$inserted) {
            return false;
        }

        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'remarks'  => '<b>BOI Escalated</b>' . ($note !== '' ? ' - ' . $note : ''),
        ]);

        return true;
    }

    public function reopen(int $leadId, string $remarks, int $userId): bool
    {
        $note = trim($remarks);
        $latest = $this->getLatestByLeadId($leadId);
        $reopenRemark = self::REOPENED_PREFIX . ($note !== '' ? ' ' . $note : ' Reopened in BOI queue');

        $inserted = $this->insert([
            'lead_id'       => $leadId,
            'reminder_date' => $latest['reminder_date'] ?? date('Y-m-d'),
            'remarks'       => $reopenRemark,
            'follow_by'     => $userId,
        ]);

        if (!$inserted) {
            return false;
        }

        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $userId,
            'remarks'  => '<b>BOI Reopened</b>' . ($note !== '' ? ' - ' . $note : ''),
        ]);

        return true;
    }

    /**
     * Delete a follow-up reminder by ID.
     */
    public function deleteReminder(int $id): bool
    {
        return $this->delete($id);
    }
}

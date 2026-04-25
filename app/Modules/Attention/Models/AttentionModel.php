<?php

namespace Modules\Attention\Models;

use CodeIgniter\Model;

class AttentionModel extends Model
{
    protected $table         = 'tbl_attention';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'lead_id', 'title', 'description', 'added_by', 'added_by_role',
        'assigned_to', 'due_date', 'is_active', 'closing_date', 'close_by',
        'close_reason', 'reopened_at', 'reopened_by', 'added_on',
    ];
    protected $returnType = 'array';

    /**
     * Get attentions for a lead with creator info.
     */
    public function forLead(int $leadId): array
    {
        return $this->db->query("
            SELECT a.*, u.alias_name AS added_by_name,
                   (SELECT COUNT(*) FROM tbl_attention_reply WHERE a_id = a.id) AS reply_count
            FROM tbl_attention a
            LEFT JOIN users_list u ON u.id = a.added_by
            WHERE a.lead_id = ?
            ORDER BY a.id DESC
        ", [$leadId])->getResultArray();
    }

    /**
     * Active attentions list with lead + creator info.
     */
    public function activeList(?int $salesRepId = null, ?int $userId = null, string $filter = 'open'): array
    {
        $builder = $this->db->table('tbl_attention a')
            ->select("a.*, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email,
                      l.address, l.suburb, l.state, l.postcode, l.sales_rep_id,
                      u.alias_name AS added_by_name, sr.alias_name AS sales_rep_name,
                      (SELECT COUNT(*) FROM tbl_attention_reply WHERE a_id = a.id) AS reply_count")
            ->join('leads l', 'l.id = a.lead_id')
            ->join('users_list u', 'u.id = a.added_by', 'LEFT')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'LEFT');

        if ($filter === 'open') {
            $builder->where('a.is_active', 1);
        } elseif ($filter === 'closed') {
            $builder->where('a.is_active', 0);
        } elseif ($filter === 'my_created' && $userId) {
            $builder->where('a.added_by', $userId);
        }

        if ($salesRepId) {
            $builder->where('l.sales_rep_id', $salesRepId);
        }

        return $builder->orderBy('a.is_active', 'DESC')
            ->orderBy('a.added_on', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Count open attentions for a user (for badge).
     */
    public function countUnread(int $userId, string $groupName): int
    {
        $builder = $this->db->table('tbl_attention a')
            ->join('leads l', 'l.id = a.lead_id')
            ->where('a.is_active', 1);

        // Salesrep sees only their leads
        if ($groupName === 'salesrep') {
            $builder->where('l.sales_rep_id', $userId);
        }

        // Check for unread (has replies after user's last read)
        $builder->where("(
            NOT EXISTS (SELECT 1 FROM tbl_attention_read_status rs WHERE rs.attention_id = a.id AND rs.user_id = {$userId})
            OR EXISTS (
                SELECT 1 FROM tbl_attention_reply ar
                WHERE ar.a_id = a.id AND ar.reply_on > (
                    SELECT COALESCE(rs2.last_read_at, '2000-01-01') FROM tbl_attention_read_status rs2
                    WHERE rs2.attention_id = a.id AND rs2.user_id = {$userId} LIMIT 1
                )
            )
        )", null, false);

        return $builder->countAllResults();
    }
}

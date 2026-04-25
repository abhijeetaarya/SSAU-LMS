<?php

namespace Modules\Attention\Models;

use CodeIgniter\Model;

class AttentionReplyModel extends Model
{
    protected $table         = 'tbl_attention_reply';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'a_id', 'reply', 'reply_by', 'reply_on',
        'attachment_url', 'attachment_name',
    ];
    protected $returnType = 'array';

    /**
     * Get replies for an attention with user info.
     */
    public function forAttention(int $attentionId): array
    {
        return $this->db->query("
            SELECT r.*, u.alias_name AS reply_by_name
            FROM tbl_attention_reply r
            LEFT JOIN users_list u ON u.id = r.reply_by
            WHERE r.a_id = ?
            ORDER BY r.id ASC
        ", [$attentionId])->getResultArray();
    }
}

<?php

namespace Modules\Followup\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table      = 'tbl_notifications';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'user_id','type','title','message','ref_type','ref_id','dedupe_key',
        'is_read','created_on','read_on'
    ];

    protected $useTimestamps = false;

    public function unreadCount(int $userId): int
    {
        return (int)$this->where('user_id', $userId)->where('is_read', 0)->countAllResults();
    }
}

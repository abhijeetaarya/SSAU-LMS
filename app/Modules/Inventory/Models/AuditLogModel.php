<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table         = 'tbl_stock_activity_log';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'action', 'entity_type', 'entity_id', 'lead_id',
        'order_item_id', 'quantity', 'metadata',
        'performed_by', 'performed_at',
    ];
    protected $useTimestamps = false;

    /**
     * Get recent audit entries.
     */
    public function getRecent(int $limit = 50, ?string $entityType = null): array
    {
        $builder = $this->db->table('tbl_stock_activity_log al')
            ->select('al.*, u.username AS performed_by_name')
            ->join('users u', 'u.id = al.performed_by', 'left')
            ->orderBy('al.performed_at', 'DESC')
            ->limit($limit);

        if ($entityType) {
            $builder->where('al.entity_type', $entityType);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Get audit log for a specific entity.
     */
    public function getForEntity(string $entityType, int $entityId): array
    {
        return $this->db->table('tbl_stock_activity_log al')
            ->select('al.*, u.username AS performed_by_name')
            ->join('users u', 'u.id = al.performed_by', 'left')
            ->where('al.entity_type', $entityType)
            ->where('al.entity_id', $entityId)
            ->orderBy('al.performed_at', 'DESC')
            ->get()->getResultArray();
    }
}

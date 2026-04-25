<?php

namespace Modules\Master\Models;

use App\Models\BaseModel;

class IndividualStatusModel extends BaseModel
{
    protected $table         = 'individual_status';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected bool $autoUserstamp = true;

    protected $allowedFields = [
        'role_id', 'status_name', 'status_code', 'status_color',
        'display_order', 'is_default', 'is_active',
        'allow_remark', 'send_notification', 'is_closure_status', 'is_system_status',
        'created_by', 'updated_by',
    ];

    /**
     * Get statuses for DataTable with role name joined.
     */
    public function datatableQuery(?int $roleId = null): \CodeIgniter\Database\BaseBuilder
    {
        $builder = $this->db->table('individual_status s')
            ->select('s.*, g.display_name AS role_name')
            ->join('groups g', 'g.id = s.role_id', 'left');

        if ($roleId) {
            $builder->where('s.role_id', $roleId);
        }

        return $builder;
    }

    /**
     * Active statuses for a role, ordered by display_order.
     */
    public function activeForRole(int $roleId): array
    {
        return $this->where(['role_id' => $roleId, 'is_active' => 1])
            ->orderBy('display_order', 'ASC')
            ->orderBy('status_name', 'ASC')
            ->findAll();
    }

    /**
     * Check if status name is unique within a role.
     */
    public function isNameUniqueInRole(string $name, int $roleId, int $excludeId = 0): bool
    {
        $q = $this->where(['status_name' => $name, 'role_id' => $roleId]);
        if ($excludeId > 0) $q->where('id !=', $excludeId);
        return $q->countAllResults() === 0;
    }

    /**
     * Clear default flag for a role (before setting a new default).
     */
    public function clearDefaultForRole(int $roleId, int $excludeId = 0): void
    {
        $builder = $this->db->table($this->table)
            ->where('role_id', $roleId)
            ->where('is_default', 1);

        if ($excludeId > 0) $builder->where('id !=', $excludeId);

        $builder->update(['is_default' => 0]);
    }

    /**
     * Check if status is used in any lead record.
     */
    public function isUsedInLeads(int $statusId): bool
    {
        if (!$this->db->tableExists('tbl_sale_lead')) return false;

        return $this->db->table('tbl_sale_lead')
            ->where('individual_status_id', $statusId)
            ->countAllResults() > 0;
    }

    /**
     * Get next display order for a role.
     */
    public function nextOrder(int $roleId): int
    {
        $max = $this->selectMax('display_order')
            ->where('role_id', $roleId)
            ->first();
        return ((int) ($max['display_order'] ?? 0)) + 1;
    }
}

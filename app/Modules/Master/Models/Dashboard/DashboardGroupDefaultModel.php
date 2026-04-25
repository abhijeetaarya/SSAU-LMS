<?php

namespace Modules\Master\Models\Dashboard;

use CodeIgniter\Model;

class DashboardGroupDefaultModel extends Model
{
    protected $table         = 'dashboard_group_defaults';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['group_id', 'dashboard_id'];

    /**
     * Get dashboard_id for a group. Returns null if not set.
     */
    public function getDefaultForGroup(int $groupId): ?int
    {
        $row = $this->where('group_id', $groupId)->first();
        return $row ? (int) $row['dashboard_id'] : null;
    }

    /**
     * Get all group IDs assigned to a dashboard.
     */
    public function getGroupsForDashboard(int $dashboardId): array
    {
        return array_column(
            $this->where('dashboard_id', $dashboardId)->findAll(),
            'group_id'
        );
    }

    /**
     * Sync group defaults for a dashboard: set these groups, remove others.
     */
    public function syncForDashboard(int $dashboardId, array $groupIds): void
    {
        // Remove existing mappings for this dashboard
        $this->where('dashboard_id', $dashboardId)->delete();

        if (empty($groupIds)) return;

        // Also remove any conflicting mappings (a group can only have one default)
        $this->whereIn('group_id', $groupIds)->delete();

        $batch = [];
        foreach ($groupIds as $gid) {
            $batch[] = [
                'group_id'     => (int) $gid,
                'dashboard_id' => $dashboardId,
            ];
        }
        $this->insertBatch($batch);
    }
}

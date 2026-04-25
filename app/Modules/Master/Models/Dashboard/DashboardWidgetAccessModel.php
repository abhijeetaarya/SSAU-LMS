<?php

namespace Modules\Master\Models\Dashboard;

use CodeIgniter\Model;

class DashboardWidgetAccessModel extends Model
{
    protected $table         = 'dashboard_widget_access';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'widget_id', 'access_type', 'group_id', 'user_id',
    ];

    public function getAccessByWidget(int $widgetId): array
    {
        return $this->where('widget_id', $widgetId)->findAll();
    }

    public function syncWidgetAccess(int $widgetId, array $groupIds, array $userIds = []): void
    {
        $this->where('widget_id', $widgetId)->delete();

        $batch = [];
        foreach ($groupIds as $gid) {
            $batch[] = [
                'widget_id'   => $widgetId,
                'access_type' => 'group',
                'group_id'    => (int) $gid,
                'user_id'     => null,
            ];
        }
        foreach ($userIds as $uid) {
            $batch[] = [
                'widget_id'   => $widgetId,
                'access_type' => 'user',
                'group_id'    => null,
                'user_id'     => (int) $uid,
            ];
        }
        if ($batch) {
            $this->insertBatch($batch);
        }
    }

    public function getAccessibleWidgetIds(int $userGroupId, int $userId): array
    {
        $rows = $this->groupStart()
            ->where(['access_type' => 'group', 'group_id' => $userGroupId])
            ->orGroupStart()
                ->where(['access_type' => 'user', 'user_id' => $userId])
            ->groupEnd()
            ->groupEnd()
            ->findAll();

        return array_unique(array_column($rows, 'widget_id'));
    }
}

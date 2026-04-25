<?php

namespace Modules\Master\Models\Dashboard;

use CodeIgniter\Model;

class DashboardUserLayoutModel extends Model
{
    protected $table         = 'dashboard_user_layouts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'user_id', 'dashboard_id', 'widget_id', 'sort_order', 'width', 'height', 'gs_x', 'gs_y', 'is_hidden',
    ];

    public function getUserLayout(int $userId, int $dashboardId): array
    {
        return $this->where(['user_id' => $userId, 'dashboard_id' => $dashboardId])
                     ->orderBy('sort_order', 'ASC')
                     ->findAll();
    }

    public function saveLayout(int $userId, int $dashboardId, array $items): void
    {
        // Preserve hidden widget records — they are managed by toggleWidget, not the grid
        $hidden = $this->where(['user_id' => $userId, 'dashboard_id' => $dashboardId, 'is_hidden' => 1])
                       ->findAll();

        $this->where(['user_id' => $userId, 'dashboard_id' => $dashboardId])->delete();

        $batch = [];
        $savedWidgetIds = [];
        foreach ($items as $i => $item) {
            $wid = (int) $item['widget_id'];
            $savedWidgetIds[] = $wid;
            $batch[] = [
                'user_id'      => $userId,
                'dashboard_id' => $dashboardId,
                'widget_id'    => $wid,
                'sort_order'   => $item['sort_order'] ?? $i,
                'width'        => $item['width'] ?? null,
                'height'       => $item['height'] ?? null,
                'gs_x'         => isset($item['gs_x']) ? (int) $item['gs_x'] : null,
                'gs_y'         => isset($item['gs_y']) ? (int) $item['gs_y'] : null,
                'is_hidden'    => $item['is_hidden'] ?? 0,
            ];
        }

        // Re-insert hidden widgets that weren't in the grid
        foreach ($hidden as $h) {
            if (!in_array((int) $h['widget_id'], $savedWidgetIds)) {
                $batch[] = [
                    'user_id'      => $userId,
                    'dashboard_id' => $dashboardId,
                    'widget_id'    => (int) $h['widget_id'],
                    'sort_order'   => $h['sort_order'] ?? 999,
                    'is_hidden'    => 1,
                ];
            }
        }

        if ($batch) {
            $this->insertBatch($batch);
        }
    }
}

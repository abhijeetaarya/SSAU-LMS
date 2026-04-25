<?php

namespace Modules\Master\Models\Dashboard;

use CodeIgniter\Model;

class DashboardWidgetLogModel extends Model
{
    protected $table         = 'dashboard_widget_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'widget_id', 'user_id', 'action', 'payload', 'execution_ms', 'created_at',
    ];

    public function log(int $widgetId, ?int $userId, string $action, ?array $payload = null, ?int $ms = null): void
    {
        $this->insert([
            'widget_id'    => $widgetId,
            'user_id'      => $userId,
            'action'       => $action,
            'payload'      => $payload ? json_encode($payload) : null,
            'execution_ms' => $ms,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function getLogsByWidget(int $widgetId, int $limit = 50): array
    {
        return $this->where('widget_id', $widgetId)
                     ->orderBy('created_at', 'DESC')
                     ->limit($limit)
                     ->findAll();
    }
}

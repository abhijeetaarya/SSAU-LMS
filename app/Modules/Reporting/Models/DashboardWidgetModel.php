<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class DashboardWidgetModel extends BaseModel
{
    protected $table         = 'rpt_dashboard_widgets';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'dashboard_id', 'report_id', 'widget_type', 'title',
        'config', 'width', 'sort_order', 'is_active',
    ];
    protected $returnType = 'array';

    public function getWidgetsForDashboard(int $dashboardId): array
    {
        return $this->select('rpt_dashboard_widgets.*, rd.name as report_name, rd.slug as report_slug, rd.source_id, rd.chart_type, rd.chart_config as report_chart_config, rd.config as report_config')
            ->join('rpt_definitions rd', 'rd.id = rpt_dashboard_widgets.report_id', 'left')
            ->where('rpt_dashboard_widgets.dashboard_id', $dashboardId)
            ->where('rpt_dashboard_widgets.is_active', 1)
            ->orderBy('rpt_dashboard_widgets.sort_order', 'ASC')
            ->findAll();
    }

    public function reorder(int $dashboardId, array $widgetIds): void
    {
        foreach ($widgetIds as $order => $widgetId) {
            $this->where('id', (int)$widgetId)
                ->where('dashboard_id', $dashboardId)
                ->set('sort_order', $order)
                ->update();
        }
    }
}

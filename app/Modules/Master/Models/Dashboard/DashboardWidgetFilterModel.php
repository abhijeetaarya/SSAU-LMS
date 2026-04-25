<?php

namespace Modules\Master\Models\Dashboard;

use CodeIgniter\Model;

class DashboardWidgetFilterModel extends Model
{
    protected $table         = 'dashboard_widget_filters';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'widget_id', 'filter_key', 'filter_label', 'filter_type',
        'filter_options', 'default_value', 'db_column', 'sort_order', 'is_global',
    ];

    public function getFiltersByWidget(int $widgetId): array
    {
        return $this->where('widget_id', $widgetId)
                     ->orderBy('sort_order', 'ASC')
                     ->findAll();
    }

    public function getGlobalFilters(int $dashboardId): array
    {
        return $this->select('dashboard_widget_filters.*')
                     ->join('dashboard_widgets', 'dashboard_widgets.id = dashboard_widget_filters.widget_id')
                     ->where('dashboard_widgets.dashboard_id', $dashboardId)
                     ->where('dashboard_widget_filters.is_global', 1)
                     ->where('dashboard_widget_filters.filter_key !=', 'sales_period')
                     ->groupBy('dashboard_widget_filters.filter_key')
                     ->orderBy('dashboard_widget_filters.sort_order', 'ASC')
                     ->findAll();
    }

    public function syncFilters(int $widgetId, array $filters): void
    {
        $this->where('widget_id', $widgetId)->delete();

        foreach ($filters as $i => $f) {
            $this->insert([
                'widget_id'      => $widgetId,
                'filter_key'     => $f['filter_key'],
                'filter_label'   => $f['filter_label'] ?? $f['filter_key'],
                'filter_type'    => $f['filter_type'] ?? 'select',
                'filter_options' => isset($f['filter_options']) ? json_encode($f['filter_options']) : null,
                'default_value'  => $f['default_value'] ?? null,
                'db_column'      => $f['db_column'] ?? null,
                'sort_order'     => $f['sort_order'] ?? $i,
                'is_global'      => $f['is_global'] ?? 0,
            ]);
        }
    }
}

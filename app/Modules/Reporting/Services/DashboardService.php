<?php

namespace Modules\Reporting\Services;

use Modules\Reporting\Models\DashboardModel;
use Modules\Reporting\Models\DashboardWidgetModel;
use Modules\Reporting\Models\ReportDefinitionModel;

class DashboardService
{
    protected DashboardModel       $dashModel;
    protected DashboardWidgetModel $widgetModel;
    protected ReportDefinitionModel $defModel;
    protected ReportQueryBuilderService $querySvc;
    protected ReportMetadataService $metaSvc;

    public function __construct(
        ?DashboardModel $dashModel = null,
        ?DashboardWidgetModel $widgetModel = null,
        ?ReportDefinitionModel $defModel = null,
        ?ReportQueryBuilderService $querySvc = null,
        ?ReportMetadataService $metaSvc = null
    ) {
        $this->dashModel   = $dashModel ?? new DashboardModel();
        $this->widgetModel = $widgetModel ?? new DashboardWidgetModel();
        $this->defModel    = $defModel ?? new ReportDefinitionModel();
        $this->querySvc    = $querySvc ?? new ReportQueryBuilderService();
        $this->metaSvc     = $metaSvc ?? new ReportMetadataService();
    }

    public function getAccessibleDashboards(int $userId, string $groupName): array
    {
        return $this->dashModel->getAccessibleDashboards($userId, $groupName);
    }

    public function getDashboardBySlug(string $slug): ?array
    {
        return $this->dashModel->getBySlug($slug);
    }

    public function getDashboard(int $id): ?array
    {
        return $this->dashModel->find($id);
    }

    public function createDashboard(array $data): int
    {
        $data['slug'] = $this->dashModel->generateSlug($data['name']);
        return $this->dashModel->insert($data);
    }

    public function updateDashboard(int $id, array $data): bool
    {
        $data['slug'] = $this->dashModel->generateSlug($data['name'], $id);
        return $this->dashModel->update($id, $data) !== false;
    }

    public function deleteDashboard(int $id): bool
    {
        $this->widgetModel->where('dashboard_id', $id)->delete();
        return $this->dashModel->delete($id) !== false;
    }

    public function getWidgets(int $dashboardId): array
    {
        return $this->widgetModel->getWidgetsForDashboard($dashboardId);
    }

    public function addWidget(array $data): int
    {
        $maxOrder = $this->widgetModel
            ->where('dashboard_id', $data['dashboard_id'])
            ->selectMax('sort_order', 'max_order')
            ->first();
        $data['sort_order'] = ($maxOrder['max_order'] ?? 0) + 1;
        return $this->widgetModel->insert($data);
    }

    public function updateWidget(int $id, array $data): bool
    {
        return $this->widgetModel->update($id, $data) !== false;
    }

    public function deleteWidget(int $id): bool
    {
        return $this->widgetModel->delete($id) !== false;
    }

    public function reorderWidgets(int $dashboardId, array $widgetIds): void
    {
        $this->widgetModel->reorder($dashboardId, $widgetIds);
    }

    public function renderWidgetData(array $widget, ?callable $scopeApplier = null): array
    {
        $reportId = (int) ($widget['report_id'] ?? 0);
        $report = $this->defModel->find($reportId);

        if (!$report || !(int)($report['is_active'] ?? 0)) {
            return ['error' => true, 'message' => 'Report not found or inactive'];
        }

        $widgetConfig = is_string($widget['config'] ?? null)
            ? (json_decode($widget['config'], true) ?: [])
            : ($widget['config'] ?? []);

        $widgetType = $widget['widget_type'] ?? 'chart';

        if ($widgetType === 'kpi') {
            return $this->renderKpiWidget($report, $widgetConfig, $scopeApplier);
        }

        if ($widgetType === 'table') {
            return $this->renderTableWidget($report, $widgetConfig, $scopeApplier);
        }

        return $this->renderChartWidget($report, $widgetConfig, $scopeApplier);
    }

    protected function renderKpiWidget(array $report, array $widgetConfig, ?callable $scopeApplier): array
    {
        $kpiMetric = $widgetConfig['kpi_metric'] ?? '';
        if ($kpiMetric === '') {
            return ['error' => true, 'message' => 'No KPI metric configured'];
        }

        $result = $this->querySvc->executeForExport($report, $scopeApplier);
        $rows = $result['rows'];

        if (empty($rows)) {
            return ['type' => 'kpi', 'value' => 0, 'label' => $widgetConfig['kpi_label'] ?? $kpiMetric];
        }

        $value = 0;
        $aggregation = $widgetConfig['kpi_aggregation'] ?? 'sum';

        $values = array_column($rows, $kpiMetric);
        $values = array_map('floatval', array_filter($values, fn($v) => $v !== null && $v !== ''));

        if (!empty($values)) {
            $value = match ($aggregation) {
                'count' => count($values),
                'avg'   => array_sum($values) / count($values),
                'min'   => min($values),
                'max'   => max($values),
                default => array_sum($values),
            };
        }

        $format = $widgetConfig['kpi_format'] ?? 'number';

        return [
            'type'   => 'kpi',
            'value'  => round($value, 2),
            'label'  => $widgetConfig['kpi_label'] ?? $kpiMetric,
            'format' => $format,
        ];
    }

    protected function renderTableWidget(array $report, array $widgetConfig, ?callable $scopeApplier): array
    {
        $limit = min((int)($widgetConfig['row_limit'] ?? 10), 100);

        $result = $this->querySvc->execute($report, [
            'start' => 0, 'length' => $limit, 'draw' => 1,
        ], $scopeApplier);

        return [
            'type'    => 'table',
            'data'    => $result['data'],
            'total'   => $result['recordsTotal'],
            'columns' => $result['columns'] ?? [],
        ];
    }

    protected function renderChartWidget(array $report, array $widgetConfig, ?callable $scopeApplier): array
    {
        $result = $this->querySvc->executeForExport($report, $scopeApplier);
        $rows = $result['rows'];
        $columns = $result['columns'];

        $chartConfig = is_string($report['chart_config'] ?? null)
            ? (json_decode($report['chart_config'], true) ?: [])
            : ($report['chart_config'] ?? []);

        $chartConfig = array_merge($chartConfig, $widgetConfig['chart_overrides'] ?? []);

        $labelCol = $chartConfig['label_column'] ?? ($columns[0]['alias'] ?? '');
        $datasetCols = $chartConfig['dataset_columns'] ?? [];

        if (empty($datasetCols)) {
            foreach ($columns as $col) {
                if (in_array($col['format'], ['number', 'currency', 'percentage'], true)) {
                    $datasetCols[] = $col['alias'];
                }
            }
        }

        $labels = [];
        $datasets = [];
        foreach ($datasetCols as $dcAlias) {
            $datasets[$dcAlias] = ['label' => '', 'data' => []];
        }
        foreach ($columns as $col) {
            if (isset($datasets[$col['alias']])) {
                $datasets[$col['alias']]['label'] = $col['label'];
            }
        }
        foreach ($rows as $row) {
            $labels[] = $row[$labelCol] ?? '';
            foreach ($datasetCols as $dcAlias) {
                $datasets[$dcAlias]['data'][] = (float)($row[$dcAlias] ?? 0);
            }
        }

        $colors = $chartConfig['colors'] ?? [];
        if (!empty($colors)) {
            $i = 0;
            foreach ($datasets as &$ds) {
                $ds['backgroundColor'] = $colors[$i % count($colors)] ?? null;
                $i++;
            }
            unset($ds);
        }

        return [
            'type'       => 'chart',
            'chart_type' => $report['chart_type'] ?? 'bar',
            'labels'     => $labels,
            'datasets'   => array_values($datasets),
            'title'      => $chartConfig['title'] ?? ($report['name'] ?? ''),
            'legend'     => $chartConfig['legend'] ?? true,
            'axis_labels' => $chartConfig['axis_labels'] ?? [],
        ];
    }

    public function canAccessDashboard(array $dashboard, array $ctx): bool
    {
        if ((int)$dashboard['created_by'] === $ctx['user_id']) return true;

        if (!(int)$dashboard['is_shared']) return false;

        $groups = is_string($dashboard['allowed_groups'] ?? null)
            ? (json_decode($dashboard['allowed_groups'], true) ?: [])
            : ($dashboard['allowed_groups'] ?? []);

        if (empty($groups)) return true;

        return in_array($ctx['group_name'], $groups, true);
    }
}

<?php

namespace Modules\Reporting\Services;

use Modules\Reporting\Models\ReportDefinitionModel;
use Modules\Reporting\Models\ReportScheduleModel;

class ReportHealthService
{
    protected ReportMetadataInterface $metaSvc;
    protected ReportDefinitionModel $defModel;

    public function __construct(?ReportMetadataInterface $metaSvc = null, ?ReportDefinitionModel $defModel = null)
    {
        $this->metaSvc  = $metaSvc ?? new ReportMetadataService();
        $this->defModel = $defModel ?? new ReportDefinitionModel();
    }

    public function diagnoseReport(array $report): array
    {
        $issues = [];
        $sourceId = (int) ($report['source_id'] ?? 0);

        $source = $this->metaSvc->getSource($sourceId);
        if (!$source) {
            $issues[] = ['severity' => 'error', 'field' => 'source_id', 'message' => "Data source #{$sourceId} does not exist or is inactive"];
            return $issues;
        }

        $config = ReportConfigNormalizer::decodeAndNormalize(
            is_string($report['config'] ?? null) ? $report['config'] : ($report['config'] ?? [])
        );

        $issues = array_merge($issues,
            $this->checkColumns($sourceId, $config),
            $this->checkColumnSets($sourceId, $config),
            $this->checkMetrics($sourceId, $config),
            $this->checkJoins($sourceId, $config),
            $this->checkFilters($sourceId, $config),
            $this->checkUserFilters($sourceId, $config),
            $this->checkScopeField($sourceId, $report),
            $this->checkChartConfig($sourceId, $report, $config),
        );

        return $issues;
    }

    public function diagnoseAll(): array
    {
        $reports = $this->defModel->where('is_active', 1)->findAll();
        $results = [];

        foreach ($reports as $report) {
            $issues = $this->diagnoseReport($report);
            if (!empty($issues)) {
                $results[] = [
                    'report_id'   => $report['id'],
                    'report_name' => $report['name'],
                    'issues'      => $issues,
                ];
            }
        }

        return $results;
    }

    public function diagnoseSchedules(): array
    {
        $scheduleModel = new ReportScheduleModel();
        $schedules = $scheduleModel->where('is_enabled', 1)->findAll();
        $results = [];

        foreach ($schedules as $schedule) {
            $issues = [];
            $report = $this->defModel->find($schedule['report_id']);

            if (!$report) {
                $issues[] = ['severity' => 'error', 'field' => 'report_id', 'message' => "Report #{$schedule['report_id']} not found"];
            } elseif (!(int)($report['is_active'] ?? 0)) {
                $issues[] = ['severity' => 'error', 'field' => 'report_id', 'message' => "Report '{$report['name']}' is inactive"];
            } elseif (!(int)($report['exportable'] ?? 1)) {
                $issues[] = ['severity' => 'warning', 'field' => 'exportable', 'message' => "Report '{$report['name']}' has exports disabled"];
            }

            $recipients = is_string($schedule['recipients'] ?? null)
                ? (json_decode($schedule['recipients'], true) ?: [])
                : ($schedule['recipients'] ?? []);

            if (empty($recipients)) {
                $issues[] = ['severity' => 'error', 'field' => 'recipients', 'message' => 'No recipients configured'];
            }

            if (!empty($issues)) {
                $results[] = [
                    'schedule_id' => $schedule['id'],
                    'report_id'   => $schedule['report_id'],
                    'frequency'   => $schedule['frequency'],
                    'issues'      => $issues,
                ];
            }
        }

        return $results;
    }

    protected function checkColumnSets(int $sourceId, array $config): array
    {
        $issues = [];
        $columns = $config['columns'] ?? [];
        $validCols = $this->metaSvc->validateColumns($sourceId, $columns);
        $validAliases = array_column($validCols, 'column_alias');

        foreach (['list_columns', 'export_columns', 'default_export_columns'] as $field) {
            $set = $config[$field] ?? [];
            if (empty($set)) continue;

            foreach ($set as $alias) {
                if (!in_array($alias, $validAliases, true)) {
                    $issues[] = ['severity' => 'warning', 'field' => $field, 'message' => "Column '{$alias}' in {$field} not found in valid columns"];
                }
            }
        }

        $exportCols = $config['export_columns'] ?? [];
        foreach ($config['default_export_columns'] ?? [] as $alias) {
            if (!in_array($alias, $exportCols, true)) {
                $issues[] = ['severity' => 'warning', 'field' => 'default_export_columns', 'message' => "Default export column '{$alias}' not in export_columns"];
            }
        }

        return $issues;
    }

    protected function checkColumns(int $sourceId, array $config): array
    {
        $issues = [];
        $aliases = $config['columns'] ?? [];

        if (empty($aliases)) {
            $issues[] = ['severity' => 'warning', 'field' => 'columns', 'message' => 'No columns defined'];
            return $issues;
        }

        $valid = $this->metaSvc->validateColumns($sourceId, $aliases);
        $validAliases = array_column($valid, 'column_alias');
        $missing = array_diff($aliases, $validAliases);

        foreach ($missing as $alias) {
            $issues[] = ['severity' => 'error', 'field' => 'columns', 'message' => "Column alias '{$alias}' not found or deactivated"];
        }

        return $issues;
    }

    protected function checkMetrics(int $sourceId, array $config): array
    {
        $issues = [];
        $aliases = $config['metrics'] ?? [];

        if (empty($aliases)) return $issues;

        $valid = $this->metaSvc->validateMetrics($sourceId, $aliases);
        $validAliases = array_column($valid, 'alias');
        $missing = array_diff($aliases, $validAliases);

        foreach ($missing as $alias) {
            $issues[] = ['severity' => 'error', 'field' => 'metrics', 'message' => "Metric alias '{$alias}' not found or deactivated"];
        }

        return $issues;
    }

    protected function checkJoins(int $sourceId, array $config): array
    {
        $issues = [];
        $joinIds = $config['joins'] ?? [];

        if (empty($joinIds)) return $issues;

        $sourceJoins = $this->metaSvc->getJoinsForSource($sourceId);
        $validIds = array_map('intval', array_column($sourceJoins, 'id'));

        foreach ($joinIds as $jid) {
            if (!in_array((int) $jid, $validIds, true)) {
                $issues[] = ['severity' => 'error', 'field' => 'joins', 'message' => "Join #{$jid} not found or deactivated for this source"];
            }
        }

        return $issues;
    }

    protected function checkFilters(int $sourceId, array $config): array
    {
        $issues = [];
        $filters = $config['filters'] ?? [];
        if (empty($filters)) return $issues;

        $this->checkFilterGroup($filters, $sourceId, $issues);
        return $issues;
    }

    protected function checkFilterGroup(array $group, int $sourceId, array &$issues): void
    {
        foreach ($group['rules'] ?? [] as $rule) {
            if (isset($rule['logic']) && isset($rule['rules'])) {
                $this->checkFilterGroup($rule, $sourceId, $issues);
                continue;
            }
            $alias = $rule['column_alias'] ?? '';
            if ($alias === '') continue;

            $cols = $this->metaSvc->validateColumns($sourceId, [$alias]);
            if (empty($cols)) {
                $issues[] = ['severity' => 'error', 'field' => 'filters', 'message' => "Filter references missing column '{$alias}'"];
            }
        }
    }

    protected function checkUserFilters(int $sourceId, array $config): array
    {
        $issues = [];
        $userFilters = $config['user_filters'] ?? [];

        if (empty($userFilters)) return $issues;

        $filterableAliases = array_column(
            $this->metaSvc->getFilterableColumnsForSource($sourceId),
            'column_alias'
        );

        foreach ($userFilters as $uf) {
            $alias = $uf['column_alias'] ?? '';
            if (!in_array($alias, $filterableAliases, true)) {
                $issues[] = ['severity' => 'warning', 'field' => 'user_filters', 'message' => "User filter '{$alias}' references non-filterable or missing column"];
            }

            $optSrc = $uf['options_source'] ?? '';
            if ($optSrc !== '') {
                $validator = new ReportDefinitionValidator($this->metaSvc);
                if ($validator->validateOptionsSource($optSrc, $sourceId) === '') {
                    $issues[] = ['severity' => 'warning', 'field' => 'user_filters', 'message' => "User filter '{$alias}' has invalid options_source '{$optSrc}'"];
                }
            }
        }

        return $issues;
    }

    protected function checkScopeField(int $sourceId, array $report): array
    {
        $issues = [];
        $scopeField = $report['scope_field'] ?? '';
        if ($scopeField === '') return $issues;

        $allColAliases = array_column(
            $this->metaSvc->getColumnsForSource($sourceId),
            'column_alias'
        );

        if (!in_array($scopeField, $allColAliases, true)) {
            $issues[] = ['severity' => 'error', 'field' => 'scope_field', 'message' => "Scope field '{$scopeField}' references missing or deactivated column"];
        }

        return $issues;
    }

    protected function checkChartConfig(int $sourceId, array $report, array $config): array
    {
        $issues = [];
        $chartConfig = is_string($report['chart_config'] ?? null)
            ? (json_decode($report['chart_config'], true) ?: [])
            : ($report['chart_config'] ?? []);

        if (empty($chartConfig) || empty($report['chart_type'])) return $issues;

        $validCols    = $this->metaSvc->validateColumns($sourceId, $config['columns'] ?? []);
        $validMetrics = $this->metaSvc->validateMetrics($sourceId, $config['metrics'] ?? []);
        $allAliases   = array_merge(
            array_column($validCols, 'column_alias'),
            array_column($validMetrics, 'alias')
        );

        $labelCol = $chartConfig['label_column'] ?? '';
        if ($labelCol !== '' && !in_array($labelCol, $allAliases, true)) {
            $issues[] = ['severity' => 'warning', 'field' => 'chart_config', 'message' => "Chart label column '{$labelCol}' not in report columns"];
        }

        foreach ($chartConfig['dataset_columns'] ?? [] as $dc) {
            if (!in_array($dc, $allAliases, true)) {
                $issues[] = ['severity' => 'warning', 'field' => 'chart_config', 'message' => "Chart dataset column '{$dc}' not in report columns"];
            }
        }

        return $issues;
    }
}

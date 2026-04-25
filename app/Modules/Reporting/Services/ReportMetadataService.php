<?php

namespace Modules\Reporting\Services;

use Modules\Reporting\Models\DataSourceModel;
use Modules\Reporting\Models\DataSourceJoinModel;
use Modules\Reporting\Models\ColumnModel;
use Modules\Reporting\Models\MetricModel;

class ReportMetadataService implements ReportMetadataInterface
{
    protected DataSourceModel     $sourceModel;
    protected DataSourceJoinModel $joinModel;
    protected ColumnModel         $columnModel;
    protected MetricModel         $metricModel;

    public function __construct()
    {
        $this->sourceModel = new DataSourceModel();
        $this->joinModel   = new DataSourceJoinModel();
        $this->columnModel = new ColumnModel();
        $this->metricModel = new MetricModel();
    }

    public function getDataSources(): array
    {
        return $this->sourceModel->getActiveSources();
    }

    public function getDataSourcesGrouped(): array
    {
        $sources = $this->getDataSources();
        $grouped = [];
        foreach ($sources as $s) {
            $grouped[$s['category']][] = $s;
        }
        return $grouped;
    }

    public function getSource(int $id): ?array
    {
        return $this->sourceModel->find($id);
    }

    public function getJoinsForSource(int $sourceId): array
    {
        return $this->joinModel->getJoinsForSource($sourceId);
    }

    public function getColumnsForSource(int $sourceId): array
    {
        return $this->columnModel->getColumnsForSource($sourceId);
    }

    public function getMetricsForSource(int $sourceId): array
    {
        return $this->metricModel->getMetricsForSource($sourceId);
    }

    public function validateColumns(int $sourceId, array $aliases): array
    {
        return $this->columnModel->getByAliases($sourceId, $aliases);
    }

    public function validateMetrics(int $sourceId, array $aliases): array
    {
        return $this->metricModel->getByAliases($sourceId, $aliases);
    }

    public function getJoinsByIds(array $ids): array
    {
        return $this->joinModel->getJoinsByIds($ids);
    }

    public function getFullMetadata(int $sourceId): array
    {
        return [
            'source'  => $this->getSource($sourceId),
            'joins'   => $this->getJoinsForSource($sourceId),
            'columns' => $this->getColumnsForSource($sourceId),
            'metrics' => $this->getMetricsForSource($sourceId),
        ];
    }

    // Allowed operators per data type for validation
    public function getAllowedOperators(string $dataType): array
    {
        $common = ['=', '!=', 'IS NULL', 'IS NOT NULL'];

        return match ($dataType) {
            'integer', 'decimal'      => array_merge($common, ['>', '<', '>=', '<=', 'IN', 'NOT IN']),
            'date', 'datetime'        => array_merge($common, ['>', '<', '>=', '<=']),
            'string'                  => array_merge($common, ['LIKE', 'NOT LIKE', 'IN', 'NOT IN']),
            'boolean'                 => ['=', '!='],
            default                   => $common,
        };
    }

    public function validateOperator(string $dataType, string $operator): bool
    {
        return in_array(strtoupper($operator), $this->getAllowedOperators($dataType), true);
    }

    public function resolveColumnName(int $sourceId, string $alias): ?string
    {
        $cols = $this->validateColumns($sourceId, [$alias]);
        return !empty($cols) ? $cols[0]['column_name'] : null;
    }

    public function getFilterableColumnsForSource(int $sourceId): array
    {
        return $this->columnModel->where('source_id', $sourceId)
            ->where('is_active', 1)
            ->where('is_filterable', 1)
            ->orderBy('sort_order')
            ->findAll();
    }

    public function getAllowedTablesForSource(int $sourceId): array
    {
        $source = $this->getSource($sourceId);
        if (!$source) return [];

        $tables = [$source['table_name'] => true];
        $joins = $this->getJoinsForSource($sourceId);
        foreach ($joins as $j) {
            $tables[$j['target_table']] = true;
        }
        return $tables;
    }
}

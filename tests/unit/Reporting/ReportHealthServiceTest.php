<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportHealthService;
use Modules\Reporting\Services\ReportMetadataService;

class ReportHealthServiceTest extends CIUnitTestCase
{
    protected TestableHealthService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TestableHealthService();
    }

    public function testHealthyReportReturnsNoIssues(): void
    {
        $report = $this->makeReport([
            'columns' => ['status', 'full_name'],
            'metrics' => ['total_leads'],
            'joins'   => [1],
            'filters' => [],
            'user_filters' => [],
        ], 'status');

        $issues = $this->svc->diagnoseReport($report);
        $this->assertEmpty($issues);
    }

    public function testMissingColumnDetected(): void
    {
        $report = $this->makeReport([
            'columns' => ['status', 'nonexistent_col'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $this->assertNotEmpty($issues);
        $colIssues = array_filter($issues, fn($i) => $i['field'] === 'columns');
        $this->assertCount(1, $colIssues);
        $this->assertStringContainsString('nonexistent_col', array_values($colIssues)[0]['message']);
    }

    public function testMissingMetricDetected(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => ['total_leads', 'bogus_metric'],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $metricIssues = array_filter($issues, fn($i) => $i['field'] === 'metrics');
        $this->assertCount(1, $metricIssues);
        $this->assertStringContainsString('bogus_metric', array_values($metricIssues)[0]['message']);
    }

    public function testInvalidJoinDetected(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [1, 999],
            'filters' => [],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $joinIssues = array_filter($issues, fn($i) => $i['field'] === 'joins');
        $this->assertCount(1, $joinIssues);
    }

    public function testBrokenFilterColumnDetected(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [
                'logic' => 'AND',
                'rules' => [
                    ['column_alias' => 'gone_col', 'operator' => '=', 'value' => 'x'],
                ],
            ],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $filterIssues = array_filter($issues, fn($i) => $i['field'] === 'filters');
        $this->assertCount(1, $filterIssues);
    }

    public function testBrokenScopeFieldDetected(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [],
        ], 'deleted_scope_col');

        $issues = $this->svc->diagnoseReport($report);
        $scopeIssues = array_filter($issues, fn($i) => $i['field'] === 'scope_field');
        $this->assertCount(1, $scopeIssues);
    }

    public function testBrokenChartConfigDetected(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => ['total_leads'],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [],
        ]);
        $report['chart_type']   = 'bar';
        $report['chart_config'] = json_encode([
            'label_column'    => 'removed_col',
            'dataset_columns' => ['total_leads', 'also_removed'],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $chartIssues = array_filter($issues, fn($i) => $i['field'] === 'chart_config');
        $this->assertCount(2, $chartIssues);
    }

    public function testInvalidSourceReturnsError(): void
    {
        $report = [
            'source_id'    => 999,
            'config'       => json_encode(['columns' => ['a']]),
            'scope_field'  => '',
            'chart_type'   => null,
            'chart_config' => '{}',
        ];

        $issues = $this->svc->diagnoseReport($report);
        $this->assertCount(1, $issues);
        $this->assertEquals('error', $issues[0]['severity']);
        $this->assertEquals('source_id', $issues[0]['field']);
    }

    public function testNoColumnsWarning(): void
    {
        $report = $this->makeReport([
            'columns' => [],
            'metrics' => ['total_leads'],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $colWarnings = array_filter($issues, fn($i) => $i['field'] === 'columns' && $i['severity'] === 'warning');
        $this->assertCount(1, $colWarnings);
    }

    public function testNestedFilterBrokenColumn(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [
                'logic' => 'AND',
                'rules' => [
                    ['column_alias' => 'status', 'operator' => '=', 'value' => 'active'],
                    [
                        'logic' => 'OR',
                        'rules' => [
                            ['column_alias' => 'missing_nested', 'operator' => '=', 'value' => 'x'],
                        ],
                    ],
                ],
            ],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $filterIssues = array_filter($issues, fn($i) => $i['field'] === 'filters');
        $this->assertCount(1, $filterIssues);
        $this->assertStringContainsString('missing_nested', array_values($filterIssues)[0]['message']);
    }

    public function testUserFilterNonFilterableWarning(): void
    {
        $report = $this->makeReport([
            'columns' => ['status', 'vendor_id'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [
                ['column_alias' => 'vendor_id', 'type' => 'select', 'key' => 'vendor', 'options_source' => ''],
            ],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $ufIssues = array_filter($issues, fn($i) => $i['field'] === 'user_filters');
        $this->assertCount(1, $ufIssues);
    }

    public function testUserFilterInvalidOptionsSourceWarning(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [
                ['column_alias' => 'status', 'type' => 'select', 'key' => 'status', 'options_source' => 'bad;sql'],
            ],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $ufIssues = array_filter($issues, fn($i) => $i['field'] === 'user_filters');
        $this->assertCount(1, $ufIssues);
        $this->assertStringContainsString('invalid options_source', array_values($ufIssues)[0]['message']);
    }

    public function testUserFilterOptionsSourceRejectsUnrelatedTable(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [
                ['column_alias' => 'status', 'type' => 'select', 'key' => 'status', 'options_source' => 'users.name'],
            ],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $ufIssues = array_filter($issues, fn($i) => $i['field'] === 'user_filters');
        $this->assertCount(1, $ufIssues);
        $this->assertStringContainsString('invalid options_source', array_values($ufIssues)[0]['message']);
    }

    public function testUserFilterOptionsSourceAcceptsSourceTable(): void
    {
        $report = $this->makeReport([
            'columns' => ['status'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [
                ['column_alias' => 'status', 'type' => 'select', 'key' => 'status', 'options_source' => 'leads.status'],
            ],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $ufIssues = array_filter($issues, fn($i) => $i['field'] === 'user_filters');
        $this->assertEmpty($ufIssues);
    }

    public function testHealthServiceAcceptsInterfaceDirectly(): void
    {
        $meta = new TestableMetadataForHealth();
        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $svc = new ReportHealthService($meta, $defModel);

        $report = $this->makeReport([
            'columns' => ['status', 'nonexistent_col'],
            'metrics' => [],
            'joins'   => [],
            'filters' => [],
            'user_filters' => [],
        ]);

        $issues = $svc->diagnoseReport($report);
        $this->assertNotEmpty($issues);
        $colIssues = array_filter($issues, fn($i) => $i['field'] === 'columns');
        $this->assertCount(1, $colIssues);
    }

    public function testColumnSetIssuesDetected(): void
    {
        $report = $this->makeReport([
            'columns'        => ['status', 'full_name'],
            'list_columns'   => ['status', 'full_name'],
            'export_columns' => ['status', 'bogus_export'],
            'default_export_columns' => ['status'],
            'metrics'        => [],
            'joins'          => [],
            'filters'        => [],
            'user_filters'   => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $colSetIssues = array_filter($issues, fn($i) => $i['field'] === 'export_columns');
        $this->assertNotEmpty($colSetIssues);
        $this->assertStringContainsString('bogus_export', array_values($colSetIssues)[0]['message']);
    }

    public function testDefaultExportNotInExportDetected(): void
    {
        $report = $this->makeReport([
            'columns'                => ['status', 'full_name'],
            'list_columns'           => ['status'],
            'export_columns'         => ['status'],
            'default_export_columns' => ['full_name'],
            'metrics'                => [],
            'joins'                  => [],
            'filters'                => [],
            'user_filters'           => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $defIssues = array_filter($issues, fn($i) => $i['field'] === 'default_export_columns');
        $this->assertNotEmpty($defIssues);
    }

    public function testLegacyConfigNoColumnSetIssues(): void
    {
        $report = $this->makeReport([
            'columns'      => ['status', 'full_name'],
            'metrics'      => [],
            'joins'        => [],
            'filters'      => [],
            'user_filters' => [],
        ]);

        $issues = $this->svc->diagnoseReport($report);
        $colSetIssues = array_filter($issues, fn($i) => in_array($i['field'], ['list_columns', 'export_columns', 'default_export_columns']));
        $this->assertEmpty($colSetIssues);
    }

    private function makeReport(array $config, string $scopeField = ''): array
    {
        return [
            'source_id'    => 1,
            'config'       => json_encode($config),
            'scope_field'  => $scopeField,
            'chart_type'   => null,
            'chart_config' => '{}',
        ];
    }
}

/**
 * Test subclass that injects in-memory metadata via the interface.
 */
class TestableHealthService extends ReportHealthService
{
    public function __construct()
    {
        $this->metaSvc = new TestableMetadataForHealth();
    }
}

/**
 * In-memory metadata stub implementing the interface — no DB.
 */
class TestableMetadataForHealth implements \Modules\Reporting\Services\ReportMetadataInterface
{
    private array $columns = [
        ['column_alias' => 'full_name',  'column_name' => 'l.full_name',  'label' => 'Name',    'data_type' => 'string',  'format' => 'text',   'is_filterable' => 1, 'is_active' => 1, 'source_id' => 1],
        ['column_alias' => 'status',     'column_name' => 'l.status',     'label' => 'Status',  'data_type' => 'string',  'format' => 'text',   'is_filterable' => 1, 'is_active' => 1, 'source_id' => 1],
        ['column_alias' => 'vendor_id',  'column_name' => 'l.vendor_id',  'label' => 'Vendor',  'data_type' => 'integer', 'format' => 'number', 'is_filterable' => 0, 'is_active' => 1, 'source_id' => 1],
    ];

    private array $metrics = [
        ['alias' => 'total_leads', 'label' => 'Total', 'metric_type' => 'aggregate', 'format' => 'number'],
    ];

    private array $joins = [
        ['id' => 1, 'source_id' => 1, 'target_table' => 'lead_sources', 'target_alias' => 's', 'is_active' => 1],
    ];

    public function getSource(int $id): ?array
    {
        return $id === 1 ? ['id' => 1, 'table_name' => 'leads', 'alias' => 'l', 'label' => 'Leads'] : null;
    }

    public function getColumnsForSource(int $sourceId): array
    {
        return $sourceId === 1 ? $this->columns : [];
    }

    public function validateColumns(int $sourceId, array $aliases): array
    {
        if ($sourceId !== 1 || empty($aliases)) return [];
        return array_values(array_filter($this->columns, fn($c) =>
            in_array($c['column_alias'], $aliases, true) && $c['is_active'] == 1
        ));
    }

    public function validateMetrics(int $sourceId, array $aliases): array
    {
        if ($sourceId !== 1 || empty($aliases)) return [];
        return array_values(array_filter($this->metrics, fn($m) =>
            in_array($m['alias'], $aliases, true)
        ));
    }

    public function getJoinsForSource(int $sourceId): array
    {
        return $sourceId === 1 ? $this->joins : [];
    }

    public function getFilterableColumnsForSource(int $sourceId): array
    {
        if ($sourceId !== 1) return [];
        return array_values(array_filter($this->columns, fn($c) =>
            $c['is_filterable'] == 1 && $c['is_active'] == 1
        ));
    }

    public function getAllowedOperators(string $dataType): array
    {
        $common = ['=', '!=', 'IS NULL', 'IS NOT NULL'];
        return match ($dataType) {
            'integer', 'decimal' => array_merge($common, ['>', '<', '>=', '<=', 'IN', 'NOT IN']),
            'date', 'datetime'   => array_merge($common, ['>', '<', '>=', '<=']),
            'string'             => array_merge($common, ['LIKE', 'NOT LIKE', 'IN', 'NOT IN']),
            'boolean'            => ['=', '!='],
            default              => $common,
        };
    }

    public function validateOperator(string $dataType, string $operator): bool
    {
        return in_array(strtoupper($operator), $this->getAllowedOperators($dataType), true);
    }

    public function getAllowedTablesForSource(int $sourceId): array
    {
        if ($sourceId !== 1) return [];
        $tables = ['leads' => true];
        foreach ($this->joins as $j) {
            $tables[$j['target_table']] = true;
        }
        return $tables;
    }
}

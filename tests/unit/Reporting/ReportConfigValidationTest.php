<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportDefinitionValidator;
use Modules\Reporting\Services\ReportMetadataInterface;

class ReportConfigValidationTest extends CIUnitTestCase
{
    protected ReportDefinitionValidator $validator;
    protected array $stubColumns;
    protected array $stubMetrics;
    protected array $stubJoins;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubColumns = [
            ['column_alias' => 'full_name',  'column_name' => 'l.full_name',  'label' => 'Name',       'data_type' => 'string',  'format' => 'text',   'table_ref' => 'leads',        'is_filterable' => 1, 'is_active' => 1, 'sort_order' => 1, 'source_id' => 1],
            ['column_alias' => 'status',     'column_name' => 'l.status',     'label' => 'Status',     'data_type' => 'string',  'format' => 'text',   'table_ref' => 'leads',        'is_filterable' => 1, 'is_active' => 1, 'sort_order' => 2, 'source_id' => 1],
            ['column_alias' => 'vendor_id',  'column_name' => 'l.vendor_id',  'label' => 'Vendor',     'data_type' => 'integer', 'format' => 'number', 'table_ref' => 'leads',        'is_filterable' => 0, 'is_active' => 1, 'sort_order' => 3, 'source_id' => 1],
            ['column_alias' => 'created_at', 'column_name' => 'l.created_at', 'label' => 'Created',    'data_type' => 'date',    'format' => 'date',   'table_ref' => 'leads',        'is_filterable' => 1, 'is_active' => 1, 'sort_order' => 4, 'source_id' => 1],
            ['column_alias' => 'src_name',   'column_name' => 's.name',       'label' => 'Source Name','data_type' => 'string',  'format' => 'text',   'table_ref' => 'lead_sources', 'is_filterable' => 1, 'is_active' => 1, 'sort_order' => 5, 'source_id' => 1],
        ];

        $this->stubMetrics = [
            ['alias' => 'total_leads', 'label' => 'Total Leads', 'metric_type' => 'aggregate', 'format' => 'number'],
            ['alias' => 'conv_rate',   'label' => 'Conv Rate',   'metric_type' => 'formula',   'format' => 'percentage'],
        ];

        $this->stubJoins = [
            ['id' => 1, 'source_id' => 1, 'target_table' => 'lead_sources', 'target_alias' => 's', 'join_type' => 'LEFT', 'on_source_column' => 'l.source_id', 'on_target_column' => 's.id', 'is_active' => 1, 'sort_order' => 1],
        ];

        $meta = new InMemoryMetadata(
            $this->stubColumns,
            $this->stubMetrics,
            $this->stubJoins
        );

        $this->validator = new ReportDefinitionValidator($meta);
    }

    // ── scope_field ──────────────────────────────────────

    public function testScopeFieldValidAlias(): void
    {
        $result = $this->validator->validate($this->basePayload(['scope_field' => 'vendor_id']), 1);
        $this->assertFalse($result['error']);
        $this->assertEquals('vendor_id', $result['scope_field']);
    }

    public function testScopeFieldRawSqlRejected(): void
    {
        $result = $this->validator->validate($this->basePayload(['scope_field' => 'l.vendor_id']), 1);
        $this->assertFalse($result['error']);
        $this->assertNull($result['scope_field']);
    }

    public function testScopeFieldEmptyStoredAsNull(): void
    {
        $result = $this->validator->validate($this->basePayload(['scope_field' => '']), 1);
        $this->assertFalse($result['error']);
        $this->assertNull($result['scope_field']);
    }

    public function testScopeFieldNonexistentAliasRejected(): void
    {
        $result = $this->validator->validate($this->basePayload(['scope_field' => 'nonexistent_col']), 1);
        $this->assertFalse($result['error']);
        $this->assertNull($result['scope_field']);
    }

    // ── user_filters ─────────────────────────────────────

    public function testUserFilterAcceptsFilterableColumn(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'status', 'column_alias' => 'status',
                'type' => 'select', 'label' => 'Status', 'options_source' => '',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(1, $result['config']['user_filters']);
        $this->assertEquals('status', $result['config']['user_filters'][0]['column_alias']);
    }

    public function testUserFilterRejectsMetricAlias(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'total_leads', 'column_alias' => 'total_leads',
                'type' => 'select', 'label' => 'Total', 'options_source' => '',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(0, $result['config']['user_filters']);
    }

    public function testUserFilterRejectsNonFilterableColumn(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'vendor_id', 'column_alias' => 'vendor_id',
                'type' => 'select', 'label' => 'Vendor', 'options_source' => '',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(0, $result['config']['user_filters']);
    }

    public function testUserFilterRejectsInvalidType(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'status', 'column_alias' => 'status',
                'type' => 'invalid_type', 'label' => 'Status', 'options_source' => '',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(0, $result['config']['user_filters']);
    }

    public function testUserFilterMixedValidity(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [
                ['key' => 'status',      'column_alias' => 'status',      'type' => 'select',     'label' => 'Status', 'options_source' => ''],
                ['key' => 'total_leads', 'column_alias' => 'total_leads', 'type' => 'select',     'label' => 'Total',  'options_source' => ''],
                ['key' => 'created_at',  'column_alias' => 'created_at',  'type' => 'date_range', 'label' => 'Date',   'options_source' => ''],
                ['key' => 'vendor_id',   'column_alias' => 'vendor_id',   'type' => 'text',       'label' => 'Vendor', 'options_source' => ''],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(2, $result['config']['user_filters']);
        $aliases = array_column($result['config']['user_filters'], 'column_alias');
        $this->assertContains('status', $aliases);
        $this->assertContains('created_at', $aliases);
    }

    // ── options_source validation ────────────────────────

    public function testOptionsSourceValidFormat(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'status', 'column_alias' => 'status',
                'type' => 'select', 'label' => 'Status', 'options_source' => 'leads.status',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals('leads.status', $result['config']['user_filters'][0]['options_source']);
    }

    public function testOptionsSourceWithLabelFormat(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'status', 'column_alias' => 'status',
                'type' => 'select', 'label' => 'Status', 'options_source' => 'lead_sources.id:name',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals('lead_sources.id:name', $result['config']['user_filters'][0]['options_source']);
    }

    public function testOptionsSourceRejectsSqlInjection(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'status', 'column_alias' => 'status',
                'type' => 'select', 'label' => 'Status', 'options_source' => 'leads; DROP TABLE users--',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertTrue($result['error']);
        $this->assertStringContainsString('invalid options_source', $result['message']);
    }

    public function testOptionsSourceRejectsInvalidTableName(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [[
                'key' => 'status', 'column_alias' => 'status',
                'type' => 'select', 'label' => 'Status', 'options_source' => '123bad.col',
            ]],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertTrue($result['error']);
        $this->assertStringContainsString('invalid options_source', $result['message']);
    }

    // ── filter validation ────────────────────────────────

    public function testFilterGroupValidatesColumns(): void
    {
        $payload = $this->basePayload([
            'filters' => [
                'logic' => 'AND',
                'rules' => [
                    ['column_alias' => 'status',    'operator' => '=', 'value' => 'active'],
                    ['column_alias' => 'bogus_col', 'operator' => '=', 'value' => 'x'],
                ],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(1, $result['config']['filters']['rules']);
        $this->assertEquals('status', $result['config']['filters']['rules'][0]['column_alias']);
    }

    public function testFilterGroupValidatesOperators(): void
    {
        $payload = $this->basePayload([
            'filters' => [
                'logic' => 'AND',
                'rules' => [
                    ['column_alias' => 'status', 'operator' => 'DROP TABLE', 'value' => 'x'],
                ],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEmpty($result['config']['filters']);
    }

    public function testFilterGroupNestedValidation(): void
    {
        $payload = $this->basePayload([
            'filters' => [
                'logic' => 'AND',
                'rules' => [
                    ['column_alias' => 'status', 'operator' => '=', 'value' => 'active'],
                    [
                        'logic' => 'OR',
                        'rules' => [
                            ['column_alias' => 'full_name', 'operator' => 'LIKE', 'value' => 'John'],
                            ['column_alias' => 'bogus',     'operator' => '=',    'value' => 'x'],
                        ],
                    ],
                ],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $rules = $result['config']['filters']['rules'];
        $this->assertCount(2, $rules);
        $this->assertEquals('OR', $rules[1]['logic']);
        $this->assertCount(1, $rules[1]['rules']);
    }

    public function testFilterOperatorValidatedPerDataType(): void
    {
        $payload = $this->basePayload([
            'filters' => [
                'logic' => 'AND',
                'rules' => [
                    ['column_alias' => 'created_at', 'operator' => 'LIKE', 'value' => '2024'],
                ],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEmpty($result['config']['filters']);
    }

    // ── join validation ──────────────────────────────────

    public function testJoinIdsValidatedAgainstSource(): void
    {
        $result = $this->validator->validate($this->basePayload(['joins' => [1, 999]]), 1);
        $this->assertEquals([1], $result['config']['joins']);
    }

    // ── order_by validation ──────────────────────────────

    public function testOrderByRejectsInvalidFields(): void
    {
        $payload = $this->basePayload([
            'columns'  => ['status'],
            'order_by' => [
                ['field' => 'status',  'dir' => 'ASC'],
                ['field' => 'bogus',   'dir' => 'ASC'],
                ['field' => 'status',  'dir' => 'INVALID'],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertCount(1, $result['config']['order_by']);
        $this->assertEquals('status', $result['config']['order_by'][0]['field']);
    }

    // ── chart_config validation ──────────────────────────

    public function testChartConfigValidatesAliases(): void
    {
        $payload = $this->basePayload([
            'columns'      => ['status'],
            'metrics'      => ['total_leads'],
            'chart_config' => [
                'label_column'    => 'status',
                'dataset_columns' => ['total_leads', 'bogus_metric'],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals('status', $result['chart_config']['label_column']);
        $this->assertEquals(['total_leads'], $result['chart_config']['dataset_columns']);
    }

    // ── list_columns / export_columns ───────────────────

    public function testListColumnsValidatedAgainstSource(): void
    {
        $payload = $this->basePayload([
            'columns'      => ['full_name', 'status'],
            'list_columns' => ['full_name', 'bogus'],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertFalse($result['error']);
        $this->assertEquals(['full_name'], $result['config']['list_columns']);
    }

    public function testExportColumnsValidatedAgainstSource(): void
    {
        $payload = $this->basePayload([
            'columns'        => ['full_name', 'status'],
            'export_columns' => ['status', 'nonexistent'],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals(['status'], $result['config']['export_columns']);
    }

    public function testDefaultExportMustBeSubsetOfExport(): void
    {
        $payload = $this->basePayload([
            'columns'                => ['full_name', 'status'],
            'export_columns'         => ['status'],
            'default_export_columns' => ['full_name', 'status'],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals(['status'], $result['config']['default_export_columns']);
    }

    public function testEmptyListColumnsFallsBackToColumns(): void
    {
        $payload = $this->basePayload([
            'columns'      => ['full_name', 'status'],
            'list_columns' => [],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals(['full_name', 'status'], $result['config']['list_columns']);
    }

    public function testEmptyExportColumnsFallsBackToColumns(): void
    {
        $payload = $this->basePayload([
            'columns'        => ['full_name', 'status'],
            'export_columns' => [],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertEquals(['full_name', 'status'], $result['config']['export_columns']);
    }

    public function testLegacyPayloadProducesConsistentColumnSets(): void
    {
        $payload = $this->basePayload([
            'columns' => ['full_name', 'status'],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertFalse($result['error']);
        $this->assertEquals(['full_name', 'status'], $result['config']['columns']);
        $this->assertEquals(['full_name', 'status'], $result['config']['list_columns']);
        $this->assertEquals(['full_name', 'status'], $result['config']['export_columns']);
        $this->assertEquals(['full_name', 'status'], $result['config']['default_export_columns']);
    }

    // ── invalid source ───────────────────────────────────

    public function testInvalidSourceReturnsError(): void
    {
        $result = $this->validator->validate($this->basePayload(), 999);
        $this->assertTrue($result['error']);
        $this->assertEquals('Invalid data source', $result['message']);
    }

    // ── isSafeIdentifier ─────────────────────────────────

    public function testSafeIdentifierAcceptsValid(): void
    {
        $this->assertTrue(ReportDefinitionValidator::isSafeIdentifier('leads'));
        $this->assertTrue(ReportDefinitionValidator::isSafeIdentifier('lead_sources'));
        $this->assertTrue(ReportDefinitionValidator::isSafeIdentifier('_private'));
        $this->assertTrue(ReportDefinitionValidator::isSafeIdentifier('col123'));
    }

    public function testSafeIdentifierRejectsInvalid(): void
    {
        $this->assertFalse(ReportDefinitionValidator::isSafeIdentifier(''));
        $this->assertFalse(ReportDefinitionValidator::isSafeIdentifier('123bad'));
        $this->assertFalse(ReportDefinitionValidator::isSafeIdentifier('table name'));
        $this->assertFalse(ReportDefinitionValidator::isSafeIdentifier('col;drop'));
        $this->assertFalse(ReportDefinitionValidator::isSafeIdentifier('table-name'));
        $this->assertFalse(ReportDefinitionValidator::isSafeIdentifier('col.name'));
    }

    // ── validateOptionsSource standalone ─────────────────

    public function testValidateOptionsSourceFormats(): void
    {
        $this->assertEquals('users.name', $this->validator->validateOptionsSource('users.name'));
        $this->assertEquals('users.id:name', $this->validator->validateOptionsSource('users.id:name'));
        $this->assertEquals('', $this->validator->validateOptionsSource(''));
        $this->assertEquals('', $this->validator->validateOptionsSource('invalid'));
        $this->assertEquals('', $this->validator->validateOptionsSource('bad table.col'));
        $this->assertEquals('', $this->validator->validateOptionsSource('table.bad col'));
        $this->assertEquals('', $this->validator->validateOptionsSource('table.ok:bad col'));
    }

    // ── source-scoped options_source ─────────────────────

    public function testOptionsSourceAcceptsSourceTable(): void
    {
        $this->assertEquals('leads.status', $this->validator->validateOptionsSource('leads.status', 1));
    }

    public function testOptionsSourceAcceptsJoinedTable(): void
    {
        $this->assertEquals('lead_sources.id:name', $this->validator->validateOptionsSource('lead_sources.id:name', 1));
    }

    public function testOptionsSourceRejectsUnrelatedTable(): void
    {
        $this->assertEquals('', $this->validator->validateOptionsSource('users.name', 1));
    }

    public function testOptionsSourceWithoutSourceIdSkipsScopeCheck(): void
    {
        $this->assertEquals('users.name', $this->validator->validateOptionsSource('users.name'));
    }

    public function testOptionsSourceScopedInValidatePayload(): void
    {
        $payload = $this->basePayload([
            'user_filters' => [
                [
                    'key' => 'status', 'column_alias' => 'status',
                    'type' => 'select', 'label' => 'Status', 'options_source' => 'leads.status',
                ],
                [
                    'key' => 'src', 'column_alias' => 'src_name',
                    'type' => 'select', 'label' => 'Source', 'options_source' => 'users.name',
                ],
            ],
        ]);
        $result = $this->validator->validate($payload, 1);
        $this->assertTrue($result['error']);
        $this->assertStringContainsString('invalid options_source', $result['message']);
    }

    // ── Helpers ──────────────────────────────────────────

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'columns'       => ['full_name', 'status'],
            'metrics'       => [],
            'joins'         => [],
            'group_by'      => [],
            'order_by'      => [],
            'user_filters'  => [],
            'filters'       => [],
            'chart_config'  => [],
            'scope_field'   => null,
        ], $overrides);
    }
}

/**
 * In-memory metadata stub implementing the interface — no DB, no models.
 */
class InMemoryMetadata implements ReportMetadataInterface
{
    private array $columns;
    private array $metrics;
    private array $joins;

    public function __construct(array $columns, array $metrics, array $joins)
    {
        $this->columns = $columns;
        $this->metrics = $metrics;
        $this->joins   = $joins;
    }

    public function getSource(int $id): ?array
    {
        return $id === 1
            ? ['id' => 1, 'table_name' => 'leads', 'alias' => 'l', 'label' => 'Leads']
            : null;
    }

    public function getColumnsForSource(int $sourceId): array
    {
        return $sourceId === 1
            ? array_values(array_filter($this->columns, fn($c) => ($c['is_active'] ?? 1) == 1))
            : [];
    }

    public function validateColumns(int $sourceId, array $aliases): array
    {
        if ($sourceId !== 1 || empty($aliases)) return [];
        return array_values(array_filter($this->columns, fn($c) =>
            in_array($c['column_alias'], $aliases, true) && ($c['is_active'] ?? 1) == 1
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
            ($c['is_filterable'] ?? 0) == 1 && ($c['is_active'] ?? 1) == 1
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

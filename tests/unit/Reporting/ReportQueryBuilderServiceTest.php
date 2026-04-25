<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportQueryBuilderService;

/**
 * Unit tests for pure logic methods in ReportQueryBuilderService.
 * Uses a test subclass to avoid DB connections.
 */
class ReportQueryBuilderServiceTest extends CIUnitTestCase
{
    protected TestableQueryBuilderService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TestableQueryBuilderService();
    }

    // ── collectFilterAliases ─────────────────────────────

    public function testCollectFilterAliasesFlatRules(): void
    {
        $group = [
            'logic' => 'AND',
            'rules' => [
                ['column_alias' => 'status', 'operator' => '=', 'value' => 'active'],
                ['column_alias' => 'state',  'operator' => '=', 'value' => 'VIC'],
            ],
        ];

        $result = $this->svc->publicCollectFilterAliases($group);
        $this->assertEqualsCanonicalizing(['status', 'state'], $result);
    }

    public function testCollectFilterAliasesNestedGroups(): void
    {
        $group = [
            'logic' => 'AND',
            'rules' => [
                ['column_alias' => 'status', 'operator' => '=', 'value' => 'active'],
                [
                    'logic' => 'OR',
                    'rules' => [
                        ['column_alias' => 'source', 'operator' => '=', 'value' => 'web'],
                        [
                            'logic' => 'AND',
                            'rules' => [
                                ['column_alias' => 'state', 'operator' => '=', 'value' => 'NSW'],
                                ['column_alias' => 'city',  'operator' => 'LIKE', 'value' => 'Syd'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $result = $this->svc->publicCollectFilterAliases($group);
        $this->assertEqualsCanonicalizing(['status', 'source', 'state', 'city'], $result);
    }

    public function testCollectFilterAliasesDeduplicates(): void
    {
        $group = [
            'logic' => 'OR',
            'rules' => [
                ['column_alias' => 'status', 'operator' => '=', 'value' => 'a'],
                ['column_alias' => 'status', 'operator' => '=', 'value' => 'b'],
            ],
        ];

        $result = $this->svc->publicCollectFilterAliases($group);
        $this->assertEquals(['status'], $result);
    }

    public function testCollectFilterAliasesEmptyGroup(): void
    {
        $this->assertEquals([], $this->svc->publicCollectFilterAliases([]));
        $this->assertEquals([], $this->svc->publicCollectFilterAliases(['rules' => []]));
    }

    public function testCollectFilterAliasesSkipsBlanks(): void
    {
        $group = [
            'logic' => 'AND',
            'rules' => [
                ['column_alias' => '', 'operator' => '=', 'value' => 'x'],
                ['column_alias' => 'valid', 'operator' => '=', 'value' => 'y'],
            ],
        ];

        $result = $this->svc->publicCollectFilterAliases($group);
        $this->assertEquals(['valid'], $result);
    }

    public function testCollectFilterAliasesDeeplyNested(): void
    {
        $group = [
            'logic' => 'AND',
            'rules' => [
                [
                    'logic' => 'OR',
                    'rules' => [
                        [
                            'logic' => 'AND',
                            'rules' => [
                                [
                                    'logic' => 'OR',
                                    'rules' => [
                                        ['column_alias' => 'deep_col', 'operator' => '=', 'value' => 'x'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $result = $this->svc->publicCollectFilterAliases($group);
        $this->assertEquals(['deep_col'], $result);
    }

    // ── safeEvaluate ─────────────────────────────────────

    public function testSafeEvaluateBasicArithmetic(): void
    {
        $this->assertEquals(5.0, $this->svc->publicSafeEvaluate('2 + 3'));
        $this->assertEquals(6.0, $this->svc->publicSafeEvaluate('2 * 3'));
        $this->assertEquals(2.5, $this->svc->publicSafeEvaluate('5 / 2'));
        $this->assertEquals(1.0, $this->svc->publicSafeEvaluate('3 - 2'));
    }

    public function testSafeEvaluateOrderOfOperations(): void
    {
        $this->assertEquals(7.0, $this->svc->publicSafeEvaluate('1 + 2 * 3'));
        $this->assertEquals(9.0, $this->svc->publicSafeEvaluate('(1 + 2) * 3'));
    }

    public function testSafeEvaluateDivisionByZero(): void
    {
        $this->assertEquals(0.0, $this->svc->publicSafeEvaluate('5 / 0'));
    }

    public function testSafeEvaluateNullif(): void
    {
        $this->assertEquals(0.0, $this->svc->publicSafeEvaluate('NULLIF(5, 5)'));
        $this->assertEquals(5.0, $this->svc->publicSafeEvaluate('NULLIF(5, 3)'));
    }

    public function testSafeEvaluateEmptyString(): void
    {
        $this->assertNull($this->svc->publicSafeEvaluate(''));
    }

    public function testSafeEvaluateInvalidExpression(): void
    {
        $this->assertNull($this->svc->publicSafeEvaluate('abc'));
    }

    public function testSafeEvaluateUnaryNegation(): void
    {
        $this->assertEquals(-3.0, $this->svc->publicSafeEvaluate('-3'));
        $this->assertEquals(7.0, $this->svc->publicSafeEvaluate('10 + -3'));
    }

    // ── decodeConfig ─────────────────────────────────────

    public function testDecodeConfigHandlesArray(): void
    {
        $input = ['columns' => ['a', 'b']];
        $result = $this->svc->publicDecodeConfig($input);
        $this->assertEquals($input, $result);
    }

    public function testDecodeConfigHandlesJsonString(): void
    {
        $input = json_encode(['columns' => ['a']]);
        $result = $this->svc->publicDecodeConfig($input);
        $this->assertEquals(['columns' => ['a']], $result);
    }

    public function testDecodeConfigHandlesInvalidJson(): void
    {
        $this->assertEquals([], $this->svc->publicDecodeConfig('not json'));
        $this->assertEquals([], $this->svc->publicDecodeConfig(''));
    }

    // ── emptyResult ──────────────────────────────────────

    public function testEmptyResultStructure(): void
    {
        $result = $this->svc->publicEmptyResult(['draw' => 5]);
        $this->assertEquals(0, $result['recordsTotal']);
        $this->assertEquals(0, $result['recordsFiltered']);
        $this->assertEquals(5, $result['draw']);
        $this->assertEquals([], $result['data']);
    }

    public function testEmptyResultDefaultDraw(): void
    {
        $result = $this->svc->publicEmptyResult([]);
        $this->assertEquals(1, $result['draw']);
    }

    // ── applyFormulaMetrics ──────────────────────────────

    public function testApplyFormulaMetricsCalculation(): void
    {
        $rows = [
            ['total_leads' => 100, 'won_leads' => 25],
            ['total_leads' => 0,   'won_leads' => 0],
        ];
        $formulaMetrics = [
            ['alias' => 'conv_rate', 'formula' => 'won_leads / NULLIF(total_leads, 0) * 100'],
        ];

        $result = $this->svc->publicApplyFormulaMetrics($rows, $formulaMetrics, []);
        $this->assertEquals(25.0, $result[0]['conv_rate']);
        $this->assertEquals(0.0, $result[1]['conv_rate']);
    }

    public function testApplyFormulaMetricsEmptyFormula(): void
    {
        $rows = [['a' => 1]];
        $formulaMetrics = [['alias' => 'calc', 'formula' => '']];

        $result = $this->svc->publicApplyFormulaMetrics($rows, $formulaMetrics, []);
        $this->assertNull($result[0]['calc']);
    }
}

/**
 * Subclass that bypasses the constructor (no DB connection needed)
 * and exposes protected methods for testing.
 */
class TestableQueryBuilderService extends ReportQueryBuilderService
{
    public function __construct()
    {
        // Skip parent constructor — no DB or metaSvc needed for pure logic tests
    }

    public function publicCollectFilterAliases(array $filterGroup): array
    {
        return $this->collectFilterAliases($filterGroup);
    }

    public function publicSafeEvaluate(string $expr): ?float
    {
        return $this->safeEvaluate($expr);
    }

    public function publicDecodeConfig($config): array
    {
        return $this->decodeConfig($config);
    }

    public function publicEmptyResult(array $dtParams = []): array
    {
        return $this->emptyResult($dtParams);
    }

    public function publicApplyFormulaMetrics(array $rows, array $formulaMetrics, array $aliasMap): array
    {
        return $this->applyFormulaMetrics($rows, $formulaMetrics, $aliasMap);
    }
}

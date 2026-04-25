<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ChartConfigService;

class ChartConfigServiceTest extends CIUnitTestCase
{
    protected ChartConfigService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new ChartConfigService();
    }

    public function testValidateValidConfig(): void
    {
        $allAliases = ['vendor_name', 'total_leads', 'sales_leads', 'status'];
        $config = [
            'label_column'    => 'vendor_name',
            'dataset_columns' => ['total_leads', 'sales_leads'],
            'title'           => 'My Chart',
            'legend'          => true,
            'colors'          => ['#ff0000', '#00ff00'],
            'axis_labels'     => ['x' => 'Vendor', 'y' => 'Count'],
        ];

        $result = $this->svc->validate($config, $allAliases);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
        $this->assertEquals('vendor_name', $result['config']['label_column']);
        $this->assertEquals(['total_leads', 'sales_leads'], $result['config']['dataset_columns']);
        $this->assertEquals('My Chart', $result['config']['title']);
        $this->assertTrue($result['config']['legend']);
        $this->assertEquals(['#ff0000', '#00ff00'], $result['config']['colors']);
        $this->assertEquals('Vendor', $result['config']['axis_labels']['x']);
    }

    public function testValidateInvalidLabelColumn(): void
    {
        $result = $this->svc->validate(
            ['label_column' => 'bogus', 'dataset_columns' => ['total']],
            ['total']
        );

        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
        $this->assertStringContainsString('bogus', $result['errors'][0]);
    }

    public function testValidateInvalidDatasetColumns(): void
    {
        $result = $this->svc->validate(
            ['label_column' => 'a', 'dataset_columns' => ['a', 'bogus']],
            ['a']
        );

        $this->assertFalse($result['valid']);
        $this->assertEquals(['a'], $result['config']['dataset_columns']);
    }

    public function testValidateRejectsInvalidColors(): void
    {
        $result = $this->svc->validate(
            ['colors' => ['#ff0000', 'not-a-color', '#0f0', 'rgb(0,0,0)']],
            []
        );

        $this->assertEquals(['#ff0000', '#0f0'], $result['config']['colors']);
    }

    public function testValidateTimeGrouping(): void
    {
        $result = $this->svc->validate(['time_grouping' => 'month'], []);
        $this->assertEquals('month', $result['config']['time_grouping']);

        $result = $this->svc->validate(['time_grouping' => 'invalid'], []);
        $this->assertFalse($result['valid']);
    }

    public function testValidateTitleTruncation(): void
    {
        $longTitle = str_repeat('A', 300);
        $result = $this->svc->validate(['title' => $longTitle], []);
        $this->assertEquals(200, strlen($result['config']['title']));
    }

    public function testValidateChartTypeValid(): void
    {
        $this->assertEquals('bar', $this->svc->validateChartType('bar'));
        $this->assertEquals('pie', $this->svc->validateChartType('pie'));
        $this->assertEquals('line', $this->svc->validateChartType('line'));
        $this->assertEquals('stacked_bar', $this->svc->validateChartType('stacked_bar'));
        $this->assertNull($this->svc->validateChartType('radar'));
        $this->assertNull($this->svc->validateChartType(''));
        $this->assertNull($this->svc->validateChartType(null));
    }

    public function testApplyPaletteUsesDefaultWhenEmpty(): void
    {
        $datasets = [
            ['label' => 'A', 'data' => [1]],
            ['label' => 'B', 'data' => [2]],
        ];

        $result = $this->svc->applyPalette($datasets);

        $this->assertNotEmpty($result[0]['backgroundColor']);
        $this->assertNotEmpty($result[1]['backgroundColor']);
        $this->assertNotEquals($result[0]['backgroundColor'], $result[1]['backgroundColor']);
    }

    public function testApplyPaletteUsesCustomColors(): void
    {
        $datasets = [['label' => 'A', 'data' => [1]]];
        $colors = ['#abcdef'];

        $result = $this->svc->applyPalette($datasets, $colors);
        $this->assertEquals('#abcdef', $result[0]['backgroundColor']);
    }

    public function testMergeWithDefaultsPreservesExisting(): void
    {
        $config = ['title' => 'Test', 'legend' => false];
        $result = $this->svc->mergeWithDefaults($config);

        $this->assertEquals('Test', $result['title']);
        $this->assertFalse($result['legend']);
        $this->assertEquals('', $result['label_column']);
        $this->assertEmpty($result['dataset_columns']);
    }

    public function testBackwardCompatibilityCheck(): void
    {
        $this->assertTrue($this->svc->isBackwardCompatible([
            'label_column' => 'x',
            'dataset_columns' => ['y'],
            'title' => 'Z',
        ]));

        $this->assertFalse($this->svc->isBackwardCompatible([
            'title' => 'Z',
        ]));
    }

    public function testValidateMultiSeries(): void
    {
        $aliases = ['vendor', 'status', 'count'];
        $result = $this->svc->validate([
            'multi_series' => [
                'series_field' => 'status',
                'value_field'  => 'count',
            ],
        ], $aliases);

        $this->assertEquals('status', $result['config']['multi_series']['series_field']);
        $this->assertEquals('count', $result['config']['multi_series']['value_field']);
    }

    public function testValidateMultiSeriesInvalidField(): void
    {
        $result = $this->svc->validate([
            'multi_series' => [
                'series_field' => 'bogus',
                'value_field'  => 'count',
            ],
        ], ['count']);

        $this->assertArrayNotHasKey('multi_series', $result['config']);
    }
}

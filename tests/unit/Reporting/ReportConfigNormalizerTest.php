<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportConfigNormalizer;

class ReportConfigNormalizerTest extends CIUnitTestCase
{
    public function testLegacyConfigNormalizesCorrectly(): void
    {
        $legacy = [
            'columns' => ['col_a', 'col_b', 'col_c'],
            'metrics' => ['m1'],
        ];

        $result = ReportConfigNormalizer::normalize($legacy);

        $this->assertEquals(['col_a', 'col_b', 'col_c'], $result['list_columns']);
        $this->assertEquals(['col_a', 'col_b', 'col_c'], $result['export_columns']);
        $this->assertEquals(['col_a', 'col_b', 'col_c'], $result['default_export_columns']);
        $this->assertEquals(['col_a', 'col_b', 'col_c'], $result['columns']);
    }

    public function testNewConfigPreservesAllSets(): void
    {
        $config = [
            'columns'                => ['a', 'b', 'c', 'd'],
            'list_columns'           => ['a', 'b'],
            'export_columns'         => ['a', 'c', 'd'],
            'default_export_columns' => ['a', 'c'],
        ];

        $result = ReportConfigNormalizer::normalize($config);

        $this->assertEquals(['a', 'b'], $result['list_columns']);
        $this->assertEquals(['a', 'c', 'd'], $result['export_columns']);
        $this->assertEquals(['a', 'c'], $result['default_export_columns']);
    }

    public function testIsLegacyConfig(): void
    {
        $this->assertTrue(ReportConfigNormalizer::isLegacyConfig([
            'columns' => ['a'],
        ]));

        $this->assertFalse(ReportConfigNormalizer::isLegacyConfig([
            'columns' => ['a'],
            'list_columns' => ['a'],
        ]));
    }

    public function testDecodeAndNormalizeFromJsonString(): void
    {
        $json = '{"columns":["x","y"]}';
        $result = ReportConfigNormalizer::decodeAndNormalize($json);

        $this->assertEquals(['x', 'y'], $result['list_columns']);
        $this->assertEquals(['x', 'y'], $result['export_columns']);
    }

    public function testDecodeAndNormalizeFromEmptyString(): void
    {
        $result = ReportConfigNormalizer::decodeAndNormalize('');

        $this->assertIsArray($result);
        $this->assertEmpty($result['list_columns']);
        $this->assertEmpty($result['export_columns']);
    }

    public function testDecodeAndNormalizeFromInvalidJson(): void
    {
        $result = ReportConfigNormalizer::decodeAndNormalize('{invalid');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('list_columns', $result);
    }

    public function testDefaultExportColumnsMustBeSubsetOfExport(): void
    {
        $config = [
            'columns'                => ['a', 'b', 'c'],
            'list_columns'           => ['a'],
            'export_columns'         => ['b', 'c'],
            'default_export_columns' => ['b', 'c'],
        ];

        $result = ReportConfigNormalizer::normalize($config);
        $this->assertEquals(['b', 'c'], $result['default_export_columns']);
    }

    public function testEmptyColumnsDerivesFromListAndExport(): void
    {
        $config = [
            'list_columns'           => ['a', 'b'],
            'export_columns'         => ['b', 'c'],
            'default_export_columns' => ['b'],
        ];

        $result = ReportConfigNormalizer::normalize($config);
        $this->assertContains('a', $result['columns']);
        $this->assertContains('b', $result['columns']);
        $this->assertContains('c', $result['columns']);
    }
}

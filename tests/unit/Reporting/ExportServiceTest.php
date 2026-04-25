<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ExportService;

class ExportServiceTest extends CIUnitTestCase
{
    public function testColLetterSingleColumn(): void
    {
        $svc = new TestableExportService();
        $this->assertEquals('A', $svc->testColLetter(1));
        $this->assertEquals('Z', $svc->testColLetter(26));
    }

    public function testColLetterDoubleColumn(): void
    {
        $svc = new TestableExportService();
        $this->assertEquals('AA', $svc->testColLetter(27));
        $this->assertEquals('AZ', $svc->testColLetter(52));
    }

    public function testGenerateFileCreatesXlsx(): void
    {
        $svc = new TestableExportService();

        $dir = WRITEPATH . 'exports';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $columns = [
            ['alias' => 'name', 'label' => 'Name', 'format' => 'text'],
            ['alias' => 'amount', 'label' => 'Amount', 'format' => 'currency'],
        ];
        $rows = [
            ['name' => 'Test Lead', 'amount' => 5000],
            ['name' => 'Another', 'amount' => 3200.50],
        ];

        $filePath = $svc->testGenerateFile(
            ['name' => 'test_report'],
            $columns,
            $rows,
            'xlsx'
        );

        $this->assertFileExists($filePath);
        $this->assertStringEndsWith('.xlsx', $filePath);

        unlink($filePath);
    }

    public function testGenerateFileCreatesCsv(): void
    {
        $svc = new TestableExportService();

        $columns = [
            ['alias' => 'name', 'label' => 'Name', 'format' => 'text'],
        ];
        $rows = [
            ['name' => 'Row 1'],
            ['name' => 'Row 2'],
        ];

        $filePath = $svc->testGenerateFile(
            ['name' => 'csv_test'],
            $columns,
            $rows,
            'csv'
        );

        $this->assertFileExists($filePath);
        $this->assertStringEndsWith('.csv', $filePath);

        $contents = file_get_contents($filePath);
        $this->assertStringContainsString('Name', $contents);
        $this->assertStringContainsString('Row 1', $contents);

        unlink($filePath);
    }
}

class TestableExportService extends ExportService
{
    public function __construct()
    {
        // No DB dependencies
    }

    public function testColLetter(int $n): string
    {
        $method = new \ReflectionMethod(ExportService::class, 'colLetter');
        $method->setAccessible(true);
        return $method->invoke($this, $n);
    }

    public function testGenerateFile(array $report, array $columns, array $rows, string $format): string
    {
        $method = new \ReflectionMethod(ExportService::class, 'generateFile');
        $method->setAccessible(true);
        return $method->invoke($this, $report, $columns, $rows, $format);
    }
}

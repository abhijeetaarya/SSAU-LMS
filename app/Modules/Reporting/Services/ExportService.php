<?php

namespace Modules\Reporting\Services;

use Modules\Reporting\Models\ExportHistoryModel;
use Modules\Reporting\Models\ReportDefinitionModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ExportService
{
    protected ExportHistoryModel      $historyModel;
    protected ReportDefinitionModel   $defModel;
    protected ReportQueryBuilderService $querySvc;
    protected ReportMetadataService   $metaSvc;

    public function __construct(
        ?ExportHistoryModel $historyModel = null,
        ?ReportDefinitionModel $defModel = null,
        ?ReportQueryBuilderService $querySvc = null,
        ?ReportMetadataService $metaSvc = null
    ) {
        $this->historyModel = $historyModel ?? new ExportHistoryModel();
        $this->defModel     = $defModel ?? new ReportDefinitionModel();
        $this->querySvc     = $querySvc ?? new ReportQueryBuilderService();
        $this->metaSvc      = $metaSvc ?? new ReportMetadataService();
    }

    public function createExportRequest(int $reportId, int $userId, string $format, array $filters = [], array $columns = [], string $exportType = 'manual'): int
    {
        return $this->historyModel->insert([
            'report_id'        => $reportId,
            'user_id'          => $userId,
            'export_type'      => $exportType,
            'format'           => $format,
            'status'           => $exportType === 'async' ? 'pending' : 'processing',
            'filters_snapshot' => json_encode($filters),
            'columns_snapshot' => json_encode($columns),
            'started_at'       => date('Y-m-d H:i:s'),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    public function executeExport(int $exportId, ?callable $scopeApplier = null): array
    {
        $export = $this->historyModel->find($exportId);
        if (!$export) {
            return ['success' => false, 'error' => 'Export request not found'];
        }

        $this->historyModel->update($exportId, ['status' => 'processing', 'started_at' => date('Y-m-d H:i:s')]);

        try {
            $report = $this->defModel->find($export['report_id']);
            if (!$report || !(int)($report['is_active'] ?? 0)) {
                throw new \RuntimeException('Report not found or inactive');
            }

            $userFilters = is_string($export['filters_snapshot'] ?? null)
                ? (json_decode($export['filters_snapshot'], true) ?: [])
                : ($export['filters_snapshot'] ?? []);

            $selectedColumns = is_string($export['columns_snapshot'] ?? null)
                ? (json_decode($export['columns_snapshot'], true) ?: [])
                : ($export['columns_snapshot'] ?? []);

            $columnOverrides = [];
            if (!empty($selectedColumns)) {
                $sourceId = (int) $report['source_id'];
                $config = ReportConfigNormalizer::decodeAndNormalize($report['config'] ?? '{}');
                $allowedExport = $config['export_columns'] ?? ($config['columns'] ?? []);

                $allCols = $this->metaSvc->getColumnsForSource($sourceId);
                $columnOverrides = array_values(array_filter($allCols,
                    fn($col) => in_array($col['column_alias'], $selectedColumns, true)
                        && (empty($allowedExport) || in_array($col['column_alias'], $allowedExport, true))
                ));
            }

            $result = $this->querySvc->executeForExport(
                $report,
                $scopeApplier,
                $userFilters,
                $columnOverrides ?: []
            );

            $rows = array_slice($result['rows'], 0, 50000);
            $columns = $result['columns'];

            if (empty($columns)) {
                throw new \RuntimeException('Report produced no columns');
            }

            $format = $export['format'] ?? 'xlsx';
            $filePath = $this->generateFile($report, $columns, $rows, $format);
            $fileSize = file_exists($filePath) ? filesize($filePath) : 0;

            $this->historyModel->update($exportId, [
                'status'       => 'completed',
                'completed_at' => date('Y-m-d H:i:s'),
                'row_count'    => count($rows),
                'file_path'    => $filePath,
                'file_size'    => $fileSize,
            ]);

            return ['success' => true, 'file_path' => $filePath, 'row_count' => count($rows)];

        } catch (\Throwable $e) {
            $this->historyModel->update($exportId, [
                'status'        => 'failed',
                'completed_at'  => date('Y-m-d H:i:s'),
                'error_message' => substr($e->getMessage(), 0, 2000),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getExportHistory(int $userId, int $limit = 50): array
    {
        return $this->historyModel->getHistoryForUser($userId, $limit);
    }

    public function getExport(int $id): ?array
    {
        return $this->historyModel->getById($id);
    }

    public function getPendingExports(): array
    {
        return $this->historyModel->getPendingExports();
    }

    public function processPendingExports(): array
    {
        $pending = $this->getPendingExports();
        $results = [];

        foreach ($pending as $export) {
            $scopeApplier = $this->buildExportScopeApplier($export);
            $results[] = $this->executeExport((int)$export['id'], $scopeApplier);
        }

        return $results;
    }

    public function completeManualExport(int $exportId, int $rowCount): void
    {
        $this->historyModel->update($exportId, [
            'status'       => 'completed',
            'completed_at' => date('Y-m-d H:i:s'),
            'row_count'    => $rowCount,
        ]);
    }

    public function failManualExport(int $exportId, string $error): void
    {
        $this->historyModel->update($exportId, [
            'status'        => 'failed',
            'completed_at'  => date('Y-m-d H:i:s'),
            'error_message' => substr($error, 0, 2000),
        ]);
    }

    protected function buildExportScopeApplier(array $export): ?callable
    {
        $report = $this->defModel->find($export['report_id']);
        if (!$report) return null;

        $userId = (int) ($export['user_id'] ?? 0);
        if ($userId <= 0) return null;

        $sourceId = (int) $report['source_id'];
        $source   = $this->metaSvc->getSource($sourceId);

        if ($source && $source['table_name'] === 'leads') {
            $visibilitySvc = new \Modules\Leads\Services\LeadVisibilityService();
            $ctx = $this->resolveUserContext($userId);
            return function (\CodeIgniter\Database\BaseBuilder $builder) use ($visibilitySvc, $ctx) {
                $visibilitySvc->apply($builder, $ctx);
            };
        }

        $scopeAlias = $report['scope_field'] ?? '';
        if ($scopeAlias === '') return null;

        $ctx = $this->resolveUserContext($userId);
        if (in_array($ctx['group_name'], ['superadmin', 'manager', 'admin', 'account'], true)) return null;

        $resolvedField = $this->metaSvc->resolveColumnName($sourceId, $scopeAlias);
        if (!$resolvedField) return null;

        return function (\CodeIgniter\Database\BaseBuilder $builder) use ($resolvedField, $ctx) {
            $builder->where($resolvedField, $ctx['user_id']);
        };
    }

    protected function resolveUserContext(int $userId): array
    {
        $groupName = 'user';
        $vendorId = null;

        try {
            $db = db_connect();
            $groupRow = $db->table('auth_groups_users')
                ->select('group')
                ->where('user_id', $userId)
                ->get()->getRowArray();
            if ($groupRow) {
                $groupName = $groupRow['group'];
            }
            $userRow = $db->table('users')
                ->select('vendor_id')
                ->where('id', $userId)
                ->get()->getRowArray();
            if ($userRow) {
                $vendorId = $userRow['vendor_id'] ?? null;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Failed to resolve export user context: ' . $e->getMessage());
        }

        return [
            'user_id'    => $userId,
            'group_name' => $groupName,
            'vendor_id'  => $vendorId,
        ];
    }

    protected function generateFile(array $report, array $columns, array $rows, string $format): string
    {
        $dir = WRITEPATH . 'exports';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $report['name'] ?? 'report');
        $filename = $safeName . '_' . date('Ymd_His');
        $ext = $format === 'csv' ? 'csv' : 'xlsx';
        $filePath = $dir . DIRECTORY_SEPARATOR . $filename . '.' . $ext;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($columns as $ci => $col) {
            $sheet->setCellValue([$ci + 1, 1], $col['label']);
        }
        $lastCol = count($columns);
        $colLetter = $this->colLetter($lastCol);
        $sheet->getStyle("A1:{$colLetter}1")->getFont()->setBold(true);

        foreach ($rows as $ri => $row) {
            foreach ($columns as $ci => $col) {
                $alias = $col['alias'] ?? $col['column_alias'] ?? '';
                $fmt = $col['format'] ?? 'text';
                $val = $row[$alias] ?? '';
                $coord = [$ci + 1, $ri + 2];

                switch ($fmt) {
                    case 'currency':
                        $sheet->setCellValue($coord, (float)$val);
                        $sheet->getStyle($coord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_CURRENCY_USD);
                        break;
                    case 'percentage':
                        $sheet->setCellValue($coord, (float)$val / 100);
                        $sheet->getStyle($coord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
                        break;
                    case 'number':
                        $sheet->setCellValue($coord, (float)$val);
                        $sheet->getStyle($coord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
                        break;
                    default:
                        $sheet->setCellValue($coord, (string)$val);
                        break;
                }
            }
        }

        foreach (range(1, $lastCol) as $ci) {
            $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        }

        if ($format === 'csv') {
            $writer = new Csv($spreadsheet);
        } else {
            $writer = new Xlsx($spreadsheet);
        }
        $writer->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }

    private function colLetter(int $colNum): string
    {
        $letter = '';
        while ($colNum > 0) {
            $colNum--;
            $letter = chr(65 + ($colNum % 26)) . $letter;
            $colNum = intdiv($colNum, 26);
        }
        return $letter;
    }
}

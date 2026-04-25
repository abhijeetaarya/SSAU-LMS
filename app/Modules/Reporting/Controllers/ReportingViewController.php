<?php

namespace Modules\Reporting\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseBuilder;
use Modules\Reporting\Models\ReportDefinitionModel;
use Modules\Reporting\Services\ReportMetadataService;
use Modules\Reporting\Services\ReportQueryBuilderService;
use Modules\Reporting\Services\ReportConfigNormalizer;
use Modules\Reporting\Services\ExportService;
use Modules\Reporting\Services\DrillDownService;
use Modules\Reporting\Services\ChartConfigService;
use Modules\Leads\Services\LeadVisibilityService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ReportingViewController extends BaseController
{
    protected ReportDefinitionModel    $defModel;
    protected ReportMetadataService    $metaSvc;
    protected ReportQueryBuilderService $querySvc;

    public function __construct()
    {
        $this->defModel = new ReportDefinitionModel();
        $this->metaSvc  = new ReportMetadataService();
        $this->querySvc = new ReportQueryBuilderService();
    }

    public function index()
    {
        $ctx = $this->ctx();

        $this->data['pageTitle']  = 'Reports';
        $this->data['reports']    = $this->defModel->getAccessibleReports($ctx['user_id'], $ctx['group_name']);
        $this->data['activePage'] = 'reporting';

        return view('Modules\Reporting\Views\user\index', $this->data);
    }

    public function view(string $slug)
    {
        $report = $this->defModel->getBySlug($slug);
        if (!$report) return redirect()->to('/reporting')->with('error', 'Report not found.');

        $ctx = $this->ctx();

        if (!$this->canAccess($report, $ctx)) {
            return redirect()->to('/reporting')->with('error', 'Access denied.');
        }

        $config   = ReportConfigNormalizer::decodeAndNormalize($report['config'] ?? '{}');
        $sourceId = (int) $report['source_id'];

        $listColumnAliases = $config['list_columns'] ?? ($config['columns'] ?? []);
        $validCols    = $this->metaSvc->validateColumns($sourceId, $listColumnAliases);
        $validMetrics = $this->metaSvc->validateMetrics($sourceId, $config['metrics'] ?? []);

        $groupByAliases   = $config['group_by'] ?? [];
        $selectedAliases  = array_column($validCols, 'column_alias');
        $missingGbAliases = array_diff($groupByAliases, $selectedAliases);
        if (!empty($missingGbAliases)) {
            $missingGbCols = $this->metaSvc->validateColumns($sourceId, $missingGbAliases);
            $validCols = array_merge($validCols, $missingGbCols);
        }

        $headers = [];
        foreach ($validCols as $c)    $headers[] = ['alias' => $c['column_alias'], 'label' => $c['label'], 'format' => $c['format']];
        foreach ($validMetrics as $m) $headers[] = ['alias' => $m['alias'],        'label' => $m['label'], 'format' => $m['format']];

        $exportColumnAliases   = $config['export_columns'] ?? ($config['columns'] ?? []);
        $defaultExportAliases  = $config['default_export_columns'] ?? $exportColumnAliases;
        $validExportCols       = $this->metaSvc->validateColumns($sourceId, $exportColumnAliases);
        $exportHeaders = [];
        foreach ($validExportCols as $c) {
            $exportHeaders[] = [
                'alias'      => $c['column_alias'],
                'label'      => $c['label'],
                'format'     => $c['format'],
                'is_default' => in_array($c['column_alias'], $defaultExportAliases, true),
            ];
        }
        foreach ($validMetrics as $m) {
            $exportHeaders[] = [
                'alias'      => $m['alias'],
                'label'      => $m['label'],
                'format'     => $m['format'],
                'is_default' => true,
            ];
        }

        $userFilters   = $config['user_filters'] ?? [];
        $filterOptions = $this->loadFilterOptions($userFilters, $sourceId);

        $source = $this->metaSvc->getSource($sourceId);
        $isLeadSource = $source && $source['table_name'] === 'leads';
        $allSourceColumns = $isLeadSource ? $this->metaSvc->getColumnsForSource($sourceId) : [];

        // Row actions / drill-down
        $drillDownSvc = new DrillDownService();
        $rowActions = $drillDownSvc->getActionsForReport($report, $headers, $ctx['group_name']);

        // Enhanced chart config
        $chartConfig = is_string($report['chart_config'] ?? null)
            ? (json_decode($report['chart_config'], true) ?: [])
            : ($report['chart_config'] ?? []);
        $chartSvc = new ChartConfigService();
        $chartConfig = $chartSvc->mergeWithDefaults($chartConfig);

        $this->data['pageTitle']              = $report['name'];
        $this->data['report']                 = $report;
        $this->data['headers']                = $headers;
        $this->data['exportHeaders']          = $exportHeaders;
        $this->data['defaultExportAliases']   = $defaultExportAliases;
        $this->data['userFilters']            = $userFilters;
        $this->data['filterOptions']          = $filterOptions;
        $this->data['activePage']             = 'reporting';
        $this->data['isLeadSource']           = $isLeadSource;
        $this->data['allSourceColumns']       = $allSourceColumns;
        $this->data['leadExportAliases']      = $exportColumnAliases;
        $this->data['leadDefaultExportAliases'] = $defaultExportAliases;
        $this->data['rowActions']             = $rowActions;
        $this->data['chartConfig']            = $chartConfig;
        $this->data['groupByColumns']         = $groupByAliases;

        return view('Modules\Reporting\Views\user\view', $this->data);
    }

    public function data(string $slug)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $report = $this->defModel->getBySlug($slug);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found'], 404);
        }

        $ctx = $this->ctx();

        if (!$this->canAccess($report, $ctx)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $scopeApplier = $this->buildScopeApplier($report, $ctx);

        $userFilters = json_decode($this->request->getPost('report_filters') ?? '{}', true) ?: [];

        $dtParams = [
            'draw'   => (int) $this->request->getPost('draw'),
            'start'  => (int) $this->request->getPost('start'),
            'length' => (int) $this->request->getPost('length'),
            'order'  => $this->request->getPost('order') ?? [],
            'search' => $this->request->getPost('search') ?? [],
        ];

        $result = $this->querySvc->execute($report, $dtParams, $scopeApplier, $userFilters);

        $result[csrf_token()] = csrf_hash();

        return $this->response->setJSON($result);
    }

    public function chartData(string $slug)
    {
        $ctx    = $this->ctx();
        $report = $this->defModel->getBySlug($slug);

        if (!$report || !$this->canAccess($report, $ctx)) {
            return $this->response->setJSON(['labels' => [], 'datasets' => []]);
        }

        $scopeApplier = $this->buildScopeApplier($report, $ctx);
        $userFilters  = json_decode($this->request->getGet('filters') ?? '{}', true) ?: [];

        $result  = $this->querySvc->executeForExport($report, $scopeApplier, $userFilters);
        $rows    = $result['rows'];
        $columns = $result['columns'];

        $chartCfg    = json_decode($report['chart_config'] ?? '{}', true) ?: [];
        $labelCol    = $chartCfg['label_column'] ?? ($columns[0]['alias'] ?? '');
        $datasetCols = $chartCfg['dataset_columns'] ?? [];

        if (empty($datasetCols)) {
            foreach ($columns as $col) {
                if (in_array($col['format'], ['number', 'currency', 'percentage'], true)) {
                    $datasetCols[] = $col['alias'];
                }
            }
        }

        $labels   = [];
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

        $chartSvc = new ChartConfigService();
        $datasets = $chartSvc->applyPalette(array_values($datasets), $chartCfg['colors'] ?? []);

        $response = [
            'labels'      => $labels,
            'datasets'    => $datasets,
            'title'       => $chartCfg['title'] ?? '',
            'legend'      => $chartCfg['legend'] ?? true,
            'axis_labels' => $chartCfg['axis_labels'] ?? [],
        ];

        return $this->response->setJSON($response);
    }

    public function export(string $slug)
    {
        $ctx    = $this->ctx();
        $report = $this->defModel->getBySlug($slug);

        if (!$report || !$this->canAccess($report, $ctx)) {
            return redirect()->to(site_url('reporting'));
        }

        if (!(int)($report['exportable'] ?? 1)) {
            return redirect()->to(site_url('reporting'));
        }

        $scopeApplier    = $this->buildScopeApplier($report, $ctx);
        $userFilters     = json_decode($this->request->getGet('filters') ?? '{}', true) ?: [];
        $selectedAliases = json_decode($this->request->getGet('columns') ?? '[]', true) ?: [];
        $format          = $this->request->getGet('format') ?? 'xlsx';

        if (!in_array($format, ['xlsx', 'csv'], true)) $format = 'xlsx';

        $config           = ReportConfigNormalizer::decodeAndNormalize($report['config'] ?? '{}');
        $allowedExport    = $config['export_columns'] ?? ($config['columns'] ?? []);

        $result  = $this->querySvc->executeForExport($report, $scopeApplier, $userFilters);
        $columns = $result['columns'];
        $rows    = $result['rows'];

        $columns = array_values(array_filter($columns,
            fn($col) => in_array($col['alias'], $allowedExport, true)
        ));

        if (!empty($selectedAliases)) {
            $columns = array_values(array_filter($columns,
                fn($col) => in_array($col['alias'], $selectedAliases, true)
            ));
        }

        if (empty($columns)) {
            return redirect()->back()->with('error', 'No columns selected for export.');
        }

        $exportSvc = new ExportService();
        $exportId = $exportSvc->createExportRequest(
            (int)$report['id'],
            $ctx['user_id'],
            $format,
            $userFilters,
            $selectedAliases,
            'manual'
        );

        $filename = url_title($report['name'], '_', true) . '_' . date('Ymd') . '.' . $format;

        if ($format === 'csv') {
            $this->generateCsv($columns, $rows, $filename);
        } else {
            $this->generateXlsx($columns, $rows, $filename);
        }

        $exportSvc->completeManualExport($exportId, count($rows));
        exit;
    }

    public function exportAsync(string $slug)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $ctx    = $this->ctx();
        $report = $this->defModel->getBySlug($slug);

        if (!$report || !$this->canAccess($report, $ctx)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        if (!(int)($report['exportable'] ?? 1)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Export not available'], 400);
        }

        $payload = json_decode($this->request->getPost('payload') ?? '{}', true) ?: [];
        $format  = $payload['format'] ?? 'xlsx';
        $filters = $payload['filters'] ?? [];
        $columns = $payload['columns'] ?? [];

        if (!in_array($format, ['xlsx', 'csv'], true)) $format = 'xlsx';

        $exportSvc = new ExportService();
        $exportId = $exportSvc->createExportRequest(
            (int)$report['id'],
            $ctx['user_id'],
            $format,
            $filters,
            $columns,
            'async'
        );

        return $this->jsonResponse([
            'error'     => 'No',
            'message'   => 'Export queued for processing',
            'export_id' => $exportId,
            'status'    => 'pending',
        ]);
    }

    public function exportHistory()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $ctx = $this->ctx();
        $exportSvc = new ExportService();
        $history = $exportSvc->getExportHistory($ctx['user_id']);

        return $this->jsonResponse(['error' => 'No', 'exports' => $history]);
    }

    public function downloadExport(int $id)
    {
        $ctx = $this->ctx();
        $exportSvc = new ExportService();
        $export = $exportSvc->getExport($id);

        if (!$export || (int)$export['user_id'] !== $ctx['user_id']) {
            return redirect()->to(site_url('reporting'));
        }

        if ($export['status'] !== 'completed' || empty($export['file_path']) || !file_exists($export['file_path'])) {
            return redirect()->back()->with('error', 'Export file not available.');
        }

        return $this->response->download($export['file_path'], null);
    }

    public function exportLeads(string $slug)
    {
        $ctx    = $this->ctx();
        $report = $this->defModel->getBySlug($slug);

        if (!$report || !$this->canAccess($report, $ctx)) {
            return redirect()->to(site_url('reporting'));
        }

        $selectedAliases = json_decode($this->request->getGet('columns') ?? '[]', true) ?: [];
        if (empty($selectedAliases)) {
            return redirect()->back()->with('error', 'Please select at least one column.');
        }

        $sourceId = (int) $report['source_id'];
        $source   = $this->metaSvc->getSource($sourceId);
        if (!$source || $source['table_name'] !== 'leads') {
            return redirect()->back()->with('error', 'Lead export is only available for lead-based reports.');
        }

        $config = ReportConfigNormalizer::decodeAndNormalize($report['config'] ?? '{}');
        $allowedAliases = $config['export_columns'] ?? ($config['columns'] ?? []);

        $allSourceColumns = $this->metaSvc->getColumnsForSource($sourceId);
        $exportColumns = array_values(array_filter($allSourceColumns,
            fn($col) => in_array($col['column_alias'], $selectedAliases, true)
                     && in_array($col['column_alias'], $allowedAliases, true)
        ));

        if (empty($exportColumns)) {
            return redirect()->back()->with('error', 'No valid columns selected.');
        }

        $userFilters  = json_decode($this->request->getGet('filters') ?? '{}', true) ?: [];
        $scopeApplier = $this->buildScopeApplier($report, $ctx);

        $result = $this->querySvc->executeForExport($report, $scopeApplier, $userFilters, $exportColumns);
        $rows   = array_slice($result['rows'], 0, 50000);

        $filename = 'leads_' . url_title($report['name'], '_', true) . '_' . date('Ymd') . '.xlsx';
        $this->generateXlsx($result['columns'], $rows, $filename);
    }

    public function drillDown(string $slug)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $ctx    = $this->ctx();
        $report = $this->defModel->getBySlug($slug);

        if (!$report || !$this->canAccess($report, $ctx)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $drillFilters = json_decode($this->request->getPost('drill_filters') ?? '{}', true) ?: [];
        $userFilters  = json_decode($this->request->getPost('user_filters') ?? '{}', true) ?: [];

        $config = ReportConfigNormalizer::decodeAndNormalize($report['config'] ?? '{}');
        $sourceId = (int) $report['source_id'];

        $allColAliases = array_column($this->metaSvc->getColumnsForSource($sourceId), 'column_alias');
        $drillColumns = $config['columns'] ?? [];

        $drillDef = $report;
        $drillConfig = $config;
        $drillConfig['group_by'] = [];
        $drillConfig['metrics'] = [];
        $drillConfig['list_columns'] = $drillColumns;

        $additionalFilters = $config['filters'] ?? [];
        $drillRules = $additionalFilters['rules'] ?? [];

        foreach ($drillFilters as $alias => $value) {
            if (in_array($alias, $allColAliases, true) && $value !== '') {
                $drillRules[] = [
                    'column_alias' => $alias,
                    'operator'     => '=',
                    'value'        => $value,
                ];
            }
        }

        if (!empty($drillRules)) {
            $drillConfig['filters'] = [
                'logic' => 'AND',
                'rules' => $drillRules,
            ];
        }

        $drillDef['config'] = $drillConfig;

        $scopeApplier = $this->buildScopeApplier($report, $ctx);

        $dtParams = [
            'draw'   => (int) $this->request->getPost('draw'),
            'start'  => (int) $this->request->getPost('start'),
            'length' => min((int) ($this->request->getPost('length') ?: 25), 100),
            'order'  => $this->request->getPost('order') ?? [],
            'search' => $this->request->getPost('search') ?? [],
        ];

        $result = $this->querySvc->execute($drillDef, $dtParams, $scopeApplier, $userFilters);

        $validCols = $this->metaSvc->validateColumns($sourceId, $drillColumns);
        $headers = [];
        foreach ($validCols as $c) {
            $headers[] = ['alias' => $c['column_alias'], 'label' => $c['label'], 'format' => $c['format']];
        }

        $result['headers'] = $headers;
        $result[csrf_token()] = csrf_hash();

        return $this->response->setJSON($result);
    }

    public function rowActions(string $slug)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $ctx    = $this->ctx();
        $report = $this->defModel->getBySlug($slug);

        if (!$report || !$this->canAccess($report, $ctx)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $row = json_decode($this->request->getPost('row') ?? '{}', true) ?: [];

        $config = ReportConfigNormalizer::decodeAndNormalize($report['config'] ?? '{}');
        $sourceId = (int) $report['source_id'];
        $validCols = $this->metaSvc->validateColumns($sourceId, $config['list_columns'] ?? ($config['columns'] ?? []));

        $headers = [];
        foreach ($validCols as $c) {
            $headers[] = ['alias' => $c['column_alias'], 'label' => $c['label']];
        }

        $drillDownSvc = new DrillDownService();
        $actions = $drillDownSvc->getActionsForReport($report, $headers, $ctx['group_name']);
        $resolved = $drillDownSvc->resolveActionsForRow($actions, $row);

        return $this->jsonResponse(['error' => 'No', 'actions' => $resolved]);
    }

    protected function buildScopeApplier(array $report, array $ctx): ?callable
    {
        $sourceId = (int) $report['source_id'];
        $source   = $this->metaSvc->getSource($sourceId);

        if ($source && $source['table_name'] === 'leads') {
            $visibilitySvc = new LeadVisibilityService();
            return function (BaseBuilder $builder) use ($visibilitySvc, $ctx) {
                $visibilitySvc->apply($builder, $ctx);
            };
        }

        $scopeAlias = $report['scope_field'] ?? '';
        if ($scopeAlias === '') return null;
        if (in_array($ctx['group_name'], ['superadmin', 'manager', 'admin', 'account'], true)) return null;

        $resolvedField = $this->metaSvc->resolveColumnName($sourceId, $scopeAlias);
        if (!$resolvedField) return null;

        return function (BaseBuilder $builder) use ($resolvedField, $ctx) {
            $builder->where($resolvedField, $ctx['user_id']);
        };
    }

    private function generateXlsx(array $columns, array $rows, string $filename): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($columns as $ci => $col) {
            $sheet->setCellValue([$ci + 1, 1], $col['label']);
        }
        $lastCol = count($columns);
        $sheet->getStyle("A1:{$this->colLetter($lastCol)}1")->getFont()->setBold(true);

        foreach ($rows as $ri => $row) {
            foreach ($columns as $ci => $col) {
                $alias  = $col['alias'] ?? $col['column_alias'] ?? '';
                $format = $col['format'] ?? 'text';
                $val    = $row[$alias] ?? '';
                $cellCoord = [$ci + 1, $ri + 2];

                switch ($format) {
                    case 'currency':
                        $sheet->setCellValue($cellCoord, (float)$val);
                        $sheet->getStyle($cellCoord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_CURRENCY_USD);
                        break;
                    case 'percentage':
                        $floatVal = (float)$val;
                        $sheet->setCellValue($cellCoord, $floatVal / 100);
                        $sheet->getStyle($cellCoord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
                        break;
                    case 'number':
                        $sheet->setCellValue($cellCoord, (float)$val);
                        $sheet->getStyle($cellCoord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
                        break;
                    case 'date':
                        $dateVal = function_exists('date_display') ? date_display($val) : (string)$val;
                        $sheet->setCellValue($cellCoord, $dateVal);
                        break;
                    default:
                        $sheet->setCellValue($cellCoord, (string)$val);
                        break;
                }
            }
        }

        foreach (range(1, $lastCol) as $ci) {
            $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    private function generateCsv(array $columns, array $rows, string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');
        fputcsv($output, array_column($columns, 'label'));

        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $col) {
                $alias = $col['alias'] ?? $col['column_alias'] ?? '';
                $line[] = $row[$alias] ?? '';
            }
            fputcsv($output, $line);
        }

        fclose($output);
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

    protected function loadFilterOptions(array $userFilters, int $sourceId): array
    {
        $options = [];
        $db = db_connect();

        $allowedTables = $this->metaSvc->getAllowedTablesForSource($sourceId);

        foreach ($userFilters as $f) {
            $key      = $f['key'] ?? '';
            $colAlias = $f['column_alias'] ?? '';
            $type     = $f['type'] ?? 'text';

            if ($key === '' || $colAlias === '' || !in_array($type, ['select', 'multi_select'])) continue;

            $optSource = $f['options_source'] ?? '';
            if ($optSource === '') continue;

            $parts = explode('.', $optSource, 2);
            if (count($parts) !== 2) continue;

            $table   = trim($parts[0]);
            $colPart = trim($parts[1]);

            if (!isset($allowedTables[$table])) continue;

            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) continue;

            if (str_contains($colPart, ':')) {
                [$valCol, $lblCol] = array_map('trim', explode(':', $colPart, 2));
                if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $valCol) ||
                    !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $lblCol)) continue;

                $rows = $db->table($table)
                    ->select("{$valCol} AS val, {$lblCol} AS lbl")
                    ->orderBy($lblCol, 'ASC')
                    ->get()->getResultArray();
            } else {
                $colPart = trim($colPart);
                if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $colPart)) continue;

                $rows = $db->table($table)
                    ->select("{$colPart} AS val, {$colPart} AS lbl")
                    ->where("{$colPart} IS NOT NULL", null, false)
                    ->where("{$colPart} !=", '')
                    ->groupBy($colPart)
                    ->orderBy($colPart, 'ASC')
                    ->get()->getResultArray();
            }

            $options[$key] = $rows;
        }

        return $options;
    }

    protected function canAccess(array $report, array $ctx): bool
    {
        if ((int) $report['is_public'] === 1) return true;
        if ((int) $report['created_by'] === $ctx['user_id']) return true;

        $groups = json_decode($report['allowed_groups'] ?? '[]', true) ?: [];
        if (in_array($ctx['group_name'], $groups, true)) return true;

        $users = json_decode($report['allowed_users'] ?? '[]', true) ?: [];
        if (in_array($ctx['user_id'], $users)) return true;

        return false;
    }
}

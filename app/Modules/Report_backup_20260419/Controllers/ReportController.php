<?php

namespace Modules\Report\Controllers;

use App\Controllers\BaseController;
use Modules\Report\Models\ReportConfigModel;
use Modules\Report\Libraries\ReportEngine;

class ReportController extends BaseController
{
    protected ReportConfigModel $configModel;
    protected ReportEngine $engine;

    public function __construct()
    {
        $this->configModel = new ReportConfigModel();
        $this->engine      = new ReportEngine();
    }

    /**
     * GET /reports — List reports accessible to current user.
     */
    public function index()
    {
        $ctx = $this->ctx();

        $reports = $this->configModel->accessibleByUser($ctx['user_id'], $ctx['group_name']);

        return view('\Modules\Report\Views\index', array_merge($this->data, [
            'title'   => 'Reports',
            'reports' => $reports,
        ]));
    }

    /**
     * GET /reports/view/:slug — Render report page.
     */
    public function view(string $slug)
    {
        $ctx    = $this->ctx();
        $report = $this->configModel->findBySlug($slug);

        if (!$report) {
            return redirect()->to(site_url('reports'))->with('error', 'Report not found.');
        }

        if (!$this->configModel->userHasAccess((int)$report['id'], $ctx['user_id'], $ctx['group_name'])) {
            return redirect()->to(site_url('reports'))->with('error', 'Access denied.');
        }

        // Decode JSON fields for the view
        $columns = $this->decodeJson($report, 'columns');
        $filters = $this->decodeJson($report, 'filters');

        // Load filter options for select/multi_select filters
        $filterOptions = $this->loadFilterOptions($filters);

        return view('\Modules\Report\Views\view', array_merge($this->data, [
            'title'         => $report['name'],
            'report'        => $report,
            'columns'       => $columns,
            'filters'       => $filters,
            'filterOptions' => $filterOptions,
        ]));
    }

    /**
     * POST /reports/data/:slug — AJAX DataTable data.
     */
    public function data(string $slug)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $ctx    = $this->ctx();
        $report = $this->configModel->findBySlug($slug);

        if (!$report || !$this->configModel->userHasAccess((int)$report['id'], $ctx['user_id'], $ctx['group_name'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied.'], 403);
        }

        // Data scope
        $scope = $this->resolveScope($report, $ctx);

        // User filters from POST
        $userFilters = json_decode($this->request->getPost('report_filters') ?? '{}', true) ?: [];

        // DataTable params
        $dtParams = [
            'draw'   => $this->request->getPost('draw'),
            'start'  => $this->request->getPost('start'),
            'length' => $this->request->getPost('length'),
            'order'  => $this->request->getPost('order') ?? [],
            'search' => $this->request->getPost('search') ?? [],
        ];

        $result = $this->engine->execute($report, $userFilters, $dtParams, $scope);

        $columns = $this->decodeJson($report, 'columns');

        // Format rows as arrays for DataTable
        $data = [];
        foreach ($result['rows'] as $row) {
            $sub = [];
            foreach ($columns as $col) {
                $alias  = $col['alias'] ?? '';
                $format = $col['format'] ?? 'text';

                if ($format === 'percentage') {
                    $val = $row[$alias] ?? 0;
                    $val = number_format((float)$val, 2) . '%';
                } elseif ($format === 'formula') {
                    $val = $row[$alias] ?? 0;
                    $val = number_format((float)$val, 2);
                } else {
                    $val = $row[$alias] ?? '';
                    switch ($format) {
                        case 'date':
                            $val = date_display($val);
                            break;
                        case 'currency':
                            $val = '$ ' . number_format((float)$val, 2);
                            break;
                        case 'number':
                            $val = number_format((float)$val, 2);
                            break;
                    }
                }
                $sub[] = $val;
            }
            $data[] = $sub;
        }

        return $this->response->setJSON([
            'draw'            => $result['draw'],
            'recordsTotal'    => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data'            => $data,
            'summary'         => $result['summary'],
            csrf_token()      => csrf_hash(),
        ]);
    }

    /**
     * GET /reports/export/:slug — Export to Excel.
     */
    public function export(string $slug)
    {
        $ctx    = $this->ctx();
        $report = $this->configModel->findBySlug($slug);

        if (!$report || !$this->configModel->userHasAccess((int)$report['id'], $ctx['user_id'], $ctx['group_name'])) {
            return redirect()->to(site_url('reports'));
        }

        $scope       = $this->resolveScope($report, $ctx);
        $userFilters = json_decode($this->request->getGet('filters') ?? '{}', true) ?: [];

        $result  = $this->engine->executeForExport($report, $userFilters, $scope);
        $columns = $result['columns'];
        $rows    = $result['rows'];

        $filename = url_title($report['name'], '_', true) . '_' . date('Ymd') . '.xls';

        $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename=' . $filename);

        $html = '<table border="1"><tr>';
        foreach ($columns as $col) {
            $html .= '<th>' . esc($col['label'] ?? $col['alias'] ?? '') . '</th>';
        }
        $html .= '</tr>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($columns as $col) {
                $alias  = $col['alias'] ?? '';
                $format = $col['format'] ?? 'text';

                if ($format === 'percentage') {
                    $val = number_format((float)($row[$alias] ?? 0), 2) . '%';
                } elseif ($format === 'formula') {
                    $val = number_format((float)($row[$alias] ?? 0), 2);
                } else {
                    $val = $row[$alias] ?? '';
                    switch ($format) {
                        case 'date':
                            $val = date_display($val);
                            break;
                        case 'currency':
                            $val = number_format((float)$val, 2);
                            break;
                        case 'number':
                            $val = number_format((float)$val, 2);
                            break;
                    }
                }
                $html .= '<td>' . esc($val) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</table>';

        return $this->response->setBody($html);
    }

    /**
     * GET /reports/chart-data/:slug — AJAX chart data.
     */
    public function chartData(string $slug)
    {
        $ctx    = $this->ctx();
        $report = $this->configModel->findBySlug($slug);

        if (!$report || !$this->configModel->userHasAccess((int)$report['id'], $ctx['user_id'], $ctx['group_name'])) {
            return $this->response->setJSON(['labels' => [], 'datasets' => []]);
        }

        $scope       = $this->resolveScope($report, $ctx);
        $userFilters = json_decode($this->request->getGet('filters') ?? '{}', true) ?: [];

        $result  = $this->engine->execute($report, $userFilters, ['start' => 0, 'length' => 0], $scope);
        $columns = $this->decodeJson($report, 'columns');
        $chartCfg = $this->decodeJson($report, 'chart_config');

        $labelCol   = $chartCfg['label_column'] ?? ($columns[0]['alias'] ?? '');
        $datasetCols = $chartCfg['dataset_columns'] ?? [];

        // If no dataset columns specified, use all aggregated columns
        if (empty($datasetCols)) {
            foreach ($columns as $col) {
                if (!empty($col['aggregate'])) {
                    $datasetCols[] = $col['alias'] ?? '';
                }
            }
        }

        $labels   = [];
        $datasets = [];

        foreach ($datasetCols as $dcAlias) {
            $datasets[$dcAlias] = ['label' => '', 'data' => []];
        }

        // Find labels for dataset columns
        foreach ($columns as $col) {
            $alias = $col['alias'] ?? '';
            if (isset($datasets[$alias])) {
                $datasets[$alias]['label'] = $col['label'] ?? $alias;
            }
        }

        foreach ($result['rows'] as $row) {
            $labels[] = $row[$labelCol] ?? '';
            foreach ($datasetCols as $dcAlias) {
                $datasets[$dcAlias]['data'][] = (float)($row[$dcAlias] ?? 0);
            }
        }

        return $this->response->setJSON([
            'labels'   => $labels,
            'datasets' => array_values($datasets),
        ]);
    }

    // ── Helpers ──

    /**
     * Build data scope filter based on user role.
     */
    protected function resolveScope(array $report, array $ctx): ?array
    {
        $scopeField = $report['data_scope_field'] ?? '';
        if ($scopeField === '') return null;

        // Admin-level roles see all data
        if (in_array($ctx['group_name'], ['superadmin', 'manager', 'admin', 'account'], true)) {
            return null;
        }

        // Other roles (salesrep etc.) are scoped to their own data
        return [
            'field' => $scopeField,
            'value' => $ctx['user_id'],
        ];
    }

    /**
     * Load dropdown options for select/multi_select filters.
     */
    protected function loadFilterOptions(array $filters): array
    {
        $options = [];
        foreach ($filters as $f) {
            $key    = $f['key'] ?? '';
            $source = $f['options_source'] ?? '';
            if ($key === '' || $source === '') continue;

            // Format: "table.column" or "table.id:label"
            $parts = explode('.', $source, 2);
            if (count($parts) !== 2) continue;

            $table   = trim($parts[0]);
            $colPart = trim($parts[1]);

            if (!isset(ReportEngine::ALLOWED_TABLES[$table])) continue;

            // Support "id:name" syntax for value:label
            if (str_contains($colPart, ':')) {
                [$valCol, $lblCol] = explode(':', $colPart, 2);
                $rows = $this->db->table($table)
                    ->select("{$valCol} AS val, {$lblCol} AS lbl")
                    ->orderBy($lblCol, 'ASC')
                    ->get()->getResultArray();
            } else {
                $rows = $this->db->table($table)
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

    protected function decodeJson(array $config, string $key): array
    {
        $val = $config[$key] ?? '[]';
        if (is_array($val)) return $val;
        return json_decode($val, true) ?: [];
    }
}

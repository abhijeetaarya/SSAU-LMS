<?php

namespace Modules\Report\Controllers;

use App\Controllers\BaseController;
use Modules\Report\Models\ReportConfigModel;
use Modules\Report\Models\ReportAccessModel;
use Modules\Report\Libraries\ReportEngine;
use Modules\Report\Config\ReportMeta;
use Modules\Auth\Models\UserGroupModel;
use Modules\Report\Models\ReportScheduleModel;

class ReportBuilderController extends BaseController
{
    protected ReportConfigModel $configModel;
    protected ReportAccessModel $accessModel;
    protected ReportScheduleModel $scheduleModel;
    protected ReportEngine $engine;

    public function __construct()
    {
        $this->configModel   = new ReportConfigModel();
        $this->accessModel   = new ReportAccessModel();
        $this->scheduleModel = new ReportScheduleModel();
        $this->engine        = new ReportEngine();
    }

    /**
     * GET /reports/builder — List all report configs.
     */
    public function index()
    {
        $showAll = (bool)$this->request->getGet('show_all');

        return view('\Modules\Report\Views\builder\index', array_merge($this->data, [
            'title'   => 'Report Builder',
            'reports' => $this->configModel->allWithAccessCounts($showAll),
            'showAll' => $showAll,
        ]));
    }

    /**
     * GET /reports/builder/create — Create form.
     */
    public function create()
    {
        $groupModel = new UserGroupModel();

        return view('\Modules\Report\Views\builder\form', array_merge($this->data, [
            'title'       => 'Create Report',
            'report'      => null,
            'tables'      => $this->engine->getAllowedTables(),
            'groups'      => $groupModel->where('status', 1)->findAll(),
            'assignedGroups' => [],
            'assignedUsers'  => [],
            'schedules'      => [],
        ]));
    }

    /**
     * POST /reports/builder/store — Save new report.
     */
    public function store()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $data = $this->buildConfigFromPost();
        $ctx  = $this->ctx();

        $data['slug']       = $this->configModel->generateSlug($data['name']);
        $data['created_by'] = $ctx['user_id'];

        $id = $this->configModel->insert($data);
        if (!$id) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to save report.']);
        }

        $this->saveAccess($id);
        $this->saveSchedules($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Report created.', 'id' => $id, 'slug' => $data['slug']]);
    }

    /**
     * GET /reports/builder/edit/:id — Edit form.
     */
    public function edit(int $id)
    {
        $report = $this->configModel->find($id);
        if (!$report) return redirect()->to(site_url('reports/builder'));

        $groupModel = new UserGroupModel();

        return view('\Modules\Report\Views\builder\form', array_merge($this->data, [
            'title'          => 'Edit Report',
            'report'         => $report,
            'tables'         => $this->engine->getAllowedTables(),
            'groups'         => $groupModel->where('status', 1)->findAll(),
            'assignedGroups' => $this->accessModel->getGroups($id),
            'assignedUsers'  => $this->accessModel->getUsersWithDetails($id),
            'schedules'      => $this->scheduleModel->getByReportId($id),
        ]));
    }

    /**
     * POST /reports/builder/update/:id — Update report.
     */
    public function update(int $id)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $report = $this->configModel->find($id);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found.'], 404);
        }

        $data = $this->buildConfigFromPost();
        $ctx  = $this->ctx();

        $data['slug']       = $this->configModel->generateSlug($data['name'], $id);
        $data['updated_by'] = $ctx['user_id'];

        $this->configModel->update($id, $data);
        $this->saveAccess($id);
        $this->saveSchedules($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Report updated.']);
    }

    /**
     * POST /reports/builder/delete/:id — Soft delete.
     */
    public function delete(int $id)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $this->configModel->update($id, ['status' => 0]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Report deleted.']);
    }

    /**
     * POST /reports/builder/restore/:id — Re-activate a soft-deleted report.
     */
    public function restore(int $id)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $report = $this->configModel->find($id);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found.'], 404);
        }

        $this->configModel->update($id, ['status' => 1]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Report activated.']);
    }

    /**
     * POST /reports/builder/duplicate/:id — Clone a report.
     */
    public function duplicate(int $id)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $report = $this->configModel->find($id);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found.'], 404);
        }

        unset($report['id'], $report['created_at'], $report['updated_at']);
        $report['name'] .= ' (Copy)';
        $report['slug']  = $this->configModel->generateSlug($report['name']);
        $report['created_by'] = $this->ctx()['user_id'];

        $newId = $this->configModel->insert($report);

        // Copy access
        $groups = $this->accessModel->getGroups($id);
        $users  = $this->accessModel->getUsers($id);
        $this->accessModel->syncGroups($newId, $groups);
        $this->accessModel->syncUsers($newId, $users);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Report duplicated.', 'id' => $newId]);
    }

    /**
     * GET /reports/builder/tables — AJAX: whitelisted tables.
     */
    public function tables()
    {
        return $this->response->setJSON($this->engine->getAllowedTables());
    }

    /**
     * GET /reports/builder/columns/:table — AJAX: columns for a table.
     */
    public function columns(string $table)
    {
        $cols = $this->engine->getTableColumns($table);
        return $this->response->setJSON($cols);
    }

    /**
     * GET /reports/builder/meta — AJAX: full metadata for the form UI.
     */
    public function meta()
    {
        return $this->response->setJSON([
            'tables'        => ReportMeta::TABLES,
            'relationships' => ReportMeta::RELATIONSHIPS,
            'operators'     => ReportMeta::FRIENDLY_OPERATORS,
            'aggregates'    => ReportMeta::FRIENDLY_AGGREGATES,
            'scopeFields'   => ReportMeta::SCOPE_FIELDS,
            'tablesByCategory' => ReportMeta::getTablesByCategory(),
        ]);
    }

    /**
     * POST /reports/builder/all-columns — AJAX: columns for base table + related tables.
     * Expects: base_table, base_alias, joins (JSON), include_related (bool)
     */
    public function allColumns()
    {
        $baseTable      = trim($this->request->getVar('base_table') ?? '');
        $baseAlias      = trim($this->request->getVar('base_alias') ?? 't');
        $joins          = json_decode($this->request->getVar('joins') ?? '[]', true) ?: [];
        $includeRelated = (bool)($this->request->getVar('include_related') ?? false);

        $result = [];

        if ($baseTable === '') {
            return $this->response->setJSON($result);
        }

        $addTableColumns = function (string $table, string $alias) use (&$result) {
            $cols      = $this->engine->getTableColumns($table);
            $tableMeta = ReportMeta::TABLES[$table] ?? null;
            $groupName = $tableMeta['label'] ?? ($this->engine->getAllowedTables()[$table] ?? $table);

            foreach ($cols as $col) {
                if (ReportMeta::isHiddenColumn($col)) continue;

                $colMeta = ReportMeta::getColumnMeta($table, $col);
                $result[] = [
                    'value'       => "{$alias}.{$col}",
                    'label'       => $colMeta['label'],
                    'description' => $colMeta['description'] ?? '',
                    'group'       => $groupName,
                    'table'       => $table,
                    'column'      => $col,
                    'format'      => $colMeta['format'] ?? 'text',
                    'filterable'  => !empty($colMeta['filterable']),
                ];
            }
        };

        $addTableColumns($baseTable, $baseAlias);

        if ($includeRelated && empty($joins)) {
            $allTables = array_keys(ReportMeta::TABLES);
            foreach ($allTables as $table) {
                if ($table === $baseTable) continue;
                $chain = ReportMeta::resolveJoinChain($baseTable, $table);
                if (!empty($chain)) {
                    $tMeta = ReportMeta::TABLES[$table] ?? null;
                    $alias = $tMeta['alias'] ?? 'j';
                    $addTableColumns($table, $alias);
                }
            }
        } else {
            foreach ($joins as $j) {
                $jTable = trim($j['table'] ?? '');
                $jAlias = trim($j['alias'] ?? '');
                if ($jTable === '' || $jAlias === '') continue;
                $addTableColumns($jTable, $jAlias);
            }
        }

        return $this->response->setJSON($result);
    }

    /**
     * POST /reports/builder/preview — AJAX: run with current config.
     */
    public function preview()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $config = $this->buildConfigFromPost();
        $config['id'] = 0;

        $result = $this->engine->execute($config, [], ['start' => 0, 'length' => 10, 'draw' => 1]);

        return $this->jsonResponse([
            'error'   => 'No',
            'data'    => $result['rows'],
            'columns' => $this->decodeJsonField($this->request->getPost('columns')),
            'total'   => $result['recordsTotal'],
        ]);
    }

    /**
     * POST /reports/builder/search-users — AJAX: search users for access.
     */
    public function searchUsers()
    {
        $q = trim($this->request->getGet('q') ?? '');
        if (strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $users = $this->db->table('users_list')
            ->select('id, alias_name, email')
            ->like('alias_name', $q)
            ->orLike('email', $q)
            ->where('active', 1)
            ->limit(20)
            ->get()->getResultArray();

        return $this->response->setJSON($users);
    }

    // ── Helpers ──

    /**
     * Build config array from POST data.
     * Auto-generates joins from column references when no manual joins are provided.
     */
    protected function buildConfigFromPost(): array
    {
        $baseTable = trim($this->request->getPost('base_table') ?? 'leads');
        $tableMeta = ReportMeta::TABLES[$baseTable] ?? null;
        $baseAlias = trim($this->request->getPost('base_alias') ?? '') ?: ($tableMeta['alias'] ?? 't');

        $joinsRaw   = $this->request->getPost('joins') ?? '[]';
        $columnsRaw = $this->request->getPost('columns') ?? '[]';

        $joins   = $this->decodeJsonField($joinsRaw);
        $columns = $this->decodeJsonField($columnsRaw);

        if (empty($joins) && !empty($columns)) {
            $usedTables = [];
            $addAlias = function (string $field) use ($baseTable, &$usedTables) {
                $parts = explode('.', $field, 2);
                if (count($parts) === 2) {
                    $colAlias = $parts[0];
                    foreach (ReportMeta::TABLES as $tbl => $meta) {
                        if (($meta['alias'] ?? '') === $colAlias && $tbl !== $baseTable) {
                            $usedTables[$tbl] = true;
                        }
                    }
                }
            };
            foreach ($columns as $col) {
                $field = $col['field'] ?? '';
                if ($field !== '') $addAlias($field);
                foreach ($col['conditions'] ?? [] as $cond) {
                    $cf = $cond['condition_field'] ?? '';
                    if ($cf !== '') $addAlias($cf);
                }
            }

            if (!empty($usedTables)) {
                $joins   = ReportMeta::autoGenerateJoins($baseTable, array_keys($usedTables));
                $joinsRaw = json_encode($joins);
            }
        }

        $scopeField = $this->request->getPost('data_scope_field') ?: null;
        if ($scopeField === null) {
            $autoScope = (bool)($this->request->getPost('auto_scope') ?? false);
            if ($autoScope) {
                $scopeCol = ReportMeta::SCOPE_FIELDS[$baseTable] ?? null;
                if ($scopeCol) {
                    $scopeField = "{$baseAlias}.{$scopeCol}";
                }
            }
        }

        return [
            'name'             => trim($this->request->getPost('name') ?? ''),
            'description'      => trim($this->request->getPost('description') ?? ''),
            'base_table'       => $baseTable,
            'base_alias'       => $baseAlias,
            'columns'          => is_string($columnsRaw) ? $columnsRaw : json_encode($columnsRaw),
            'joins'            => is_string($joinsRaw) ? $joinsRaw : json_encode($joinsRaw),
            'filters'          => $this->request->getPost('filters') ?? '[]',
            'default_filters'  => $this->request->getPost('default_filters') ?? '[]',
            'group_by'         => $this->request->getPost('group_by') ?? '[]',
            'order_by'         => $this->request->getPost('order_by') ?? '[]',
            'chart_type'       => $this->request->getPost('chart_type') ?: null,
            'chart_config'     => $this->request->getPost('chart_config') ?? '{}',
            'data_scope_field' => $scopeField,
            'exportable'       => (int)($this->request->getPost('exportable') ?? 1),
            'status'           => 1,
        ];
    }

    /**
     * Save access from POST (groups + users).
     */
    protected function saveAccess(int $reportId): void
    {
        $groups = json_decode($this->request->getPost('access_groups') ?? '[]', true) ?: [];
        $users  = json_decode($this->request->getPost('access_users') ?? '[]', true) ?: [];

        $this->accessModel->syncGroups($reportId, $groups);
        $this->accessModel->syncUsers($reportId, $users);
    }

    /**
     * Save schedules from POST.
     */
    protected function saveSchedules(int $reportId): void
    {
        $schedules = json_decode($this->request->getPost('schedules') ?? '[]', true) ?: [];
        $ctx = $this->ctx();

        // Delete existing schedules for this report
        $this->scheduleModel->where('report_id', $reportId)->delete();

        foreach ($schedules as $s) {
            $freq = $s['frequency'] ?? '';
            if (!in_array($freq, ['daily', 'weekly', 'monthly'], true)) continue;

            $emailTo = $s['email_to'] ?? '';
            if (is_string($emailTo)) {
                $emailTo = array_filter(array_map('trim', explode(',', $emailTo)));
            }
            if (empty($emailTo)) continue;

            $this->scheduleModel->insert([
                'report_id'        => $reportId,
                'frequency'        => $freq,
                'day_of_week'      => $freq === 'weekly' ? (int)($s['day_of_week'] ?? 1) : null,
                'day_of_month'     => $freq === 'monthly' ? (int)($s['day_of_month'] ?? 1) : null,
                'send_time'        => $s['send_time'] ?? '08:00',
                'email_to'         => json_encode(array_values($emailTo)),
                'filters_snapshot' => $s['filters_snapshot'] ?? '{}',
                'status'           => (int)($s['status'] ?? 1),
                'created_by'       => $ctx['user_id'],
            ]);
        }
    }

    protected function decodeJsonField($val): array
    {
        if (is_array($val)) return $val;
        return json_decode($val ?? '[]', true) ?: [];
    }
}

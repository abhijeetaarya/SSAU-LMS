<?php

namespace Modules\Reporting\Controllers;

use App\Controllers\BaseController;
use Modules\Reporting\Models\ReportDefinitionModel;
use Modules\Reporting\Services\ReportMetadataService;
use Modules\Reporting\Services\ReportQueryBuilderService;
use Modules\Reporting\Services\ReportDefinitionValidator;
use Modules\Reporting\Services\ReportScheduleService;

class ReportingAdminController extends BaseController
{
    protected ReportDefinitionModel     $defModel;
    protected ReportMetadataService     $metaSvc;
    protected ReportQueryBuilderService $querySvc;
    protected ReportDefinitionValidator $configValidator;

    public function __construct()
    {
        $this->defModel        = new ReportDefinitionModel();
        $this->metaSvc         = new ReportMetadataService();
        $this->querySvc        = new ReportQueryBuilderService();
        $this->configValidator = new ReportDefinitionValidator($this->metaSvc);
    }

    public function index()
    {
        $this->data['pageTitle']  = 'Report Builder';
        $this->data['reports']    = $this->defModel->where('is_active', 1)->orderBy('name')->findAll();
        $this->data['activePage'] = 'reporting-builder';

        return view('Modules\Reporting\Views\admin\index', $this->data);
    }

    public function create()
    {
        $this->data['pageTitle']  = 'Create Report';
        $this->data['sources']    = $this->metaSvc->getDataSources();
        $this->data['report']     = null;
        $this->data['groups']     = $this->getAuthGroups();
        $this->data['activePage'] = 'reporting-builder';

        return view('Modules\Reporting\Views\admin\form', $this->data);
    }

    public function edit(int $id)
    {
        $report = $this->defModel->find($id);
        if (!$report) return redirect()->to('/reporting/admin')->with('error', 'Report not found.');

        $this->data['pageTitle']  = 'Edit Report';
        $this->data['sources']    = $this->metaSvc->getDataSources();
        $this->data['report']     = $report;
        $this->data['groups']     = $this->getAuthGroups();
        $this->data['activePage'] = 'reporting-builder';

        return view('Modules\Reporting\Views\admin\form', $this->data);
    }

    public function metadata()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $sourceId = (int) $this->request->getGet('source_id');
        if ($sourceId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid source'], 400);
        }

        $meta = $this->metaSvc->getFullMetadata($sourceId);

        return $this->jsonResponse([
            'error'   => 'No',
            'columns' => $meta['columns'],
            'metrics' => $meta['metrics'],
            'joins'   => $meta['joins'],
        ]);
    }

    public function preview()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data received'], 400);
        }

        $sourceId = (int) ($payload['source_id'] ?? 0);
        $source   = $this->metaSvc->getSource($sourceId);
        if (!$source) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid data source'], 400);
        }

        $colAliases     = $payload['columns'] ?? [];
        $metricAliases  = $payload['metrics'] ?? [];
        $groupByAliases = $payload['group_by'] ?? [];
        $validCols      = $this->metaSvc->validateColumns($sourceId, $colAliases);
        $validMetrics   = $this->metaSvc->validateMetrics($sourceId, $metricAliases);

        $selectedAliases  = array_column($validCols, 'column_alias');
        $missingGbAliases = array_diff($groupByAliases, $selectedAliases);
        if (!empty($missingGbAliases)) {
            $missingGbCols = $this->metaSvc->validateColumns($sourceId, $missingGbAliases);
            $validCols = array_merge($validCols, $missingGbCols);
        }

        if (empty($validCols) && empty($validMetrics)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Select at least one column or metric'], 400);
        }

        $definition = [
            'source_id' => $sourceId,
            'config'    => $payload,
        ];

        $ctx   = $this->ctx();
        $scopeApplier = null;
        if (!empty($payload['scope_field']) && $ctx['vendor_id']) {
            $resolvedField = $this->metaSvc->resolveColumnName($sourceId, $payload['scope_field']);
            if ($resolvedField) {
                $value = $ctx['vendor_id'];
                $scopeApplier = function ($builder) use ($resolvedField, $value) {
                    $builder->where($resolvedField, $value);
                };
            }
        }

        $result = $this->querySvc->execute($definition, [
            'start'  => 0,
            'length' => 50,
            'draw'   => 1,
        ], $scopeApplier);

        $headers = [];
        foreach ($validCols as $c)    $headers[] = ['alias' => $c['column_alias'], 'label' => $c['label'], 'format' => $c['format']];
        foreach ($validMetrics as $m) $headers[] = ['alias' => $m['alias'],        'label' => $m['label'], 'format' => $m['format']];

        return $this->jsonResponse([
            'error'   => 'No',
            'headers' => $headers,
            'data'    => $result['data'],
            'total'   => $result['recordsTotal'],
        ]);
    }

    public function store()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data received'], 400);
        }

        $name     = trim($payload['name'] ?? '');
        $sourceId = (int) ($payload['source_id'] ?? 0);

        if ($name === '' || $sourceId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Name and data source are required'], 400);
        }

        $ctx = $this->ctx();

        $validated = $this->validateReportConfig($payload, $sourceId);
        if ($validated['error']) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => $validated['message']], 400);
        }

        $data = [
            'name'           => $name,
            'slug'           => $this->defModel->generateSlug($name),
            'description'    => trim($payload['description'] ?? ''),
            'source_id'      => $sourceId,
            'config'         => json_encode($validated['config']),
            'created_by'     => $ctx['user_id'],
            'is_public'      => (int) ($payload['is_public'] ?? 0),
            'scope_field'    => $validated['scope_field'],
            'chart_type'     => $payload['chart_type'] ?: null,
            'chart_config'   => json_encode($validated['chart_config']),
            'exportable'     => (int) ($payload['exportable'] ?? 1),
            'allowed_groups' => json_encode($payload['allowed_groups'] ?? []),
            'allowed_users'  => json_encode($payload['allowed_users'] ?? []),
        ];

        $id = $this->defModel->insert($data);
        if (!$id) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to save report'], 500);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => 'Report saved successfully',
            'id'      => $id,
            'slug'    => $data['slug'],
        ]);
    }

    public function update(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $report = $this->defModel->find($id);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found'], 404);
        }

        $payload  = json_decode($this->request->getPost('payload') ?? '', true);
        $name     = trim($payload['name'] ?? '');
        $sourceId = (int) ($payload['source_id'] ?? 0);

        if ($name === '' || $sourceId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Name and data source are required'], 400);
        }

        $validated = $this->validateReportConfig($payload, $sourceId);
        if ($validated['error']) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => $validated['message']], 400);
        }

        $data = [
            'name'           => $name,
            'slug'           => $this->defModel->generateSlug($name, $id),
            'description'    => trim($payload['description'] ?? ''),
            'source_id'      => $sourceId,
            'config'         => json_encode($validated['config']),
            'is_public'      => (int) ($payload['is_public'] ?? 0),
            'scope_field'    => $validated['scope_field'],
            'chart_type'     => $payload['chart_type'] ?: null,
            'chart_config'   => json_encode($validated['chart_config']),
            'exportable'     => (int) ($payload['exportable'] ?? 1),
            'allowed_groups' => json_encode($payload['allowed_groups'] ?? []),
            'allowed_users'  => json_encode($payload['allowed_users'] ?? []),
        ];

        $this->defModel->update($id, $data);

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => 'Report updated successfully',
        ]);
    }

    public function delete(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $this->defModel->delete($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Report deleted']);
    }

    public function duplicate(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $report = $this->defModel->find($id);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found'], 404);
        }

        $ctx     = $this->ctx();
        $newName = $report['name'] . ' (Copy)';

        $data = [
            'name'           => $newName,
            'slug'           => $this->defModel->generateSlug($newName),
            'description'    => $report['description'],
            'source_id'      => $report['source_id'],
            'config'         => $report['config'],
            'created_by'     => $ctx['user_id'],
            'is_public'      => $report['is_public'],
            'scope_field'    => $report['scope_field'],
            'chart_type'     => $report['chart_type'],
            'chart_config'   => $report['chart_config'],
            'exportable'     => $report['exportable'],
            'allowed_groups' => $report['allowed_groups'],
            'allowed_users'  => $report['allowed_users'],
        ];

        $newId = $this->defModel->insert($data);

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => 'Report duplicated successfully',
            'id'      => $newId,
        ]);
    }

    public function searchUsers()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $q = trim($this->request->getGet('q') ?? '');
        if (strlen($q) < 2) {
            return $this->jsonResponse(['error' => 'No', 'results' => []]);
        }

        $db    = db_connect();
        $users = $db->table('users')
            ->select('id, username')
            ->groupStart()
                ->like('username', $q)
            ->groupEnd()
            ->where('active', 1)
            ->limit(20)
            ->get()->getResultArray();

        $results = array_map(fn($u) => ['id' => (int)$u['id'], 'text' => $u['username']], $users);

        return $this->jsonResponse(['error' => 'No', 'results' => $results]);
    }

    public function health()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $healthSvc = new \Modules\Reporting\Services\ReportHealthService($this->metaSvc);
        $reportIssues   = $healthSvc->diagnoseAll();
        $scheduleIssues = $healthSvc->diagnoseSchedules();

        return $this->jsonResponse([
            'error'           => 'No',
            'healthy'         => empty($reportIssues) && empty($scheduleIssues),
            'reports'         => $reportIssues,
            'schedule_issues' => $scheduleIssues,
        ]);
    }

    // ── Schedules ──────────────────────────────────────

    public function schedules()
    {
        $this->data['pageTitle']  = 'Report Schedules';
        $this->data['activePage'] = 'reporting-builder';

        $svc = new ReportScheduleService();
        $this->data['schedules']  = $svc->getAllSchedules();
        $this->data['recentRuns'] = $svc->getRecentRuns(30);

        return view('Modules\Reporting\Views\admin\schedules', $this->data);
    }

    public function scheduleForm()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getGet('id');
        $schedule = null;

        if ($id > 0) {
            $svc = new ReportScheduleService();
            $schedule = $svc->getSchedule($id);
        }

        $reports = $this->defModel->where('is_active', 1)->where('exportable', 1)->orderBy('name')->findAll();

        $html = view('Modules\Reporting\Views\admin\schedule_form', [
            'schedule' => $schedule,
            'reports'  => $reports,
        ]);

        return $this->jsonResponse(['error' => 'No', 'html' => $html]);
    }

    public function scheduleSave()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data received'], 400);
        }

        $errors = $this->configValidator->validateSchedule($payload);
        if (!empty($errors)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => implode('; ', $errors)], 400);
        }

        $reportId = (int) ($payload['report_id'] ?? 0);
        $report = $this->defModel->find($reportId);
        if (!$report) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found'], 400);
        }

        $ctx = $this->ctx();

        $data = [
            'report_id'        => $reportId,
            'frequency'        => $payload['frequency'],
            'time'             => $payload['time'],
            'timezone'         => $payload['timezone'] ?: 'Australia/Sydney',
            'day_of_week'      => ($payload['frequency'] === 'weekly') ? (int)($payload['day_of_week'] ?? 1) : null,
            'day_of_month'     => ($payload['frequency'] === 'monthly') ? (int)($payload['day_of_month'] ?? 1) : null,
            'recipients'       => json_encode($payload['recipients']),
            'recipient_groups' => json_encode($payload['recipient_groups'] ?? []),
            'export_format'    => $payload['export_format'] ?? 'xlsx',
            'user_filters'     => json_encode($payload['user_filters'] ?? []),
            'send_condition'   => $payload['send_condition'] ?? 'always',
            'max_retries'      => max(0, min(10, (int)($payload['max_retries'] ?? 2))),
            'is_enabled'       => (int) ($payload['is_enabled'] ?? 1),
            'created_by'       => $ctx['user_id'],
        ];

        $svc = new ReportScheduleService();
        $id  = (int) ($payload['id'] ?? 0);

        if ($id > 0) {
            $svc->updateSchedule($id, $data);
            return $this->jsonResponse(['error' => 'No', 'message' => 'Schedule updated']);
        }

        $newId = $svc->createSchedule($data);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Schedule created', 'id' => $newId]);
    }

    public function scheduleDelete(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $svc = new ReportScheduleService();
        $svc->deleteSchedule($id);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Schedule deleted']);
    }

    public function scheduleToggle(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $enabled = (int) $this->request->getPost('enabled');
        $svc = new ReportScheduleService();
        $svc->toggleSchedule($id, (bool) $enabled);

        return $this->jsonResponse(['error' => 'No', 'message' => $enabled ? 'Enabled' : 'Disabled']);
    }

    public function scheduleRuns(int $scheduleId)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $svc  = new ReportScheduleService();
        $runs = $svc->getRunHistory($scheduleId, 30);

        return $this->jsonResponse(['error' => 'No', 'runs' => $runs]);
    }

    public function runHistory()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $svc  = new ReportScheduleService();
        $runs = $svc->getRecentRuns(50);

        return $this->jsonResponse(['error' => 'No', 'runs' => $runs]);
    }

    protected function validateReportConfig(array $payload, int $sourceId): array
    {
        return $this->configValidator->validate($payload, $sourceId);
    }

    protected function getAuthGroups(): array
    {
        $groups = setting('AuthGroups.groups') ?? [];
        $result = [];
        foreach ($groups as $alias => $info) {
            $result[] = ['alias' => $alias, 'title' => $info['title'] ?? $alias];
        }
        return $result;
    }
}

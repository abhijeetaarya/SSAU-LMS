<?php

namespace Modules\Reporting\Controllers;

use App\Controllers\BaseController;
use Modules\Reporting\Models\ReportDefinitionModel;
use Modules\Reporting\Services\DashboardService;

class DashboardController extends BaseController
{
    protected DashboardService     $dashSvc;
    protected ReportDefinitionModel $defModel;

    public function __construct()
    {
        $this->dashSvc  = new DashboardService();
        $this->defModel = new ReportDefinitionModel();
    }

    public function index()
    {
        $ctx = $this->ctx();

        $this->data['pageTitle']    = 'Dashboards';
        $this->data['dashboards']   = $this->dashSvc->getAccessibleDashboards($ctx['user_id'], $ctx['group_name']);
        $this->data['activePage']   = 'reporting-dashboards';

        return view('Modules\Reporting\Views\dashboard\index', $this->data);
    }

    public function view(string $slug)
    {
        $dashboard = $this->dashSvc->getDashboardBySlug($slug);
        if (!$dashboard) return redirect()->to('/reporting/dashboards')->with('error', 'Dashboard not found.');

        $ctx = $this->ctx();
        if (!$this->dashSvc->canAccessDashboard($dashboard, $ctx)) {
            return redirect()->to('/reporting/dashboards')->with('error', 'Access denied.');
        }

        $widgets = $this->dashSvc->getWidgets((int)$dashboard['id']);

        $this->data['pageTitle']  = $dashboard['name'];
        $this->data['dashboard']  = $dashboard;
        $this->data['widgets']    = $widgets;
        $this->data['activePage'] = 'reporting-dashboards';

        return view('Modules\Reporting\Views\dashboard\view', $this->data);
    }

    public function widgetData(int $widgetId)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $widget = (new \Modules\Reporting\Models\DashboardWidgetModel())->find($widgetId);
        if (!$widget) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Widget not found'], 404);
        }

        $ctx = $this->ctx();
        $dashboard = $this->dashSvc->getDashboard((int)$widget['dashboard_id']);
        if (!$dashboard || !$this->dashSvc->canAccessDashboard($dashboard, $ctx)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $reportId = (int) ($widget['report_id'] ?? 0);
        if ($reportId > 0) {
            $report = $this->defModel->find($reportId);
            if (!$report || !$this->canAccessReport($report, $ctx)) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report access denied'], 403);
            }
        }

        $scopeApplier = $this->buildWidgetScopeApplier($widget, $ctx);
        $data = $this->dashSvc->renderWidgetData($widget, $scopeApplier);

        return $this->jsonResponse(array_merge(['error' => 'No'], $data));
    }

    public function create()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload) || empty(trim($payload['name'] ?? ''))) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Name is required'], 400);
        }

        $ctx = $this->ctx();

        $groups = $this->getAuthGroups();
        $allowedGroups = array_values(array_filter(
            $payload['allowed_groups'] ?? [],
            fn($g) => in_array($g, array_column($groups, 'alias'), true)
        ));

        $id = $this->dashSvc->createDashboard([
            'name'           => trim($payload['name']),
            'description'    => trim($payload['description'] ?? ''),
            'created_by'     => $ctx['user_id'],
            'is_shared'      => (int) ($payload['is_shared'] ?? 0),
            'allowed_groups' => json_encode($allowedGroups),
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Dashboard created', 'id' => $id]);
    }

    public function update(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $dashboard = $this->dashSvc->getDashboard($id);
        if (!$dashboard) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload) || empty(trim($payload['name'] ?? ''))) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Name is required'], 400);
        }

        $groups = $this->getAuthGroups();
        $allowedGroups = array_values(array_filter(
            $payload['allowed_groups'] ?? [],
            fn($g) => in_array($g, array_column($groups, 'alias'), true)
        ));

        $this->dashSvc->updateDashboard($id, [
            'name'           => trim($payload['name']),
            'description'    => trim($payload['description'] ?? ''),
            'is_shared'      => (int) ($payload['is_shared'] ?? 0),
            'allowed_groups' => json_encode($allowedGroups),
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Dashboard updated']);
    }

    public function delete(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $this->dashSvc->deleteDashboard($id);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Dashboard deleted']);
    }

    public function addWidget()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data received'], 400);
        }

        $dashboardId = (int) ($payload['dashboard_id'] ?? 0);
        $reportId    = (int) ($payload['report_id'] ?? 0);
        $widgetType  = $payload['widget_type'] ?? 'chart';

        if ($dashboardId <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Dashboard ID required'], 400);
        }

        if (!in_array($widgetType, ['chart', 'table', 'kpi'], true)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid widget type'], 400);
        }

        if ($reportId > 0) {
            $report = $this->defModel->find($reportId);
            if (!$report) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Report not found'], 400);
            }
        }

        $widgetConfig = $payload['config'] ?? [];

        $id = $this->dashSvc->addWidget([
            'dashboard_id' => $dashboardId,
            'report_id'    => $reportId ?: null,
            'widget_type'  => $widgetType,
            'title'        => trim($payload['title'] ?? ''),
            'config'       => json_encode($widgetConfig),
            'width'        => max(1, min(12, (int) ($payload['width'] ?? 6))),
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget added', 'id' => $id]);
    }

    public function updateWidget(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        if (empty($payload)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data received'], 400);
        }

        $data = [];
        if (isset($payload['title']))       $data['title'] = trim($payload['title']);
        if (isset($payload['width']))        $data['width'] = max(1, min(12, (int) $payload['width']));
        if (isset($payload['widget_type']))  $data['widget_type'] = $payload['widget_type'];
        if (isset($payload['config']))       $data['config'] = json_encode($payload['config']);
        if (isset($payload['report_id']))    $data['report_id'] = (int)$payload['report_id'] ?: null;

        $this->dashSvc->updateWidget($id, $data);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget updated']);
    }

    public function deleteWidget(int $id)
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $this->dashSvc->deleteWidget($id);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget removed']);
    }

    public function reorderWidgets()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $payload = json_decode($this->request->getPost('payload') ?? '', true);
        $dashboardId = (int) ($payload['dashboard_id'] ?? 0);
        $widgetIds   = $payload['widget_ids'] ?? [];

        if ($dashboardId <= 0 || empty($widgetIds)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid data'], 400);
        }

        $this->dashSvc->reorderWidgets($dashboardId, array_map('intval', $widgetIds));
        return $this->jsonResponse(['error' => 'No', 'message' => 'Order saved']);
    }

    public function dashboardForm()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $id = (int) $this->request->getGet('id');
        $dashboard = $id > 0 ? $this->dashSvc->getDashboard($id) : null;

        return view('Modules\Reporting\Views\dashboard\dashboard_form', [
            'dashboard' => $dashboard,
            'groups'    => $this->getAuthGroups(),
        ]);
    }

    public function widgetForm()
    {
        if ($denied = $this->isAjaxCall()) return $denied;

        $dashboardId = (int) $this->request->getGet('dashboard_id');
        $widgetId    = (int) $this->request->getGet('id');

        $widget = $widgetId > 0
            ? (new \Modules\Reporting\Models\DashboardWidgetModel())->find($widgetId)
            : null;

        $ctx = $this->ctx();
        $reports = $this->defModel->getAccessibleReports($ctx['user_id'], $ctx['group_name']);

        return view('Modules\Reporting\Views\dashboard\widget_form', [
            'widget'       => $widget,
            'dashboard_id' => $dashboardId,
            'reports'      => $reports,
        ]);
    }

    protected function buildWidgetScopeApplier(array $widget, array $ctx): ?callable
    {
        $reportId = (int) ($widget['report_id'] ?? 0);
        if ($reportId <= 0) return null;

        $report = $this->defModel->find($reportId);
        if (!$report) return null;

        $metaSvc = new \Modules\Reporting\Services\ReportMetadataService();
        $sourceId = (int) $report['source_id'];
        $source = $metaSvc->getSource($sourceId);

        if ($source && $source['table_name'] === 'leads') {
            $visibilitySvc = new \Modules\Leads\Services\LeadVisibilityService();
            return function ($builder) use ($visibilitySvc, $ctx) {
                $visibilitySvc->apply($builder, $ctx);
            };
        }

        $scopeAlias = $report['scope_field'] ?? '';
        if ($scopeAlias === '') return null;
        if (in_array($ctx['group_name'], ['superadmin', 'manager', 'admin', 'account'], true)) return null;

        $resolvedField = $metaSvc->resolveColumnName($sourceId, $scopeAlias);
        if (!$resolvedField) return null;

        return function ($builder) use ($resolvedField, $ctx) {
            $builder->where($resolvedField, $ctx['user_id']);
        };
    }

    protected function canAccessReport(array $report, array $ctx): bool
    {
        if ((int) ($report['is_active'] ?? 0) === 0) return false;
        if ((int) ($report['is_public'] ?? 0) === 1) return true;
        if ((int) ($report['created_by'] ?? 0) === $ctx['user_id']) return true;

        $groups = json_decode($report['allowed_groups'] ?? '[]', true) ?: [];
        if (in_array($ctx['group_name'], $groups, true)) return true;

        $users = json_decode($report['allowed_users'] ?? '[]', true) ?: [];
        if (in_array($ctx['user_id'], $users)) return true;

        return false;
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

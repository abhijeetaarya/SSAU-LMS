<?php

namespace Modules\Dashboard\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Dashboard\Services\DashboardService;
use Modules\Dashboard\Services\WidgetRendererService;
use Modules\Dashboard\Services\WidgetAccessService;
use Modules\Dashboard\Services\WidgetFilterService;
use Modules\Master\Models\Dashboard\DashboardWidgetModel;
use Modules\Master\Models\Dashboard\DashboardUserLayoutModel;

class DashboardController extends BaseController
{
    protected DashboardService       $dashService;
    protected WidgetRendererService  $renderer;
    protected WidgetAccessService    $accessService;
    protected WidgetFilterService    $filterService;
    protected DashboardWidgetModel   $widgetModel;
    protected DashboardUserLayoutModel $layoutModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->dashService   = new DashboardService();
        $this->renderer      = new WidgetRendererService();
        $this->accessService = new WidgetAccessService();
        $this->filterService = new WidgetFilterService();
        $this->widgetModel   = new DashboardWidgetModel();
        $this->layoutModel   = new DashboardUserLayoutModel();
    }

    /**
     * Main dashboard page - loads widget skeletons, then AJAX fills them.
     */
    public function index()
    {
        $slug        = $this->request->getGet('board');
        $ctx         = $this->ctx();
        $userGroupId = $ctx['user_group_id'] ?? 0;
        $dashboard   = $this->dashService->resolveDashboard($slug, $userGroupId);

        if (!$dashboard) {
            return view('Modules\Dashboard\Views\index', array_merge($this->data, [
                'title'      => 'Dashboard',
                'dashboard'  => null,
                'dashboards' => [],
                'widgets'    => [],
                'globalFilters' => [],
            ]));
        }

        $userId        = $ctx['user_id'];

        $widgets       = $this->dashService->getWidgetsForUser($dashboard['id'], $userGroupId, $userId);
        $dashboards    = $this->dashService->getAvailableDashboards($userGroupId);
        $globalFilters = $this->filterService->getGlobalFilters($dashboard['id']);

        return view('Modules\Dashboard\Views\index', array_merge($this->data, [
            'title'         => $dashboard['title'] ?? 'Dashboard',
            'dashboard'     => $dashboard,
            'dashboards'    => $dashboards,
            'widgets'       => $widgets,
            'globalFilters' => $globalFilters,
        ]));
    }

    /**
     * Standalone vendor dashboard demo for presentations and stakeholder reviews.
     */
    public function vendorDemo()
    {
        $this->data['title'] = 'Vendor Productivity Demo';

        $this->data['demoMetrics'] = [
            ['label' => 'Total Leads',       'value' => 148, 'delta' => '+12 this week',    'icon' => 'fas fa-users',         'tone' => 'primary'],
            ['label' => 'New Today',         'value' => 11,  'delta' => 'Fast-moving queue', 'icon' => 'fas fa-bolt',          'tone' => 'info'],
            ['label' => 'Follow Up Due',     'value' => 19,  'delta' => '7 overdue',        'icon' => 'fas fa-phone-volume', 'tone' => 'warning'],
            ['label' => 'Hot Leads',         'value' => 24,  'delta' => 'High close intent', 'icon' => 'fas fa-fire',         'tone' => 'danger'],
            ['label' => 'Closed This Month', 'value' => 17,  'delta' => '11.5% close rate', 'icon' => 'fas fa-circle-check', 'tone' => 'success'],
        ];

        $this->data['demoPipeline'] = [
            ['label' => 'New',       'count' => 32, 'tone' => 'primary'],
            ['label' => 'Contacted', 'count' => 28, 'tone' => 'info'],
            ['label' => 'Follow Up', 'count' => 36, 'tone' => 'warning'],
            ['label' => 'Quoted',    'count' => 21, 'tone' => 'secondary'],
            ['label' => 'Won',       'count' => 17, 'tone' => 'success'],
            ['label' => 'Lost',      'count' => 14, 'tone' => 'danger'],
        ];

        $this->data['demoActions'] = [
            ['label' => 'Overdue follow-ups', 'count' => 7,  'tone' => 'danger',  'detail' => 'Needs immediate callback'],
            ['label' => "Today's callbacks",  'count' => 12, 'tone' => 'warning', 'detail' => 'Scheduled for today'],
            ['label' => 'Stale leads',        'count' => 9,  'tone' => 'dark',    'detail' => 'No touch in 5+ days'],
            ['label' => 'New assignments',    'count' => 6,  'tone' => 'info',    'detail' => 'First response pending'],
        ];

        $this->data['demoUrgentRows'] = [
            ['lead_ref' => 'LD-1042', 'customer' => 'Ava Brown',     'stage' => 'Follow Up', 'next_action' => 'Today 11:30 AM',   'reason' => 'Quote discussed, waiting callback', 'owner' => 'Mia Chen'],
            ['lead_ref' => 'LD-1036', 'customer' => 'Noah Wilson',   'stage' => 'Hot Lead',  'next_action' => 'Overdue by 1 day',  'reason' => 'Requested revised finance option', 'owner' => 'Liam Patel'],
            ['lead_ref' => 'LD-1028', 'customer' => 'Oliver Smith',  'stage' => 'Quoted',    'next_action' => 'Today 4:00 PM',    'reason' => 'Quote expires this week',         'owner' => 'Mia Chen'],
            ['lead_ref' => 'LD-1015', 'customer' => 'Charlotte Lee', 'stage' => 'New',       'next_action' => 'Within 2 hours',   'reason' => 'Fresh web enquiry',                'owner' => 'Jake Tran'],
            ['lead_ref' => 'LD-1009', 'customer' => 'Isla Martin',   'stage' => 'Stale',     'next_action' => 'No touch in 6 days','reason' => 'Needs reactivation attempt',       'owner' => 'Jake Tran'],
        ];

        return view('Modules\Dashboard\Views\vendor_demo', $this->data);
    }

    /**
     * AJAX: Load a single widget's rendered HTML.
     */
    public function loadWidget()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $widgetId = (int) $this->request->getPost('widget_id');
        $filters  = $this->request->getPost('filters') ?? [];

        $widget = $this->widgetModel->find($widgetId);
        if (!$widget) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Widget not found'], 404);
        }

        // Decode JSON
        if (is_string($widget['data_source'] ?? null)) {
            $widget['data_source'] = json_decode($widget['data_source'], true) ?? [];
        }
        if (is_string($widget['config_json'] ?? null)) {
            $widget['config_json'] = json_decode($widget['config_json'], true) ?? [];
        }

        // Check access
        $ctx         = $this->ctx();
        $userGroupId = $ctx['user_group_id'] ?? 0;
        if (!$this->accessService->canAccess($widgetId, $userGroupId, $ctx['user_id'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $result = $this->renderer->render($widget, $filters, $ctx);

        return $this->jsonResponse([
            'error' => 'No',
            'html'  => $result['html'],
        ]);
    }

    /**
     * AJAX: Save user's layout preferences (sort order, hidden widgets).
     */
    public function saveLayout()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboardId = (int) $this->request->getPost('dashboard_id');
        $items       = $this->request->getPost('items') ?? [];
        $userId      = $this->currentUser->id;

        $this->layoutModel->saveLayout($userId, $dashboardId, $items);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Layout saved']);
    }

    /**
     * AJAX: Get widgets available to add (hidden or not yet in user layout).
     */
    public function availableWidgets()
    {
        $dashboardId = (int) $this->request->getGet('dashboard_id');
        if (!$dashboardId) {
            return $this->response->setJSON(['status' => false, 'widgets' => []]);
        }

        $ctx         = $this->ctx();
        $userGroupId = $ctx['user_group_id'] ?? 0;
        $userId      = $ctx['user_id'];

        // All active widgets for this dashboard
        $allWidgets = $this->widgetModel->getWidgetsByDashboard($dashboardId, true);

        // Preload access rules in one query instead of N+1
        $widgetIds = array_column($allWidgets, 'id');
        $this->accessService->preloadAccessRules($widgetIds);

        // Filter by access
        $accessible = [];
        foreach ($allWidgets as $w) {
            if (!$this->accessService->canAccess((int) $w['id'], $userGroupId, $userId)) {
                continue;
            }
            $accessible[] = $w;
        }

        // User's hidden widgets
        $userLayout = $this->layoutModel->getUserLayout($userId, $dashboardId);
        $hiddenIds  = [];
        $visibleIds = [];
        foreach ($userLayout as $lo) {
            if (!empty($lo['is_hidden'])) {
                $hiddenIds[] = (int) $lo['widget_id'];
            } else {
                $visibleIds[] = (int) $lo['widget_id'];
            }
        }

        // Available = accessible widgets that are hidden by user
        $available = [];
        foreach ($accessible as $w) {
            $wid = (int) $w['id'];
            if (in_array($wid, $hiddenIds)) {
                $available[] = [
                    'id'          => $wid,
                    'title'       => $w['title'],
                    'widget_type' => $w['widget_type'],
                    'chart_type'  => $w['chart_type'] ?? null,
                    'icon'        => $w['icon'] ?? null,
                    'color'       => $w['color'] ?? null,
                    'width'       => $w['width'] ?? 'col-md-4',
                ];
            }
        }

        return $this->response->setJSON(['status' => true, 'widgets' => $available]);
    }

    /**
     * AJAX: Add (unhide) a widget to user's dashboard.
     */
    public function addWidget()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboardId = (int) $this->request->getPost('dashboard_id');
        $widgetId    = (int) $this->request->getPost('widget_id');
        $userId      = $this->currentUser->id;

        // Find existing layout record
        $existing = $this->layoutModel
            ->where(['user_id' => $userId, 'dashboard_id' => $dashboardId, 'widget_id' => $widgetId])
            ->first();

        if ($existing) {
            $this->layoutModel->update($existing['id'], ['is_hidden' => 0, 'sort_order' => 0]);
        } else {
            $this->layoutModel->insert([
                'user_id'      => $userId,
                'dashboard_id' => $dashboardId,
                'widget_id'    => $widgetId,
                'is_hidden'    => 0,
                'sort_order'   => 0,
            ]);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Widget added']);
    }

    /**
     * AJAX: Toggle widget visibility for user.
     */
    public function toggleWidget()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboardId = (int) $this->request->getPost('dashboard_id');
        $widgetId    = (int) $this->request->getPost('widget_id');
        $hidden      = (int) $this->request->getPost('hidden');
        $userId      = $this->currentUser->id;

        $existing = $this->layoutModel
            ->where(['user_id' => $userId, 'dashboard_id' => $dashboardId, 'widget_id' => $widgetId])
            ->first();

        if ($existing) {
            $this->layoutModel->update($existing['id'], ['is_hidden' => $hidden]);
        } else {
            $this->layoutModel->insert([
                'user_id'      => $userId,
                'dashboard_id' => $dashboardId,
                'widget_id'    => $widgetId,
                'is_hidden'    => $hidden,
                'sort_order'   => 999,
            ]);
        }

        return $this->jsonResponse(['error' => 'No']);
    }
}

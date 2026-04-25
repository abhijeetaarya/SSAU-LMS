<?php

namespace Modules\Heatpump\Dashboard\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Dashboard\Services\DashboardService;
use Modules\Dashboard\Services\WidgetRendererService;
use Modules\Dashboard\Services\WidgetAccessService;
use Modules\Dashboard\Services\WidgetFilterService;
use Modules\Master\Models\Dashboard\DashboardWidgetModel;
use Modules\Master\Models\Dashboard\DashboardUserLayoutModel;

/**
 * Heatpump Dashboard Controller
 *
 * Reuses the existing dynamic widget system (DashboardService,
 * WidgetRendererService, etc.) but forces the "heatpump" dashboard board.
 */
class HpDashboardController extends HpBaseController
{
    /** Dashboard slug used to resolve the heatpump board */
    private const BOARD_SLUG = 'heatpump';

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
     * Main heatpump dashboard page.
     */
    public function index()
    {
        $ctx         = $this->ctx();
        $userGroupId = $ctx['user_group_id'] ?? 0;
        $dashboard   = $this->dashService->resolveDashboard(self::BOARD_SLUG, $userGroupId);

        if (! $dashboard) {
            return view('Modules\Dashboard\Views\index', array_merge($this->data, [
                'title'         => 'Heatpump Dashboard',
                'dashboard'     => null,
                'dashboards'    => [],
                'widgets'       => [],
                'globalFilters' => [],
                'dashBaseUrl'   => 'hp/dashboard',
            ]));
        }

        $userId        = $ctx['user_id'];
        $widgets       = $this->dashService->getWidgetsForUser($dashboard['id'], $userGroupId, $userId);
        $dashboards    = $this->dashService->getAvailableDashboards();
        $globalFilters = $this->filterService->getGlobalFilters($dashboard['id']);

        return view('Modules\Dashboard\Views\index', array_merge($this->data, [
            'title'         => $dashboard['title'] ?? 'Heatpump Dashboard',
            'dashboard'     => $dashboard,
            'dashboards'    => $dashboards,
            'widgets'       => $widgets,
            'globalFilters' => $globalFilters,
            'dashBaseUrl'   => 'hp/dashboard',
        ]));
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
        if (! $widget) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Widget not found'], 404);
        }

        if (is_string($widget['data_source'] ?? null)) {
            $widget['data_source'] = json_decode($widget['data_source'], true) ?? [];
        }
        if (is_string($widget['config_json'] ?? null)) {
            $widget['config_json'] = json_decode($widget['config_json'], true) ?? [];
        }

        $ctx         = $this->ctx();
        $userGroupId = $ctx['user_group_id'] ?? 0;

        if (! $this->accessService->canAccess($widgetId, $userGroupId, $ctx['user_id'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied'], 403);
        }

        $result = $this->renderer->render($widget, $filters, $ctx);

        return $this->jsonResponse([
            'error' => 'No',
            'html'  => $result['html'],
        ]);
    }

    /**
     * AJAX: Save user's layout preferences.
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
     * AJAX: Get widgets available to add.
     */
    public function availableWidgets()
    {
        $dashboardId = (int) $this->request->getGet('dashboard_id');
        if (! $dashboardId) {
            return $this->response->setJSON(['status' => false, 'widgets' => []]);
        }

        $ctx         = $this->ctx();
        $userGroupId = $ctx['user_group_id'] ?? 0;
        $userId      = $ctx['user_id'];

        $allWidgets = $this->widgetModel->getWidgetsByDashboard($dashboardId, true);

        $accessible = [];
        foreach ($allWidgets as $w) {
            $hasRules = $this->accessService->widgetHasAccessRules($w['id']);
            if ($hasRules && ! $this->accessService->canAccess($w['id'], $userGroupId, $userId)) {
                continue;
            }
            $accessible[] = $w;
        }

        $userLayout = $this->layoutModel->getUserLayout($userId, $dashboardId);
        $hiddenIds  = [];
        foreach ($userLayout as $lo) {
            if (! empty($lo['is_hidden'])) {
                $hiddenIds[] = (int) $lo['widget_id'];
            }
        }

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
     * AJAX: Add (unhide) a widget.
     */
    public function addWidget()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $dashboardId = (int) $this->request->getPost('dashboard_id');
        $widgetId    = (int) $this->request->getPost('widget_id');
        $userId      = $this->currentUser->id;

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
     * AJAX: Toggle widget visibility.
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

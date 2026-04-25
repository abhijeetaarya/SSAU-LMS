<?php

namespace Modules\Dashboard\Services;

use Modules\Master\Models\Dashboard\DashboardModel;
use Modules\Master\Models\Dashboard\DashboardWidgetModel;
use Modules\Master\Models\Dashboard\DashboardUserLayoutModel;
use Modules\Master\Models\Dashboard\DashboardGroupDefaultModel;

class DashboardService
{
    protected DashboardModel             $dashboardModel;
    protected DashboardWidgetModel       $widgetModel;
    protected DashboardUserLayoutModel   $layoutModel;
    protected WidgetAccessService        $accessService;
    protected DashboardGroupDefaultModel $groupDefaultModel;

    public function __construct()
    {
        $this->dashboardModel    = new DashboardModel();
        $this->widgetModel       = new DashboardWidgetModel();
        $this->layoutModel       = new DashboardUserLayoutModel();
        $this->accessService     = new WidgetAccessService();
        $this->groupDefaultModel = new DashboardGroupDefaultModel();
    }

    /**
     * Get all dashboards accessible to current user.
     * Dashboards with no group assignments are treated as public.
     */
    public function getAvailableDashboards(int $userGroupId = 0): array
    {
        if ($userGroupId > 0) {
            return $this->dashboardModel->getVisibleDashboardsForGroup($userGroupId);
        }

        return $this->dashboardModel->getActiveDashboards();
    }

    /**
     * Resolve which dashboard to show.
     * Priority: visible slug -> visible group default -> visible global default -> first visible active.
     */
    public function resolveDashboard(?string $slug = null, int $userGroupId = 0): ?array
    {
        $availableDashboards = $this->getAvailableDashboards($userGroupId);

        if ($slug) {
            $dash = $userGroupId > 0
                ? $this->dashboardModel->findVisibleDashboardBySlug($slug, $userGroupId)
                : $this->dashboardModel->where(['slug' => $slug, 'is_active' => 1])->first();

            if ($dash) {
                return $dash;
            }
        }

        if ($userGroupId > 0) {
            $dashId = $this->groupDefaultModel->getDefaultForGroup($userGroupId);
            if ($dashId) {
                $dash = $this->dashboardModel->findVisibleDashboardById($dashId, $userGroupId);
                if ($dash) {
                    return $dash;
                }
            }
        }

        $defaultDash = $this->dashboardModel->getDefaultDashboard();
        if ($defaultDash) {
            foreach ($availableDashboards as $dash) {
                if ((int) ($dash['id'] ?? 0) === (int) ($defaultDash['id'] ?? 0)) {
                    return $dash;
                }
            }
        }

        return $availableDashboards[0] ?? null;
    }

    /**
     * Get widgets for a dashboard, filtered by user access and layout.
     */
    public function getWidgetsForUser(int $dashboardId, int $userGroupId, int $userId): array
    {
        $allWidgets    = $this->widgetModel->getWidgetsByDashboard($dashboardId);
        $allowedIds    = $this->accessService->getAccessibleWidgetIds($userGroupId, $userId);
        $userLayout    = $this->layoutModel->getUserLayout($userId, $dashboardId);
        $layoutMap     = array_column($userLayout, null, 'widget_id');

        $widgets = [];
        foreach ($allWidgets as $w) {
            $hasAccessRules = $this->accessService->widgetHasAccessRules($w['id']);
            if ($hasAccessRules && !in_array($w['id'], $allowedIds)) {
                continue;
            }

            if (isset($layoutMap[$w['id']])) {
                $lo = $layoutMap[$w['id']];
                if (!empty($lo['is_hidden'])) {
                    continue;
                }
                $w['sort_order'] = $lo['sort_order'];
                if (!empty($lo['width'])) {
                    $w['width'] = $lo['width'];
                }
                if (!empty($lo['height'])) {
                    $w['_gs_h'] = $lo['height'];
                }
                if (isset($lo['gs_x']) && $lo['gs_x'] !== null) {
                    $w['_gs_x'] = (int) $lo['gs_x'];
                }
                if (isset($lo['gs_y']) && $lo['gs_y'] !== null) {
                    $w['_gs_y'] = (int) $lo['gs_y'];
                }
            }

            if (is_string($w['data_source'] ?? null)) {
                $w['data_source'] = json_decode($w['data_source'], true) ?? [];
            }
            if (is_string($w['config_json'] ?? null)) {
                $w['config_json'] = json_decode($w['config_json'], true) ?? [];
            }

            $widgets[] = $w;
        }

        usort($widgets, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return $widgets;
    }
}

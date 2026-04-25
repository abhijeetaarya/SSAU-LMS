<?php

namespace Modules\Dashboard\Services;

use Modules\Master\Models\Dashboard\DashboardWidgetAccessModel;

class WidgetAccessService
{
    protected DashboardWidgetAccessModel $model;

    /** @var array<int,bool>|null Cached: widget_id => has rules */
    protected ?array $rulesCache = null;

    /** @var array|null Cached accessible widget IDs */
    protected ?array $accessibleCache = null;

    public function __construct()
    {
        $this->model = new DashboardWidgetAccessModel();
    }

    /**
     * Get all widget IDs this user/group can access.
     */
    public function getAccessibleWidgetIds(int $userGroupId, int $userId): array
    {
        if ($this->accessibleCache === null) {
            $this->accessibleCache = $this->model->getAccessibleWidgetIds($userGroupId, $userId);
        }
        return $this->accessibleCache;
    }

    /**
     * Preload which widgets have access rules (single query for all widgets).
     * Call this before looping over widgets to avoid N+1 queries.
     */
    public function preloadAccessRules(array $widgetIds): void
    {
        if (empty($widgetIds)) {
            $this->rulesCache = [];
            return;
        }

        $results = $this->model
            ->select('widget_id')
            ->distinct()
            ->whereIn('widget_id', $widgetIds)
            ->findAll();

        $hasRules = [];
        foreach ($results as $row) {
            $hasRules[(int) $row['widget_id']] = true;
        }

        $this->rulesCache = [];
        foreach ($widgetIds as $id) {
            $this->rulesCache[(int) $id] = isset($hasRules[(int) $id]);
        }
    }

    /**
     * Check if a specific widget has any access rules defined.
     * If no rules exist, widget is considered public.
     */
    public function widgetHasAccessRules(int $widgetId): bool
    {
        if ($this->rulesCache !== null && array_key_exists($widgetId, $this->rulesCache)) {
            return $this->rulesCache[$widgetId];
        }
        return $this->model->where('widget_id', $widgetId)->countAllResults() > 0;
    }

    /**
     * Check if a specific user can access a widget.
     */
    public function canAccess(int $widgetId, int $userGroupId, int $userId): bool
    {
        if (!$this->widgetHasAccessRules($widgetId)) {
            return true;
        }
        $ids = $this->getAccessibleWidgetIds($userGroupId, $userId);
        return in_array($widgetId, $ids);
    }
}

<?php

namespace Modules\Reporting\Services;

use Modules\Reporting\Models\RowActionModel;
use Modules\Reporting\Models\ReportDefinitionModel;

class DrillDownService
{
    protected RowActionModel        $actionModel;
    protected ReportMetadataService $metaSvc;

    public function __construct(
        ?RowActionModel $actionModel = null,
        ?ReportMetadataService $metaSvc = null
    ) {
        $this->actionModel = $actionModel ?? new RowActionModel();
        $this->metaSvc     = $metaSvc ?? new ReportMetadataService();
    }

    public function getActionsForReport(array $report, array $availableColumns, ?string $userGroup = null): array
    {
        $sourceId = (int) ($report['source_id'] ?? 0);
        $actions = $this->actionModel->getActionsForSource($sourceId);

        $availableAliases = array_column($availableColumns, 'alias');
        if (empty($availableAliases)) {
            $availableAliases = array_column($availableColumns, 'column_alias');
        }

        $filtered = [];
        foreach ($actions as $action) {
            $requiredCols = is_string($action['required_columns'] ?? null)
                ? (json_decode($action['required_columns'], true) ?: [])
                : ($action['required_columns'] ?? []);

            if (!empty($requiredCols)) {
                $missing = array_diff($requiredCols, $availableAliases);
                if (!empty($missing)) continue;
            }

            if (!empty($action['required_permission']) && $userGroup !== null) {
                if (!$this->hasPermission($userGroup, $action['required_permission'])) {
                    continue;
                }
            }

            $filtered[] = [
                'action_key'       => $action['action_key'],
                'label'            => $action['label'],
                'url_template'     => $action['url_template'],
                'icon'             => $action['icon'],
                'target'           => $action['target'],
                'required_columns' => $requiredCols,
            ];
        }

        return $filtered;
    }

    public function resolveActionUrl(string $urlTemplate, array $row): string
    {
        return preg_replace_callback('/\{(\w+)\}/', function ($matches) use ($row) {
            $alias = $matches[1];
            $value = $row[$alias] ?? '';
            return urlencode((string)$value);
        }, $urlTemplate);
    }

    public function resolveActionsForRow(array $actions, array $row): array
    {
        $resolved = [];
        foreach ($actions as $action) {
            $resolved[] = [
                'action_key' => $action['action_key'],
                'label'      => $action['label'],
                'url'        => $this->resolveActionUrl($action['url_template'], $row),
                'icon'       => $action['icon'],
                'target'     => $action['target'],
            ];
        }
        return $resolved;
    }

    public function buildDrillDownFilters(array $report, array $row, array $groupByColumns): array
    {
        $filters = [];
        foreach ($groupByColumns as $alias) {
            $value = $row[$alias] ?? null;
            if ($value !== null) {
                $filters[$alias] = $value;
            }
        }
        return $filters;
    }

    public function getRowAction(int $id): ?array
    {
        return $this->actionModel->find($id);
    }

    public function saveRowAction(array $data): int
    {
        if (!empty($data['id'])) {
            $this->actionModel->update($data['id'], $data);
            return (int) $data['id'];
        }
        return $this->actionModel->insert($data);
    }

    public function deleteRowAction(int $id): bool
    {
        return $this->actionModel->delete($id) !== false;
    }

    public function getActionsForSource(int $sourceId): array
    {
        return $this->actionModel->getActionsForSource($sourceId);
    }

    protected function hasPermission(string $userGroup, string $permission): bool
    {
        $adminGroups = ['superadmin', 'manager', 'admin', 'developer'];
        if (in_array($userGroup, $adminGroups, true)) return true;

        try {
            $acl = service('acl');
            return $acl ? $acl->hasPermission($permission) : false;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

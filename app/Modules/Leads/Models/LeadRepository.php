<?php

namespace Modules\Leads\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Config\LeadColumns;
use Modules\Leads\Services\LeadFilterService;
use Modules\Leads\Services\LeadVisibilityService;

/**
 * LeadRepository
 *
 * Goals:
 * - Centralize lead list query building (SELECT/JOIN/visibility/filters/order)
 * - Keep controllers thin
 * - Avoid leaking HTTP/session concepts into query builder (controllers pass ctx & params)
 *
 * Note:
 * - Column definitions live in Config\LeadColumns::$columns (select/db/join/searchable/orderable, etc.)
 */
class LeadRepositoryAAAA
{
    protected BaseConnection $db;
    protected LeadColumns $cfg;

    public function __construct(?BaseConnection $db = null, ?LeadColumns $cfg = null)
    {
        $this->db  = $db ?? db_connect();
        $this->cfg = $cfg ?? new LeadColumns();
    }

    /**
     * Internal always-selected fields (for internal logic/use).
     */
    protected function baseInternalSelects(): array
    {
        return [
            'l.id AS _id',                 // always useful
            'l.rep_id AS _rep_id',
            'l.sales_rep_id AS _sales_rep_id',
            'l.vendor_id AS _vendor_id',
            'l.feedback AS _feedback',
            'l.output AS _output',
            'l.reason AS _reason',
        ];
    }

    /**
     * Resolve allowed columns based ONLY on admin DB config
     * then apply saved view (if selected).
     *
     * @param array      $ctx     (expects group_name)
     * @param array|null $viewRow saved view row (can be null)
     *
     * @return array list of allowed column keys
     */
    public function resolveAllowedKeys(array $ctx, ?array $viewRow): array
    {
        $roleName = strtolower($ctx['group_name'] ?? '');
        $roleId   = $this->getRoleIdByName($roleName);

        // If no group or role, nothing allowed
        if (!$roleId) {
            return [];
        }

        // 1) Load admin-configured columns for the role
        $dbCols = $this->db->table('role_lead_view_columns')
            ->select('column_key')
            ->where('role_id', $roleId)
            ->where('list_key', 'all_leads')   // adjust if you add per-list configs
            ->orderBy('position', 'ASC')
            ->get()
            ->getResultArray();

        $roleAllowed = array_column($dbCols, 'column_key');

        // If admin has not configured anything, return empty
        if (empty($roleAllowed)) {
            return [];
        }

        // 2) If no saved view, return role allowed columns
        if (!$viewRow) {
            return $roleAllowed;
        }

        // 3) Apply saved view filter (user-selected subset)
        $viewCols = json_decode($viewRow['column_keys'] ?? '[]', true);
        if (!is_array($viewCols) || empty($viewCols)) {
            return $roleAllowed;
        }

        // Keep only columns allowed by role
        $safe = array_values(array_intersect($viewCols, $roleAllowed));

        return !empty($safe) ? $safe : $roleAllowed;
    }

    /**
     * Create a base builder with dynamic SELECT + JOIN for the given column keys.
     * This is the main performance lever: only join/compute what is shown.
     *
     * @param array $keys column keys (from allowedKeys)
     *
     * @return BaseBuilder
     */
    public function builderForColumns(array $keys): BaseBuilder
    {
        $selects = $this->baseInternalSelects();
        $joins   = [];

        foreach ($keys as $key) {
            $col = $this->cfg->columns[$key] ?? null;
            if (!$col) {
                continue;
            }

            if (!empty($col['select'])) {
                $selects[] = $col['select'];
            }

            if (!empty($col['join'])) {
                $joinSpec = $col['join'];

                // Single join: ['table t', 't.id = l.x', 'left']
                if (isset($joinSpec[0]) && is_string($joinSpec[0])) {
                    $jKey = implode('|', $joinSpec);
                    $joins[$jKey] = $joinSpec;
                }
                // Multiple joins: [ ['t1', 'cond', 'left'], ['t2', 'cond', 'left'] ]
                elseif (is_array($joinSpec)) {
                    foreach ($joinSpec as $j) {
                        if (!is_array($j) || empty($j[0]) || empty($j[1])) {
                            continue;
                        }
                        $jKey = implode('|', $j);
                        $joins[$jKey] = $j;
                    }
                }
            }
        }

        // de-dup selects (important)
        $selects = array_values(array_unique($selects));

        $builder = $this->db->table('leads l')
            ->select(implode(', ', $selects), false);

        foreach ($joins as $j) {
            $builder->join($j[0], $j[1], $j[2] ?? 'left');
        }

        return $builder;
    }

    /**
     * Apply role visibility scoping (vendor/agent/sales_rep/admin/etc).
     *
     * @param BaseBuilder $builder
     * @param array       $ctx
     *
     * @return BaseBuilder
     */
    public function applyVisibility(BaseBuilder $builder, array $ctx): BaseBuilder
    {
        return (new LeadVisibilityService())->apply($builder, $ctx);
    }

    /**
     * Apply QueryBuilder rules (saved view rules or advanced rules).
     *
     * @param BaseBuilder   $builder
     * @param array         $ctx
     * @param array|null    $rules  query builder rule array
     *
     * @return BaseBuilder
     */
    public function applyRules(BaseBuilder $builder, array $ctx, ?array $rules): BaseBuilder
    {
        if (empty($rules) || empty($rules['rules'])) {
            return $builder;
        }

        $roleSlug = (string)($ctx['group_name'] ?? '');

        return (new LeadFilterService($roleSlug))->apply($builder, $rules);
    }

    /**
     * Apply safe ordering using DataTables order payload.
     *
     * DataTables columns are usually:
     *  0 = S.No
     *  1 = actions
     *  2.. = columns in the selected view (allowedKeys in same order)
     *
     * @param BaseBuilder $builder
     * @param array       $orderPayload
     * @param array       $allowedKeys
     *
     * @return BaseBuilder
     */
    public function applyOrdering(BaseBuilder $builder, array $orderPayload, array $allowedKeys): BaseBuilder
    {
        $idx = (int)($orderPayload['column'] ?? 0);
        $dir = (($orderPayload['dir'] ?? 'desc') === 'asc') ? 'asc' : 'desc';

        // Ignore S.No and Action (0,1)
        if ($idx < 2) {
            return $builder->orderBy('l.id', 'desc');
        }

        $realIndex = $idx - 2;
        $key       = $allowedKeys[$realIndex] ?? 'id';
        $col       = $this->cfg->columns[$key] ?? null;

        if ($col && !empty($col['orderable'])) {
            $orderDb = $col['order_db'] ?? $col['db'] ?? null;
            if ($orderDb) {
                return $builder->orderBy($orderDb, $dir);
            }
        }

        return $builder->orderBy('l.id', 'desc');
    }

    /**
     * Pre-compute searchable DB columns for filter closure (perf).
     *
     * @param array $allowedKeys
     *
     * @return array
     */
    public function searchableDbColumns(array $allowedKeys): array
    {
        $out = [];

        foreach ($allowedKeys as $key) {
            $col = $this->cfg->columns[$key] ?? null;
            if (!$col) {
                continue;
            }
            if (empty($col['searchable'])) {
                continue;
            }

            $db = $col['search_db'] ?? $col['db'] ?? null;
            if (!$db) {
                continue;
            }

            $out[] = $db;
        }

        // de-dup
        $out = array_values(array_unique($out));

        return $out;
    }

    /**
     * Resolve role ID for a given role (group) name.
     *
     * Adjust table/column names if your auth groups table is different.
     *
     * @param string $roleName
     *
     * @return int
     */
    protected function getRoleIdByName(string $roleName): int
    {
        if ($roleName === '') {
            return 0;
        }

        $row = $this->db->table('groups')
            ->select('id')
            ->where('name', $roleName)
            ->get()
            ->getRowArray();

        return (int)($row['id'] ?? 0);
    }
}
<?php

namespace Modules\Dashboard\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

/**
 * WidgetQueryService
 *
 * Builds and executes dynamic queries from widget data_source JSON config.
 * Enforces security by whitelisting allowed tables, fields, and operators.
 */
class WidgetQueryService
{
    protected BaseConnection $db;

    // ── Security: allowed tables that can be queried ──
    protected array $allowedTables = [
        'leads',
		'tbl_sale_lead',
		'tbl_lead_source', 
		'tbl_lead_sub_source',
        'vendor', 
		'tbl_follow_up', 
		'users_list', 
		'groups',
        'tbl_installer', 
		'tbl_solar_rebate', 'tbl_rebate_type',
    ];

    // ── Security: allowed operators in WHERE conditions ──
    protected array $allowedOperators = [
        '=', '!=', '<>', '>', '>=', '<', '<=',
        'LIKE', 'NOT LIKE', 'IN', 'NOT IN',
        'IS NULL', 'IS NOT NULL', 'BETWEEN',
    ];

    // ── Security: blocked patterns in field names ──
    protected array $blockedPatterns = [
        'DROP', 'DELETE', 'TRUNCATE', 'ALTER', 'INSERT', 'UPDATE',
        'EXEC', 'EXECUTE', '--', ';', '/*',
    ];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Execute a widget's data_source config and return results.
     *
     * @param array $dataSource  The decoded data_source JSON
     * @param array $filters     Runtime filter values
     * @param array $ctx         User context for visibility
     * @return array
     */
    public function execute(array $dataSource, array $filters = [], array $ctx = []): array
    {
        $table = $dataSource['table'] ?? null;
        if (!$table || !$this->isTableAllowed($table)) {
            return [];
        }

        $alias = $dataSource['alias'] ?? substr($table, 0, 1);
        $builder = $this->db->table("{$table} AS {$alias}");

        // Joins
        $this->applyJoins($builder, $dataSource['joins'] ?? []);

        // Select
        $select = $dataSource['select'] ?? '*';
        if (is_array($select)) {
            $select = implode(', ', array_filter(array_map([$this, 'sanitizeField'], $select)));
        }
        $builder->select($select, false);

        // Where conditions (supports AND/OR logic)
        $condLogic = strtoupper($dataSource['cond_logic'] ?? 'AND');
        $this->applyWhereConditions($builder, $dataSource['where'] ?? [], $condLogic);

        // Apply widget-level filters
        if (!empty($dataSource['filter_defs']) && $filters) {
            $filterService = new WidgetFilterService();
            $filterService->applyFilters($builder, $dataSource['filter_defs'], $filters);
        }

        // Apply lead visibility if querying leads table
        if (in_array($table, ['leads']) && !empty($ctx)) {
            $visibility = new \Modules\Leads\Services\LeadVisibilityService();
            $visibility->apply($builder, $ctx);
        }

        // Group by
        if (!empty($dataSource['group_by'])) {
            $groups = is_array($dataSource['group_by']) ? $dataSource['group_by'] : [$dataSource['group_by']];
            foreach ($groups as $g) {
                $builder->groupBy($this->sanitizeField($g));
            }
        }

        // Order by
        if (!empty($dataSource['order_by'])) {
            foreach ((array) $dataSource['order_by'] as $ob) {
                $field = $this->sanitizeField($ob['field'] ?? $ob[0] ?? '');
                $dir   = strtoupper($ob['dir'] ?? $ob[1] ?? 'ASC');
                if ($field && in_array($dir, ['ASC', 'DESC'])) {
                    $builder->orderBy($field, $dir);
                }
            }
        }

        // Limit
        $limit = (int) ($dataSource['limit'] ?? 0);
        if ($limit > 0) {
            $builder->limit($limit);
        }
        return $builder->get()->getResultArray();
    }

    /**
     * Execute and return a single aggregate value (for summary cards).
     */
    public function executeAggregate(array $dataSource, array $filters = [], array $ctx = [])
    {
        $rows = $this->execute($dataSource, $filters, $ctx);
        if (empty($rows)) return 0;

        $row = $rows[0] ?? [];
        // Return first value from first row
        return reset($row) ?? 0;
    }

    protected function applyJoins(BaseBuilder $builder, array $joins): void
    {
        foreach ($joins as $join) {
            $jTable = $join['table'] ?? '';
            $jOn    = $join['on'] ?? '';
            $jType  = $join['type'] ?? 'LEFT';
            $jAlias = $join['alias'] ?? '';

            if (!$this->isTableAllowed($jTable) || empty($jOn)) {
                continue;
            }

            $tbl = $jAlias ? "{$jTable} AS {$jAlias}" : $jTable;
            $builder->join($tbl, $jOn, strtoupper($jType));
        }
    }

    protected function applyWhereConditions(BaseBuilder $builder, array $conditions, string $logic = 'AND'): void
    {
        $useOr = ($logic === 'OR');
        $method = $useOr ? 'orWhere' : 'where';

        foreach ($conditions as $i => $cond) {
            $field = $this->sanitizeField($cond['field'] ?? '');
            $op    = strtoupper(trim($cond['operator'] ?? '='));
            $value = $cond['value'] ?? null;

            if (!$field || !in_array($op, $this->allowedOperators)) {
                continue;
            }

            // Resolve date presets like {{this_month}}, {{last_week}} etc.
            $resolved = $this->resolveDatePreset($value);
            if ($resolved !== null) {
                // Date preset always becomes a BETWEEN range
                $op = 'BETWEEN';
                $value = $resolved['start'] . '..' . $resolved['end'];
            }

            if ($op === 'IS NULL') {
                $builder->$method("{$field} IS NULL", null, false);
            } elseif ($op === 'IS NOT NULL') {
                $builder->$method("{$field} IS NOT NULL", null, false);
            } elseif (in_array($op, ['IN', 'NOT IN'])) {
                $vals = is_array($value) ? $value : explode(',', (string) $value);
                $vals = array_map('trim', $vals);
                if ($op === 'IN') {
                    $useOr ? $builder->orWhereIn($field, $vals) : $builder->whereIn($field, $vals);
                } else {
                    $useOr ? $builder->orWhereNotIn($field, $vals) : $builder->whereNotIn($field, $vals);
                }
            } elseif ($op === 'BETWEEN') {
                // Support "start..end" or "start,end" format
                if (is_string($value) && str_contains($value, '..')) {
                    $vals = explode('..', $value, 2);
                } else {
                    $vals = is_array($value) ? $value : explode(',', (string) $value);
                }
                if (count($vals) === 2) {
                    $builder->$method("{$field} >=", trim($vals[0]));
                    $builder->where("{$field} <=", trim($vals[1]));
                }
            } elseif (in_array($op, ['LIKE', 'NOT LIKE'])) {
                $builder->like($field, $value, 'both', null, $op === 'NOT LIKE');
            } else {
                $builder->$method("{$field} {$op}", $value);
            }
        }
    }

    /**
     * Resolve date preset tokens like {{this_month}} to start/end date range.
     * Returns null if value is not a preset.
     */
    protected function resolveDatePreset($value): ?array
    {
        if (!is_string($value) || !preg_match('/^\{\{(\w+)\}\}$/', trim($value), $m)) {
            return null;
        }

        $preset = $m[1];
        $today  = date('Y-m-d');
        $now    = new \DateTime();

        return match ($preset) {
            'today'          => ['start' => $today, 'end' => $today],
            'yesterday'      => ['start' => date('Y-m-d', strtotime('-1 day')), 'end' => date('Y-m-d', strtotime('-1 day'))],
            'this_week'      => ['start' => $now->modify('monday this week')->format('Y-m-d'), 'end' => (new \DateTime())->modify('sunday this week')->format('Y-m-d')],
            'last_week'      => ['start' => (new \DateTime())->modify('monday last week')->format('Y-m-d'), 'end' => (new \DateTime())->modify('sunday last week')->format('Y-m-d')],
            'this_month'     => ['start' => date('Y-m-01'), 'end' => date('Y-m-t')],
            'last_month'     => ['start' => date('Y-m-01', strtotime('first day of last month')), 'end' => date('Y-m-t', strtotime('last day of last month'))],
            'this_quarter'   => $this->quarterRange(0),
            'last_quarter'   => $this->quarterRange(-1),
            'this_year'      => ['start' => date('Y-01-01'), 'end' => date('Y-12-31')],
            'last_year'      => ['start' => date('Y-01-01', strtotime('-1 year')), 'end' => date('Y-12-31', strtotime('-1 year'))],
            'last_15_days'   => ['start' => date('Y-m-d', strtotime('-14 days')), 'end' => $today],
            'last_4_weeks'   => ['start' => date('Y-m-d', strtotime('-27 days')), 'end' => $today],
            'last_7_days'    => ['start' => date('Y-m-d', strtotime('-6 days')), 'end' => $today],
            'last_30_days'   => ['start' => date('Y-m-d', strtotime('-29 days')), 'end' => $today],
            'last_90_days'   => ['start' => date('Y-m-d', strtotime('-89 days')), 'end' => $today],
            default          => null,
        };
    }

    protected function quarterRange(int $offset): array
    {
        $month = (int) date('n');
        $year  = (int) date('Y');
        $q     = (int) ceil($month / 3) + $offset;
        if ($q < 1) { $q += 4; $year--; }
        elseif ($q > 4) { $q -= 4; $year++; }
        $startMonth = ($q - 1) * 3 + 1;
        $endMonth   = $startMonth + 2;
        return [
            'start' => sprintf('%04d-%02d-01', $year, $startMonth),
            'end'   => date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $endMonth))),
        ];
    }

    protected function isTableAllowed(string $table): bool
    {
        $table = strtolower(trim($table));
        foreach ($this->blockedPatterns as $p) {
            if (stripos($table, $p) !== false) return false;
        }
        return in_array($table, array_map('strtolower', $this->allowedTables));
    }

    protected function sanitizeField(string $field): string
    {
        $field = trim($field);
        foreach ($this->blockedPatterns as $p) {
            if (stripos($field, $p) !== false) return '';
        }
        // Allow: word chars, dots, underscores, parens (for functions like COUNT), spaces, commas, AS
        if (!preg_match('/^[a-zA-Z0-9_.*(),\s`\'\"]+$/u', $field)) {
            return '';
        }
        return $field;
    }

    /**
     * Add extra tables to the whitelist at runtime.
     */
    public function addAllowedTables(array $tables): self
    {
        $this->allowedTables = array_merge($this->allowedTables, $tables);
        return $this;
    }
}

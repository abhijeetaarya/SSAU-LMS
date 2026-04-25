<?php

namespace Modules\Report\Libraries;

use CodeIgniter\Database\BaseConnection;

class ReportEngine
{
    protected BaseConnection $db;

    /**
     * Whitelisted base tables the admin can build reports on.
     */
    public const ALLOWED_TABLES = [
        'leads'                    => 'Leads',
        'tbl_sale_lead'            => 'Sale Lead',
        'tbl_lead_deposit_detail'  => 'Payment Records',
        'tbl_lead_product_detail'  => 'Lead Products',
        'tbl_lead_system_detail'   => 'Lead System Detail',
        'tbl_lead_cost_detail'     => 'Lead Costs',
        'tbl_lead_applied_rebate'  => 'Applied Rebates',
        'tbl_lead_stc_detail'      => 'STC Detail',
        'tbl_case_status'          => 'Case Status',
        'tbl_lead_source'          => 'Lead Source',
        'tbl_lead_sub_source'      => 'Lead Sub Source',
        'tbl_lead_remarks'         => 'Lead Remarks',
        'tbl_boi_follow_up'        => 'BOI Follow Up',
        //'tbl_complaint_tickets'    => 'Complaints',
        'tbl_follow_up'            => 'Follow Ups',
        'tbl_lead_tasks'           => 'Lead Tasks',
        //'tbl_invoice'              => 'Invoices',
        //'tbl_invoice_payment'      => 'Invoice Payments',
        //'quotation'                => 'Quotations',
        'vendor'                   => 'Vendors',
        'users_list'               => 'Users',
        'tbl_installer'            => 'Installers',
        'tbl_attention'            => 'Attention',
    ];

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Get whitelisted tables list.
     */
    public function getAllowedTables(): array
    {
        return self::ALLOWED_TABLES;
    }

    /**
     * Get columns for a whitelisted table.
     */
    public function getTableColumns(string $table): array
    {
        if (!isset(self::ALLOWED_TABLES[$table])) {
            return [];
        }
        return $this->db->getFieldNames($table);
    }

    /**
     * Execute a report and return results.
     *
     * @param array $config     Report config row (with decoded JSON fields)
     * @param array $userFilters  Filter values submitted by user
     * @param array $dtParams   DataTable params (start, length, order, search, draw)
     * @param array|null $scope   ['field' => 'l.sales_rep_id', 'value' => 123] for data scoping
     * @return array ['rows', 'recordsTotal', 'recordsFiltered', 'summary', 'draw']
     */
    public function execute(array $config, array $userFilters = [], array $dtParams = [], ?array $scope = null): array
    {
        $columns  = $this->decodeJson($config, 'columns');
        $joins    = $this->decodeJson($config, 'joins');
        $filters  = $this->decodeJson($config, 'filters');
        $defaults = $this->decodeJson($config, 'default_filters');
        $groupBy  = $this->decodeJson($config, 'group_by');
        $orderBy  = $this->decodeJson($config, 'order_by');

        $baseTable = $config['base_table'] ?? 'leads';
        $baseAlias = $config['base_alias'] ?? 't';

        if (!isset(self::ALLOWED_TABLES[$baseTable])) {
            return ['rows' => [], 'recordsTotal' => 0, 'recordsFiltered' => 0, 'summary' => [], 'draw' => 0];
        }

        // --- Build SELECT ---
        $selectParts = [];
        $summaryParts = [];
        $colMap = []; // index => field expression for DataTable ordering
        $exprMap = []; // alias => raw SQL expression (for percentage references)

        // First pass: build all non-percentage columns
        foreach ($columns as $i => $col) {
            $format = $col['format'] ?? 'text';
            if ($format === 'percentage') {
                continue; // processed in second pass
            }

            $alias = $col['alias'] ?? ('col_' . $i);

            if ($format === 'formula') {
                $formula = trim($col['formula'] ?? '');
                if ($formula !== '') {
                    $selectParts[] = "({$formula}) AS `{$alias}`";
                    $summaryParts[] = "({$formula}) AS `{$alias}`";
                    $exprMap[$alias] = "({$formula})";
                }
                $colMap[$i] = $alias;
                continue;
            }

            $field = $col['field'] ?? '';
            $agg   = strtoupper($col['aggregate'] ?? '');

            if ($agg && in_array($agg, ['COUNT', 'SUM', 'AVG', 'MIN', 'MAX'], true)) {
                $condExpr = $this->buildConditionExpr($col);
                if ($condExpr !== null) {
                    $thenVal = ($agg === 'COUNT') ? '1' : (($field !== '') ? $field : '1');
                    $expr = "{$agg}(CASE WHEN {$condExpr} THEN {$thenVal} END)";
                } else {
                    $aggField = ($field !== '') ? $field : '*';
                    $expr = "{$agg}({$aggField})";
                }
                $selectParts[] = "{$expr} AS `{$alias}`";
                $summaryParts[] = "{$expr} AS `{$alias}`";
                $exprMap[$alias] = $expr;
            } else {
                if ($field === '') continue;
                $selectParts[] = "{$field} AS `{$alias}`";
                $exprMap[$alias] = $field;
            }
            $colMap[$i] = $alias;
        }

        // Second pass: percentage columns referencing other column aliases
        foreach ($columns as $i => $col) {
            $format = $col['format'] ?? 'text';
            if ($format !== 'percentage') continue;

            $alias    = $col['alias'] ?? ('col_' . $i);
            $numAlias = $col['pct_numerator'] ?? '';
            $denAlias = $col['pct_denominator'] ?? '';

            if ($numAlias !== '' && $denAlias !== '' && isset($exprMap[$numAlias], $exprMap[$denAlias])) {
                $expr = "ROUND({$exprMap[$numAlias]} * 100.0 / NULLIF({$exprMap[$denAlias]}, 0), 2)";
                $selectParts[] = "{$expr} AS `{$alias}`";
                $summaryParts[] = "{$expr} AS `{$alias}`";
            }
            $colMap[$i] = $alias;
        }

        if (empty($selectParts)) {
            return ['rows' => [], 'recordsTotal' => 0, 'recordsFiltered' => 0, 'summary' => [], 'draw' => 0];
        }

        // --- Helper to build base query ---
        $buildQuery = function (string $select) use ($baseTable, $baseAlias, $joins, $defaults, $filters, $userFilters, $groupBy, $scope) {
            $builder = $this->db->table("{$baseTable} {$baseAlias}");
            $builder->select($select, false);

            // Joins
            foreach ($joins as $j) {
                $jTable = ($j['table'] ?? '') . ' ' . ($j['alias'] ?? '');
                $jOn    = $j['on'] ?? '';
                $jType  = $j['type'] ?? 'left';
                if ($jTable && $jOn && isset(self::ALLOWED_TABLES[trim($j['table'] ?? '')])) {
                    $builder->join(trim($jTable), $jOn, $jType);
                }
            }

            // Default WHERE conditions
            foreach ($defaults as $df) {
                $field = $df['field'] ?? '';
                $op    = strtoupper(trim($df['operator'] ?? '='));
                $val   = $df['value'] ?? '';
                if ($field === '') continue;

                if ($op === 'IS NOT NULL' || $op === 'IS NULL') {
                    $builder->where("{$field} {$op}", null, false);
                } else {
                    $builder->where("{$field} {$op}", $val);
                }
            }

            // Data scope
            if ($scope && !empty($scope['field']) && !empty($scope['value'])) {
                $builder->where($scope['field'], $scope['value']);
            }

            // User-submitted filters
            $this->applyUserFilters($builder, $filters, $userFilters);

            // GROUP BY
            if (!empty($groupBy)) {
                foreach ($groupBy as $gb) {
                    $builder->groupBy($gb);
                }
            }

            return $builder;
        };

        // --- Total count (no search) ---
        if (!empty($groupBy)) {
            // Use COUNT(*) wrapper instead of loading all rows into memory
            $subQuery = $buildQuery(implode(', ', $selectParts))->getCompiledSelect();
            $recordsTotal = (int) ($this->db->query("SELECT COUNT(*) AS cnt FROM ({$subQuery}) AS grouped_count")->getRow()->cnt ?? 0);
        } else {
            $countBuilder = $buildQuery('COUNT(*) AS cnt');
            $recordsTotal = (int)($countBuilder->get()->getRowArray()['cnt'] ?? 0);
        }

        // --- Data query ---
        $dataBuilder = $buildQuery(implode(', ', $selectParts));

        // DataTable search (global)
        $dtSearch = trim($dtParams['search']['value'] ?? '');
        if ($dtSearch !== '') {
            $searchFields = [];
            foreach ($columns as $col) {
                $agg = strtoupper($col['aggregate'] ?? '');
                $field = $col['field'] ?? '';
                $fmt = $col['format'] ?? '';
                if (!$agg && $field !== '' && $fmt !== 'percentage' && $fmt !== 'formula') {
                    $searchFields[] = $field;
                }
            }
            if (!empty($searchFields)) {
                $dataBuilder->groupStart();
                foreach ($searchFields as $si => $sf) {
                    if ($si === 0) $dataBuilder->like($sf, $dtSearch);
                    else $dataBuilder->orLike($sf, $dtSearch);
                }
                $dataBuilder->groupEnd();
            }
        }

        // Filtered count
        if (!empty($groupBy)) {
            $filteredBuilder = $buildQuery(implode(', ', $selectParts));
            if ($dtSearch !== '' && !empty($searchFields)) {
                $filteredBuilder->groupStart();
                foreach ($searchFields as $si => $sf) {
                    if ($si === 0) $filteredBuilder->like($sf, $dtSearch);
                    else $filteredBuilder->orLike($sf, $dtSearch);
                }
                $filteredBuilder->groupEnd();
            }
            // Use COUNT(*) wrapper instead of loading all rows into memory
            $filteredSub = $filteredBuilder->getCompiledSelect();
            $recordsFiltered = (int) ($this->db->query("SELECT COUNT(*) AS cnt FROM ({$filteredSub}) AS filtered_count")->getRow()->cnt ?? 0);
        } else {
            $recordsFiltered = $recordsTotal;
        }

        // DataTable ordering
        if (!empty($dtParams['order'])) {
            foreach ($dtParams['order'] as $ord) {
                $colIdx = (int)($ord['column'] ?? 0);
                $dir    = ($ord['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
                if (isset($colMap[$colIdx])) {
                    $dataBuilder->orderBy($colMap[$colIdx], $dir);
                }
            }
        } elseif (!empty($orderBy)) {
            foreach ($orderBy as $ob) {
                $dataBuilder->orderBy($ob['field'] ?? 'id', $ob['dir'] ?? 'ASC');
            }
        }

        // Pagination
        $length = (int)($dtParams['length'] ?? 25);
        $start  = (int)($dtParams['start'] ?? 0);
        if ($length > 0) {
            $dataBuilder->limit($length, $start);
        }

        $rows = $dataBuilder->get()->getResultArray();

        // --- Summary row (grand totals for aggregated columns) ---
        $summary = [];
        if (!empty($summaryParts)) {
            // Build a query without GROUP BY to get grand totals
            $sumBuilder = $this->db->table("{$baseTable} {$baseAlias}");
            $sumBuilder->select(implode(', ', $summaryParts), false);

            foreach ($joins as $j) {
                $jTable = ($j['table'] ?? '') . ' ' . ($j['alias'] ?? '');
                $jOn    = $j['on'] ?? '';
                $jType  = $j['type'] ?? 'left';
                if ($jTable && $jOn && isset(self::ALLOWED_TABLES[trim($j['table'] ?? '')])) {
                    $sumBuilder->join(trim($jTable), $jOn, $jType);
                }
            }

            foreach ($defaults as $df) {
                $field = $df['field'] ?? '';
                $op    = strtoupper(trim($df['operator'] ?? '='));
                $val   = $df['value'] ?? '';
                if ($field === '') continue;

                if ($op === 'IS NOT NULL' || $op === 'IS NULL') {
                    $sumBuilder->where("{$field} {$op}", null, false);
                } else {
                    $sumBuilder->where("{$field} {$op}", $val);
                }
            }

            if ($scope && !empty($scope['field']) && !empty($scope['value'])) {
                $sumBuilder->where($scope['field'], $scope['value']);
            }

            $this->applyUserFilters($sumBuilder, $filters, $userFilters);

            $summary = $sumBuilder->get()->getRowArray() ?? [];
        }

        return [
            'rows'            => $rows,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => !empty($groupBy) ? $recordsFiltered : $recordsTotal,
            'summary'         => $summary,
            'draw'            => (int)($dtParams['draw'] ?? 1),
        ];
    }

    /**
     * Execute report without pagination for export.
     */
    public function executeForExport(array $config, array $userFilters = [], ?array $scope = null): array
    {
        $result = $this->execute($config, $userFilters, ['start' => 0, 'length' => 0], $scope);
        // Re-run without limit
        $columns  = $this->decodeJson($config, 'columns');
        $joins    = $this->decodeJson($config, 'joins');
        $defaults = $this->decodeJson($config, 'default_filters');
        $filters  = $this->decodeJson($config, 'filters');
        $groupBy  = $this->decodeJson($config, 'group_by');
        $orderBy  = $this->decodeJson($config, 'order_by');

        $baseTable = $config['base_table'] ?? 'leads';
        $baseAlias = $config['base_alias'] ?? 't';

        $selectParts = [];
        $exprMap = [];
        foreach ($columns as $i => $col) {
            $format = $col['format'] ?? 'text';
            if ($format === 'percentage') continue;

            $alias = $col['alias'] ?? ('col_' . $i);

            if ($format === 'formula') {
                $formula = trim($col['formula'] ?? '');
                if ($formula !== '') {
                    $selectParts[] = "({$formula}) AS `{$alias}`";
                    $exprMap[$alias] = "({$formula})";
                }
                continue;
            }

            $field = $col['field'] ?? '';
            $agg   = strtoupper($col['aggregate'] ?? '');
            if ($agg && in_array($agg, ['COUNT', 'SUM', 'AVG', 'MIN', 'MAX'], true)) {
                $condExpr = $this->buildConditionExpr($col);
                if ($condExpr !== null) {
                    $thenVal = ($agg === 'COUNT') ? '1' : (($field !== '') ? $field : '1');
                    $expr = "{$agg}(CASE WHEN {$condExpr} THEN {$thenVal} END)";
                } else {
                    $aggField = ($field !== '') ? $field : '*';
                    $expr = "{$agg}({$aggField})";
                }
                $selectParts[] = "{$expr} AS `{$alias}`";
                $exprMap[$alias] = $expr;
            } else {
                if ($field === '') continue;
                $selectParts[] = "{$field} AS `{$alias}`";
                $exprMap[$alias] = $field;
            }
        }

        foreach ($columns as $i => $col) {
            if (($col['format'] ?? 'text') !== 'percentage') continue;
            $alias    = $col['alias'] ?? ('col_' . $i);
            $numAlias = $col['pct_numerator'] ?? '';
            $denAlias = $col['pct_denominator'] ?? '';
            if ($numAlias !== '' && $denAlias !== '' && isset($exprMap[$numAlias], $exprMap[$denAlias])) {
                $selectParts[] = "ROUND({$exprMap[$numAlias]} * 100.0 / NULLIF({$exprMap[$denAlias]}, 0), 2) AS `{$alias}`";
            }
        }

        $builder = $this->db->table("{$baseTable} {$baseAlias}");
        $builder->select(implode(', ', $selectParts), false);

        foreach ($joins as $j) {
            $jTable = ($j['table'] ?? '') . ' ' . ($j['alias'] ?? '');
            $jOn    = $j['on'] ?? '';
            $jType  = $j['type'] ?? 'left';
            if ($jTable && $jOn && isset(self::ALLOWED_TABLES[trim($j['table'] ?? '')])) {
                $builder->join(trim($jTable), $jOn, $jType);
            }
        }

        foreach ($defaults as $df) {
            $field = $df['field'] ?? '';
            $op    = strtoupper(trim($df['operator'] ?? '='));
            $val   = $df['value'] ?? '';
            if ($field === '') continue;

            if ($op === 'IS NOT NULL' || $op === 'IS NULL') {
                $builder->where("{$field} {$op}", null, false);
            } else {
                $builder->where("{$field} {$op}", $val);
            }
        }

        if ($scope && !empty($scope['field']) && !empty($scope['value'])) {
            $builder->where($scope['field'], $scope['value']);
        }

        $this->applyUserFilters($builder, $filters, $userFilters);

        if (!empty($groupBy)) {
            foreach ($groupBy as $gb) {
                $builder->groupBy($gb);
            }
        }

        if (!empty($orderBy)) {
            foreach ($orderBy as $ob) {
                $builder->orderBy($ob['field'] ?? 'id', $ob['dir'] ?? 'ASC');
            }
        }

        // Safety limit to prevent memory exhaustion on large exports
        $builder->limit(10000);

        return [
            'rows'    => $builder->get()->getResultArray(),
            'columns' => $columns,
        ];
    }

    /**
     * Apply user-submitted filter values to the query builder.
     */
    protected function applyUserFilters($builder, array $filterDefs, array $userFilters): void
    {
        foreach ($filterDefs as $fDef) {
            $key   = $fDef['key'] ?? '';
            $field = $fDef['field'] ?? '';
            $type  = $fDef['type'] ?? 'text';

            if ($key === '' || $field === '' || !isset($userFilters[$key])) {
                continue;
            }

            $val = $userFilters[$key];

            switch ($type) {
                case 'date_range':
                    $from = trim($val['from'] ?? ($val[0] ?? ''));
                    $to   = trim($val['to'] ?? ($val[1] ?? ''));
                    if ($from !== '') {
                        $builder->where("{$field} >=", $from);
                    }
                    if ($to !== '') {
                        $builder->where("{$field} <=", $to);
                    }
                    break;

                case 'select':
                    $val = trim((string)$val);
                    if ($val !== '') {
                        $builder->where($field, $val);
                    }
                    break;

                case 'multi_select':
                    if (is_array($val) && !empty($val)) {
                        $builder->whereIn($field, $val);
                    }
                    break;

                case 'text':
                    $val = trim((string)$val);
                    if ($val !== '') {
                        $builder->like($field, $val);
                    }
                    break;
            }
        }
    }

    /**
     * Build a SQL condition expression from column condition config.
     * Returns null if no condition is defined.
     */
    protected function buildConditionExpr(array $col): ?string
    {
        $allowedOps = ['=', '!=', '>', '<', '>=', '<=', 'LIKE', 'NOT LIKE'];

        // Multi-condition format
        $conditions = $col['conditions'] ?? [];
        if (is_string($conditions)) {
            $conditions = json_decode($conditions, true) ?: [];
        }

        if (!empty($conditions) && is_array($conditions)) {
            $parts = [];
            foreach ($conditions as $cond) {
                $f  = trim($cond['condition_field'] ?? '');
                $op = trim($cond['condition_operator'] ?? '=');
                $v  = $cond['condition_value'] ?? '';
                if ($f === '' || $v === '') continue;
                if (!in_array(strtoupper($op), $allowedOps, true)) continue;
                $parts[] = "{$f} {$op} " . $this->db->escape($v);
            }
            if (empty($parts)) return null;

            $joined = [];
            foreach ($parts as $idx => $part) {
                if ($idx === 0) {
                    $joined[] = $part;
                } else {
                    $join = strtoupper(trim($conditions[$idx]['condition_join'] ?? 'AND'));
                    if (!in_array($join, ['AND', 'OR'], true)) $join = 'AND';
                    $joined[] = "{$join} {$part}";
                }
            }
            return implode(' ', $joined);
        }

        // Legacy single-condition format
        $condField = trim($col['condition_field'] ?? '');
        $condOp    = trim($col['condition_operator'] ?? '=');
        $condVal   = $col['condition_value'] ?? '';

        if ($condField === '' || $condVal === '') {
            return null;
        }

        if (!in_array(strtoupper($condOp), $allowedOps, true)) {
            return null;
        }

        $escaped = $this->db->escape($condVal);
        return "{$condField} {$condOp} {$escaped}";
    }

    /**
     * Safely decode a JSON config field.
     */
    protected function decodeJson(array $config, string $key): array
    {
        $val = $config[$key] ?? '[]';
        if (is_array($val)) return $val;
        $decoded = json_decode($val, true);
        return is_array($decoded) ? $decoded : [];
    }
}

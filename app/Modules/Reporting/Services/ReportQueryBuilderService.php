<?php

namespace Modules\Reporting\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

class ReportQueryBuilderService
{
    protected BaseConnection       $db;
    protected ReportMetadataService $metaSvc;
    protected int $activeSourceId = 0;

    protected const ALLOWED_OPERATORS = [
        '=', '!=', '>', '<', '>=', '<=',
        'LIKE', 'NOT LIKE', 'IN', 'NOT IN',
        'IS NULL', 'IS NOT NULL',
    ];

    protected const ALLOWED_AGGREGATES = ['COUNT', 'SUM', 'AVG', 'MIN', 'MAX'];

    public function __construct(?BaseConnection $db = null, ?ReportMetadataService $metaSvc = null)
    {
        $this->db      = $db ?? db_connect();
        $this->metaSvc = $metaSvc ?? new ReportMetadataService();
    }

    /**
     * Execute a report from a definition config and return DataTable-compatible results.
     *
     * @param array      $definition  rpt_definitions row with decoded config
     * @param array      $dtParams    DataTable server-side params (draw, start, length, order, search)
     * @param callable|null $scopeApplier  Closure that applies visibility rules to the builder
     * @return array     ['data', 'recordsTotal', 'recordsFiltered', 'draw']
     */
    public function execute(array $definition, array $dtParams = [], ?callable $scopeApplier = null, array $userFilters = []): array
    {
        $config   = ReportConfigNormalizer::decodeAndNormalize($definition['config'] ?? '{}');
        $sourceId = (int) ($definition['source_id'] ?? 0);
        $this->activeSourceId = $sourceId;
        $source   = $this->metaSvc->getSource($sourceId);

        if (!$source) {
            return $this->emptyResult($dtParams);
        }

        // Use list_columns for display, falling back to columns for legacy
        $columnAliases = !empty($config['list_columns']) ? $config['list_columns'] : ($config['columns'] ?? []);
        $selectedColumns = $this->metaSvc->validateColumns($sourceId, $columnAliases);
        $selectedMetrics = $this->metaSvc->validateMetrics($sourceId, $config['metrics'] ?? []);

        // Auto-include group_by columns that weren't explicitly selected
        $groupByAliases    = $config['group_by'] ?? [];
        $selectedAliases   = array_column($selectedColumns, 'column_alias');
        $missingGbAliases  = array_diff($groupByAliases, $selectedAliases);
        if (!empty($missingGbAliases)) {
            $missingGbCols = $this->metaSvc->validateColumns($sourceId, $missingGbAliases);
            $selectedColumns = array_merge($selectedColumns, $missingGbCols);
        }

        if (empty($selectedColumns) && empty($selectedMetrics)) {
            return $this->emptyResult($dtParams);
        }

        // Separate formula metrics from non-formula
        $directMetrics  = array_filter($selectedMetrics, fn($m) => $m['metric_type'] !== 'formula');
        $formulaMetrics = array_filter($selectedMetrics, fn($m) => $m['metric_type'] === 'formula');

        // Build SELECT parts
        $selectParts = [];
        $colMap      = [];
        $aliasMap    = [];
        $idx         = 0;

        foreach ($selectedColumns as $col) {
            $selectParts[] = "{$col['column_name']} AS `{$col['column_alias']}`";
            $colMap[$idx]  = $col['column_alias'];
            $aliasMap[$col['column_alias']] = $col['column_name'];
            $idx++;
        }

        foreach ($directMetrics as $metric) {
            $expr = $this->buildMetricExpression($metric);
            $selectParts[] = "{$expr} AS `{$metric['alias']}`";
            $colMap[$idx]  = $metric['alias'];
            $aliasMap[$metric['alias']] = $expr;
            $idx++;
        }

        if (empty($selectParts)) {
            return $this->emptyResult($dtParams);
        }

        // Resolve joins — include explicitly selected + auto-detect from columns, filters, user filters
        $joinIds = $config['joins'] ?? [];
        $allJoinsForSource = $this->metaSvc->getJoinsForSource($sourceId);
        $neededTables = [];
        foreach ($selectedColumns as $col) {
            if (!empty($col['table_ref']) && $col['table_ref'] !== $source['table_name']) {
                $neededTables[$col['table_ref']] = true;
            }
        }

        // Auto-detect joins needed by user filter columns
        $userFilterDefs = $config['user_filters'] ?? [];
        foreach ($userFilterDefs as $ufDef) {
            $ufAlias = $ufDef['column_alias'] ?? '';
            if ($ufAlias === '') continue;
            $ufCols = $this->metaSvc->validateColumns($sourceId, [$ufAlias]);
            foreach ($ufCols as $ufCol) {
                if (!empty($ufCol['table_ref']) && $ufCol['table_ref'] !== $source['table_name']) {
                    $neededTables[$ufCol['table_ref']] = true;
                }
            }
        }

        // Auto-detect joins needed by default filter columns (recursive)
        $filterAliases = $this->collectFilterAliases($config['filters'] ?? []);
        foreach ($filterAliases as $fAlias) {
            $fCols = $this->metaSvc->validateColumns($sourceId, [$fAlias]);
            foreach ($fCols as $fCol) {
                if (!empty($fCol['table_ref']) && $fCol['table_ref'] !== $source['table_name']) {
                    $neededTables[$fCol['table_ref']] = true;
                }
            }
        }

        foreach ($allJoinsForSource as $j) {
            if (isset($neededTables[$j['target_table']]) && !in_array((int)$j['id'], $joinIds)) {
                $joinIds[] = (int) $j['id'];
            }
        }
        $joins = $this->resolveJoins($joinIds);

        // GROUP BY
        $groupByParts = [];
        foreach ($groupByAliases as $gb) {
            if (isset($aliasMap[$gb])) {
                $groupByParts[] = $aliasMap[$gb];
            }
        }

        $hasGroupBy = !empty($groupByParts);

        // Build base query closure
        $buildBase = function () use ($source, $joins, $config, $scopeApplier, $groupByParts, $hasGroupBy, $userFilters) {
            $builder = $this->db->table("{$source['table_name']} {$source['alias']}");

            foreach ($joins as $j) {
                $joinExpr = "{$j['target_table']} {$j['target_alias']}";
                $onExpr   = "{$j['on_source_column']} = {$j['on_target_column']}";
                $builder->join($joinExpr, $onExpr, strtolower($j['join_type']));
            }

            // Apply default filters (recursive AND/OR)
            $this->applyFilters($builder, $config['filters'] ?? []);

            // Apply user-facing filters
            $this->applyUserFilters($builder, $userFilters, $config['user_filters'] ?? []);

            if ($scopeApplier) {
                $scopeApplier($builder);
            }

            if ($hasGroupBy) {
                foreach ($groupByParts as $gb) {
                    $builder->groupBy($gb);
                }
            }

            return $builder;
        };

        // Total count
        if ($hasGroupBy) {
            $countBuilder = $buildBase();
            $countBuilder->select(implode(', ', $selectParts), false);
            $subSql       = $countBuilder->getCompiledSelect();
            $recordsTotal = (int) ($this->db->query("SELECT COUNT(*) AS cnt FROM ({$subSql}) AS _tc")->getRow()->cnt ?? 0);
        } else {
            $countBuilder = $buildBase();
            $countBuilder->select('COUNT(*) AS cnt');
            $recordsTotal = (int) ($countBuilder->get()->getRow()->cnt ?? 0);
        }

        // Data query
        $dataBuilder = $buildBase();
        $dataBuilder->select(implode(', ', $selectParts), false);

        // DataTable global search
        $dtSearch = trim($dtParams['search']['value'] ?? '');
        if ($dtSearch !== '') {
            $searchFields = array_map(fn($c) => $c['column_name'], $selectedColumns);
            if (!empty($searchFields)) {
                $dataBuilder->groupStart();
                foreach ($searchFields as $si => $sf) {
                    $si === 0 ? $dataBuilder->like($sf, $dtSearch) : $dataBuilder->orLike($sf, $dtSearch);
                }
                $dataBuilder->groupEnd();
            }
        }

        // Filtered count
        if ($dtSearch !== '') {
            $filteredBuilder = $buildBase();
            if ($hasGroupBy) {
                $filteredBuilder->select(implode(', ', $selectParts), false);
            } else {
                $filteredBuilder->select('COUNT(*) AS cnt');
            }
            if (!empty($searchFields)) {
                $filteredBuilder->groupStart();
                foreach ($searchFields as $si => $sf) {
                    $si === 0 ? $filteredBuilder->like($sf, $dtSearch) : $filteredBuilder->orLike($sf, $dtSearch);
                }
                $filteredBuilder->groupEnd();
            }
            if ($hasGroupBy) {
                $filteredSql     = $filteredBuilder->getCompiledSelect();
                $recordsFiltered = (int) ($this->db->query("SELECT COUNT(*) AS cnt FROM ({$filteredSql}) AS _fc")->getRow()->cnt ?? 0);
            } else {
                $recordsFiltered = (int) ($filteredBuilder->get()->getRow()->cnt ?? 0);
            }
        } else {
            $recordsFiltered = $recordsTotal;
        }

        // Ordering
        $orderBy = $config['order_by'] ?? [];
        if (!empty($dtParams['order'])) {
            foreach ($dtParams['order'] as $ord) {
                $colIdx = (int) ($ord['column'] ?? 0);
                $dir    = ($ord['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
                if (isset($colMap[$colIdx])) {
                    $dataBuilder->orderBy($colMap[$colIdx], $dir);
                }
            }
        } elseif (!empty($orderBy)) {
            foreach ($orderBy as $ob) {
                $field = $ob['field'] ?? '';
                $dir   = strtoupper($ob['dir'] ?? 'ASC');
                if ($field !== '' && in_array($dir, ['ASC', 'DESC'])) {
                    $dataBuilder->orderBy($field, $dir);
                }
            }
        }

        // Pagination
        $length = (int) ($dtParams['length'] ?? 25);
        $start  = (int) ($dtParams['start'] ?? 0);
        if ($length > 0) {
            $dataBuilder->limit($length, $start);
        }

        $rows = $dataBuilder->get()->getResultArray();

        // Apply formula metrics as post-processing on each row
        if (!empty($formulaMetrics)) {
            $rows = $this->applyFormulaMetrics($rows, $formulaMetrics, $aliasMap);
        }

        // Summary row (grand totals — no GROUP BY so we get overall aggregates)
        $summary = [];
        if ($hasGroupBy && !empty($directMetrics)) {
            $summaryBuilder = $this->db->table("{$source['table_name']} {$source['alias']}");
            foreach ($joins as $j) {
                $summaryBuilder->join("{$j['target_table']} {$j['target_alias']}", "{$j['on_source_column']} = {$j['on_target_column']}", strtolower($j['join_type']));
            }
            $this->applyFilters($summaryBuilder, $config['filters'] ?? []);
            $this->applyUserFilters($summaryBuilder, $userFilters, $config['user_filters'] ?? []);
            if ($scopeApplier) {
                $scopeApplier($summaryBuilder);
            }

            $summaryParts = [];
            foreach ($directMetrics as $metric) {
                $expr = $this->buildMetricExpression($metric);
                $summaryParts[] = "{$expr} AS `{$metric['alias']}`";
            }
            $summaryBuilder->select(implode(', ', $summaryParts), false);
            $summaryRow = $summaryBuilder->get()->getRowArray();
            if ($summaryRow) {
                $summary = $summaryRow;
            }
        }

        return [
            'data'            => $rows,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'draw'            => (int) ($dtParams['draw'] ?? 1),
            'summary'         => $summary,
        ];
    }

    public function executeForExport(array $definition, ?callable $scopeApplier = null, array $userFilters = [], array $columnOverrides = []): array
    {
        $config   = ReportConfigNormalizer::decodeAndNormalize($definition['config'] ?? '{}');
        $sourceId = (int) ($definition['source_id'] ?? 0);
        $this->activeSourceId = $sourceId;
        $source   = $this->metaSvc->getSource($sourceId);

        if (!$source) return ['columns' => [], 'rows' => []];

        if (!empty($columnOverrides)) {
            $selectedColumns = $columnOverrides;
            $selectedMetrics = [];
        } else {
            $exportAliases = !empty($config['export_columns']) ? $config['export_columns'] : ($config['columns'] ?? []);
            $selectedColumns = $this->metaSvc->validateColumns($sourceId, $exportAliases);
            $selectedMetrics = $this->metaSvc->validateMetrics($sourceId, $config['metrics'] ?? []);
        }

        $groupByAliases   = $config['group_by'] ?? [];
        $selectedAliases  = array_column($selectedColumns, 'column_alias');
        $missingGbAliases = array_diff($groupByAliases, $selectedAliases);
        if (!empty($missingGbAliases)) {
            $missingGbCols = $this->metaSvc->validateColumns($sourceId, $missingGbAliases);
            $selectedColumns = array_merge($selectedColumns, $missingGbCols);
        }

        if (empty($selectedColumns) && empty($selectedMetrics)) return ['columns' => [], 'rows' => []];

        $directMetrics  = array_filter($selectedMetrics, fn($m) => $m['metric_type'] !== 'formula');
        $formulaMetrics = array_filter($selectedMetrics, fn($m) => $m['metric_type'] === 'formula');

        $selectParts = [];
        $aliasMap    = [];
        foreach ($selectedColumns as $col) {
            $selectParts[] = "{$col['column_name']} AS `{$col['column_alias']}`";
            $aliasMap[$col['column_alias']] = $col['column_name'];
        }
        foreach ($directMetrics as $metric) {
            $expr = $this->buildMetricExpression($metric);
            $selectParts[] = "{$expr} AS `{$metric['alias']}`";
            $aliasMap[$metric['alias']] = $expr;
        }

        $joinIds = $config['joins'] ?? [];
        $allJoinsForSource = $this->metaSvc->getJoinsForSource($sourceId);
        $neededTables = [];
        foreach ($selectedColumns as $col) {
            if (!empty($col['table_ref']) && $col['table_ref'] !== $source['table_name']) {
                $neededTables[$col['table_ref']] = true;
            }
        }
        foreach ($config['user_filters'] ?? [] as $ufDef) {
            $ufAlias = $ufDef['column_alias'] ?? '';
            if ($ufAlias === '') continue;
            $ufCols = $this->metaSvc->validateColumns($sourceId, [$ufAlias]);
            foreach ($ufCols as $ufCol) {
                if (!empty($ufCol['table_ref']) && $ufCol['table_ref'] !== $source['table_name']) {
                    $neededTables[$ufCol['table_ref']] = true;
                }
            }
        }
        $filterAliases = $this->collectFilterAliases($config['filters'] ?? []);
        foreach ($filterAliases as $fAlias) {
            $fCols = $this->metaSvc->validateColumns($sourceId, [$fAlias]);
            foreach ($fCols as $fCol) {
                if (!empty($fCol['table_ref']) && $fCol['table_ref'] !== $source['table_name']) {
                    $neededTables[$fCol['table_ref']] = true;
                }
            }
        }
        foreach ($allJoinsForSource as $j) {
            if (isset($neededTables[$j['target_table']]) && !in_array((int)$j['id'], $joinIds)) {
                $joinIds[] = (int) $j['id'];
            }
        }
        $joins = $this->resolveJoins($joinIds);

        $groupByParts = [];
        foreach ($groupByAliases as $gb) {
            if (isset($aliasMap[$gb])) $groupByParts[] = $aliasMap[$gb];
        }

        $builder = $this->db->table("{$source['table_name']} {$source['alias']}");
        foreach ($joins as $j) {
            $builder->join("{$j['target_table']} {$j['target_alias']}", "{$j['on_source_column']} = {$j['on_target_column']}", strtolower($j['join_type']));
        }
        $this->applyFilters($builder, $config['filters'] ?? []);
        $this->applyUserFilters($builder, $userFilters, $config['user_filters'] ?? []);

        if ($scopeApplier) {
            $scopeApplier($builder);
        }
        foreach ($groupByParts as $gb) $builder->groupBy($gb);

        $orderBy = $config['order_by'] ?? [];
        foreach ($orderBy as $ob) {
            $field = $ob['field'] ?? '';
            $dir   = strtoupper($ob['dir'] ?? 'ASC');
            if ($field !== '' && in_array($dir, ['ASC', 'DESC'])) $builder->orderBy($field, $dir);
        }

        $builder->select(implode(', ', $selectParts), false);
        $rows = $builder->get()->getResultArray();

        if (!empty($formulaMetrics)) {
            $rows = $this->applyFormulaMetrics($rows, $formulaMetrics, $aliasMap);
        }

        $headers = [];
        foreach ($selectedColumns as $c) $headers[] = ['alias' => $c['column_alias'], 'label' => $c['label'], 'format' => $c['format']];
        foreach ($selectedMetrics as $m) $headers[] = ['alias' => $m['alias'], 'label' => $m['label'], 'format' => $m['format']];

        return ['columns' => $headers, 'rows' => $rows];
    }

    /**
     * Build a metric SQL expression from metadata.
     */
    protected function buildMetricExpression(array $metric): string
    {
        $agg   = strtoupper($metric['aggregate_fn'] ?? 'COUNT');
        $field = $metric['field'] ?? '*';

        if (!in_array($agg, self::ALLOWED_AGGREGATES, true)) {
            $agg = 'COUNT';
        }

        // Conditional count/sum
        if ($metric['metric_type'] === 'conditional_count') {
            $conditions = is_string($metric['conditions'] ?? null)
                ? json_decode($metric['conditions'], true)
                : ($metric['conditions'] ?? []);

            if (!empty($conditions)) {
                $caseParts = [];
                foreach ($conditions as $cond) {
                    $f  = trim($cond['field'] ?? '');
                    $op = strtoupper(trim($cond['operator'] ?? '='));
                    $v  = $cond['value'] ?? '';

                    if ($f === '' || !in_array($op, self::ALLOWED_OPERATORS, true)) continue;

                    $caseParts[] = "{$f} {$op} " . $this->db->escape($v);
                }

                if (!empty($caseParts)) {
                    $caseExpr = implode(' AND ', $caseParts);
                    $thenVal  = ($agg === 'COUNT') ? '1' : $field;
                    return "{$agg}(CASE WHEN {$caseExpr} THEN {$thenVal} END)";
                }
            }
        }

        $aggField = ($field !== '' && $field !== '*') ? $field : '*';
        return "{$agg}({$aggField})";
    }

    protected function applyFormulaMetrics(array $rows, array $formulaMetrics, array $aliasMap): array
    {
        foreach ($rows as &$row) {
            foreach ($formulaMetrics as $fm) {
                $formula = $fm['formula'] ?? '';
                if ($formula === '') {
                    $row[$fm['alias']] = null;
                    continue;
                }

                $expr = $formula;
                foreach ($row as $key => $val) {
                    $expr = preg_replace('/\b' . preg_quote($key, '/') . '\b/', (string)(float)($val ?? 0), $expr);
                }

                $row[$fm['alias']] = $this->safeEvaluate($expr);
            }
        }

        return $rows;
    }

    /**
     * Safe recursive-descent math evaluator. Supports: +, -, *, /, parentheses,
     * numbers, and NULLIF(a, b). No eval().
     */
    protected function safeEvaluate(string $expr): ?float
    {
        $expr = trim($expr);
        if ($expr === '') return null;

        $this->_exprStr = $expr;
        $this->_exprPos = 0;
        $this->_exprLen = strlen($expr);

        try {
            $result = $this->_parseAddSub();
            return is_finite($result) ? round($result, 2) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private string $_exprStr = '';
    private int $_exprPos = 0;
    private int $_exprLen = 0;

    private function _skipWhitespace(): void
    {
        while ($this->_exprPos < $this->_exprLen && $this->_exprStr[$this->_exprPos] === ' ') {
            $this->_exprPos++;
        }
    }

    private function _parseAddSub(): float
    {
        $left = $this->_parseMulDiv();
        $this->_skipWhitespace();

        while ($this->_exprPos < $this->_exprLen && in_array($this->_exprStr[$this->_exprPos], ['+', '-'], true)) {
            $op = $this->_exprStr[$this->_exprPos];
            $this->_exprPos++;
            $right = $this->_parseMulDiv();
            $left = ($op === '+') ? $left + $right : $left - $right;
            $this->_skipWhitespace();
        }

        return $left;
    }

    private function _parseMulDiv(): float
    {
        $left = $this->_parseUnary();
        $this->_skipWhitespace();

        while ($this->_exprPos < $this->_exprLen && in_array($this->_exprStr[$this->_exprPos], ['*', '/'], true)) {
            $op = $this->_exprStr[$this->_exprPos];
            $this->_exprPos++;
            $right = $this->_parseUnary();
            if ($op === '/') {
                $left = ($right == 0) ? 0.0 : $left / $right;
            } else {
                $left = $left * $right;
            }
            $this->_skipWhitespace();
        }

        return $left;
    }

    private function _parseUnary(): float
    {
        $this->_skipWhitespace();

        if ($this->_exprPos < $this->_exprLen && $this->_exprStr[$this->_exprPos] === '-') {
            $this->_exprPos++;
            return -$this->_parseAtom();
        }
        if ($this->_exprPos < $this->_exprLen && $this->_exprStr[$this->_exprPos] === '+') {
            $this->_exprPos++;
        }

        return $this->_parseAtom();
    }

    private function _parseAtom(): float
    {
        $this->_skipWhitespace();

        // NULLIF function
        if ($this->_exprPos + 6 <= $this->_exprLen && strtoupper(substr($this->_exprStr, $this->_exprPos, 6)) === 'NULLIF') {
            $this->_exprPos += 6;
            $this->_skipWhitespace();
            if ($this->_exprStr[$this->_exprPos] !== '(') throw new \RuntimeException('Expected (');
            $this->_exprPos++;
            $a = $this->_parseAddSub();
            $this->_skipWhitespace();
            if ($this->_exprStr[$this->_exprPos] !== ',') throw new \RuntimeException('Expected ,');
            $this->_exprPos++;
            $b = $this->_parseAddSub();
            $this->_skipWhitespace();
            if ($this->_exprStr[$this->_exprPos] !== ')') throw new \RuntimeException('Expected )');
            $this->_exprPos++;
            return ($a == $b) ? 0.0 : $a;
        }

        // Parenthesized expression
        if ($this->_exprPos < $this->_exprLen && $this->_exprStr[$this->_exprPos] === '(') {
            $this->_exprPos++;
            $val = $this->_parseAddSub();
            $this->_skipWhitespace();
            if ($this->_exprPos < $this->_exprLen && $this->_exprStr[$this->_exprPos] === ')') {
                $this->_exprPos++;
            }
            return $val;
        }

        // Number
        $start = $this->_exprPos;
        while ($this->_exprPos < $this->_exprLen && (ctype_digit($this->_exprStr[$this->_exprPos]) || $this->_exprStr[$this->_exprPos] === '.')) {
            $this->_exprPos++;
        }

        if ($this->_exprPos === $start) {
            throw new \RuntimeException('Unexpected token at position ' . $this->_exprPos);
        }

        return (float) substr($this->_exprStr, $start, $this->_exprPos - $start);
    }

    /**
     * Recursive filter parser supporting nested AND/OR groups.
     *
     * Filter structure:
     * {
     *   "logic": "AND",
     *   "rules": [
     *     {"column_alias": "state", "operator": "=", "value": "VIC"},
     *     {"logic": "OR", "rules": [...]}
     *   ]
     * }
     */
    protected function applyFilters(BaseBuilder $builder, array $filterGroup): void
    {
        if (empty($filterGroup) || empty($filterGroup['rules'])) return;

        $logic = strtoupper($filterGroup['logic'] ?? 'AND');
        $rules = $filterGroup['rules'];

        if ($logic === 'OR') {
            $builder->groupStart();
        } else {
            $builder->groupStart();
        }

        foreach ($rules as $i => $rule) {
            // Nested group
            if (isset($rule['logic']) && isset($rule['rules'])) {
                if ($i > 0 && $logic === 'OR') {
                    $builder->orGroupStart();
                    $this->applyFilterRules($builder, $rule);
                    $builder->groupEnd();
                } else {
                    $builder->groupStart();
                    $this->applyFilterRules($builder, $rule);
                    $builder->groupEnd();
                }
                continue;
            }

            $column   = $rule['column_alias'] ?? '';
            $operator = strtoupper(trim($rule['operator'] ?? '='));
            $value    = $rule['value'] ?? '';

            if ($column === '' || !in_array($operator, self::ALLOWED_OPERATORS, true)) continue;

            // Resolve column_alias to column_name from metadata
            $colName = $this->resolveColumnName($column);
            if (!$colName) continue;

            $method = ($i > 0 && $logic === 'OR') ? 'or' : '';

            $this->applyCondition($builder, $colName, $operator, $value, $method);
        }

        $builder->groupEnd();
    }

    protected function applyFilterRules(BaseBuilder $builder, array $filterGroup): void
    {
        $this->applyFilters($builder, $filterGroup);
    }

    protected function applyUserFilters(BaseBuilder $builder, array $userFilterValues, array $userFilterDefs): void
    {
        if (empty($userFilterValues) || empty($userFilterDefs)) return;

        $defsByKey = [];
        foreach ($userFilterDefs as $def) {
            $defsByKey[$def['key'] ?? ''] = $def;
        }

        foreach ($userFilterValues as $key => $value) {
            if (!isset($defsByKey[$key])) continue;

            $def  = $defsByKey[$key];
            $type = $def['type'] ?? 'text';

            // Resolve the actual SQL field to filter on
            $filterField = $this->resolveUserFilterField($def);
            if (!$filterField) continue;

            if ($type === 'date_range') {
                $from = $value['from'] ?? '';
                $to   = $value['to'] ?? '';
                if ($from !== '') $builder->where("{$filterField} >=", $from);
                if ($to !== '')   $builder->where("{$filterField} <=", $to . ' 23:59:59');
            } elseif ($type === 'multi_select') {
                $vals = is_array($value) ? $value : [];
                if (!empty($vals)) $builder->whereIn($filterField, $vals);
            } elseif ($type === 'select') {
                if ((string)$value !== '') $builder->where($filterField, $value);
            } else {
                if ((string)$value !== '') $builder->like($filterField, $value);
            }
        }
    }

    /**
     * Resolve which SQL field to use for a user filter.
     * When options_source uses "table.id:label" format, the dropdown values are IDs,
     * so we must filter on "alias.id" (not the display column).
     */
    protected function resolveUserFilterField(array $def): ?string
    {
        $colAlias  = $def['column_alias'] ?? '';
        $optSource = $def['options_source'] ?? '';

        if ($optSource !== '' && str_contains($optSource, ':')) {
            $parts = explode('.', $optSource, 2);
            if (count($parts) === 2) {
                $srcTable = trim($parts[0]);
                $valCol   = trim(explode(':', $parts[1])[0]);

                $join = (new \Modules\Reporting\Models\DataSourceJoinModel())
                    ->where('source_id', $this->activeSourceId)
                    ->where('target_table', $srcTable)
                    ->where('is_active', 1)
                    ->first();

                if ($join) {
                    return $join['target_alias'] . '.' . $valCol;
                }

                $source = $this->metaSvc->getSource($this->activeSourceId);
                if ($source && $source['table_name'] === $srcTable) {
                    return $source['alias'] . '.' . $valCol;
                }

                return $srcTable . '.' . $valCol;
            }
        }

        return $this->resolveColumnName($colAlias);
    }

    protected function applyCondition(BaseBuilder $builder, string $field, string $op, $value, string $prefix = ''): void
    {
        switch ($op) {
            case 'IS NULL':
                $prefix === 'or' ? $builder->orWhere("{$field} IS NULL") : $builder->where("{$field} IS NULL");
                break;

            case 'IS NOT NULL':
                $prefix === 'or' ? $builder->orWhere("{$field} IS NOT NULL") : $builder->where("{$field} IS NOT NULL");
                break;

            case 'IN':
                $vals = is_array($value) ? $value : explode(',', (string) $value);
                $vals = array_map('trim', $vals);
                $prefix === 'or' ? $builder->orWhereIn($field, $vals) : $builder->whereIn($field, $vals);
                break;

            case 'NOT IN':
                $vals = is_array($value) ? $value : explode(',', (string) $value);
                $vals = array_map('trim', $vals);
                $prefix === 'or' ? $builder->orWhereNotIn($field, $vals) : $builder->whereNotIn($field, $vals);
                break;

            case 'LIKE':
                $prefix === 'or' ? $builder->orLike($field, $value) : $builder->like($field, $value);
                break;

            case 'NOT LIKE':
                $prefix === 'or' ? $builder->orNotLike($field, $value) : $builder->notLike($field, $value);
                break;

            default:
                $expr = "{$field} {$op}";
                $prefix === 'or' ? $builder->orWhere($expr, $value) : $builder->where($expr, $value);
                break;
        }
    }

    protected function resolveColumnName(string $alias): ?string
    {
        $cols = $this->metaSvc->validateColumns($this->activeSourceId, [$alias]);
        return !empty($cols) ? $cols[0]['column_name'] : null;
    }

    protected function collectFilterAliases(array $filterGroup): array
    {
        if (empty($filterGroup['rules'])) return [];

        $aliases = [];
        foreach ($filterGroup['rules'] as $rule) {
            if (isset($rule['logic']) && isset($rule['rules'])) {
                $aliases = array_merge($aliases, $this->collectFilterAliases($rule));
            } else {
                $fAlias = $rule['column_alias'] ?? '';
                if ($fAlias !== '') $aliases[] = $fAlias;
            }
        }
        return array_unique($aliases);
    }

    protected function resolveJoins(array $joinIds): array
    {
        if (empty($joinIds)) return [];
        return $this->metaSvc->getJoinsByIds($joinIds);
    }

    protected function decodeConfig($config): array
    {
        if (is_array($config)) return $config;
        $decoded = json_decode($config, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function emptyResult(array $dtParams = []): array
    {
        return [
            'data'            => [],
            'recordsTotal'    => 0,
            'recordsFiltered' => 0,
            'draw'            => (int) ($dtParams['draw'] ?? 1),
        ];
    }
}

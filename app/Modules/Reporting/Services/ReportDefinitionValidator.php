<?php

namespace Modules\Reporting\Services;

class ReportDefinitionValidator
{
    protected ReportMetadataInterface $meta;

    public function __construct(ReportMetadataInterface $meta)
    {
        $this->meta = $meta;
    }

    public function validate(array $payload, int $sourceId): array
    {
        $source = $this->meta->getSource($sourceId);
        if (!$source) {
            return ['error' => true, 'message' => 'Invalid data source'];
        }

        $validCols    = $this->meta->validateColumns($sourceId, $payload['columns'] ?? []);
        $validMetrics = $this->meta->validateMetrics($sourceId, $payload['metrics'] ?? []);
        $validColAliases    = array_column($validCols, 'column_alias');
        $validMetricAliases = array_column($validMetrics, 'alias');

        $allAliases = array_merge($validColAliases, $validMetricAliases);

        $listColumns = $this->validateColumnList($sourceId, $payload['list_columns'] ?? [], $validColAliases);
        $exportColumns = $this->validateColumnList($sourceId, $payload['export_columns'] ?? [], $validColAliases);

        $rawDefaultExport = $payload['default_export_columns'] ?? null;
        if ($rawDefaultExport === null || empty($rawDefaultExport)) {
            $defaultExportColumns = $exportColumns;
        } else {
            $defaultExportColumns = array_values(array_filter(
                $rawDefaultExport,
                fn($a) => in_array($a, $exportColumns, true)
            ));
        }

        $validGroupBy = array_values(array_filter(
            $payload['group_by'] ?? [],
            fn($g) => in_array($g, $validColAliases, true)
        ));

        $validOrderBy = [];
        foreach ($payload['order_by'] ?? [] as $ob) {
            $field = $ob['field'] ?? '';
            $dir   = strtoupper($ob['dir'] ?? 'ASC');
            if (in_array($field, $allAliases, true) && in_array($dir, ['ASC', 'DESC'], true)) {
                $validOrderBy[] = ['field' => $field, 'dir' => $dir];
            }
        }

        $allJoinIds = array_column($this->meta->getJoinsForSource($sourceId), 'id');
        $validJoinIds = array_values(array_filter(
            array_map('intval', $payload['joins'] ?? []),
            fn($id) => in_array($id, array_map('intval', $allJoinIds), true)
        ));

        $validFilters = $this->validateFilterGroup($payload['filters'] ?? [], $sourceId);

        $filterableAliases = array_column(
            $this->meta->getFilterableColumnsForSource($sourceId),
            'column_alias'
        );

        $validUserFilters = [];
        $userFilterErrors = [];
        foreach ($payload['user_filters'] ?? [] as $uf) {
            $ufAlias = $uf['column_alias'] ?? '';
            $ufType  = $uf['type'] ?? '';
            $ufKey   = $uf['key'] ?? '';
            if ($ufKey === '' || $ufAlias === '') continue;
            if (!in_array($ufAlias, $filterableAliases, true)) continue;
            if (!in_array($ufType, ['text', 'select', 'multi_select', 'date_range'], true)) continue;

            $rawSource       = $uf['options_source'] ?? '';
            $validatedSource = $this->validateOptionsSource($rawSource, $sourceId);

            if ($rawSource !== '' && $validatedSource === '') {
                $allowedTables = $this->meta->getAllowedTablesForSource($sourceId);
                $userFilterErrors[] = "Filter '{$ufKey}': invalid options_source '{$rawSource}'. Allowed tables: " . implode(', ', array_keys($allowedTables));
            }

            $validUserFilters[] = [
                'key'            => $ufKey,
                'column_alias'   => $ufAlias,
                'type'           => $ufType,
                'label'          => $uf['label'] ?? $ufAlias,
                'options_source' => $validatedSource,
            ];
        }

        if (!empty($userFilterErrors)) {
            return ['error' => true, 'message' => implode('; ', $userFilterErrors)];
        }

        $validScopeField = null;
        $scopeField = $payload['scope_field'] ?? null;
        if ($scopeField !== null && $scopeField !== '') {
            $allColAliases = array_column(
                $this->meta->getColumnsForSource($sourceId),
                'column_alias'
            );
            if (in_array($scopeField, $allColAliases, true)) {
                $validScopeField = $scopeField;
            }
        }

        $validChartConfig = [];
        $chartConfig = $payload['chart_config'] ?? [];
        if (!empty($chartConfig)) {
            $chartSvc = new ChartConfigService();
            $chartResult = $chartSvc->validate($chartConfig, $allAliases);
            $validChartConfig = $chartResult['config'];
        }

        return [
            'error'        => false,
            'message'      => '',
            'config'       => [
                'columns'                => $validColAliases,
                'list_columns'           => $listColumns,
                'export_columns'         => $exportColumns,
                'default_export_columns' => $defaultExportColumns,
                'metrics'                => $validMetricAliases,
                'joins'                  => $validJoinIds,
                'filters'                => $validFilters,
                'group_by'               => $validGroupBy,
                'order_by'               => $validOrderBy,
                'user_filters'           => $validUserFilters,
            ],
            'scope_field'  => $validScopeField,
            'chart_config' => $validChartConfig,
        ];
    }

    public function validateFilterGroup(array $filterGroup, int $sourceId): array
    {
        if (empty($filterGroup) || empty($filterGroup['rules'])) return [];

        $logic = strtoupper($filterGroup['logic'] ?? 'AND');
        if (!in_array($logic, ['AND', 'OR'], true)) $logic = 'AND';

        $validRules = [];
        foreach ($filterGroup['rules'] as $rule) {
            if (isset($rule['logic']) && isset($rule['rules'])) {
                $nested = $this->validateFilterGroup($rule, $sourceId);
                if (!empty($nested)) $validRules[] = $nested;
                continue;
            }

            $alias    = $rule['column_alias'] ?? '';
            $operator = strtoupper(trim($rule['operator'] ?? ''));
            $value    = $rule['value'] ?? '';

            if ($alias === '') continue;
            $cols = $this->meta->validateColumns($sourceId, [$alias]);
            if (empty($cols)) continue;
            if (!$this->meta->validateOperator($cols[0]['data_type'], $operator)) continue;

            $validRules[] = [
                'column_alias' => $alias,
                'operator'     => $operator,
                'value'        => $value,
            ];
        }

        if (empty($validRules)) return [];
        return ['logic' => $logic, 'rules' => $validRules];
    }

    public function validateOptionsSource(string $optionsSource, ?int $sourceId = null): string
    {
        if ($optionsSource === '') return '';

        $parts = explode('.', $optionsSource, 2);
        if (count($parts) !== 2) return '';

        $table = trim($parts[0]);
        if (!$this->isSafeIdentifier($table)) return '';

        $colPart = trim($parts[1]);
        if (str_contains($colPart, ':')) {
            [$valCol, $lblCol] = array_map('trim', explode(':', $colPart, 2));
            if (!$this->isSafeIdentifier($valCol) || !$this->isSafeIdentifier($lblCol)) return '';
        } else {
            if (!$this->isSafeIdentifier($colPart)) return '';
        }

        if ($sourceId !== null) {
            $allowedTables = $this->meta->getAllowedTablesForSource($sourceId);
            if (!isset($allowedTables[$table])) return '';
        }

        return $optionsSource;
    }

    public static function isSafeIdentifier(string $value): bool
    {
        return (bool) preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $value);
    }

    protected function validateColumnList(int $sourceId, array $aliases, array $validColAliases): array
    {
        if (empty($aliases)) {
            return $validColAliases;
        }
        return array_values(array_filter(
            $aliases,
            fn($a) => in_array($a, $validColAliases, true)
        ));
    }

    public function validateSchedule(array $schedule): array
    {
        $errors = [];

        $frequency = $schedule['frequency'] ?? '';
        if (!in_array($frequency, ['daily', 'weekly', 'monthly'], true)) {
            $errors[] = 'Invalid frequency. Must be daily, weekly, or monthly.';
        }

        $time = $schedule['time'] ?? '';
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            $errors[] = 'Invalid time format. Use HH:MM.';
        }

        $timezone = $schedule['timezone'] ?? '';
        if ($timezone !== '' && !in_array($timezone, timezone_identifiers_list(), true)) {
            $errors[] = 'Invalid timezone.';
        }

        if ($frequency === 'weekly') {
            $dayOfWeek = (int) ($schedule['day_of_week'] ?? -1);
            if ($dayOfWeek < 0 || $dayOfWeek > 6) {
                $errors[] = 'Weekly schedule requires day_of_week (0=Sun to 6=Sat).';
            }
        }

        if ($frequency === 'monthly') {
            $dayOfMonth = (int) ($schedule['day_of_month'] ?? 0);
            if ($dayOfMonth < 1 || $dayOfMonth > 28) {
                $errors[] = 'Monthly schedule requires day_of_month (1-28).';
            }
        }

        $recipients = $schedule['recipients'] ?? [];
        $recipientGroups = $schedule['recipient_groups'] ?? [];

        if (!is_array($recipientGroups)) {
            $errors[] = 'Recipient groups must be an array.';
            $recipientGroups = [];
        }

        $validRecipientGroups = [];
        if (!empty($recipientGroups)) {
            try {
                $knownGroups = array_keys(setting('AuthGroups.groups') ?? []);
            } catch (\Throwable $e) {
                $knownGroups = [];
            }
            foreach ($recipientGroups as $group) {
                if (!is_string($group) || $group === '') {
                    $errors[] = "Invalid recipient group: must be a non-empty string.";
                } elseif (!empty($knownGroups) && !in_array($group, $knownGroups, true)) {
                    $errors[] = "Unknown recipient group: {$group}";
                } else {
                    $validRecipientGroups[] = $group;
                }
            }
        }

        if (empty($recipients) && empty($validRecipientGroups)) {
            $errors[] = 'At least one recipient email or recipient group is required.';
        }

        foreach ($recipients as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid recipient email: {$email}";
            }
        }

        $format = $schedule['export_format'] ?? 'xlsx';
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            $errors[] = 'Export format must be xlsx or csv.';
        }

        $sendCondition = $schedule['send_condition'] ?? 'always';
        if (!in_array($sendCondition, ['always', 'only_if_rows', 'only_if_changed'], true)) {
            $errors[] = 'Invalid send condition. Must be always, only_if_rows, or only_if_changed.';
        }

        $maxRetries = (int) ($schedule['max_retries'] ?? 2);
        if ($maxRetries < 0 || $maxRetries > 10) {
            $errors[] = 'Max retries must be between 0 and 10.';
        }

        return $errors;
    }
}

<?php

namespace Modules\Reporting\Services;

class ChartConfigService
{
    protected const VALID_CHART_TYPES = ['bar', 'line', 'pie', 'doughnut', 'area', 'stacked_bar'];

    protected const DEFAULT_PALETTE = [
        '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b',
        '#858796', '#5a5c69', '#2e59d9', '#17a673', '#2c9faf',
    ];

    protected const VALID_TIME_GROUPINGS = ['day', 'week', 'month', 'quarter', 'year'];

    public function validate(array $chartConfig, array $allAliases): array
    {
        $errors = [];
        $validated = [];

        $labelCol = $chartConfig['label_column'] ?? '';
        if ($labelCol !== '') {
            if (in_array($labelCol, $allAliases, true)) {
                $validated['label_column'] = $labelCol;
            } else {
                $errors[] = "Label column '{$labelCol}' not in report columns";
            }
        }

        $datasetCols = $chartConfig['dataset_columns'] ?? [];
        if (!empty($datasetCols)) {
            $validDatasets = array_values(array_filter($datasetCols, fn($dc) => in_array($dc, $allAliases, true)));
            $validated['dataset_columns'] = $validDatasets;

            $invalid = array_diff($datasetCols, $validDatasets);
            foreach ($invalid as $inv) {
                $errors[] = "Dataset column '{$inv}' not in report columns";
            }
        }

        if (isset($chartConfig['title'])) {
            $validated['title'] = substr(trim($chartConfig['title']), 0, 200);
        }

        if (isset($chartConfig['legend'])) {
            $validated['legend'] = (bool)$chartConfig['legend'];
        }

        if (isset($chartConfig['colors']) && is_array($chartConfig['colors'])) {
            $validated['colors'] = array_values(array_filter(
                $chartConfig['colors'],
                fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c)
            ));
        }

        if (isset($chartConfig['axis_labels']) && is_array($chartConfig['axis_labels'])) {
            $validated['axis_labels'] = [
                'x' => substr(trim($chartConfig['axis_labels']['x'] ?? ''), 0, 100),
                'y' => substr(trim($chartConfig['axis_labels']['y'] ?? ''), 0, 100),
            ];
        }

        if (isset($chartConfig['time_grouping'])) {
            $tg = $chartConfig['time_grouping'];
            if (in_array($tg, self::VALID_TIME_GROUPINGS, true)) {
                $validated['time_grouping'] = $tg;
            } else {
                $errors[] = "Invalid time grouping '{$tg}'";
            }
        }

        if (isset($chartConfig['multi_series'])) {
            $ms = $chartConfig['multi_series'];
            if (is_array($ms)) {
                $seriesField = $ms['series_field'] ?? '';
                if ($seriesField !== '' && in_array($seriesField, $allAliases, true)) {
                    $validated['multi_series'] = [
                        'series_field' => $seriesField,
                        'value_field'  => in_array($ms['value_field'] ?? '', $allAliases, true) ? $ms['value_field'] : '',
                    ];
                }
            }
        }

        return [
            'valid'  => empty($errors),
            'config' => $validated,
            'errors' => $errors,
        ];
    }

    public function validateChartType(?string $chartType): ?string
    {
        if ($chartType === null || $chartType === '') return null;
        return in_array($chartType, self::VALID_CHART_TYPES, true) ? $chartType : null;
    }

    public function getDefaultPalette(): array
    {
        return self::DEFAULT_PALETTE;
    }

    public function applyPalette(array $datasets, array $colors = []): array
    {
        $palette = !empty($colors) ? $colors : self::DEFAULT_PALETTE;

        foreach ($datasets as $i => &$ds) {
            $color = $palette[$i % count($palette)];
            $ds['backgroundColor'] = $ds['backgroundColor'] ?? $color;
            $ds['borderColor'] = $ds['borderColor'] ?? $color;
        }
        unset($ds);

        return $datasets;
    }

    public function mergeWithDefaults(array $chartConfig): array
    {
        return array_merge([
            'label_column'    => '',
            'dataset_columns' => [],
            'title'           => '',
            'legend'          => true,
            'colors'          => [],
            'axis_labels'     => ['x' => '', 'y' => ''],
            'time_grouping'   => null,
            'multi_series'    => null,
        ], $chartConfig);
    }

    public function isBackwardCompatible(array $chartConfig): bool
    {
        $legacyKeys = ['label_column', 'dataset_columns'];
        foreach ($legacyKeys as $key) {
            if (!array_key_exists($key, $chartConfig)) return false;
        }
        return true;
    }
}

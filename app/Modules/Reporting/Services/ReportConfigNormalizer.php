<?php

namespace Modules\Reporting\Services;

class ReportConfigNormalizer
{
    public static function normalize(array $config): array
    {
        $columns = $config['columns'] ?? [];

        if (!isset($config['list_columns'])) {
            $config['list_columns'] = $columns;
        }
        if (!isset($config['export_columns'])) {
            $config['export_columns'] = $columns;
        }
        if (!isset($config['default_export_columns'])) {
            $config['default_export_columns'] = $config['export_columns'];
        }

        if (!isset($config['columns']) || empty($config['columns'])) {
            $config['columns'] = array_values(array_unique(array_merge(
                $config['list_columns'],
                $config['export_columns']
            )));
        }

        return $config;
    }

    public static function decodeAndNormalize($config): array
    {
        if (is_string($config)) {
            $config = json_decode($config, true) ?: [];
        }
        if (!is_array($config)) {
            $config = [];
        }
        return self::normalize($config);
    }

    public static function isLegacyConfig(array $config): bool
    {
        return !isset($config['list_columns']) && isset($config['columns']);
    }
}

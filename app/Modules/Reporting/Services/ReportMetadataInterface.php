<?php

namespace Modules\Reporting\Services;

interface ReportMetadataInterface
{
    public function getSource(int $id): ?array;

    public function getColumnsForSource(int $sourceId): array;

    public function validateColumns(int $sourceId, array $aliases): array;

    public function validateMetrics(int $sourceId, array $aliases): array;

    public function getJoinsForSource(int $sourceId): array;

    public function getFilterableColumnsForSource(int $sourceId): array;

    public function validateOperator(string $dataType, string $operator): bool;

    public function getAllowedOperators(string $dataType): array;

    public function getAllowedTablesForSource(int $sourceId): array;
}

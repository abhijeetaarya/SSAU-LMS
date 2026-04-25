<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class MetricModel extends BaseModel
{
    protected $table         = 'rpt_metrics';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'source_id', 'name', 'alias', 'label', 'description', 'metric_type',
        'aggregate_fn', 'field', 'conditions', 'formula', 'format',
        'is_active', 'sort_order',
    ];
    protected $returnType    = 'array';

    public function getMetricsForSource(int $sourceId): array
    {
        return $this->where('source_id', $sourceId)
                    ->where('is_active', 1)
                    ->orderBy('sort_order')
                    ->findAll();
    }

    public function getByAliases(int $sourceId, array $aliases): array
    {
        if (empty($aliases)) return [];
        return $this->where('source_id', $sourceId)
                    ->whereIn('alias', $aliases)
                    ->where('is_active', 1)
                    ->orderBy('sort_order')
                    ->findAll();
    }

    public function getAllForSource(int $sourceId): array
    {
        return $this->where('source_id', $sourceId)->orderBy('sort_order')->findAll();
    }
}

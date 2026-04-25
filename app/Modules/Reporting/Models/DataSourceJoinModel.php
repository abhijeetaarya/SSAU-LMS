<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class DataSourceJoinModel extends BaseModel
{
    protected $table         = 'rpt_data_source_joins';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = ['source_id', 'target_table', 'target_alias', 'join_type', 'on_source_column', 'on_target_column', 'label', 'description', 'is_active', 'sort_order'];
    protected $returnType    = 'array';

    public function getJoinsForSource(int $sourceId): array
    {
        return $this->where('source_id', $sourceId)
                    ->where('is_active', 1)
                    ->orderBy('sort_order')
                    ->findAll();
    }

    public function getJoinsByIds(array $ids): array
    {
        if (empty($ids)) return [];
        return $this->whereIn('id', $ids)
                    ->where('is_active', 1)
                    ->orderBy('sort_order')
                    ->findAll();
    }

    public function getAllForSource(int $sourceId): array
    {
        return $this->where('source_id', $sourceId)->orderBy('sort_order')->findAll();
    }
}

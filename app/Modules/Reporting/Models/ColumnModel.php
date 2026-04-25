<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class ColumnModel extends BaseModel
{
    protected $table         = 'rpt_columns';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'source_id', 'column_name', 'column_alias', 'label', 'description',
        'data_type', 'format', 'table_ref', 'is_filterable', 'is_sortable',
        'is_groupable', 'filter_options', 'is_active', 'sort_order',
    ];
    protected $returnType    = 'array';

    public function getColumnsForSource(int $sourceId): array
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
                    ->whereIn('column_alias', $aliases)
                    ->where('is_active', 1)
                    ->findAll();
    }

    public function getAllForSource(int $sourceId): array
    {
        return $this->where('source_id', $sourceId)->orderBy('sort_order')->findAll();
    }
}

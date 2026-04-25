<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class DataSourceModel extends BaseModel
{
    protected $table         = 'rpt_data_sources';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = ['name', 'table_name', 'alias', 'label', 'description', 'category', 'is_active'];
    protected $returnType    = 'array';

    public function getActiveSources(): array
    {
        return $this->where('is_active', 1)->orderBy('category, label')->findAll();
    }

    public function getByTableName(string $tableName): ?array
    {
        return $this->where('table_name', $tableName)->first();
    }

    public function getAllSources(): array
    {
        return $this->orderBy('category, label')->findAll();
    }

    public function getSourcesWithCounts(): array
    {
        return $this->select('rpt_data_sources.*,
                (SELECT COUNT(*) FROM rpt_columns WHERE rpt_columns.source_id = rpt_data_sources.id) as column_count,
                (SELECT COUNT(*) FROM rpt_metrics WHERE rpt_metrics.source_id = rpt_data_sources.id) as metric_count,
                (SELECT COUNT(*) FROM rpt_data_source_joins WHERE rpt_data_source_joins.source_id = rpt_data_sources.id) as join_count')
            ->orderBy('category, label')
            ->findAll();
    }
}

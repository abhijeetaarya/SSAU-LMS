<?php

namespace Modules\Reporting\Models;

use App\Models\BaseModel;

class RowActionModel extends BaseModel
{
    protected $table         = 'rpt_row_actions';
    protected $primaryKey    = 'id';
    protected bool $autoUserstamp = false;
    protected $allowedFields = [
        'source_id', 'action_key', 'label', 'url_template', 'icon',
        'target', 'required_columns', 'required_permission',
        'is_active', 'sort_order',
    ];
    protected $returnType = 'array';

    public function getActionsForSource(int $sourceId): array
    {
        return $this->where('source_id', $sourceId)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }
}

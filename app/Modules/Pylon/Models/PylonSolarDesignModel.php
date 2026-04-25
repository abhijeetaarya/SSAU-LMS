<?php

namespace Modules\Pylon\Models;

use App\Models\BaseModel;

class PylonSolarDesignModel extends BaseModel
{
    protected $table         = 'pylon_solar_designs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
	protected bool $autoUserstamp 	= false;

    protected $allowedFields = [
        'lead_id',
        'pylon_project_id',
        'pylon_design_id',
        'design_type',
        'is_primary',
        'summary_text',
        'description_text',
        'pricing_json',
        'line_items_json',
        'design_json',
        'synced_at',
    ];

    protected function initialize(): void
    {
        parent::initialize();
    }

    public function deleteByProjectId(string $projectId): bool
    {
        return (bool) $this->where('pylon_project_id', $projectId)->delete();
    }

    public function getByProjectId(string $projectId): array
    {
        return $this->where('pylon_project_id', $projectId)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}

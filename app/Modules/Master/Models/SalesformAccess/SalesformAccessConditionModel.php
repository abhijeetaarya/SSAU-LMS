<?php

namespace Modules\Master\Models\SalesformAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SalesformAccessConditionModel extends BaseModel
{
    
	protected $table = 'salesform_access_conditions';
    protected $primaryKey = 'id';
	protected $allowedFields = [
        'resource_id',
        'condition_key',
        'condition_field',
        'condition_operator',
        'condition_value',
        'sort_order',
        'config_json',
        'is_enabled',
    ];
    protected $useTimestamps = true;
    protected bool $autoUserstamp = false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}

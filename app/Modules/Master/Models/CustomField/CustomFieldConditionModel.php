<?php

namespace Modules\Master\Models\CustomField;

use CodeIgniter\Model;
use App\Models\BaseModel;

class CustomFieldConditionModel extends BaseModel
{
	
	protected $table            = 'custom_field_conditions';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields    = [
        'field_id',
        'condition_field_id',
        'operator',
        'compare_value',
    ];

    protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
		
}

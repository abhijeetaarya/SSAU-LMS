<?php

namespace Modules\Master\Models\CustomField;

use CodeIgniter\Model;
use App\Models\BaseModel;

class CustomFieldOptionModel extends BaseModel
{
	
	protected $table            = 'custom_field_options';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields    = [
        'field_id',
        'option_label',
        'option_value',
        'sort_order',
    ];

    protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
		
}

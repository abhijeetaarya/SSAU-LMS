<?php

namespace Modules\Master\Models\CustomField;

use CodeIgniter\Model;
use App\Models\BaseModel;

class CustomModuleModel extends BaseModel
{
	
    protected $table            = 'custom_modules';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
	 protected $allowedFields    = [
        'module_key',
        'module_label',
    ];

    protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
	
}

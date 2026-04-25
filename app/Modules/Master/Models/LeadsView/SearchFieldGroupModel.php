<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SearchFieldGroupModel extends BaseModel
{
    protected $table         = 'search_field_groups';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'group_name',
        'group_key',
        'sort_order',
        'is_active',
        'created_at',
        'updated_at',
    ];
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
}

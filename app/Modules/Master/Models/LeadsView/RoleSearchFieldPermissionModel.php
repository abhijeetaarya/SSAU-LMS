<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class RoleSearchFieldPermissionModel extends BaseModel
{
    protected $table         = 'role_search_field_permissions';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'role_id',
        'field_id',
        'can_view',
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

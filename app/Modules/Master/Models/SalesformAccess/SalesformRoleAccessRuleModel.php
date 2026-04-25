<?php

namespace Modules\Master\Models\SalesformAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SalesformRoleAccessRuleModel extends BaseModel
{
    
	protected $table 				= 'salesform_role_access_rules';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['role_id','resource_id','permission'];
    protected $useTimestamps 		= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}

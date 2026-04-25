<?php

namespace Modules\Master\Models\SalesformAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SalesformUserAccessOverrideModel extends BaseModel
{
    
	protected $table 				= 'salesform_user_access_overrides';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['user_id','resource_id','permission'];
    protected $useTimestamps 		= true;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}

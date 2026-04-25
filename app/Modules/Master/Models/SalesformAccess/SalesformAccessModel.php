<?php

namespace Modules\Master\Models\SalesformAccess;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SalesformAccessModel extends BaseModel
{
    
	protected $table				= 'salesform_access_resources';
    protected $primaryKey 			= 'id';
    protected $allowedFields 		= ['resource_type','resource_key','label'];
    protected $useTimestamps 		= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}

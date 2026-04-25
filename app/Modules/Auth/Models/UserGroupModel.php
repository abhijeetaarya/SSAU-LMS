<?php

namespace Modules\Auth\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class UserGroupModel extends BaseModel
{
    
	protected $table            = 'groups';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $insertID         = 0;
    protected $returnType       = 'array';
	protected $allowedFields    = ['name', 'display_name', 'description', 'status'];
	
	protected function initialize(): void
    {
		parent::initialize();
		
    }
	
}

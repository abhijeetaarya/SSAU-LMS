<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class RoleLeadActionModel extends BaseModel
{
    protected $table         = 'role_lead_actions';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'role_id',
        'list_key',
        'action_key',
        'enabled',
        'show_in_toolbar',
        'show_in_row',
        'sort_order',
    ];
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
}

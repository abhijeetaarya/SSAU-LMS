<?php

namespace Modules\Master\Models\LeadsView;

use CodeIgniter\Model;
use App\Models\BaseModel;

class RoleLeadViewColumnModel extends BaseModel
{
    protected $table         = 'role_lead_view_columns';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'role_id',
        'list_key',
        'column_key',
        'position',
        'visible',
        'is_default_sort',
        'sort_direction',
    ];
	
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= false;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getColumnsForRoleList(int $roleId, string $listKey): array
    {
        return $this->where('role_id', $roleId)
            ->where('list_key', $listKey)
            ->orderBy('position', 'ASC')
            ->findAll();
    }
	
}

<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskMasterModel extends BaseModel
{
	
	protected $table      = 'tbl_task_master';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'task_name',
        'task_desc',
        'default_due_days',
        'is_active',
        'is_default_all_leads',
        'sort_order',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',
    ];
	protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
    
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
	
}

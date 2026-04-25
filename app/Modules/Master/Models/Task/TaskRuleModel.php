<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskRuleModel  extends BaseModel
{
	
	protected $table      = 'tbl_task_rules';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'rule_name',
        'description',
        'trigger_event',
        'is_active',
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

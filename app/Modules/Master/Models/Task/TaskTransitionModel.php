<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskTransitionModel  extends BaseModel
{
	
	protected $table      = 'tbl_task_transitions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'from_task_id',
        'to_task_id',
        'trigger_status',
        'offset_due_days',
        'is_active',
        'sort_order',
    ];
	protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
    
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	/**
     * All active transitions for a given "from" task and status.
     */
    public function getTransitionsForTask(int $fromTaskId, string $status = 'completed'): array
    {
        return $this->where('from_task_id', $fromTaskId)
            ->where('trigger_status', $status)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }
	
}

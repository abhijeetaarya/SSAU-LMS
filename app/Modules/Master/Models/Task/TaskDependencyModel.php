<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskDependencyModel  extends BaseModel
{
	
	protected $table      = 'tbl_task_dependencies';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'task_id',
        'depends_on_task_id',
    ];
	protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
    
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	/**
     * All task_ids that this task depends on.
     */
    public function getDependencyIdsForTask(int $taskId): array
    {
        return array_column(
            $this->where('task_id', $taskId)->findAll(),
            'depends_on_task_id'
        );
    }

    /**
     * Replace dependencies for a task in one shot.
     */
    public function replaceForTask(int $taskId, array $dependsIds): void
    {
        $this->where('task_id', $taskId)->delete();

        if (empty($dependsIds)) return;

        $rows = [];
        foreach ($dependsIds as $id) {
            $id = (int)$id;
            if ($id <= 0 || $id == $taskId) continue; // avoid self-dependency

            $rows[] = [
                'task_id'           => $taskId,
                'depends_on_task_id'=> $id,
            ];
        }

        if (!empty($rows)) {
            $this->insertBatch($rows);
        }
    }
	
}

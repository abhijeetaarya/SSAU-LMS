<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskMasterGroupModel extends BaseModel
{
	
	protected $table      = 'tbl_task_master_groups';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'task_id',
        'user_group_id',
        'is_primary',
    ];
	protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
    
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getGroupIdsForTask(int $taskId): array
    {
        return array_column(
            $this->where('task_id', $taskId)->findAll(),
            'user_group_id'
        );
    }

    public function replaceGroupsForTask(int $taskId, array $groupIds): void
    {
        $this->where('task_id', $taskId)->delete();

        if (empty($groupIds)) {
            return;
        }

        $rows = [];
        foreach ($groupIds as $gid) {
            $gid = (int)$gid;
            if ($gid <= 0) continue;

            $rows[] = [
                'task_id'       => $taskId,
                'user_group_id' => $gid,
                'is_primary'    => 0,
            ];
        }

        if (!empty($rows)) {
            $this->insertBatch($rows);
        }
    }
	
}

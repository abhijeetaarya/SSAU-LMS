<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskRuleTaskModel  extends BaseModel
{
	
	protected $table      = 'tbl_task_rule_tasks';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'rule_id',
        'task_id',
        'sort_order',
    ];
	protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
    
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getTaskIdsForRule(int $ruleId): array
    {
        return array_column(
            $this->where('rule_id', $ruleId)->orderBy('sort_order', 'ASC')->findAll(),
            'task_id'
        );
    }

    public function replaceForRule(int $ruleId, array $taskIds): void
    {
        $this->where('rule_id', $ruleId)->delete();

        if (empty($taskIds)) {
            return;
        }

        $rows  = [];
        $order = 1;

        foreach ($taskIds as $tid) {
            $tid = (int)$tid;
            if ($tid <= 0) continue;

            $rows[] = [
                'rule_id'   => $ruleId,
                'task_id'   => $tid,
                'sort_order'=> $order++,
            ];
        }

        if (!empty($rows)) {
            $this->insertBatch($rows);
        }
    }
	
}

<?php

namespace Modules\Master\Models\Task;

use CodeIgniter\Model;
use App\Models\BaseModel;

class TaskRuleConditionModel  extends BaseModel
{
	
	protected $table      = 'tbl_task_rule_conditions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'rule_id',
        'field',
        'operator',
        'value',
        'logic_group',
    ];
	protected $useTimestamps    = false;
	protected bool $autoUserstamp = false;
	
    
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function getByRule(int $ruleId): array
    {
        return $this->where('rule_id', $ruleId)->findAll();
    }

    public function replaceForRule(int $ruleId, array $rows): void
    {
        // delete old conditions for the rule
        $this->where('rule_id', $ruleId)->delete();

        if (empty($rows)) {
            return;
        }

        // rows already contain correct rule_id from controller
        $this->insertBatch($rows);
    }
	
}

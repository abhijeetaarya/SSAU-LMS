<?php namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class TaskAssignmentService
{
    /** @var BaseConnection */
    protected $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /**
     * Main entry point.
     * $eventKey examples: lead_created, lead_updated, lead_cat_change
     */
    public function handleEvent(int $leadId, string $eventKey, int $userId): void
    {
        $lead = $this->getLeadRow($leadId);
        if (!$lead) {
            return;
        }

        // 1) Default tasks (only once on create)
        if ($eventKey === 'lead_created') {
            $this->assignDefaultTasks($leadId, $userId);
        }
		
        // 2) Rule-based tasks
        $rules = $this->getActiveRulesForEvent($eventKey);
		
        if (!$rules) {
            return;
        }

        foreach ($rules as $rule) {
            $conds = $this->getRuleConditions($rule['id']);
			
            if ($this->conditionsMatchLead($conds, $lead)) {
                $this->assignRuleTasks($rule['id'], $leadId, $userId);
            }
        }
    }

    // -------------------------------------------------
    // Default tasks
    // -------------------------------------------------
    protected function assignDefaultTasks(int $leadId, int $userId): void
    {
        $tasks = $this->db->table('tbl_task_master')
            ->where('is_active', 1)
            ->where('is_default_all_leads', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();

        if (!$tasks) {
            return;
        }

        foreach ($tasks as $t) {
            $this->assignLeadTask(
                $leadId,
                (int)$t['id'],
                null,
                (int)($t['default_due_days'] ?? 0),
                $userId
            );
        }
    }

    // -------------------------------------------------
    // Rule-based tasks
    // -------------------------------------------------
    protected function assignRuleTasks(int $ruleId, int $leadId, int $userId): void
    {
        $rows = $this->db->table('tbl_task_rule_tasks')
            ->where('rule_id', $ruleId)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
		//echo "<pre>";print_r($rows);die;
        if (!$rows) {
            return;
        }

        foreach ($rows as $rt) {
            $task = $this->db->table('tbl_task_master')
                ->where('id', $rt['task_id'])
                ->where('is_active', 1)
                ->get()->getRowArray();

            if (!$task) {
                continue;
            }

            $this->assignLeadTask(
                $leadId,
                (int)$task['id'],
                $ruleId,
                (int)($task['default_due_days'] ?? 0),
                $userId
            );
        }
    }

    // -------------------------------------------------
    // Create lead-task row (one per lead+task)
    // -------------------------------------------------
    protected function assignLeadTask( int $leadId, int $taskId, ?int $ruleId, int $dueDays, int $userId ): void 
	{
		// prevent duplicates
		$exists = $this->db->table('tbl_lead_tasks')
			->where('lead_id', $leadId)
			->where('task_id', $taskId)
			->countAllResults();

		if ($exists > 0) {
			return;
		}

		$dueDate = null;
		if ($dueDays > 0) {
			$dueDate = (new \DateTime())->modify('+' . $dueDays . ' days')->format('Y-m-d');
		}

		// Insert lead-task
		$this->db->table('tbl_lead_tasks')->insert([
			'lead_id'    => $leadId,
			'task_id'    => $taskId,
			'rule_id'    => $ruleId,
			'status'     => 'pending',
			'due_date'   => $dueDate,
			'created_at' => date('Y-m-d H:i:s'),
			'created_by' => $userId,
		]);

		// Get new lead_task_id for logging
		$leadTaskId = (int) $this->db->insertID();
		if ($leadTaskId <= 0) {
			return; // nothing to log
		}

		// ------- build log note using RULE NAME -------
		$note = 'Default task created for lead.';
		if ($ruleId) {
			$rule = $this->db->table('tbl_task_rules')
				->select('rule_name')
				->where('id', $ruleId)
				->get()->getRowArray();

			$ruleName = $rule['rule_name'] ?? ('#' . $ruleId);
			$note     = 'Task created by rule: ' . $ruleName . '.';
		}

		// Insert log row
		$this->db->table('tbl_lead_task_log')->insert([
			'lead_task_id' => $leadTaskId,
			'lead_id'      => $leadId,
			'task_id'      => $taskId,
			'action'       => 'created',
			'old_status'   => null,
			'new_status'   => 'pending',
			'log_note'     => $note,
			'log_at'       => date('Y-m-d H:i:s'),
			'log_by'       => $userId,
		]);
	}

    // -------------------------------------------------
    // Rule condition evaluation
    // -------------------------------------------------
    protected function getRuleConditions(int $ruleId): array
    {
        return $this->db->table('tbl_task_rule_conditions')
            ->where('rule_id', $ruleId)
            ->orderBy('logic_group', 'ASC')
            ->get()->getResultArray();
    }

    protected function conditionsMatchLead(array $conditions, array $lead): bool
    {
        if (empty($conditions)) {
            return true; // rule always true
        }

        foreach ($conditions as $c) {
            $field = $c['field'];
            $op    = strtoupper($c['operator']);
            $value = $c['value'];

            $leadValue = array_key_exists($field, $lead) ? $lead[$field] : null;

            switch ($op) {
                case '=':
                case 'EQUAL':
                    if ($leadValue != $value) return false;
                    break;

                case '!=':
                case 'NOT_EQUAL':
                    if ($leadValue == $value) return false;
                    break;

                case 'IN':
                    $arr = array_map('trim', explode(',', $value));
                    if (!in_array($leadValue, $arr, true)) return false;
                    break;

                case 'NOT_IN':
                    $arr = array_map('trim', explode(',', $value));
                    if (in_array($leadValue, $arr, true)) return false;
                    break;

                case '>':
                    if (!($leadValue > $value)) return false;
                    break;

                case '<':
                    if (!($leadValue < $value)) return false;
                    break;

                case '>=':
                    if (!($leadValue >= $value)) return false;
                    break;

                case '<=':
                    if (!($leadValue <= $value)) return false;
                    break;

                default:
                    // unknown operator: treat as non-match
                    return false;
            }
        }

        return true;
    }

    // -------------------------------------------------
    // Util
    // -------------------------------------------------
    protected function getLeadRow(int $leadId): ?array
    {
        return $this->db->table('leads')
            ->where('id', $leadId)
            ->get()->getRowArray();
    }

    protected function getActiveRulesForEvent(string $eventKey): array
    {
        return $this->db->table('tbl_task_rules')
            ->where('trigger_event', $eventKey)
            ->where('is_active', 1)
            ->get()->getResultArray();
    }
	
	
	// -------------------------------------------------
    // Task completion automation (transitions)
    // -------------------------------------------------
    /**
     * Called when a specific task is completed for a lead.
     * Will auto-create follow-up tasks based on tbl_task_transitions.
     */
    public function handleTaskCompleted(int $leadId, int $fromTaskId, int $userId): void
    {
        // Fetch transitions directly via DB (no model needed here)
        $rows = $this->db->table('tbl_task_transitions')
            ->where('from_task_id', $fromTaskId)
            ->where('trigger_status', 'completed')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();

        if (!$rows) {
            return;
        }

        foreach ($rows as $tx) {
            $task = $this->db->table('tbl_task_master')
                ->where('id', $tx['to_task_id'])
                ->where('is_active', 1)
                ->get()->getRowArray();

            if (!$task) {
                continue;
            }

            // decide due days:
            // 1) transition-specific offset_due_days if provided
            // 2) otherwise task's default_due_days
            $dueDays = 0;
            if (!empty($tx['offset_due_days']) || $tx['offset_due_days'] === 0) {
                $dueDays = (int) $tx['offset_due_days'];
            } elseif (isset($task['default_due_days'])) {
                $dueDays = (int) $task['default_due_days'];
            }

            // this internal helper already checks duplicates (lead_id + task_id)
            $this->assignLeadTask(
                $leadId,
                (int) $task['id'],
                null,           // rule_id (not created by rule)
                $dueDays,
                $userId
            );
        }
    }
	
}
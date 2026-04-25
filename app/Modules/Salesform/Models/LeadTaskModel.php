<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class LeadTaskModel extends BaseModel
{
	
	protected $table      = 'tbl_lead_tasks';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'lead_id',
        'task_id',
        'rule_id',
        'assigned_to',
        'status',
        'due_date',
        'completed_on',
        'reminder_at',
        'reminder_sent',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by',
    ];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function findTaskForLead(int $leadTaskId, int $leadId): ?array
    {
        return $this->db->table('tbl_lead_tasks lt')
            ->select('lt.*, tm.task_name, tm.task_desc, tm.default_due_days')
            ->join('tbl_task_master tm', 'tm.id = lt.task_id', 'left')
            ->where('lt.id', $leadTaskId)
            ->where('lt.lead_id', $leadId)
            ->get()->getRowArray();
    }
	
	/**
     * All tasks for a lead, joined with task master & dependency count.
     */
    public function getTasksForLead(int $leadId): array
	{
		$builder = $this->db->table('tbl_lead_tasks lt')
			->select('lt.*, tm.task_name, tm.task_desc, tm.default_due_days')
			->select('(SELECT COUNT(*) FROM tbl_task_dependencies td WHERE td.task_id = lt.task_id) AS dep_count')
			->join('tbl_task_master tm', 'tm.id = lt.task_id', 'left')
			->where('lt.lead_id', $leadId)
			// Put tasks with a due_date first, NULLs last
			->orderBy('lt.due_date IS NULL', 'ASC', false)  // <-- escape = false
			->orderBy('lt.due_date', 'ASC')                 // normal escaping OK
			->orderBy('tm.sort_order', 'ASC');

		return $builder->get()->getResultArray();
	}

    /**
     * Tasks visible to a given user based on their groups.
     * Optionally filter by status (pending, in_progress, completed, etc.).
     */
    public function getTasksForUser(int $userId, array $groupIds, ?string $status = null): array
    {
        if (empty($groupIds)) {
            return [];
        }

        $builder = $this->db->table('tbl_lead_tasks lt')
            ->select('lt.*, tm.task_name, tm.task_desc, l.first_name, l.last_name')
            ->join('tbl_task_master tm', 'tm.id = lt.task_id', 'left')
            ->join('tbl_task_master_groups tmg', 'tmg.task_id = tm.id', 'left')
            ->join('leads l', 'l.id = lt.lead_id', 'left')
            ->where('lt.status !=', 'cancelled')
            ->whereIn('tmg.user_group_id', $groupIds)
            ->groupBy('lt.id')
            ->orderBy('lt.due_date IS NULL', 'ASC')
            ->orderBy('lt.due_date', 'ASC')
            ->orderBy('lt.id', 'DESC');

        if ($status) {
            $builder->where('lt.status', $status);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Check whether a user (by groups) is allowed to act on this task.
     */
    public function canUserActOnTask(int $leadTaskId, array $groupIds): bool
    {
        if (empty($groupIds)) {
            return false;
        }

        $row = $this->db->table('tbl_lead_tasks lt')
            ->select('lt.id, tm.id AS task_master_id')
            ->join('tbl_task_master tm', 'tm.id = lt.task_id')
            ->where('lt.id', $leadTaskId)
            ->get()->getRowArray();

        if (!$row) {
            return false;
        }

        $count = $this->db->table('tbl_task_master_groups')
            ->where('task_id', $row['task_master_id'])
            ->whereIn('user_group_id', $groupIds)
            ->countAllResults();

        return $count > 0;
    }

    /**
     * Validate dependencies: all dependent tasks for the same lead must be completed.
     * Returns ['ok' => bool, 'message' => string]
     */
    public function checkDependenciesSatisfied(int $leadTaskId): array
    {
        $row = $this->find($leadTaskId);
        if (!$row) {
            return ['ok' => false, 'message' => 'Task not found.'];
        }

        $leadId = (int)$row['lead_id'];
        $taskId = (int)$row['task_id'];

        // dependencies from tbl_task_dependencies
        $deps = $this->db->table('tbl_task_dependencies')
            ->select('depends_on_task_id')
            ->where('task_id', $taskId)
            ->get()->getResultArray();

        if (!$deps) {
            return ['ok' => true, 'message' => ''];
        }

        $depIds = array_map('intval', array_column($deps, 'depends_on_task_id'));
        if (empty($depIds)) {
            return ['ok' => true, 'message' => ''];
        }

        // Fetch all dependent tasks for this lead
        $depTasks = $this->db->table('tbl_lead_tasks lt')
            ->select('lt.*, tm.task_name')
            ->join('tbl_task_master tm', 'tm.id = lt.task_id')
            ->where('lt.lead_id', $leadId)
            ->whereIn('lt.task_id', $depIds)
            ->get()->getResultArray();

        $missing = [];

        foreach ($depIds as $depId) {
            $found = false;
            foreach ($depTasks as $t) {
                if ((int)$t['task_id'] === $depId) {
                    $found = true;
                    if ($t['status'] !== 'completed') {
                        $missing[] = $t['task_name'];
                    }
                    break;
                }
            }

            if (!$found) {
                // dependency task never created for this lead – treat as not completed
                $tm = $this->db->table('tbl_task_master')
                    ->select('task_name')
                    ->where('id', $depId)
                    ->get()->getRowArray();

                if ($tm) {
                    $missing[] = $tm['task_name'];
                }
            }
        }

        if (!empty($missing)) {
            $msg = 'You must complete the following dependent task(s) first: ' .
                implode(', ', $missing) . '.';
            return ['ok' => false, 'message' => $msg];
        }

        return ['ok' => true, 'message' => ''];
    }

}

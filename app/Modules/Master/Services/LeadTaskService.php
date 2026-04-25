<?php

namespace Modules\Master\Services;

use CodeIgniter\Database\BaseConnection;

class LeadTaskService
{
	
	protected BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function syncLeadTasks(int $leadId, int $actorId = 0): array
    {
        if ($leadId <= 0) {
            return ['error' => 'Yes', 'msg' => 'Missing lead_id'];
        }

        $inserted = 0;

        // DEFAULT TASKS
        $defaultTasks = $this->db->table('tbl_task')
            ->where('status', 1)
            ->where('is_default', 1)
            ->get()->getResultArray();

        foreach ($defaultTasks as $t)
        {
            $this->insertLeadTask(
                $leadId,
                (int)$t['id'],
                (int)$t['user_group'],
                'default',
                null,
                $actorId
            ) && $inserted++;
        }

        // CONDITIONAL TASKS
        $conds = $this->db->table('tbl_task_condition')
            ->where('status', 1)
            ->get()->getResultArray();

        foreach ($conds as $c)
        {
            if (!$this->leadMatches($leadId, $c['condition_sql'])) continue;

            $tasks = $this->db->table('tbl_task_condition_list')
                ->where('cond_id', $c['id'])
                ->get()->getResultArray();

            foreach ($tasks as $row)
            {
                $task = $this->db->table('tbl_task')
                    ->where('id', $row['task_id'])
                    ->where('status', 1)
                    ->get()->getRowArray();

                if (!$task) continue;

                $this->insertLeadTask(
                    $leadId,
                    (int)$task['id'],
                    (int)$task['user_group'],
                    'condition',
                    (int)$c['id'],
                    $actorId
                ) && $inserted++;
            }
        }

        return ['error' => 'No', 'inserted' => $inserted, 'msg' => 'Tasks synced'];
    }

    public function listLeadTasks(int $leadId, int $userGroup): array
    {
        return $this->db->table('tbl_lead_task lt')
            ->select('lt.*, t.task')
            ->join('tbl_task t', 't.id = lt.task_id')
            ->where('lt.lead_id', $leadId)
            ->where('lt.user_group', $userGroup)
            ->orderBy('lt.id', 'ASC')
            ->get()->getResultArray();
    }

    public function complete(int $leadTaskId, int $userId, int $userGroup): array
    {
        $row = $this->db->table('tbl_lead_task')->where('id', $leadTaskId)->get()->getRowArray();
        if (!$row) return ['error' => 'Yes', 'msg' => 'Task not found'];

        if ($row['user_group'] != $userGroup) {
            return ['error' => 'Yes', 'msg' => 'Permission denied'];
        }

        if ($row['status'] === 'completed') {
            return ['error' => 'No', 'msg' => 'Already completed'];
        }

        $this->db->table('tbl_lead_task')
            ->where('id', $leadTaskId)
            ->update([
                'status'       => 'completed',
                'completed_on' => date('Y-m-d H:i:s'),
                'completed_by' => $userId
            ]);

        $this->addLog($leadTaskId, 'completed', 'Task marked completed', $userId);

        return ['error' => 'No', 'msg' => 'Completed'];
    }

    // ---------------- private helpers -------------------

    private function insertLeadTask(int $leadId, int $taskId, int $userGroup, string $source, ?int $condId, int $actorId)
    {
        $exists = $this->db->table('tbl_lead_task')
            ->where('lead_id', $leadId)
            ->where('task_id', $taskId)
            ->get()->getRowArray();

        if ($exists) return false;

        $this->db->table('tbl_lead_task')->insert([
            'lead_id'    => $leadId,
            'task_id'    => $taskId,
            'user_group' => $userGroup,
            'source'     => $source,
            'cond_id'    => $condId,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        $leadTaskId = $this->db->insertID();
        $this->addLog($leadTaskId, 'created', 'Task mapped to lead', $actorId);

        return true;
    }

    private function leadMatches(int $leadId, string $sql): bool
    {
        if (empty($sql)) return false;

        $sql = "SELECT id FROM leads WHERE id=? AND ($sql) LIMIT 1";
        $q   = $this->db->query($sql, [$leadId]);

        return (bool)$q->getRowArray();
    }

    private function addLog(int $leadTaskId, string $action, string $msg, int $userId)
    {
        $this->db->table('tbl_lead_task_log')->insert([
            'lead_task_id' => $leadTaskId,
            'action'       => $action,
            'message'      => $msg,
            'created_by'   => $userId
        ]);
    }
	
}

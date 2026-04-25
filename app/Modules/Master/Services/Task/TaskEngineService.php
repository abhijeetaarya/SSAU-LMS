<?php

namespace Modules\Master\Services\Task;

use CodeIgniter\Database\BaseConnection;
use Modules\Master\Models\Task\TaskModel;
use Modules\Master\Models\Task\TaskConditionModel;
use Modules\Master\Models\Task\TaskConditionListModel;
use Modules\Salesform\Models\LeadTaskModel;
use Modules\Salesform\Models\LeadTaskLogModel;

class TaskEngineService
{
    public function __construct(
        protected BaseConnection $db,
        protected TaskModel $taskModel,
        protected TaskConditionModel $condModel,
        protected TaskConditionListModel $mapModel,
        protected LeadTaskModel $leadTaskModel,
        protected LeadTaskLogModel $logModel,
        protected QueryBuilderConditionCompiler $compiler
    ) {}

    /**
     * FINAL RULE:
     * 1) Default tasks ALWAYS
     * 2) For each matched condition => create mapped tasks
     * 3) No due_on usage
     */
    public function syncLeadTasks(int $leadId, int $groupId): array
    {
        $created = 0;

        // 1) DEFAULT tasks ALWAYS
        $defaults = $this->taskModel->defaultForGroup($groupId);
        foreach ($defaults as $t) {
            if ($this->ensureLeadTask($leadId, $groupId, (int)$t['id'], 'default', null)) {
                $created++;
            }
        }

        // 2) CONDITIONS => mapped tasks
        $conditions = $this->condModel->where('status', 1)->orderBy('id', 'DESC')->findAll();

        foreach ($conditions as $c) {
            $condId = (int)$c['id'];
            $json   = (string)($c['condition_sql'] ?? '');
            if ($json === '') continue;

            if (!$this->compiler->leadMatches($leadId, $json)) {
                continue;
            }

            $taskIds = $this->mapModel->taskIdsForCondition($condId);
            if (!$taskIds) continue;

            foreach ($taskIds as $taskId) {
                $task = $this->taskModel->find((int)$taskId);
                if (!$task) continue;
                if ((int)$task['status'] !== 1) continue;
                if ((int)$task['user_group'] !== $groupId) continue;

                if ($this->ensureLeadTask($leadId, $groupId, (int)$task['id'], 'condition', $condId)) {
                    $created++;
                }
            }
        }

        return ['created' => $created];
    }

    protected function ensureLeadTask(
        int $leadId,
        int $groupId,
        int $taskId,
        string $source,
        ?int $condId
    ): bool {
        $exists = $this->leadTaskModel
            ->where('lead_id', $leadId)
            ->where('task_id', $taskId)
            ->first();

        if ($exists) return false;

        $this->leadTaskModel->insert([
            'lead_id'     => $leadId,
            'task_id'     => $taskId,
            'user_group'  => $groupId,
            'source'      => $source,
            'cond_id'     => $condId,
            'status'      => 'pending',
            'due_on'      => null, // skipped
        ]);

        $leadTaskId = (int)$this->leadTaskModel->getInsertID();

        $this->logModel->insert([
            'lead_task_id' => $leadTaskId,
            'action'       => 'created',
            'message'      => "Task created via {$source}" . ($condId ? " (cond_id={$condId})" : ''),
            'created_by'   => null,
        ]);

        return true;
    }
}

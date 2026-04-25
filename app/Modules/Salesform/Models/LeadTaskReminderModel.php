<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class LeadTaskReminderModel extends BaseModel
{
	
	protected $table      = 'tbl_lead_task_reminders';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'lead_task_id',
        'lead_id',
        'task_id',
        'user_id',
        'reminder_at',
        'is_public',
		'remarks',
        'is_done',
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
	
	/**
     * Get reminder for a specific user + task.
     */
    public function getUserReminderForTask(int $leadTaskId, int $leadId, int $userId): ?array
    {
        return $this->where('lead_task_id', $leadTaskId)
            ->where('lead_id', $leadId)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Get all reminders for this lead for a specific user,
     * returned as [lead_task_id => reminder_row].
     */
    public function getUserRemindersForLead(int $leadId, int $userId): array
    {
        $rows = $this->where('lead_id', $leadId)
            ->where('user_id', $userId)
            ->orderBy('reminder_at', 'ASC')
            ->findAll();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['lead_task_id']] = $r;
        }
        return $map;
    }
	
	    /**
     * Public reminders for this lead, keyed by lead_task_id
     * (we keep the earliest upcoming reminder per task).
     */
    public function getPublicRemindersForLead(int $leadId): array
    {
        $rows = $this->where('lead_id', $leadId)
            ->where('is_public', 1)
            ->orderBy('reminder_at', 'ASC')
            ->findAll();

        $map = [];
        foreach ($rows as $r) {
            $ltId = (int)$r['lead_task_id'];

            // keep earliest if multiple
            if (!isset($map[$ltId]) ||
                strtotime($r['reminder_at']) < strtotime($map[$ltId]['reminder_at'])) {
                $map[$ltId] = $r;
            }
        }
        return $map;
    }

    /**
     * All reminders for a given task with user info.
     */
    public function getRemindersForTaskWithUser(int $leadTaskId): array
    {
        return $this->db->table($this->table . ' r')
            ->select('r.*, u.alias_name AS actor_name')
            ->join('users_list u', 'u.id = r.user_id', 'left')
            ->where('r.lead_task_id', $leadTaskId)
            ->orderBy('r.reminder_at', 'ASC')
            ->get()->getResultArray();
    }
	
	/**
     * Returns an array [lead_task_id => true] for tasks on this lead
     * that have at least one reminder visible to this user:
     * - their own (private or public)
     * - any public reminder by other users.
     */
    public function getVisibleReminderFlagsForLead(int $leadId, int $userId): array
    {
        // user's own reminders
        $mine = $this->getUserRemindersForLead($leadId, $userId);

        // all public reminders
        $publicAll = $this->where('lead_id', $leadId)
            ->where('is_public', 1)
            ->findAll();

        $flags = [];

        foreach ($mine as $ltId => $row) {
            $flags[(int)$ltId] = true;
        }

        foreach ($publicAll as $row) {
            $flags[(int)$row['lead_task_id']] = true;
        }

        return $flags;
    }

}

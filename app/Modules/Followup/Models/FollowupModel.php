<?php

namespace Modules\Followup\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class FollowupModel extends BaseModel
{
	
	protected $table      = 'tbl_follow_up';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
		'lead_id',
        'follow_status',
		'contact_result',
        'priority',
        'interaction_at',
        'next_action_date',
        'next_action_time',
        'output',
        'reason',
        'met_status',
        'remarks',
        'added_by',
        'added_on',
        'is_latest',
        'closed_on',
        'closed_by',
    ];

    protected $useTimestamps = false;
    protected $createdField  = 'added_on';
    protected $updatedField  = null;

    protected bool $autoUserstamp = false;

    protected $beforeInsert = ['normalizeBeforeInsert'];
    protected $afterInsert  = ['ensureOnlyOneLatest'];
    protected array $ctx    = [];

    protected function normalizeBeforeInsert(array $data): array
    {
        $row = $data['data'] ?? [];
        $now = date('Y-m-d H:i:s');

        // normalize empty strings -> null
        foreach (['next_action_date','next_action_time','output','reason'] as $k) {
            if (array_key_exists($k, $row) && $row[$k] === '') $row[$k] = null;
        }
		
        if (empty($row['added_on'])) $row['added_on'] = $now;
        if (empty($row['interaction_at'])) $row['interaction_at'] = $now;
        if (!isset($row['is_latest'])) $row['is_latest'] = 1;
        if (!empty($row['lead_id'])) $this->ctx['lead_id'] = (int)$row['lead_id'];

        $data['data'] = $row;
        return $data;
    }

    protected function ensureOnlyOneLatest(array $data): array
    {
        $leadId = $this->ctx['lead_id'] ?? null;
        $newId  = $data['id'] ?? null;

        if (!$leadId || !$newId) return $data;

        $this->builder()
            ->set('is_latest', 0)
            ->where('lead_id', (int)$leadId)
            ->where('id !=', (int)$newId)
            ->where('is_latest', 1)
            ->update();

        return $data;
    }
	
	public function latestByLead(int $leadId): ?array
    {
        return $this->where('lead_id', $leadId)
            ->where('is_latest', 1)
            ->orderBy('id', 'DESC')
            ->first();
    }
	
	public function previousByLead(int $leadId): ?array
    {
        return $this->where('lead_id', $leadId)
            ->orderBy('interaction_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll(2)[1] ?? null;
    }

    public function timelineByLead(int $leadId, int $limit = 100): array
    {
        return $this->where('lead_id', $leadId)
            ->orderBy('interaction_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }
	
	public function myQueueBase(int $userId)
    {
        return $this->db->table($this->table . ' fu')
            ->join('leads l', 'l.id = fu.lead_id', 'left')
            ->where('fu.added_by', $userId)
            ->where('fu.is_latest', 1);
    }

    public function countByLead(int $leadId): int
    {
        return $this->where('lead_id', $leadId)->countAllResults();
    }
	
	/**
     * Close all open followups for a lead (optional utility)
     */
    public function closeByLead(int $leadId, int $userId, ?string $closedAt = null): bool
    {
        $closedAt = $closedAt ?: date('Y-m-d H:i:s');

        return (bool) $this->builder()
            ->set([
                'follow_status' => 'Close',
                'closed_on'     => $closedAt,
                'closed_by'     => $userId,
            ])
            ->where('lead_id', $leadId)
            ->where('follow_status !=', 'Close')
            ->update();
    }

    /**
     * For your "Weekly Followups" screen
     * Returns followups where next_action_date between $from and $to
     */
    public function nextActionsBetween(string $from, string $to, ?int $addedBy = null, bool $latestOnly = true): array
    {
        $b = $this->builder();

        $b->where('next_action_date >=', $from)
          ->where('next_action_date <=', $to)
          ->whereIn('follow_status', ['Open','Pending']);

        if ($latestOnly) $b->where('is_latest', 1);
        if ($addedBy)    $b->where('added_by', (int)$addedBy);

        // Sort by next_action first
        $b->orderBy('next_action_date', 'ASC')
          ->orderBy('next_action_time', 'ASC')
          ->orderBy('priority', 'ASC')
          ->orderBy('id', 'DESC');

        return $b->get()->getResultArray();
    }

    /**
     * Overdue followups (for “Overdue” badge)
     */
    public function overdue(?int $addedBy = null, bool $latestOnly = true): array
    {
        $today = date('Y-m-d');
        $nowT  = date('H:i:s');

        $b = $this->builder();

        $b->groupStart()
                ->where('next_action_date <', $today)
            ->orGroupStart()
                ->where('next_action_date', $today)
                ->where('next_action_time <', $nowT)
            ->groupEnd()
          ->groupEnd();

        $b->whereIn('follow_status', ['Open','Pending']);

        if ($latestOnly) $b->where('is_latest', 1);
        if ($addedBy)    $b->where('added_by', (int)$addedBy);

        $b->orderBy('next_action_date', 'ASC')
          ->orderBy('next_action_time', 'ASC')
          ->orderBy('priority', 'ASC');

        return $b->get()->getResultArray();
    }

}

<?php

namespace Modules\Pylon\Models;

use App\Models\BaseModel;

class PylonProjectModel extends BaseModel
{
    protected $table         		= 'pylon_projects';
    protected $primaryKey    		= 'id';
    protected $returnType    		= 'array';
    protected $useTimestamps 		= true;
	 protected bool $autoUserstamp 	= false;

    protected $allowedFields = [
        'lead_id',
        'pylon_project_id',
        'project_type',
        'project_name',
        'project_status',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_mobile',
        'site_address',
        'web_proposal_url',
        'site_longitude',
        'site_latitude',
        'project_json',
        'normalized_json',
        'push_payload_json',
        'push_response_json',
        'push_direction',
        'synced_at',
        'needs_sync',
        'last_sync_error',
        'last_event_id',
        'last_event_at',
        'sync_lock_token',
        'sync_locked_at',
        'sync_lock_expires_at',
    ];

    protected function initialize(): void
    {
        parent::initialize();
    }

    public function getByProjectId(string $projectId): ?array
    {
        return $this->where('pylon_project_id', $projectId)->first();
    }

    public function upsertByLead(int $leadId, array $data): int
    {
        $existing = $this->where('lead_id', $leadId)->first();

        if ($existing) {
            $this->update($existing['id'], $data);
            return (int) $existing['id'];
        }

        $data['lead_id'] = $leadId;
        return (int) $this->insert($data, true);
    }

    public function upsertByProjectId(string $pylonProjectId, array $data): int
    {
        $existing = $this->where('pylon_project_id', $pylonProjectId)->first();

        if ($existing) {
            $this->update($existing['id'], $data);
            return (int) $existing['id'];
        }

        $data['pylon_project_id'] = $pylonProjectId;
        return (int) $this->insert($data, true);
    }

    public function getListing(array $filters = []): array
    {
        $builder = $this->db->table('pylon_projects pp')
            ->select('pp.*, l.id as lead_id_ref, l.first_name, l.last_name, l.email as lead_email, l.mobile_no as lead_mobile')
            ->join('leads l', 'l.id = pp.lead_id', 'left');

        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? '';

        if (is_array($search)) {
            $search = implode(' ', array_map('strval', $search));
        }

        if (is_array($status)) {
            $status = implode(' ', array_map('strval', $status));
        }

        $search = trim((string) $search);
        $status = trim((string) $status);

        if ($search !== '') {
            $builder->groupStart()
                ->like('pp.pylon_project_id', $search)
                ->orLike('pp.project_name', $search)
                ->orLike('pp.customer_name', $search)
                ->orLike('pp.customer_email', $search)
                ->orLike('l.first_name', $search)
                ->orLike('l.last_name', $search)
                ->groupEnd();
        }

        if ($status !== '') {
            $builder->where('pp.project_status', $status);
        }

        return $builder->orderBy('pp.id', 'DESC')->get()->getResultArray();
    }

    public function getFullRow(string $projectId): ?array
    {
        return $this->db->table('pylon_projects pp')
            ->select('pp.*, l.id as lead_id_ref, l.first_name, l.last_name, l.email as lead_email, l.mobile_no as lead_mobile, l.address, l.suburb, l.state, l.postcode')
            ->join('leads l', 'l.id = pp.lead_id', 'left')
            ->where('pp.pylon_project_id', $projectId)
            ->get()
            ->getRowArray();
    }

    public function getRowsNeedingSync(int $limit = 50): array
    {
        return $this->where('needs_sync', 1)
            ->groupStart()
                ->where('sync_lock_expires_at IS NULL')
                ->orWhere('sync_lock_expires_at <', date('Y-m-d H:i:s'))
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->findAll($limit);
    }

    public function acquireLock(int $id, string $token, int $ttlSeconds = 300): bool
    {
        $now     = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $affected = $this->db->table($this->table)
            ->where('id', $id)
            ->groupStart()
                ->where('sync_lock_token IS NULL')
                ->orWhere('sync_lock_expires_at <', $now)
            ->groupEnd()
            ->update([
                'sync_lock_token'      => $token,
                'sync_locked_at'       => $now,
                'sync_lock_expires_at' => $expires,
            ]);

        return $this->db->affectedRows() > 0;
    }

    public function releaseLock(int $id): void
    {
        $this->update($id, [
            'sync_lock_token'      => null,
            'sync_locked_at'       => null,
            'sync_lock_expires_at' => null,
        ]);
    }
}

<?php 

namespace Modules\Leads\Services;

use CodeIgniter\Database\BaseConnection;

class LeadActivityLogger
{
    protected ?array $columns = null;

    public function __construct(protected BaseConnection $db) {}

    public function log(array $data): void
    {
        $columns = $this->columns();
        $actorType = strtolower((string) ($data['actor_type'] ?? ''));
        $actorId = isset($data['actor_id']) ? (int) $data['actor_id'] : null;

        if ($actorType === '') {
            $actorType = ($actorId || !empty($data['performed_by'])) ? 'staff' : 'system';
        }

        $performedBy = null;
        if (!empty($data['performed_by'])) {
            $performedBy = (int) $data['performed_by'];
        } elseif ($actorType === 'staff' && $actorId) {
            $performedBy = $actorId;
        } elseif (function_exists('user_id') && user_id()) {
            $performedBy = (int) user_id();
        }

        $meta = $this->normalizeMeta($data['meta'] ?? null);
        $meta['_actor'] = array_filter([
            'type' => $actorType ?: null,
            'id'   => $actorId ?: ($performedBy ?: null),
            'name' => $data['actor_name'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');

        $insert = [
            'lead_id'        => (int) $data['lead_id'],
            'module'         => (string) ($data['module'] ?? 'system'),
            'action'         => (string) ($data['action'] ?? 'updated'),
            'title'          => $data['title'] ?? null,
            'description'    => $data['description'] ?? null,

            'ref_table'      => $data['ref_table'] ?? null,
            'ref_id'         => isset($data['ref_id']) ? (int)$data['ref_id'] : null,

            'old_data'       => isset($data['old_data']) ? json_encode($data['old_data'], JSON_UNESCAPED_UNICODE) : null,
            'new_data'       => isset($data['new_data']) ? json_encode($data['new_data'], JSON_UNESCAPED_UNICODE) : null,
            'meta'           => !empty($meta) ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,

            'performed_by'   => $performedBy,
            'performed_role' => $data['performed_role'] ?? session('group_name') ?? session('user_group') ?? null,

            'ip_address'     => service('request')->getIPAddress(),
            'user_agent'     => service('request')->getUserAgent()->getAgentString(),
        ];

        if (in_array('actor_type', $columns, true)) {
            $insert['actor_type'] = $actorType ?: null;
        }

        if (in_array('actor_name', $columns, true)) {
            $insert['actor_name'] = $data['actor_name'] ?? null;
        }

        if (in_array('created_at', $columns, true)) {
            $insert['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        }

        $this->db->table('lead_activity_logs')->insert($insert);
    }

    protected function columns(): array
    {
        if ($this->columns === null) {
            $this->columns = $this->db->getFieldNames('lead_activity_logs') ?: [];
        }

        return $this->columns;
    }

    protected function normalizeMeta($meta): array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if (is_string($meta) && $meta !== '') {
            $decoded = json_decode($meta, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}

<?php namespace Modules\Leads\Services;

use CodeIgniter\Database\BaseConnection;

class LeadActionService
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }
	
	/**
     * Resolve numeric role_id from group name.
     *
     * If you already have a global helper user_group_id($slug),
     * we use that first. Otherwise we resolve from `groups` table.
     */
    protected function resolveRoleId(string $roleName): int
    {
        $roleName = strtolower(trim($roleName));

        if ($roleName === '') {
            return 0;
        }

        // Use existing helper if available
        if (function_exists('user_group_id')) {
            $id = (int) user_group_id($roleName);
            if ($id > 0) {
                return $id;
            }
        }

        // Fallback: query groups table directly
        $row = $this->db->table('groups')
            ->select('id')
            ->where('LOWER(name)', $roleName)
            ->get()
            ->getRow();

        return $row ? (int) $row->id : 0;
    }
	
    /**
     * Return allowed actions for toolbar + row for given context.
     *
     * @param array  $ctx      ['group_name' => ..., 'user_id' => ..., ...]
     * @param string $listKey  e.g. all_leads / sales_leads / followup_leads
     *
     * @return array{toolbar: array<array>, row: array<array>}
     */
    public function getAllowedActions(array $ctx, string $listKey = 'all_leads'): array
    {
        $db       = $this->db;
        $roleName = strtolower((string) ($ctx['group_name'] ?? ''));
        $roleId   = $this->resolveRoleId($roleName);

        if ($roleId <= 0) {
            return ['toolbar' => [], 'row' => []];
        }

        // Join role config with action master
        $builder = $db->table('role_lead_actions ra')
            ->select('ra.*, am.label, am.icon_class, am.type, am.permission')
            ->join('lead_action_master am', 'am.action_key = ra.action_key', 'inner')
            ->where('ra.role_id', $roleId)
            ->where('ra.list_key', $listKey)
            ->where('ra.enabled', 1)
            ->orderBy('ra.sort_order', 'ASC');

        $rows = $builder->get()->getResultArray();

        $toolbar = [];
        $row     = [];

        $user = auth()->user();

        foreach ($rows as $r) {
            $perm = $r['permission'] ?? null;

            // Optional: check Shield ability
            if ($perm && method_exists($user, 'can') && ! $user->can($perm)) {
                continue; // do not show if user lacks permission
            }

            $item = [
                'key'        => $r['action_key'],
                'label'      => $r['label'],
                'icon'       => $r['icon_class'] ?: null,
                'sort'       => (int) $r['sort_order'],
                'permission' => $perm,
                'type'       => $r['type'], // toolbar/row (in case frontend needs it)
            ];

            // Toolbar actions
            if (!empty($r['show_in_toolbar']) && $r['type'] === 'toolbar') {
                $toolbar[] = $item;
            }

            // Row actions
            if (!empty($r['show_in_row']) && $r['type'] === 'row') {
                $row[] = $item;
            }
        }

        return [
            'toolbar' => $toolbar,
            'row'     => $row,
        ];
    }
	
	
}
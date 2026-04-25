<?php

namespace Modules\Master\Models\Acl;

use CodeIgniter\Model;

class AclAuditLogModel extends Model
{
    protected $table         = 'acl_audit_logs';
    protected $allowedFields = ['actor_id', 'target_user_id', 'action', 'payload', 'created_at'];
    public    $timestamps    = false;

    /**
     * Fetch audit logs with actor/target names, paginated.
     */
    public function getPaginatedLogs(int $perPage = 50): array
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $total = db_connect()->table($this->table)->countAllResults();

        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) $page = $lastPage;

        $offset = ($page - 1) * $perPage;

        $logs = db_connect()->table('acl_audit_logs a')
            ->select('a.*, u.alias_name as actor_name, t.alias_name as target_name')
            ->join('users u', 'u.id = a.actor_id', 'left')
            ->join('users t', 't.id = a.target_user_id', 'left')
            ->orderBy('a.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResult();

        return [
            'logs'        => $logs,
            'total'       => $total,
            'perPage'     => $perPage,
            'currentPage' => $page,
            'lastPage'    => $lastPage,
        ];
    }
}

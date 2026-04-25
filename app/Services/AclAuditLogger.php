<?php

namespace App\Services;

use Modules\Master\Models\Acl\AclAuditLogModel;

class AclAuditLogger
{
    public static function log(string $action, ?int $targetUserId = null, array $payload = []): void
    {
        $model = new AclAuditLogModel();

        $model->insert([
            'actor_id'       => auth()->id() ?? 0,
            'target_user_id' => $targetUserId,
            'action'         => $action,
            'payload'        => $payload ? json_encode($payload) : null,
        ]);
    }
}
